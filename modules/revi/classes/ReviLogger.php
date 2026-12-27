<?php
/**
 * Revi.io safe logger.
 *
 * Never writes to the response body. It best-effort creates the logs directory
 * and silently falls back to PHP's default error log if the module log is not
 * writable, so logging can never break a customer's storefront.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviLogger
{
    const MAX_LOG_BYTES = 5242880; // 5 MB
    const MAX_LOG_ROTATIONS = 3; // keep .1 .2 .3, purge older

    // .htaccess que bloquea el acceso HTTP directo a TODO el directorio de logs,
    // incluidas las rotaciones (revi_error.log.1/.2/.3), que el patron raiz
    // \.(php|log|json)$ no cubre. Solo aplica en Apache.
    const LOG_HTACCESS_CONTENT = "# Bloquea el acceso HTTP directo a los logs (incluye rotaciones .1/.2/.3).\n# Los lee solo el modulo por PHP; el acceso remoto pasa por connection?logTail/clearLog con security key.\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";

    const LOG_INDEX_CONTENT = "<?php\n/**\n * 2007-2026 Revi.io\n */\nif (!defined('_PS_VERSION_')) {\n    exit;\n}\n";

    public static function error($message, array $context = array())
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning($message, array $context = array())
    {
        self::write('WARNING', $message, $context);
    }

    public static function info($message, array $context = array())
    {
        self::write('INFO', $message, $context);
    }

    public static function write($level, $message, array $context = array())
    {
        $line = self::formatLine($level, $message, $context);
        $file = self::logFile();

        if ($file && self::ensureLogDirectory(dirname($file))) {
            self::ensureLogProtection(dirname($file));
            self::rotateIfNeeded($file);
            if (@error_log($line, 3, $file)) {
                return;
            }
        }

        @error_log(trim($line));
    }

    private static function formatLine($level, $message, array $context)
    {
        $parts = array(
            date('Y-m-d H:i:s'),
            strtoupper((string) $level),
            self::stringify($message),
        );

        $context = self::normalizeContext($context);
        if (!empty($context)) {
            $encoded = json_encode($context);
            if ($encoded !== false) {
                $parts[] = $encoded;
            }
        }

        return implode(' | ', $parts) . "\n";
    }

    private static function normalizeContext(array $context)
    {
        $safe = array();
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $safe[$key] = $value;
            } else {
                $encoded = json_encode($value);
                $safe[$key] = $encoded !== false ? $encoded : gettype($value);
            }
        }

        return $safe;
    }

    private static function stringify($value)
    {
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        $encoded = json_encode($value);
        return $encoded !== false ? $encoded : gettype($value);
    }

    private static function logFile()
    {
        if (!defined('_PS_MODULE_DIR_')) {
            return null;
        }

        return rtrim(_PS_MODULE_DIR_, '/\\') . DIRECTORY_SEPARATOR . 'revi' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'revi_error.log';
    }

    private static function ensureLogDirectory($dir)
    {
        if (is_dir($dir)) {
            return is_writable($dir);
        }

        return @mkdir($dir, 0755, true) || is_dir($dir);
    }

    private static function rotateIfNeeded($file)
    {
        if (!file_exists($file) || @filesize($file) < self::MAX_LOG_BYTES) {
            return;
        }

        $keep = (int) self::MAX_LOG_ROTATIONS;

        // Purga cualquier rotacion mas antigua de las que conservamos (.N con N >= keep),
        // para que tras el desplazamiento solo queden .1 .. .keep.
        if (file_exists($file . '.' . $keep)) {
            @unlink($file . '.' . $keep);
        }

        // Desplaza .(keep-1) -> .keep, ..., .1 -> .2
        for ($i = $keep - 1; $i >= 1; $i--) {
            $from = $file . '.' . $i;
            if (file_exists($from)) {
                @rename($from, $file . '.' . ($i + 1));
            }
        }

        // log actual -> .1
        @rename($file, $file . '.1');
    }

    /**
     * Idempotente: escribe .htaccess e index.php en el directorio de logs solo si
     * faltan. Best-effort (silencioso): nunca debe romper el storefront. Se auto-cura
     * en cada escritura de log y en la instalacion del modulo.
     */
    private static function ensureLogProtection($dir)
    {
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }

        $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, self::LOG_HTACCESS_CONTENT);
        }

        $index = $dir . DIRECTORY_SEPARATOR . 'index.php';
        if (!file_exists($index)) {
            @file_put_contents($index, self::LOG_INDEX_CONTENT);
        }
    }

    /**
     * Punto de entrada publico para garantizar la proteccion del directorio de logs
     * (reusable desde la instalacion del modulo). Crea el directorio si falta.
     */
    public static function ensureProtected()
    {
        $file = self::logFile();
        if (!$file) {
            return;
        }

        $dir = dirname($file);
        if (self::ensureLogDirectory($dir)) {
            self::ensureLogProtection($dir);
        }
    }
}
