<?php
class Ps_LogoCustomizerAjaxModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        $action = Tools::getValue('action');

        if ($action === 'getProductInfo') {
            $this->getProductInfo();
        } elseif ($action === 'applyCustomizations') {
            $this->processApplyCustomizations();
        }

        exit;
    }

    protected function getProductInfo()
    {
        $idProduct = (int)Tools::getValue('id_product');
        if ($idProduct <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false]);
            return;
        }

        // Obtenemos categorías del producto
        $cats = Product::getProductCategories($idProduct);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'id_product' => $idProduct,
            'categories' => array_values($cats)
        ]);
    }

    protected function processApplyCustomizations()
    {
        $idProduct = (int)Tools::getValue('id_product');
        $tech = Tools::getValue('tech_key'); // clave técnica seleccionada
        if ($idProduct <= 0 || empty($tech)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'missing_data']);
            return;
        }

        $services = json_decode(Configuration::get('PS_LOGOCUSTOMIZER_SERVICES'), true);
        if (!is_array($services)) {
            $services = [];
        }

        $cart = $this->context->cart;
        if (!$cart->id) {
            $cart->add();
            $this->context->cookie->id_cart = (int)$cart->id;
        }
        $idCart = (int)$cart->id;

        // Aseguramos que el producto principal esté en el carrito (si no, lo añadimos)
        $cart->updateQty(1, $idProduct);

        // Añadimos el producto servicio correspondiente a la técnica (si está configurado)
        if (isset($services[$tech]) && (int)$services[$tech] > 0) {
            $cart->updateQty(1, (int)$services[$tech]);
        }

        // Procesar subida de archivo (campo único)
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file'];
            $uploadDir = _PS_UPLOAD_DIR_.'logocustomizer/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $origName = $file['name'];
            $ext = pathinfo($origName, PATHINFO_EXTENSION);
            $newName = uniqid('logo_').'.'.$ext;
            $dest = $uploadDir.$newName;

            if (@move_uploaded_file($file['tmp_name'], $dest)) {
                Db::getInstance()->insert(
                    'ps_logocustomizer_files',
                    [
                        'id_cart'   => (int)$idCart,
                        'id_order'  => null,
                        'id_product'=> (int)$idProduct,
                        'tech_key'  => pSQL($tech),
                        'filename'  => pSQL($newName),
                        'date_add'  => pSQL(date('Y-m-d H:i:s')),
                    ]
                );
            }
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    }
}
