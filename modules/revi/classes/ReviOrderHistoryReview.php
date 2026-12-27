<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ReviOrderHistoryReview
{
    const ENABLED_KEY = 'REVI_ORDER_HISTORY_REVIEW_ENABLED';
    const BATCH_SIZE = 50;
    const TOKEN_PURPOSE = 'revi-order-history-review';

    public static function isEnabled($context)
    {
        $shopId = isset($context->shop) ? (int) $context->shop->id : 0;

        if ($shopId < 1 || !isset($context->customer) || !$context->customer->isLogged()
            || !empty($context->customer->is_guest) || ReviGeneralModel::isDemoMode()) {
            return false;
        }
        if (!Shop::isFeatureActive()) {
            return (int) Configuration::get(self::ENABLED_KEY, null, 0, 0) === 1;
        }

        return Configuration::hasKey(self::ENABLED_KEY, null, null, $shopId)
            && (int) Configuration::get(self::ENABLED_KEY, null, null, $shopId) === 1;
    }

    public static function parseOrderIds($rawIds, $limit)
    {
        if (!is_string($rawIds) || strlen($rawIds) > self::BATCH_SIZE * 11) {
            return array();
        }

        $ids = explode(',', $rawIds);
        if (count($ids) > $limit) {
            return array();
        }
        foreach ($ids as $id) {
            if (!preg_match('/\A[1-9][0-9]{0,9}\z/', $id) || (int) $id <= 0 || (string) (int) $id !== $id || (float) $id > 4294967295) {
                return array();
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public static function request($context, array $ids, $issueLink)
    {
        $shopId = (int) $context->shop->id;
        return ReviGeneralModel::runInAccountScopeForShop($shopId, function () use ($context, $ids, $issueLink, $shopId) {
            if (!self::isEnabled($context)) {
                return array('status' => 403);
            }

            $orders = self::ownedOrders($context, $ids, $shopId);
            if (!$orders) {
                return $issueLink ? array('status' => 409) : array('status' => 200, 'eligible_order_ids' => array());
            }

            $endpoint = $issueLink ? 'createOrderHistoryReviewLink' : 'orderHistoryReviewEligibility';
            $api = new ReviCurlModel($shopId);
            $response = ReviGeneralModel::runInteractive(function () use ($api, $endpoint, $orders) {
                return $api->reviCURL($endpoint, 'POST', array('data' => array('orders' => $orders)), true, false, false);
            });
            if (isset($response->code) && $response->code === 'ORDER_NOT_REVIEWABLE') {
                return array('status' => 409);
            }
            if (!isset($response->success) || $response->success !== true) {
                return array('status' => 503);
            }
            if ($issueLink) {
                $link = isset($response->newreview_link) ? $response->newreview_link : null;
                return self::isReviewLink($link)
                    ? array('status' => 200, 'review_link' => $link)
                    : array('status' => 503);
            }
            if (!isset($response->eligible_order_ids) || !is_array($response->eligible_order_ids)) {
                return array('status' => 503);
            }

            $ownedIds = array();
            foreach ($orders as $order) {
                $ownedIds[] = $order['id'];
            }
            $eligibleIds = array_filter($response->eligible_order_ids, 'is_scalar');
            return array('status' => 200, 'eligible_order_ids' => array_values(array_intersect($ownedIds, $eligibleIds)));
        });
    }

    private static function ownedOrders($context, array $ids, $shopId)
    {
        $email = strtolower(trim((string) $context->customer->email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array();
        }

        $rows = Db::getInstance()->executeS('SELECT `id_order`, `date_add`, `current_state` FROM `' . _DB_PREFIX_ . 'orders`'
            . ' WHERE `id_customer` = ' . (int) $context->customer->id . ' AND `id_shop` = ' . (int) $shopId
            . ' AND `id_order` IN (' . implode(',', array_map('intval', $ids)) . ')');
        $orders = array();
        $ordersModel = new ReviOrdersModel();
        $cancelledStates = array_map('intval', (array) $ordersModel->getOrderStatusCancelledArray($shopId));
        foreach ((array) $rows as $order) {
            if ((int) $order['current_state'] < 1 || in_array((int) $order['current_state'], $cancelledStates, true)) {
                continue;
            }
            $id = (int) $order['id_order'];
            $orders[] = array('id' => $id, 'fingerprint' => hash('sha256', $id . "\n" . $order['date_add'] . "\n" . $email));
        }

        return $orders;
    }

    public static function isReviewLink($link)
    {
        $hosts = defined('_PS_MODE_DEV_') && _PS_MODE_DEV_ ? '(?:revi\.io|devreviservices\.com)' : 'revi\.io';
        return is_string($link) && preg_match('~\Ahttps://' . $hosts . '/[A-Za-z-]+/rate/order/[A-Za-z0-9._-]+\z~', $link);
    }
}
