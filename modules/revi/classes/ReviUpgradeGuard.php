<?php
/**
 * 2007-2026 Revi.io
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 *
 *  @author    Revi.io <hola@revi.io>
 *  @copyright 2007-2026 Revi.io
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Protege los upgrades del modulo frente a la reaccion de PrestaShop ante un fallo.
 *
 * `Module::runUpgradeModule()` desactiva el modulo (`$this->disable()`) en cuanto un
 * `upgrade_module_X_Y_Z()` devuelve algo falsy, y ademas deja `ps_module.version` sin alinear.
 * Para el comerciante eso significa quedarse sin widgets y sin sincronizacion, en silencio y por
 * tiempo indefinido: exactamente lo que le paso a una tienda real durante dos dias (ver el ticket
 * #7977 en `revi.laravel.support/_docs/tickets/7977.md`).
 *
 * Nada de lo que hacen nuestros upgrades justifica ese castigo: el esquema, el token de cron, la
 * entrada de menu, los hooks y la configuracion se auto-curan de forma idempotente en cada
 * cron/sync (`checkAndCreateReviTables()`) y al abrir la pantalla de Configurar (`getContent()`).
 * Un paso fallido se reintenta solo; un modulo desactivado no se recupera sin intervencion.
 *
 * Por eso cada upgrade se envuelve aqui: se ejecuta el trabajo, se registra lo que falle y
 * SIEMPRE se devuelve true, de modo que PrestaShop nunca desactive la tienda por culpa nuestra.
 */
class ReviUpgradeGuard
{
    /**
     * @param string $version Version del script de upgrade (para el log)
     * @param callable $callback Trabajo real del upgrade
     *
     * @return bool Siempre true
     */
    public static function run($version, $callback)
    {
        try {
            $result = call_user_func($callback);

            if ($result === false) {
                self::log('Revi upgrade step reported failure; module intentionally left enabled', $version, null);
            }
        } catch (Exception $e) {
            self::log('Revi upgrade step threw an exception; module intentionally left enabled', $version, $e->getMessage());
        } catch (Throwable $e) {
            // PHP 7+: los Error (TypeError, etc.) no son Exception y tumbarian el upgrade.
            self::log('Revi upgrade step raised an error; module intentionally left enabled', $version, $e->getMessage());
        }

        return true;
    }

    /**
     * El logger es best-effort: si tampoco esta disponible, no debe romper el upgrade.
     */
    private static function log($message, $version, $error)
    {
        if (!class_exists('ReviLogger') && defined('_PS_MODULE_DIR_')) {
            @include_once _PS_MODULE_DIR_ . 'revi/classes/ReviLogger.php';
        }

        if (!class_exists('ReviLogger')) {
            return;
        }

        $context = array('upgrade_version' => $version);
        if ($error !== null) {
            $context['error'] = $error;
        }

        ReviLogger::warning($message, $context);
    }
}
