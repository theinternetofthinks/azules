<?php
/**
 * Muestra el ID numérico del pedido en lugar de la referencia alfabética
 * en todos los emails que usan la variable {order_name}.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class OrderIdInMails extends Module
{
    public function __construct()
    {
        $this->name = 'orderidinmails';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Marcos Efrem Sánchez';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('ID numérico del pedido en emails');
        $this->description = $this->l('Sustituye la referencia alfabética del pedido por su ID numérico en los emails.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('actionEmailSendBefore');
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    /**
     * Se ejecuta antes de enviar cualquier email.
     * templateVars llega por referencia, así que se puede modificar.
     *
     * @return bool true para que el email se envíe (false lo cancelaría)
     */
    public function hookActionEmailSendBefore($params)
    {
        if (!isset($params['templateVars']) || !is_array($params['templateVars'])) {
            return true;
        }

        $vars = &$params['templateVars'];

        if (!isset($vars['{order_name}']) || $vars['{order_name}'] === '') {
            return true;
        }

        $idOrder = 0;

        if (!empty($vars['{id_order}'])) {
            $idOrder = (int) $vars['{id_order}'];
        } else {
            // Respaldo para emails que no incluyen {id_order}:
            // quitamos el sufijo "#2" de pedidos divididos y buscamos por referencia.
            $reference = preg_replace('/#\d+$/', '', (string) $vars['{order_name}']);
            $orders = Order::getByReference($reference);
            if ($orders && $orders->count()) {
                $idOrder = (int) $orders->getFirst()->id;
            }
        }

        if ($idOrder > 0) {
            $vars['{order_name}'] = (string) $idOrder;
        }

        return true;
    }
}
