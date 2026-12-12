<?php
class Ps_LogoCustomizerDownloadModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        $idFile = (int)Tools::getValue('id_file');
        $token  = Tools::getValue('token');

        if ($idFile <= 0 || empty($token)) {
            header('HTTP/1.1 400 Bad Request');
            exit('Bad request');
        }

        $row = Db::getInstance()->getRow('
            SELECT *
            FROM `'._DB_PREFIX_.'ps_logocustomizer_files`
            WHERE `id_ps_logocustomizer_file` = '.(int)$idFile.'
        ');

        if (!$row) {
            header('HTTP/1.1 404 Not Found');
            exit('File not found');
        }

        $expected = sha1(_COOKIE_KEY_ . $row['id_ps_logocustomizer_file'] . $row['filename']);
        if (!hash_equals($expected, $token)) {
            header('HTTP/1.1 403 Forbidden');
            exit('Invalid token');
        }

        $filePath = _PS_UPLOAD_DIR_.'logocustomizer/'.$row['filename'];
        if (!is_file($filePath)) {
            header('HTTP/1.1 404 Not Found');
            exit('File missing');
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($row['filename']).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));

        $fp = fopen($filePath, 'rb');
        if ($fp) {
            while (!feof($fp)) {
                echo fread($fp, 8192);
                flush();
            }
            fclose($fp);
        }
        exit;
    }
}
