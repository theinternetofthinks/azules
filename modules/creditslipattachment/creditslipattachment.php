<?php
/**
 * Credit Slip Attachment
 *
 * Adjunta el PDF de la factura por abono (order slip) al email "credit_slip"
 * que PrestaShop envía al cliente cuando se genera un abono desde un reembolso.
 *
 * Compatible con PrestaShop 8.x y 9.x
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class CreditSlipAttachment extends Module
{
    /** @var array<int,int> id_order => id_order_slip creado en esta petición */
    private static $createdSlips = [];

    public function __construct()
    {
        $this->name = 'creditslipattachment';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Marcos Sánchez';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Adjuntar factura por abono al email');
        $this->description = $this->l('Adjunta el PDF de la factura por abono al email que recibe el cliente al hacer un reembolso.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('actionOrderSlipAdd')
            && $this->registerHook('actionEmailSendBefore');
    }

    /**
     * Se ejecuta justo después de crear el abono: guardamos su id para
     * adjuntar exactamente ese PDF y no otro.
     */
    public function hookActionOrderSlipAdd($params)
    {
        if (empty($params['order']) || !Validate::isLoadedObject($params['order'])) {
            return;
        }

        $idOrder = (int) $params['order']->id;
        $idSlip = $this->getLastSlipId($idOrder);
        if ($idSlip) {
            self::$createdSlips[$idOrder] = $idSlip;
        }
    }

    /**
     * IMPORTANTE: no devolver nunca false, porque PrestaShop cancelaría el envío.
     */
    public function hookActionEmailSendBefore($params)
    {
        try {
            if (!isset($params['template']) || $params['template'] !== 'credit_slip') {
                return true;
            }

            $vars = isset($params['templateVars']) ? $params['templateVars'] : [];
            $idOrder = isset($vars['{id_order}']) ? (int) $vars['{id_order}'] : 0;
            if (!$idOrder) {
                return true;
            }

            $idSlip = isset(self::$createdSlips[$idOrder])
                ? self::$createdSlips[$idOrder]
                : $this->getLastSlipId($idOrder);
            if (!$idSlip) {
                return true;
            }

            $orderSlip = new OrderSlip($idSlip);
            if (!Validate::isLoadedObject($orderSlip)) {
                return true;
            }

            $pdf = new PDF($orderSlip, PDF::TEMPLATE_ORDER_SLIP, Context::getContext()->smarty);
            $content = $pdf->render(false);
            if (empty($content)) {
                return true;
            }

            $idLang = isset($params['idLang']) ? (int) $params['idLang'] : (int) Context::getContext()->language->id;
            $prefix = Configuration::get('PS_CREDIT_SLIP_PREFIX', $idLang);
            $fileName = ($prefix ?: 'abono') . sprintf('%06d', $orderSlip->id) . '.pdf';

            $attachment = [
                'content' => $content,
                'name' => $fileName,
                'mime' => 'application/pdf',
            ];

            $current = isset($params['fileAttachment']) ? $params['fileAttachment'] : null;
            if (empty($current)) {
                $params['fileAttachment'] = [$attachment];
            } elseif (isset($current['content'])) {
                // Adjunto único -> convertir a lista
                $params['fileAttachment'] = [$current, $attachment];
            } else {
                $current[] = $attachment;
                $params['fileAttachment'] = $current;
            }
        } catch (\Throwable $e) {
            PrestaShopLogger::addLog(
                '[creditslipattachment] ' . $e->getMessage(),
                3,
                null,
                'Order',
                isset($idOrder) ? (int) $idOrder : 0,
                true
            );
        }

        return true;
    }

    private function getLastSlipId($idOrder)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT id_order_slip FROM `' . _DB_PREFIX_ . 'order_slip`
             WHERE id_order = ' . (int) $idOrder . '
             ORDER BY id_order_slip DESC'
        );
    }
}
