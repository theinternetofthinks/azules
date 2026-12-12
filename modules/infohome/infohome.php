<?php
/**
 * Info Home
 * Muestra un H1 y un H2 configurables (multiidioma) en la home.
 * Si un campo está vacío no se pinta su etiqueta; si ambos lo están, no se pinta nada.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Infohome extends Module
{
    const CFG_H1 = 'INFOHOME_H1';
    const CFG_H2 = 'INFOHOME_H2';

    public function __construct()
    {
        $this->name = 'infohome';
        $this->tab = 'front_office_features';
        $this->version = '1.0.3';
        $this->author = 'Azules de Vergara';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Info Home');
        $this->description = $this->l('Muestra un H1 y un H2 configurables en la página de inicio. Si se dejan vacíos, no se pinta ninguna etiqueta.');
        $this->confirmUninstall = $this->l('¿Seguro que quieres desinstalar el módulo? Se borrarán los textos configurados.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHome')
            && $this->registerHook('actionFrontControllerSetMedia')
            && Configuration::updateValue(self::CFG_H1, [])
            && Configuration::updateValue(self::CFG_H2, []);
    }

    public function uninstall()
    {
        Configuration::deleteByName(self::CFG_H1);
        Configuration::deleteByName(self::CFG_H2);

        return parent::uninstall();
    }

    /* ---------------------------------------------------------------------
     * Back office
     * ------------------------------------------------------------------- */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submit' . $this->name)) {
            $h1 = [];
            $h2 = [];
            foreach (Language::getLanguages(false) as $lang) {
                $id = (int) $lang['id_lang'];
                $h1[$id] = trim(strip_tags((string) Tools::getValue(self::CFG_H1 . '_' . $id)));
                $h2[$id] = trim(strip_tags((string) Tools::getValue(self::CFG_H2 . '_' . $id)));
            }

            Configuration::updateValue(self::CFG_H1, $h1);
            Configuration::updateValue(self::CFG_H2, $h2);
            $this->_clearCache('infohome.tpl');

            $output .= $this->displayConfirmation($this->l('Configuración guardada.'));
        }

        return $output . $this->renderForm();
    }

    protected function renderForm()
    {
        $fields = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Títulos de la home'),
                    'icon' => 'icon-header',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->l('Título H1'),
                        'name' => self::CFG_H1,
                        'lang' => true,
                        'desc' => $this->l('Déjalo vacío para no pintar el H1.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Subtítulo H2'),
                        'name' => self::CFG_H2,
                        'lang' => true,
                        'desc' => $this->l('Déjalo vacío para no pintar el H2.'),
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Guardar'),
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        // URL absoluta: en PS 9 la página de configuración se sirve bajo una ruta Symfony
        // y una URL relativa ("index.php?controller=...") acaba en un 404.
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false, [], [
            'configure' => $this->name,
            'tab_module' => $this->tab,
            'module_name' => $this->name,
        ]);
        $helper->submit_action = 'submit' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();

        $values = [self::CFG_H1 => [], self::CFG_H2 => []];
        foreach (Language::getLanguages(false) as $lang) {
            $id = (int) $lang['id_lang'];
            $values[self::CFG_H1][$id] = (string) Configuration::get(self::CFG_H1, $id);
            $values[self::CFG_H2][$id] = (string) Configuration::get(self::CFG_H2, $id);
        }
        $helper->fields_value = $values;

        return $helper->generateForm([$fields]);
    }

    /* ---------------------------------------------------------------------
     * Front office
     * ------------------------------------------------------------------- */

    public function hookActionFrontControllerSetMedia($params)
    {
        // Solo cargamos el CSS en la home.
        if ($this->context->controller->php_self !== 'index') {
            return;
        }

        $this->context->controller->registerStylesheet(
            'module-infohome',
            'modules/' . $this->name . '/views/css/infohome.css',
            ['media' => 'all', 'priority' => 200]
        );
    }

    public function hookDisplayHome($params)
    {
        // Autorreparación: si el hook del CSS no quedó registrado (p. ej. archivos
        // copiados por FTP sin pulsar "Actualizar"), lo registramos aquí.
        if (!$this->isRegisteredInHook('actionFrontControllerSetMedia')) {
            $this->registerHook('actionFrontControllerSetMedia');
        }

        $idLang = (int) $this->context->language->id;
        $h1 = trim((string) Configuration::get(self::CFG_H1, $idLang));
        $h2 = trim((string) Configuration::get(self::CFG_H2, $idLang));

        // Nada configurado: no se pinta ninguna etiqueta (ni siquiera el contenedor).
        if ($h1 === '' && $h2 === '') {
            return '';
        }

        $this->context->smarty->assign([
            'infohome_h1' => $h1,
            'infohome_h2' => $h2,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/infohome.tpl');
    }
}
