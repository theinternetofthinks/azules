<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Controlador oculto del back office: recibe por AJAX las altas, cambios y bajas
 * de vídeos desde el panel de la ficha de producto.
 */
class AdminCustomProductGridVideosController extends ModuleAdminController
{
    /** Tamaño máximo al importar desde una URL (MB) */
    const MAX_IMPORT_MB = 300;

    protected static $video_ext = ['mp4', 'm4v', 'webm'];
    protected static $video_mime = ['video/mp4', 'video/x-m4v', 'video/webm', 'video/quicktime', 'application/mp4', 'application/octet-stream'];
    protected static $poster_ext = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    /**
     * Cualquier error (PHP o PrestaShop) se devuelve como mensaje al panel en vez de un HTTP 500 sin explicación.
     */
    public function init()
    {
        try {
            parent::init();
        } catch (\Throwable $e) {
            $this->failWithException($e);
        }
    }

    public function postProcess()
    {
        try {
            return parent::postProcess();
        } catch (\Throwable $e) {
            $this->failWithException($e);
        }
    }

    protected function failWithException($e)
    {
        $this->fail('Error del servidor: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }

    public function initContent()
    {
        // Este controlador solo responde a peticiones AJAX
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminProducts'));
    }

    /* ======================= Acciones ======================= */

    public function ajaxProcessList()
    {
        $this->respond(true);
    }

    public function ajaxProcessUpload()
    {
        $this->requireEditAccess();
        $id_product = $this->getProductId();

        if (empty($_FILES['video']) || !isset($_FILES['video']['error'])) {
            $this->fail('No se ha recibido ningún archivo. Si el vídeo es grande, puede que supere el límite del servidor (post_max_size = ' . ini_get('post_max_size') . ').');
        }

        $upload = $_FILES['video'];
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $this->fail($this->uploadErrorMessage($upload['error']));
        }

        $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::$video_ext, true)) {
            $this->fail('Formato no admitido. Usa MP4 (H.264) o WebM. Los .mov hay que convertirlos a MP4.');
        }
        if (!$this->isVideoMime($upload['tmp_name'])) {
            $this->fail('El archivo no parece un vídeo válido.');
        }

        $file = $this->newFileName($id_product, $ext);
        if (!move_uploaded_file($upload['tmp_name'], $this->module->getVideoDir() . $file)) {
            $this->fail('No se pudo guardar el vídeo en ' . $this->module->getVideoDir() . '. Revisa los permisos de la carpeta.');
        }
        @chmod($this->module->getVideoDir() . $file, 0644);

