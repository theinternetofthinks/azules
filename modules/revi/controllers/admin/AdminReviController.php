<?php
/**
 * Revi.io — Admin menu entry point + module AJAX endpoint.
 *
 * This controller exists so we can register a Tab in the PrestaShop admin
 * menu that links directly to the module configuration screen, and to serve
 * the module's admin AJAX actions. Routing AJAX through this controller (and
 * not through AdminModules) matters: the legacy AdminModules controller was
 * removed in PrestaShop 9 and answers with an HTML "page not found", while a
 * module's own ModuleAdminController keeps working on every supported version.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminReviController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    /**
     * AJAX: toggle a hook from the configure page catalog. The framework has
     * already validated the employee session and the controller token; the
     * module handler re-checks both and echoes the JSON response.
     */
    public function ajaxProcessReviToggleHook()
    {
        $module = $this->module;
        if (!($module instanceof Revi)) {
            $module = Module::getInstanceByName('revi');
        }

        if (!($module instanceof Revi)) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode(array('ok' => false, 'error' => 'Revi module is not available.'));
            exit;
        }

        $module->ajaxToggleHook();
    }

    public function initContent()
    {
        Tools::redirectAdmin(
            $this->context->link->getAdminLink('AdminModules', true)
            . '&configure=revi'
        );
    }
}
