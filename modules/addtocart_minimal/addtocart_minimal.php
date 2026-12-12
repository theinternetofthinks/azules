<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Addtocart_Minimal extends Module
{
    public function __construct()
    {
        $this->name = 'addtocart_minimal';
        $this->version = '1.4.0';
        $this->author = 'Marcos';
        $this->tab = 'front_office_features';

        parent::__construct();

        $this->displayName = 'Add to Cart Minimal';
        $this->description = 'Botón de añadir al carrito con selector de cantidad (+/-) y stock.';
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayProductActions');
    }

    public function uninstall()
    {
        return parent::uninstall();
    }

    public function hookDisplayProductActions($params)
    {
        // SOLO ejecutar si existe producto (Quickview y ficha)
        if (empty($params['product'])) {
            return '';
        }

        $this->context->smarty->assign([
            'product' => $params['product'],
        ]);

        return $this->fetch('module:addtocart_minimal/views/templates/hook/addtocart.tpl');
    }
}