        $this->saveNew($id_product, $file);
    }

    public function ajaxProcessImport()
    {
        $this->requireEditAccess();
        $id_product = $this->getProductId();

        $url = trim((string) Tools::getValue('url'));
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $this->fail('La URL no es válida.');
        }

        $tmp = $this->module->getVideoDir() . 'tmp-' . bin2hex(random_bytes(6)) . '.part';
        $error = $this->download($url, $tmp);
        if ($error) {
            @unlink($tmp);
            $this->fail($error);
        }

        $mime = $this->detectMime($tmp);
        $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        if (!in_array($ext, self::$video_ext, true)) {
            $ext = $mime === 'video/webm' ? 'webm' : 'mp4';
        }
        if (!$this->isVideoMime($tmp)) {
            @unlink($tmp);
            $this->fail('El archivo descargado no parece un vídeo válido (' . ($mime ?: 'tipo desconocido') . ').');
        }

        $file = $this->newFileName($id_product, $ext);
        if (!@rename($tmp, $this->module->getVideoDir() . $file)) {
            @unlink($tmp);
            $this->fail('No se pudo guardar el vídeo descargado.');
        }
        @chmod($this->module->getVideoDir() . $file, 0644);

        $this->saveNew($id_product, $file);
    }

    public function ajaxProcessUpdate()
    {
        $this->requireEditAccess();
        $video = $this->getVideoOrFail();

        $this->module->updateVideo(
            (int) $video['id_cpg_video'],
            (int) Tools::getValue('position', 1),
            $this->getAttributesParam(),
            (string) Tools::getValue('fit'),
            (bool) Tools::getValue('active')
        );

        $this->respond(true, 'Cambios guardados.');
    }

    public function ajaxProcessDelete()
    {
        $this->requireEditAccess();
        $video = $this->getVideoOrFail();
        $this->module->deleteVideo((int) $video['id_cpg_video']);

        $this->respond(true, 'Vídeo eliminado.');
    }

    /* ======================= Utilidades ======================= */

    protected function saveNew($id_product, $file)
    {
        $poster = $this->savePoster($id_product);

        $id = $this->module->addVideo(
            $id_product,
            $file,
            $poster,
            (int) Tools::getValue('position', 2),
            $this->getAttributesParam(),
            (string) Tools::getValue('fit')
        );

        if (!$id) {
            @unlink($this->module->getVideoDir() . $file);
            if ($poster) {
                @unlink($this->module->getVideoDir() . $poster);
            }
            $this->fail('No se pudo guardar el vídeo en la base de datos. ¿Se ha actualizado el módulo a la versión 1.3.0?');
        }

        $this->respond(true, 'Vídeo añadido.');
    }

    /**
     * Imagen de portada opcional (se ve mientras carga el vídeo).
     */
    protected function savePoster($id_product)
    {
        if (empty($_FILES['poster']) || $_FILES['poster']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($_FILES['poster']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::$poster_ext, true) || !@getimagesize($_FILES['poster']['tmp_name'])) {
            return null;
        }

        $file = $this->newFileName($id_product, $ext === 'jpeg' ? 'jpg' : $ext, 'poster');
        if (!move_uploaded_file($_FILES['poster']['tmp_name'], $this->module->getVideoDir() . $file)) {
            return null;
        }
        @chmod($this->module->getVideoDir() . $file, 0644);

        return $file;
    }

    protected function download($url, $dest)
    {
        @set_time_limit(0);
        $max = self::MAX_IMPORT_MB * 1024 * 1024;

        if (function_exists('curl_init')) {
            $fp = @fopen($dest, 'wb');
            if (!$fp) {
                return 'No se puede escribir en ' . $this->module->getVideoDir() . '. Revisa los permisos de la carpeta.';
            }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_FILE => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_TIMEOUT => 600,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (PrestaShop customproductgrid)',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_NOPROGRESS => false,
                CURLOPT_PROGRESSFUNCTION => function ($res, $dl_total, $dl_now) use ($max) {
                    return ($dl_total > $max || $dl_now > $max) ? 1 : 0; // 1 = cancelar
                },
            ]);
            $ok = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            fclose($fp);

            if (!$ok) {
                return filesize($dest) >= $max
                    ? 'El vídeo supera el máximo de ' . self::MAX_IMPORT_MB . ' MB.'
                    : 'No se pudo descargar el vídeo: ' . $err;
            }
            if ($code >= 400) {
                return 'El servidor de origen respondió con error ' . $code . '.';
            }

            return null;
        }

        // Sin cURL
        if (!Tools::copy($url, $dest)) {
            return 'No se pudo descargar el vídeo (el servidor no tiene cURL y la descarga directa ha fallado).';
        }
        if (filesize($dest) > $max) {
            return 'El vídeo supera el máximo de ' . self::MAX_IMPORT_MB . ' MB.';
        }

        return null;
    }

    protected function detectMime($path)
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $path);
            finfo_close($finfo);

            return (string) $mime;
        }
        if (function_exists('mime_content_type')) {
            return (string) mime_content_type($path);
        }

        return '';
    }

    protected function isVideoMime($path)
    {
        if (!is_file($path) || filesize($path) < 1024) {
            return false;
        }
        $mime = $this->detectMime($path);

        // Sin forma de comprobarlo: nos quedamos con la extensión
        return $mime === '' || in_array($mime, self::$video_mime, true);
    }

    protected function newFileName($id_product, $ext, $prefix = 'video')
    {
        return $prefix . '-' . (int) $id_product . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    }

    protected function getAttributesParam()
    {
        $attrs = Tools::getValue('attributes');
        if (!is_array($attrs)) {
            $attrs = CustomProductGrid::parseAttributes($attrs);
        }

        return array_values(array_unique(array_filter(array_map('intval', $attrs))));
    }

    protected function getProductId()
    {
        $id_product = (int) Tools::getValue('id_product');
        $product = new Product($id_product);
        if (!$id_product || !Validate::isLoadedObject($product)) {
            $this->fail('Producto no encontrado. Guarda el producto antes de añadir vídeos.');
        }

        return $id_product;
    }

    protected function getVideoOrFail()
    {
        $video = $this->module->getVideoRow((int) Tools::getValue('id_video'));
        if (!$video || (int) $video['id_product'] !== (int) Tools::getValue('id_product')) {
            $this->fail('Vídeo no encontrado.');
        }

        return $video;
    }

    protected function requireEditAccess()
    {
        if (!$this->access('edit')) {
            $this->fail('No tienes permiso para modificar productos.');
        }
    }

    protected function uploadErrorMessage($code)
    {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'El vídeo supera el límite de subida del servidor (upload_max_filesize = ' . ini_get('upload_max_filesize') . '). Súbelo por FTP/Plesk y usa "Importar desde URL", o aumenta el límite en Plesk.';
            case UPLOAD_ERR_PARTIAL:
                return 'La subida se interrumpió. Vuelve a intentarlo.';
            case UPLOAD_ERR_NO_FILE:
                return 'No has seleccionado ningún vídeo.';
            default:
                return 'Error al subir el archivo (código ' . (int) $code . ').';
        }
    }

    protected function fail($message)
    {
        $this->respond(false, $message);
    }

    protected function respond($success, $message = '')
    {
        $id_product = (int) Tools::getValue('id_product');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => (bool) $success,
            'message' => $message,
            'videos' => $id_product ? $this->module->getVideosForAdmin($id_product) : [],
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }
}
