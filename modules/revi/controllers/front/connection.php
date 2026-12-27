<?php

/**
 * 2007-2024 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2024 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
    include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
}

class ReviConnectionModuleFrontController extends ModuleFrontController
{
    public $reviCurlModel;

    const LOG_TAIL_MAX_BYTES = 262144;
    const LOG_TAIL_DEFAULT_LINES = 120;
    const LOG_TAIL_MAX_LINES = 300;

    public function initContent()
    {
        parent::initContent();

        $this->reviCurlModel = new ReviCurlModel();

        $token = $this->getRequestToken();

        if (Tools::getValue('clearLog') !== false) {
            $this->authorizeLogRequestOrDeny('clearLog');

            $rotationsDeleted = $this->clearModuleLog();
            // Auditoria: queda como primera linea del log recien vaciado.
            ReviLogger::info('Remote log clear', array_merge(
                $this->buildRequestLogContext(),
                array('rotations_deleted' => (int) $rotationsDeleted)
            ));
            $this->jsonResponse(array(
                'status' => 'success',
                'cleared' => true,
                'rotations_deleted' => (int) $rotationsDeleted,
            ));
        }

        if (Tools::getValue('logTail') !== false) {
            $this->authorizeLogRequestOrDeny('logTail');

            $logTailResponse = $this->getLogTailResponse();
            ReviLogger::info('Remote log tail requested', $this->buildRequestLogContext());
            $this->jsonResponse($logTailResponse);
        }

        if (!$this->isAuthorizedDiagnosticRequest($token)) {
            http_response_code(403);
            exit;
        }

        if (Tools::getValue('checkModuleActive') !== false) {
            $result = $this->reviCurlModel->reviCURL('checkModuleConnection', 'GET');
            header('Content-Type: text/plain; charset=utf-8');
            echo (is_object($result) && isset($result->message)) ? (string) $result->message : 'KO';
            exit;
        }

        $connectionResult = $this->getConnection((string) Tools::getValue('to', 'google'));
        header('Content-Type: text/plain; charset=utf-8');
        echo $connectionResult;
        exit;
    }

    private function getConnection($to)
    {
        $allowedUrls = [
            'google' => 'https://google.es',
            'dinahosting' => 'https://dinahosting.com',
            'revi' => 'https://revi.io',
        ];

        if (!isset($allowedUrls[$to])) {
            return '';
        }

        $url = $allowedUrls[$to];
        return $this->ping($url);
    }

    private function ping($url)
    {
        if (!function_exists('curl_init')) {
            ReviLogger::warning('Connection diagnostic skipped: cURL unavailable', array('url' => $url));
            return 'cURL unavailable';
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

        $response = curl_exec($ch);
        $error = curl_error($ch);

        if ($response === false) {
            ReviLogger::warning('Connection diagnostic cURL error', array('url' => $url, 'error' => $error));
            $result = 'Connection error';
        } else {
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $result = ($httpcode >= 200 && $httpcode < 300) ? 'OK' : 'HTTP ' . (int) $httpcode;
        }

        curl_close($ch);

        return $result;
    }

    private function getLogTailResponse()
    {
        $logFile = $this->getModuleLogFile();
        if (!is_file($logFile) || !is_readable($logFile)) {
            return array(
                'status' => 'success',
                'log_exists' => false,
                'lines' => array(),
                'message' => 'Module log file is empty or not readable.',
            );
        }

        $lines = (int) Tools::getValue('lines', self::LOG_TAIL_DEFAULT_LINES);
        if ($lines <= 0) {
            $lines = self::LOG_TAIL_DEFAULT_LINES;
        }
        $lines = min(self::LOG_TAIL_MAX_LINES, $lines);

        $content = $this->readFileTail($logFile, self::LOG_TAIL_MAX_BYTES);
        if ($content === false || $content === '') {
            return array(
                'status' => 'success',
                'log_exists' => true,
                'bytes_read' => 0,
                'lines' => array(),
            );
        }

        $bytesRead = strlen($content);
        $content = $this->redactSensitiveLogContent($content);
        $allLines = preg_split('/\r\n|\r|\n/', trim($content));
        if (!is_array($allLines)) {
            $allLines = array();
        }
        foreach ($allLines as $index => $line) {
            $allLines[$index] = $this->ensureUtf8ForJson($line);
        }

        return array(
            'status' => 'success',
            'log_exists' => true,
            'bytes_read' => (int) $bytesRead,
            'lines_requested' => (int) $lines,
            'lines' => array_slice($allLines, -1 * $lines),
        );
    }

    private function getModuleLogFile()
    {
        return rtrim(_PS_MODULE_DIR_, '/\\') . DIRECTORY_SEPARATOR . 'revi' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'revi_error.log';
    }

    /**
     * Vacia el log del modulo y borra todas las rotaciones (.1/.2/.3...).
     * Best-effort: nunca debe romper la respuesta. Devuelve cuantas rotaciones borro.
     *
     * @return int
     */
    private function clearModuleLog()
    {
        $logFile = $this->getModuleLogFile();

        // Trunca el log actual.
        if (is_file($logFile)) {
            $handle = @fopen($logFile, 'wb');
            if ($handle) {
                @fclose($handle);
            }
        }

        // Borra rotaciones numeradas mientras existan (no asume un maximo concreto).
        $deleted = 0;
        for ($i = 1; $i <= 50; $i++) {
            $rotated = $logFile . '.' . $i;
            if (is_file($rotated)) {
                if (@unlink($rotated)) {
                    $deleted++;
                }
            } elseif ($i > (int) ReviLogger::MAX_LOG_ROTATIONS) {
                // No hay mas rotaciones por encima del maximo conservado: paramos.
                break;
            }
        }

        return $deleted;
    }

    private function readFileTail($file, $maxBytes)
    {
        $size = @filesize($file);
        if ($size === false || $size <= 0) {
            return '';
        }

        $length = min((int) $maxBytes, (int) $size);
        $handle = @fopen($file, 'rb');
        if (!$handle) {
            return false;
        }

        if ($size > $length) {
            @fseek($handle, -1 * $length, SEEK_END);
        }

        $content = @fread($handle, $length);
        @fclose($handle);

        if ($content === false) {
            return false;
        }

        if ($size > $length) {
            $firstLineEnd = strpos($content, "\n");
            if ($firstLineEnd !== false) {
                $content = substr($content, $firstLineEnd + 1);
            }
        }

        return $content;
    }

    private function redactSensitiveLogContent($content)
    {
        $patterns = array(
            '/((?:access_token|refresh_token|client_secret|security_key|api_key|apiKey|password|passwd|token|secret|key)=)[^&\s]+/i',
            '/((?:Authorization|X-API-KEY):\s*(?:Bearer|Basic)?\s*)[^\s"]+/i',
            '/(["\'](?:access_token|refresh_token|client_secret|security_key|api_key|apiKey|password|passwd|token|secret|key)["\']\s*:\s*["\'])[^"\']+(["\'])/i',
            '/(\\\\["\'](?:access_token|refresh_token|client_secret|security_key|api_key|apiKey|password|passwd|token|secret|key)\\\\["\']\s*:\s*\\\\["\'])(?:\\\\.|[^\\\\])*?(\\\\["\'])/i',
            '/((?:access_token|refresh_token|client_secret|security_key|api_key|apiKey|password|passwd|token|secret|key)\s*:\s*)[^\s,}]+/i',
        );

        $replacements = array(
            '$1[redacted]',
            '$1[redacted]',
            '$1[redacted]$2',
            '$1[redacted]$2',
            '$1[redacted]',
        );

        return preg_replace($patterns, $replacements, (string) $content);
    }

    private function ensureUtf8ForJson($value)
    {
        $value = (string) $value;

        if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            if ($converted !== false) {
                return $converted;
            }
        }

        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            if ($converted !== false) {
                return $converted;
            }
        }

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\xFF]/', '?', $value);
    }

    private function isAuthorizedDiagnosticRequest($token)
    {
        if ($token === '') {
            return false;
        }

        // Credenciales de la cuenta de esta tienda: global, o la propia si la tienda la tiene.
        $securityKey = (string) ReviGeneralModel::getConfig('REVI_SECURITY_KEY');
        $cronToken = (string) ReviGeneralModel::getConfig('REVI_CRON_TOKEN');

        return ($securityKey !== '' && $this->timingSafeEquals($securityKey, $token))
            || ($cronToken !== '' && $this->timingSafeEquals($cronToken, $token));
    }

    /**
     * Autoriza clearLog/logTail con la security key aplicando throttle de
     * intentos fallidos (PS-SEC-014). La key valida SIEMPRE pasa (comprobada
     * antes que el throttle: un atacante no puede dejar fuera al soporte), y al
     * pasar resetea el contador. Los fallos aplican backoff exponencial
     * 2^n s (cap real 300s) con un contador GLOBAL, no por IP: este endpoint no
     * tiene usuarios anonimos legitimos, asi que un contador global no tiene
     * daño colateral y es inmune a la rotacion de IPs (un /64 IPv6 saltaba el
     * esquema por-IP). La rama throttled responde 429 con Retry-After. Responde
     * y corta si no esta autorizado.
     */
    private function authorizeLogRequestOrDeny($action)
    {
        if ($this->isAuthorizedLogRequest($this->getBearerToken())) {
            $this->clearLogAuthFailures();
            return;
        }

        $failAt = (int) Configuration::get('REVI_LOG_AUTH_FAIL_AT', null, 0, 0);
        $failCount = (int) Configuration::get('REVI_LOG_AUTH_FAIL_COUNT', null, 0, 0);
        if ($failCount > 0 && $failAt > 0) {
            $wait = (int) min(300, pow(2, min($failCount, 12)));
            $elapsed = time() - $failAt;
            if ($elapsed < $wait) {
                header('Retry-After: ' . max(1, $wait - $elapsed));
                $this->jsonResponse(array(
                    'status' => 'error',
                    'message' => 'Too many failed attempts. Try again later.',
                ), 429);
            }
        }

        $this->registerLogAuthFailure($action);
        $this->jsonResponse(array(
            'status' => 'error',
            'message' => 'Access denied: ' . $action . ' requires Authorization Bearer security key.',
        ), 403);
    }

    private function clearLogAuthFailures()
    {
        if ((int) Configuration::get('REVI_LOG_AUTH_FAIL_COUNT', null, 0, 0) > 0
            || (int) Configuration::get('REVI_LOG_AUTH_FAIL_AT', null, 0, 0) > 0) {
            Configuration::updateValue('REVI_LOG_AUTH_FAIL_COUNT', '0', false, 0, 0);
            Configuration::updateValue('REVI_LOG_AUTH_FAIL_AT', '0', false, 0, 0);
        }
    }

    private function registerLogAuthFailure($action)
    {
        // Lock no bloqueante (esta ruta no esta autenticada y no debe retener
        // workers): el read-modify-write del contador SOLO ocurre bajo lock,
        // para que rafagas concurrentes no dejen el backoff clavado en 2^1.
        // getValue(..., false): sin el segundo arg, PrestaShop cachea el
        // resultado de GET_LOCK con la SQL cache activa y el lock no llega a
        // ejecutarse (el valor cacheado se reutiliza), volviendolo ficticio.
        $count = 0;
        $lockAcquired = (int) Db::getInstance()->getValue("SELECT GET_LOCK('revi_log_auth', 0)", false) === 1;
        if ($lockAcquired) {
            $count = (int) Configuration::get('REVI_LOG_AUTH_FAIL_COUNT', null, 0, 0) + 1;
            Configuration::updateValue('REVI_LOG_AUTH_FAIL_COUNT', (string) $count, false, 0, 0);
            Configuration::updateValue('REVI_LOG_AUTH_FAIL_AT', (string) time(), false, 0, 0);
            Db::getInstance()->execute("SELECT RELEASE_LOCK('revi_log_auth')");
        }

        ReviLogger::warning('Log endpoint auth failed', array_merge(
            $this->buildRequestLogContext(),
            array('action' => $action, 'failed_attempts' => $count)
        ));
    }

    private function isAuthorizedLogRequest($token)
    {
        if ($token === '') {
            return false;
        }

        $securityKey = (string) ReviGeneralModel::getConfig('REVI_SECURITY_KEY');

        return $securityKey !== '' && $this->timingSafeEquals($securityKey, $token);
    }

    private function getRequestToken()
    {
        $bearerToken = $this->getBearerToken();
        if ($bearerToken !== '') {
            return $bearerToken;
        }

        return (string) Tools::getValue('token');
    }

    private function getBearerToken()
    {
        $header = $this->getAuthorizationHeader();

        if (stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        return '';
    }

    /**
     * Lee la cabecera Authorization de forma robusta. Apache no siempre expone
     * HTTP_AUTHORIZATION en $_SERVER (la consume el propio servidor); en ese caso
     * la recuperamos via apache_request_headers()/getallheaders(). Asi el endpoint
     * de logs funciona sin depender de CGIPassAuth ni reglas de rewrite.
     *
     * @return string
     */
    private function getAuthorizationHeader()
    {
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            return (string) $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            return (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }

        $headers = null;
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
        }

        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    return (string) $value;
                }
            }
        }

        return '';
    }

    private function jsonResponse(array $payload, $statusCode = 200)
    {
        if ((int) $statusCode !== 200 && function_exists('http_response_code')) {
            http_response_code((int) $statusCode);
        }
        header('Content-Type: application/json; charset=utf-8');
        $json = json_encode($payload);
        if ($json === false) {
            $json = '{"status":"error","message":"Unable to encode diagnostic response."}';
        }
        echo $json;
        exit;
    }

    private function buildRequestLogContext()
    {
        return array(
            'ip' => isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '',
            // Truncado: el UA lo controla el cliente y sin limite permite inflar el log.
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 200) : '',
            'lines' => (int) Tools::getValue('lines', self::LOG_TAIL_DEFAULT_LINES),
        );
    }

    private function timingSafeEquals($known, $given)
    {
        if (function_exists('hash_equals')) {
            return hash_equals((string) $known, (string) $given);
        }

        $known = (string) $known;
        $given = (string) $given;
        if (strlen($known) !== strlen($given)) {
            return false;
        }

        $result = 0;
        for ($i = 0; $i < strlen($known); $i++) {
            $result |= ord($known[$i]) ^ ord($given[$i]);
        }

        return $result === 0;
    }
}
