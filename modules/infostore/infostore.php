<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Infostore extends Module
{
    /** Campos de texto que dependen del idioma */
    const LANG_FIELDS = ['INFOSTORE_TEXT', 'INFOSTORE_SCHEDULE'];

    /** Campos comunes a todos los idiomas */
    const FIELDS = ['INFOSTORE_PHONE', 'INFOSTORE_EMAIL', 'INFOSTORE_WHATSAPP'];

    /** Valores iniciales (los que había fijos en la plantilla) */
    const DEFAULTS = [
        'INFOSTORE_TEXT' => 'Bienvenido a nuestra tienda — Envíos rápidos y atención personalizada con más de 100 años de experiencia.',
        'INFOSTORE_SCHEDULE' => 'Horario: L-V de 9h a 18:00h S de 9:30 a 13:30h',
        'INFOSTORE_PHONE' => '91 448 78 10',
        'INFOSTORE_EMAIL' => 'azules@azulesdevergara.com',
        'INFOSTORE_WHATSAPP' => '34620973532',
    ];

    public function __construct()
    {
        $this->name = 'infostore';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Info Store Banner');
        $this->description = $this->l('Muestra un banner de texto en la parte superior (displayBanner), configurable desde el admin.');

        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => _PS_VERSION_,
        ];
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayBanner')
            && $this->installDefaults();
    }

    public function uninstall()
    {
        foreach (array_merge(self::LANG_FIELDS, self::FIELDS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * Guarda los valores por defecto sin pisar los que ya existan.
     * Se usa en la instalación y en upgrade/upgrade-1.1.0.php.
     */
    public function installDefaults()
    {
        foreach (self::LANG_FIELDS as $key) {
            $values = [];
            foreach (Language::getLanguages(false) as $lang) {
                $current = Configuration::get($key, (int) $lang['id_lang']);
                $values[(int) $lang['id_lang']] = ($current !== false && $current !== '') ? $current : self::DEFAULTS[$key];
            }
            Configuration::updateValue($key, $values);
        }
        foreach (self::FIELDS as $key) {
            if (Configuration::get($key) === false) {
                Configuration::updateValue($key, self::DEFAULTS[$key]);
            }
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Back office                                                         */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitInfostore')) {
            $output .= $this->processSave();
        }

        return $output . $this->renderForm();
    }

    protected function processSave()
    {
        $errors = [];

        $email = trim((string) Tools::getValue('INFOSTORE_EMAIL'));
        if ($email !== '' && !Validate::isEmail($email)) {
            $errors[] = $this->l('El email no es válido.');
        }

        $phone = trim((string) Tools::getValue('INFOSTORE_PHONE'));
        if ($phone !== '' && !Validate::isPhoneNumber($phone)) {
            $errors[] = $this->l('El teléfono no es válido.');
        }

        $whatsapp = preg_replace('/\D+/', '', (string) Tools::getValue('INFOSTORE_WHATSAPP'));

        if ($errors) {
            return $this->displayError(implode('<br>', $errors));
        }

        foreach (self::LANG_FIELDS as $key) {
            $values = [];
            foreach (Language::getLanguages(false) as $lang) {
                $values[(int) $lang['id_lang']] = trim(strip_tags((string) Tools::getValue($key . '_' . (int) $lang['id_lang'])));
            }
            Configuration::updateValue($key, $values);
        }
        Configuration::updateValue('INFOSTORE_PHONE', $phone);
        Configuration::updateValue('INFOSTORE_EMAIL', $email);
        Configuration::updateValue('INFOSTORE_WHATSAPP', $whatsapp);

        return $this->displayConfirmation($this->l('Ajustes guardados.'));
    }

    protected function renderForm()
    {
        $form = ['form' => [
            'legend' => ['title' => $this->l('Banner superior'), 'icon' => 'icon-cogs'],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->l('Texto del banner'),
                    'name' => 'INFOSTORE_TEXT',
                    'lang' => true,
                    'desc' => $this->l('Se oculta en móvil (menos de 991px). Déjalo vacío para no mostrarlo.'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Teléfono'),
                    'name' => 'INFOSTORE_PHONE',
                    'class' => 'fixed-width-xl',
                    'desc' => $this->l('Tal como quieres que se vea, p. ej. 91 448 78 10. El enlace tel: se genera solo.'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Horario'),
                    'name' => 'INFOSTORE_SCHEDULE',
                    'lang' => true,
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Email'),
                    'name' => 'INFOSTORE_EMAIL',
                    'class' => 'fixed-width-xxl',
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('WhatsApp'),
                    'name' => 'INFOSTORE_WHATSAPP',
                    'class' => 'fixed-width-xl',
                    'desc' => $this->l('Número con prefijo de país, solo dígitos, p. ej. 34620973532. Vacío = sin botón.'),
                ],
            ],
            'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitInfostore'],
        ]];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->submit_action = 'submitInfostore';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->context->link->getAdminLink(
            'AdminModules',
            false,
            [],
            ['configure' => $this->name, 'tab_module' => $this->tab, 'module_name' => $this->name]
        );
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => $this->getFormValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm([$form]);
    }

    protected function getFormValues()
    {
        $values = [];
        foreach (self::LANG_FIELDS as $key) {
            foreach (Language::getLanguages(false) as $lang) {
                $id = (int) $lang['id_lang'];
                $values[$key][$id] = Tools::getValue($key . '_' . $id, Configuration::get($key, $id));
            }
        }
        foreach (self::FIELDS as $key) {
            $values[$key] = Tools::getValue($key, Configuration::get($key));
        }

        return $values;
    }

    /* ------------------------------------------------------------------ */
    /* Front office                                                        */
    /* ------------------------------------------------------------------ */

    public function hookDisplayBanner($params)
    {
        $idLang = (int) $this->context->language->id;

        $phone = (string) Configuration::get('INFOSTORE_PHONE');
        $whatsapp = (string) Configuration::get('INFOSTORE_WHATSAPP');

        // Teléfono para el enlace tel: (solo dígitos y +)
        $phoneHref = preg_replace('/[^\d+]/', '', $phone);

        $this->context->smarty->assign([
            'infostore_text' => (string) Configuration::get('INFOSTORE_TEXT', $idLang),
            'infostore_schedule' => (string) Configuration::get('INFOSTORE_SCHEDULE', $idLang),
            'infostore_phone' => $phone,
            'infostore_phone_href' => $phoneHref,
            'infostore_email' => (string) Configuration::get('INFOSTORE_EMAIL'),
            'infostore_whatsapp_url' => $whatsapp !== '' ? 'https://wa.me/' . $whatsapp : '',
            'infostore_img_dir' => $this->_path . 'views/img/',
        ]);

        return $this->fetch('module:infostore/views/templates/hook/infostore.tpl');
    }
}
