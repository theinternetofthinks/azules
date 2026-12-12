<?php
/**
 * Contact Spam Guard - Antispam invisible para el formulario de contacto (contactform)
 * Compatible con PrestaShop 8.x y 9.x
 *
 * Capas de protección:
 *  1. Token firmado (HMAC) inyectado por JavaScript: los bots que hacen POST directo no lo tienen.
 *  2. Honeypot: campo oculto que los humanos no ven y los bots rellenan.
 *  3. Tiempo mínimo: un humano tarda varios segundos en escribir un mensaje.
 *  4. Enlaces externos en el mensaje (los enlaces al propio dominio de la tienda no cuentan).
 *  5. Alfabetos no latinos (cirílico, chino, coreano, tailandés...).
 *  6. Palabras y dominios de email bloqueados (configurables).
 *  7. Límite de envíos por IP y hora.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ContactSpamGuard extends Module
{
    const DEFAULTS = [
        'CSG_MIN_SECONDS' => 5,
        'CSG_MAX_LINKS' => 0,
        'CSG_RATE_LIMIT' => 3,
        'CSG_BLOCK_SCRIPTS' => 1,
        'CSG_BLOCKED_WORDS' => "seo\nbacklink\nbacklinks\ncrypto\nbitcoin\ncasino\nviagra\ncialis\nforex\nloan\nwebsite traffic\ngoogle ranking\nlead generation\nfirst page of google\nguest post\nunsubscribe",
        'CSG_BLOCKED_DOMAINS' => '',
    ];

    /** Token válido como máximo 14 días (por si hay caché de página) */
    const TOKEN_MAX_AGE = 1209600;

    /** @var bool */
    private static $checked = false;

    public function __construct()
    {
        $this->name = 'contactspamguard';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Marcos Sánchez';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->t('Contact Spam Guard');
        $this->description = $this->t('Bloquea el spam del formulario de contacto sin captcha: honeypot, token JS, tiempo mínimo, filtros de contenido y límite por IP.');
        $this->confirmUninstall = $this->t('¿Seguro que quieres desinstalar el antispam?');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        foreach (self::DEFAULTS as $key => $value) {
            Configuration::updateValue($key, $value);
        }
        Configuration::updateValue('CSG_SECRET', Tools::passwdGen(48));

        return $this->installDb()
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('actionContactFormSubmitBefore');
    }

    public function uninstall()
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('CSG_SECRET');
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'csg_log`');

        return parent::uninstall();
    }

    private function installDb()
    {
        return Db::getInstance()->execute('
            CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'csg_log` (
                `id_csg_log` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ip` VARCHAR(45) NOT NULL,
                `email` VARCHAR(255) NULL,
                `reason` VARCHAR(32) NOT NULL,
                `blocked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_csg_log`),
                KEY `ip_date` (`ip`, `date_add`),
                KEY `blocked_date` (`blocked`, `date_add`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;
        ');
    }

    /* ------------------------------------------------------------------ */
    /* Front office                                                        */
    /* ------------------------------------------------------------------ */

    /**
     * Se ejecuta en setMedia(), ANTES de que el widget de contactform procese el envío
     * (contactform lo hace al renderizar la plantilla). Si es spam, se elimina
     * "submitMessage" de la petición y el correo nunca se envía.
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        try {
            $this->frontSetMedia();
        } catch (\Throwable $e) {
            // Nunca romper la tienda por culpa del antispam
            PrestaShopLogger::addLog('[contactspamguard] ' . $e->getMessage(), 2, null, 'Module', (int) $this->id);
        }
    }

    private function frontSetMedia()
    {
        $controller = $this->context->controller;
        if (!$controller || !method_exists($controller, 'registerJavascript')) {
            return;
        }

        // Inyectamos token + honeypot en cualquier página (el widget de contacto puede estar en varias)
        Media::addJsDef(['csg_token' => $this->makeToken()]);
        $controller->registerJavascript(
            'module-contactspamguard',
            'modules/' . $this->name . '/views/js/csg.js',
            ['position' => 'bottom', 'priority' => 200]
        );

        if (Tools::isSubmit('submitMessage')) {
            $this->checkSubmission();
        }
    }

    /**
     * Segunda capa: hook nativo de contactform, por si el envío llega por otra vía.
     */
    public function hookActionContactFormSubmitBefore($params)
    {
        try {
            if (!self::$checked) {
                $this->checkSubmission();
            }
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog('[contactspamguard] ' . $e->getMessage(), 2, null, 'Module', (int) $this->id);
        }
    }

    private function checkSubmission()
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;

        $reason = $this->detectSpam();
        $this->logAttempt($reason);

        if ($reason === null) {
            return;
        }

        // Anulamos el envío
        unset($_POST['submitMessage'], $_GET['submitMessage'], $_REQUEST['submitMessage']);

        if (isset($this->context->controller->errors) && is_array($this->context->controller->errors)) {
            $this->context->controller->errors[] = $this->t('No hemos podido enviar tu mensaje. Por favor, inténtalo de nuevo en unos segundos o contacta con nosotros por teléfono.');
        }
    }

    /**
     * @return string|null Motivo del bloqueo o null si el mensaje parece legítimo
     */
    private function detectSpam()
    {
        // 1. Honeypot
        if (trim((string) Tools::getValue('csg_website', '')) !== '') {
            return 'honeypot';
        }

        // 2. Token firmado (solo existe si el navegador ejecutó nuestro JS)
        $ts = $this->validateToken((string) Tools::getValue('csg_token', ''));
        if ($ts === null) {
            return 'token';
        }

        // 3. Tiempo mínimo
        $min = (int) Configuration::get('CSG_MIN_SECONDS');
        if ($min > 0) {
            $clientElapsed = (int) Tools::getValue('csg_elapsed', 0);
            if ((time() - $ts) < $min || $clientElapsed < $min) {
                return 'too_fast';
            }
        }

        $message = (string) Tools::getValue('message', '');
        $email = mb_strtolower(trim((string) Tools::getValue('from', '')));

        // 4. Alfabetos no latinos
        if ((int) Configuration::get('CSG_BLOCK_SCRIPTS')
            && preg_match('/[\p{Cyrillic}\p{Han}\p{Hangul}\p{Thai}\p{Hiragana}\p{Katakana}]/u', $message)) {
            return 'script';
        }

        // 5. Enlaces externos
        if ($this->countExternalLinks($message) > (int) Configuration::get('CSG_MAX_LINKS')) {
            return 'links';
        }

        // 6. Palabras bloqueadas (palabra completa, sin distinguir mayúsculas)
        $haystack = $message . ' ' . $email;
        foreach ($this->configLines('CSG_BLOCKED_WORDS') as $word) {
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu', $haystack)) {
                return 'word';
            }
        }

        // 7. Dominios de email bloqueados
        $at = strrpos($email, '@');
        $domain = $at !== false ? substr($email, $at + 1) : '';
        if ($domain !== '') {
            foreach ($this->configLines('CSG_BLOCKED_DOMAINS') as $blocked) {
                $blocked = ltrim(mb_strtolower($blocked), '@.');
                if ($domain === $blocked || substr($domain, -strlen('.' . $blocked)) === '.' . $blocked) {
                    return 'domain';
                }
            }
        }

        // 8. Límite por IP / hora
        $limit = (int) Configuration::get('CSG_RATE_LIMIT');
        if ($limit > 0) {
            $count = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'csg_log`
                 WHERE `ip` = \'' . pSQL(Tools::getRemoteAddr()) . '\'
                   AND `date_add` > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            if ($count >= $limit) {
                return 'rate_limit';
            }
        }

        return null;
    }

    private function countExternalLinks($text)
    {
        $shopHost = mb_strtolower(preg_replace('/^www\./i', '', (string) Tools::getShopDomain()));
        $count = 0;

        if (preg_match_all('~(?:https?://|www\.)([a-z0-9.\-]+)~i', $text, $m)) {
            foreach ($m[1] as $host) {
                $host = mb_strtolower(preg_replace('/^www\./i', '', $host));
                if ($shopHost !== '' && ($host === $shopHost || substr($host, -strlen('.' . $shopHost)) === '.' . $shopHost)) {
                    continue;
                }
                ++$count;
            }
        }
        // Enlaces en BBCode / HTML que no empiecen por http
        $count += preg_match_all('~\[url[=\]]|<a\s+href~i', $text);

        return $count;
    }

    /* ------------------------------------------------------------------ */
    /* Token                                                               */
    /* ------------------------------------------------------------------ */

    private function makeToken()
    {
        $ts = (string) time();

        return $ts . '.' . $this->sign($ts);
    }

    /**
     * @return int|null timestamp del token si es válido
     */
    private function validateToken($token)
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return null;
        }
        if (!hash_equals($this->sign($parts[0]), $parts[1])) {
            return null;
        }
        $ts = (int) $parts[0];
        $age = time() - $ts;
        if ($age < 0 || $age > self::TOKEN_MAX_AGE) {
            return null;
        }

        return $ts;
    }

    private function sign($value)
    {
        return substr(hash_hmac('sha256', $value . '|csg', (string) Configuration::get('CSG_SECRET')), 0, 32);
    }

    /* ------------------------------------------------------------------ */
    /* Log                                                                 */
    /* ------------------------------------------------------------------ */

    private function logAttempt($reason)
    {
        $blocked = $reason !== null;
        Db::getInstance()->insert('csg_log', [
            'ip' => pSQL(Tools::getRemoteAddr()),
            // Solo guardamos el email de los intentos bloqueados (RGPD)
            'email' => $blocked ? pSQL(mb_substr((string) Tools::getValue('from', ''), 0, 255)) : null,
            'reason' => pSQL($blocked ? $reason : 'ok'),
            'blocked' => (int) $blocked,
            'date_add' => date('Y-m-d H:i:s'),
        ], true);

        // Limpieza ocasional: se conservan 30 días
        if (mt_rand(1, 50) === 1) {
            Db::getInstance()->execute(
                'DELETE FROM `' . _DB_PREFIX_ . 'csg_log` WHERE `date_add` < DATE_SUB(NOW(), INTERVAL 30 DAY)'
            );
        }
    }

    private function configLines($key)
    {
        $lines = preg_split('/\r\n|\r|\n|,/', (string) Configuration::get($key));

        return array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }

    private function t($text)
    {
        return $this->trans($text, [], 'Modules.Contactspamguard.Admin');
    }

    /* ------------------------------------------------------------------ */
    /* Back office                                                         */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitCsgConfig')) {
            Configuration::updateValue('CSG_MIN_SECONDS', max(0, (int) Tools::getValue('CSG_MIN_SECONDS')));
            Configuration::updateValue('CSG_MAX_LINKS', max(0, (int) Tools::getValue('CSG_MAX_LINKS')));
            Configuration::updateValue('CSG_RATE_LIMIT', max(0, (int) Tools::getValue('CSG_RATE_LIMIT')));
            Configuration::updateValue('CSG_BLOCK_SCRIPTS', (int) (bool) Tools::getValue('CSG_BLOCK_SCRIPTS'));
            Configuration::updateValue('CSG_BLOCKED_WORDS', (string) Tools::getValue('CSG_BLOCKED_WORDS'));
            Configuration::updateValue('CSG_BLOCKED_DOMAINS', (string) Tools::getValue('CSG_BLOCKED_DOMAINS'));
            $output .= $this->displayConfirmation($this->t('Configuración guardada.'));
        }

        if (Tools::isSubmit('submitCsgPurge')) {
            Db::getInstance()->execute('TRUNCATE TABLE `' . _DB_PREFIX_ . 'csg_log`');
            $output .= $this->displayConfirmation($this->t('Registro vaciado.'));
        }

        return $output . $this->renderForm() . $this->renderLog();
    }

    private function renderForm()
    {
        $switch = [
            ['id' => 'on', 'value' => 1, 'label' => $this->t('Sí')],
            ['id' => 'off', 'value' => 0, 'label' => $this->t('No')],
        ];

        $form = [
            'form' => [
                'legend' => ['title' => $this->t('Ajustes antispam'), 'icon' => 'icon-shield'],
                'input' => [
                    [
                        'type' => 'text',
                        'name' => 'CSG_MIN_SECONDS',
                        'label' => $this->t('Tiempo mínimo (segundos)'),
                        'desc' => $this->t('Mensajes enviados más rápido que esto se consideran bots. 0 = desactivado.'),
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'name' => 'CSG_MAX_LINKS',
                        'label' => $this->t('Enlaces externos permitidos'),
                        'desc' => $this->t('Número máximo de enlaces a otras webs en el mensaje. Los enlaces a tu propia tienda no cuentan. 0 = ninguno.'),
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'name' => 'CSG_RATE_LIMIT',
                        'label' => $this->t('Envíos máximos por IP y hora'),
                        'desc' => $this->t('0 = sin límite.'),
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'switch',
                        'name' => 'CSG_BLOCK_SCRIPTS',
                        'label' => $this->t('Bloquear alfabetos no latinos'),
                        'desc' => $this->t('Cirílico, chino, japonés, coreano, tailandés.'),
                        'is_bool' => true,
                        'values' => $switch,
                    ],
                    [
                        'type' => 'textarea',
                        'name' => 'CSG_BLOCKED_WORDS',
                        'label' => $this->t('Palabras bloqueadas'),
                        'desc' => $this->t('Una por línea. Se busca la palabra completa en el mensaje y el email.'),
                        'rows' => 8,
                    ],
                    [
                        'type' => 'textarea',
                        'name' => 'CSG_BLOCKED_DOMAINS',
                        'label' => $this->t('Dominios de email bloqueados'),
                        'desc' => $this->t('Uno por línea, p. ej. mail.ru o yandex.com'),
                        'rows' => 5,
                    ],
                ],
                'submit' => ['title' => $this->t('Guardar')],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->submit_action = 'submitCsgConfig';

        foreach (array_keys(self::DEFAULTS) as $key) {
            $helper->fields_value[$key] = Configuration::get($key);
        }

        return $helper->generateForm([$form]);
    }

    private function renderLog()
    {
        $db = Db::getInstance();
        $t = '`' . _DB_PREFIX_ . 'csg_log`';

        $blocked24 = (int) $db->getValue("SELECT COUNT(*) FROM $t WHERE blocked = 1 AND date_add > DATE_SUB(NOW(), INTERVAL 1 DAY)");
        $blocked7 = (int) $db->getValue("SELECT COUNT(*) FROM $t WHERE blocked = 1 AND date_add > DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $ok7 = (int) $db->getValue("SELECT COUNT(*) FROM $t WHERE blocked = 0 AND date_add > DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $rows = $db->executeS("SELECT ip, email, reason, date_add FROM $t WHERE blocked = 1 ORDER BY id_csg_log DESC LIMIT 50") ?: [];

        $labels = [
            'honeypot' => $this->t('Honeypot'),
            'token' => $this->t('Sin token JS (bot)'),
            'too_fast' => $this->t('Demasiado rápido'),
            'script' => $this->t('Alfabeto no latino'),
            'links' => $this->t('Enlaces'),
            'word' => $this->t('Palabra bloqueada'),
            'domain' => $this->t('Dominio bloqueado'),
            'rate_limit' => $this->t('Límite por IP'),
        ];

        $e = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };

        $html = '<div class="panel"><div class="panel-heading"><i class="icon-list"></i> ' . $e($this->t('Intentos bloqueados')) . '</div>';
        $html .= '<p><strong>' . $blocked24 . '</strong> ' . $e($this->t('bloqueados en 24 h')) . ' &middot; <strong>'
            . $blocked7 . '</strong> ' . $e($this->t('bloqueados en 7 días')) . ' &middot; <strong>'
            . $ok7 . '</strong> ' . $e($this->t('mensajes aceptados en 7 días')) . '</p>';

        if ($rows) {
            $html .= '<table class="table"><thead><tr><th>' . $e($this->t('Fecha')) . '</th><th>IP</th><th>Email</th><th>'
                . $e($this->t('Motivo')) . '</th></tr></thead><tbody>';
            foreach ($rows as $r) {
                $html .= '<tr><td>' . $e($r['date_add']) . '</td><td>' . $e($r['ip']) . '</td><td>' . $e($r['email'])
                    . '</td><td>' . $e(isset($labels[$r['reason']]) ? $labels[$r['reason']] : $r['reason']) . '</td></tr>';
            }
            $html .= '</tbody></table>';
        } else {
            $html .= '<p>' . $e($this->t('Todavía no hay intentos bloqueados.')) . '</p>';
        }

        $action = $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);
        $html .= '<form method="post" action="' . $e($action) . '" style="margin-top:15px">'
            . '<button type="submit" name="submitCsgPurge" class="btn btn-default" onclick="return confirm(\''
            . $e($this->t('¿Vaciar el registro?')) . '\')"><i class="icon-trash"></i> ' . $e($this->t('Vaciar registro')) . '</button></form>';
        $html .= '</div>';

        return $html;
    }
}
