<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class ReviOrderhistoryreviewModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        require_once dirname(__FILE__) . '/../../classes/ReviOrderHistoryReview.php';

        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            $this->sendResult(array('status' => 405));
        }
        if (!ReviOrderHistoryReview::isEnabled($this->context)) {
            $this->sendResult(array('status' => 403));
        }
        $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
        $expectedToken = Tools::getToken(ReviOrderHistoryReview::TOKEN_PURPOSE);
        $validToken = function_exists('hash_equals') ? hash_equals($expectedToken, $token) : $expectedToken === $token;
        if (!$validToken) {
            $this->sendResult(array('status' => 403));
        }

        $action = Tools::getValue('review_action');
        if (!in_array($action, array('eligibility', 'open'), true)) {
            $this->sendResult(array('status' => 400));
        }
        $issueLink = $action === 'open';
        $ids = ReviOrderHistoryReview::parseOrderIds(Tools::getValue('order_ids'), $issueLink ? 1 : ReviOrderHistoryReview::BATCH_SIZE);
        if (!$ids) {
            $this->sendResult(array('status' => 400));
        }

        try {
            $result = ReviOrderHistoryReview::request($this->context, $ids, $issueLink);
        } catch (Exception $e) {
            $result = array('status' => 503);
        } catch (Throwable $t) {
            $result = array('status' => 503);
        }
        $this->sendResult($result);
    }

    private function sendResult(array $result)
    {
        http_response_code($result['status']);
        unset($result['status']);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        exit(json_encode((object) $result));
    }
}
