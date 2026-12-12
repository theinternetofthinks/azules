<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Ps_HomeNewsletter extends Module
{
    public function __construct()
    {
        $this->name = 'ps_homenewsletter';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Marcos';
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Bloque Newsletter Home');
        $this->description = $this->l('Bloque de suscripción funcional en la página de inicio.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHome')
            && $this->registerHook('header');
    }

    public function hookHeader()
    {
        $this->context->controller->registerStylesheet(
            'ps_homenewsletter-css',
            'modules/'.$this->name.'/views/css/homenewsletter.css',
            [
                'media' => 'all',
                'priority' => 150,
            ]
        );
    }

    public function hookDisplayHome($params)
    {
        $message = '';

        if (Tools::isSubmit('submitNewsletterHome')) {

            $email = Tools::getValue('email');

            /** Validación básica */
            if (!Validate::isEmail($email)) {
                $message = $this->l('Introduce un email válido.');
            } else {

                /** Usamos el módulo oficial */
                $module = Module::getInstanceByName('ps_emailsubscription');

                if ($module) {
                    // IMPORTANTE: newsletterRegistration($hookName = null)
                    // de PrestaShop NO acepta el email como argumento --
                    // ese parámetro es el nombre de un hook, usado solo
                    // para comprobar que $_POST['blockHookName'] coincide
                    // (si no coincide, o si no existe ese campo, el método
                    // devuelve false de inmediato sin mirar el email
                    // siquiera). El método real lee el email directamente
                    // de $_POST['email'], y también necesita
                    // $_POST['action'] con la constante de suscripción --
                    // por eso antes no se guardaba nada: se estaba
                    // devolviendo false en el primer if, antes de llegar a
                    // ningún guardado real.
                    $_POST['email'] = $email;
                    $_POST['action'] = $module::NEWSLETTER_SUBSCRIPTION;

                    $result = $module->newsletterRegistration();

                    if ($result === true) {
                        $message = $this->l('¡Gracias por suscribirte!');
                    } elseif (is_string($result) && $result !== '') {
                        // Puede ser un mensaje de ERROR o de ÉXITO (p.ej.
                        // si tienes activada la doble validación por email
                        // -- Configuration NW_VERIFICATION_EMAIL -- el
                        // propio método devuelve el texto de "te hemos
                        // enviado un email de confirmación" en vez de
                        // "true"). En ambos casos es el texto correcto
                        // para mostrar tal cual.
                        $message = $result;
                    } else {
                        $message = $this->l('No se ha podido completar la suscripción. Inténtalo de nuevo.');
                    }
                } else {
                    $message = $this->l('Error: el módulo de newsletter no está instalado.');
                }
            }
        }

        $this->context->smarty->assign([
            'newsletter_message' => $message,
        ]);

        return $this->fetch('module:ps_homenewsletter/views/templates/hook/homenewsletter.tpl');
    }
}
