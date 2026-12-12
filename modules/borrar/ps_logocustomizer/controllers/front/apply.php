<?php
class Ps_LogoCustomizerApplyModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        if (Tools::isSubmit('ps_lc_submit')) {
            $idProduct = (int)Tools::getValue('id_product');
            $tech = Tools::getValue('tech_key');

            if ($idProduct <= 0 || empty($tech)) {
                Tools::redirect($_SERVER['HTTP_REFERER']);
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

            $cart->updateQty(1, $idProduct);

            if (isset($services[$tech]) && (int)$services[$tech] > 0) {
                $cart->updateQty(1, (int)$services[$tech]);
            }

            // VALIDACIÓN DE ARCHIVO
            $maxSize = 10 * 1024 * 1024; // 10 MB
            $allowedExt = ['jpg','jpeg','png','pdf'];
            $error = '';

            if (isset($_FILES['ps_lc_file']) && $_FILES['ps_lc_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['ps_lc_file'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = 'upload_error';
                } elseif ($file['size'] > $maxSize) {
                    $error = 'file_too_large';
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt)) {
                        $error = 'invalid_type';
                    } else {
                        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
                        if ($finfo) @finfo_close($finfo);
                        $allowedMimes = ['image/jpeg','image/png','application/pdf'];
                        if (!in_array($mime, $allowedMimes)) {
                            // opcional: forzar rechazo si lo deseas
                        }
                    }
                }
            } else {
                $error = 'no_file';
            }

            if ($error) {
                $ref = Tools::getValue('redirect_back', $_SERVER['HTTP_REFERER']);
                Tools::redirect($ref . (strpos($ref, '?') === false ? '?' : '&') . 'ps_lc_error=' . $error);
            }

            if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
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

            $ref = Tools::getValue('redirect_back', $_SERVER['HTTP_REFERER']);
            Tools::redirect($ref . (strpos($ref, '?') === false ? '?' : '&') . 'ps_lc_ok=1');
        }
    }
}
