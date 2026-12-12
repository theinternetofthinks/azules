<?php
/**
 * Posts de WordPress en PrestaShop 8/9.
 * Muestra un slider con los últimos posts en la home y abre cada post
 * dentro de la tienda (/blog/{slug}), leyendo el contenido de la API REST de WordPress.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/WpBlogClient.php';
require_once __DIR__ . '/classes/WpContentCleaner.php';

class Wpblogposts extends Module
{
    public const CONFIG = [
        'WPBP_URL' => 'https://blog.azulesdevergara.com',
        'WPBP_TITLE' => 'Nuestro blog',
        'WPBP_COUNT' => 9,
        'WPBP_PER_PAGE' => 12,
        'WPBP_RELATED' => 4,
        'WPBP_CATEGORY' => '',
        'WPBP_ROUTE' => 'blog',
        'WPBP_CACHE' => 900,
    ];

    /** @var WpBlogClient|null */
    private $client;

    public function __construct()
    {
        $this->name = 'wpblogposts';
        $this->tab = 'front_office_features';
        $this->version = '1.3.0';
        $this->author = 'Marcos';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = $this->trans('Posts de WordPress', [], 'Modules.Wpblogposts.Admin');
        $this->description = $this->trans('Slider con los últimos posts de WordPress en la home y lectura del post dentro de la tienda.', [], 'Modules.Wpblogposts.Admin');
    }

    public function install()
    {
        foreach (self::CONFIG as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        return parent::install()
            && $this->registerHook([
                'displayHome',
                'moduleRoutes',
                'actionFrontControllerSetMedia',
            ]);
    }

    public function uninstall()
    {
        foreach (array_keys(self::CONFIG) as $key) {
            Configuration::deleteByName($key);
        }
        $this->getClient()->clearCache();

        return parent::uninstall();
    }

    /**
     * Traducciones con el sistema nuevo (dominios Modules.Wpblogposts.*), el de PrestaShop 9.
     */
    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function getClient(): WpBlogClient
    {
        if ($this->client === null) {
            $this->client = new WpBlogClient(
                (string) Configuration::get('WPBP_URL'),
                (int) Configuration::get('WPBP_CACHE'),
                _PS_CACHE_DIR_ . 'wpblogposts/'
            );
        }

        return $this->client;
    }

    public function getRouteBase(): string
    {
        $base = trim((string) Configuration::get('WPBP_ROUTE'), '/ ');

        return $base !== '' ? $base : 'blog';
    }

    /**
     * Añade a cada post la URL interna de la tienda.
     */
    public function decoratePosts(array $posts): array
    {
        foreach ($posts as &$post) {
            $post['url'] = $this->context->link->getModuleLink($this->name, 'post', ['slug' => $post['slug']]);
            $post['date_formatted'] = $post['date'] ? Tools::displayDate(date('Y-m-d', strtotime($post['date']))) : '';
        }

        return $posts;
    }

    /* ---------------------------------------------------------------- Hooks */

    public function hookModuleRoutes()
    {
        $base = $this->getRouteBase();

        return [
            'module-wpblogposts-list' => [
                'controller' => 'list',
                'rule' => $base,
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => 'wpblogposts', 'controller' => 'list'],
            ],
            'module-wpblogposts-post' => [
                'controller' => 'post',
                'rule' => $base . '/{slug}',
                'keywords' => [
                    'slug' => ['regexp' => '[_a-zA-Z0-9%-]+', 'param' => 'slug'],
                ],
                'params' => ['fc' => 'module', 'module' => 'wpblogposts', 'controller' => 'post'],
            ],
        ];
    }

    public function hookActionFrontControllerSetMedia()
    {
        $controller = $this->context->controller;
        $isHome = isset($controller->php_self) && $controller->php_self === 'index';
        $isOwn = $controller instanceof ModuleFrontController
            && isset($controller->module->name)
            && $controller->module->name === $this->name;

        if (!$isHome && !$isOwn) {
            return;
        }

        $controller->registerStylesheet('wpbp-css', 'modules/' . $this->name . '/views/css/wpblogposts.css', ['media' => 'all', 'priority' => 200]);
        if ($isHome) {
            $controller->registerJavascript('wpbp-js', 'modules/' . $this->name . '/views/js/wpblogposts.js', ['position' => 'bottom', 'priority' => 200]);
        }
    }

    public function hookDisplayHome()
    {
        if (!Configuration::get('WPBP_URL')) {
            return '';
        }

        $result = $this->getClient()->getPosts(1, (int) Configuration::get('WPBP_COUNT') ?: 9, (string) Configuration::get('WPBP_CATEGORY'));
        if (empty($result['posts'])) {
            return '';
        }

        $this->context->smarty->assign([
            'wpbp_title' => Configuration::get('WPBP_TITLE'),
            'wpbp_posts' => $this->decoratePosts($result['posts']),
            'wpbp_blog_url' => $this->context->link->getModuleLink($this->name, 'list'),
        ]);

        return $this->fetch('module:wpblogposts/views/templates/hook/home.tpl');
    }

    /* -------------------------------------------------------- Configuración */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitWpbpClearCache')) {
            $this->getClient()->clearCache();
            $output .= $this->displayConfirmation($this->trans('Caché vaciada.', [], 'Modules.Wpblogposts.Admin'));
        }

        if (Tools::isSubmit('submitWpbp')) {
            $url = rtrim(trim((string) Tools::getValue('WPBP_URL')), '/');
            if ($url !== '' && !Validate::isAbsoluteUrl($url)) {
                $output .= $this->displayError($this->trans('La URL de WordPress no es válida.', [], 'Modules.Wpblogposts.Admin'));
            } else {
                Configuration::updateValue('WPBP_URL', $url);
                Configuration::updateValue('WPBP_TITLE', trim((string) Tools::getValue('WPBP_TITLE')));
                Configuration::updateValue('WPBP_COUNT', max(1, min(30, (int) Tools::getValue('WPBP_COUNT'))));
                Configuration::updateValue('WPBP_RELATED', max(0, min(10, (int) Tools::getValue('WPBP_RELATED'))));
                Configuration::updateValue('WPBP_PER_PAGE', max(1, min(50, (int) Tools::getValue('WPBP_PER_PAGE'))));
                Configuration::updateValue('WPBP_CATEGORY', preg_replace('/[^0-9,]/', '', (string) Tools::getValue('WPBP_CATEGORY')));
                Configuration::updateValue('WPBP_ROUTE', Tools::str2url((string) Tools::getValue('WPBP_ROUTE')) ?: 'blog');
                Configuration::updateValue('WPBP_CACHE', max(0, (int) Tools::getValue('WPBP_CACHE')));

                $this->client = null;
                $this->getClient()->clearCache();

                $test = $url !== '' ? $this->getClient()->getPosts(1, 1, '') : null;
                if ($url !== '' && empty($test['posts'])) {
                    $output .= $this->displayWarning($this->trans('Guardado, pero no se han podido leer posts de %url%/wp-json/wp/v2/posts. Revisa la URL y que la API REST esté accesible.', ['%url%' => $url], 'Modules.Wpblogposts.Admin'));
                } else {
                    $output .= $this->displayConfirmation($this->trans('Configuración guardada. Conexión con WordPress correcta.', [], 'Modules.Wpblogposts.Admin'));
                }
            }
        }

        return $output . $this->renderForm();
    }

    private function renderForm(): string
    {
        $fields = [
            'form' => [
                'legend' => ['title' => $this->displayName, 'icon' => 'icon-cogs'],
                'input' => [
                    ['type' => 'text', 'name' => 'WPBP_URL', 'label' => 'URL del WordPress', 'desc' => 'Ej: https://blog.azulesdevergara.com (sin /wp-json)', 'required' => true],
                    ['type' => 'text', 'name' => 'WPBP_TITLE', 'label' => 'Título del slider'],
                    ['type' => 'text', 'name' => 'WPBP_COUNT', 'label' => 'Posts en el slider', 'class' => 'fixed-width-sm'],
                    ['type' => 'text', 'name' => 'WPBP_RELATED', 'label' => 'Posts relacionados en el artículo', 'desc' => 'Columna derecha del post. 0 = ocultar.', 'class' => 'fixed-width-sm'],
                    ['type' => 'text', 'name' => 'WPBP_PER_PAGE', 'label' => 'Posts por página en /blog', 'class' => 'fixed-width-sm'],
                    ['type' => 'text', 'name' => 'WPBP_CATEGORY', 'label' => 'IDs de categoría WP (opcional)', 'desc' => 'Separados por comas. Vacío = todas.'],
                    ['type' => 'text', 'name' => 'WPBP_ROUTE', 'label' => 'Ruta en la tienda', 'desc' => 'Las URLs serán /{ruta}/slug-del-post', 'class' => 'fixed-width-lg'],
                    ['type' => 'text', 'name' => 'WPBP_CACHE', 'label' => 'Caché (segundos)', 'desc' => '0 = sin caché. Recomendado: 900.', 'class' => 'fixed-width-sm'],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions'), 'name' => 'submitWpbp'],
                'buttons' => [
                    ['type' => 'submit', 'name' => 'submitWpbpClearCache', 'title' => 'Vaciar caché', 'icon' => 'process-icon-eraser', 'class' => 'pull-left'],
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false, [], [
            'configure' => $this->name,
            'tab_module' => $this->tab,
            'module_name' => $this->name,
        ]);
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->submit_action = 'submitWpbp';

        foreach (array_keys(self::CONFIG) as $key) {
            $helper->fields_value[$key] = Configuration::get($key);
        }

        return $helper->generateForm([$fields]);
    }
}
