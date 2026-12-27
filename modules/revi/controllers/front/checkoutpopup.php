<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviCheckoutpopupModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        require_once dirname(__FILE__) . '/../../classes/ReviCheckoutPopup.php';
        require_once dirname(__FILE__) . '/../../classes/ReviOrderHistoryReview.php';
        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            $this->sendResult(405);
        }

        $ids = ReviOrderHistoryReview::parseOrderIds(isset($_POST['order_id']) ? $_POST['order_id'] : null, 1);
        $order = $ids ? new Order($ids[0]) : null;
        $token = isset($_POST['token']) ? $_POST['token'] : null;
        if (!$order || !Validate::isLoadedObject($order)
            || !ReviCheckoutPopup::verify($order, $token, $this->context->shop->id)) {
            $this->sendResult(403);
        }

        try {
            $result = $this->module->requestCheckoutPopupLink($order);
        } catch (Exception $error) {
            $result = null;
        } catch (Throwable $error) {
            $result = null;
        }
        if (!ReviOrderHistoryReview::isReviewLink($result)) {
            $this->sendResult(204);
        }
        $this->sendResult(200, array('review_link' => $result));
    }

    private function sendResult($status, array $response = array())
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        exit($status === 204 ? '' : json_encode((object) $response));
    }
}
