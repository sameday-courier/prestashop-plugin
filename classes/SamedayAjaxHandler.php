<?php
/**
 * Shared AJAX / endpoint logic for legacy ajax.php, ModuleFrontController and ModuleAdminController.
 */

class SamedayAjaxHandler
{
    const ADMIN_AJAX_CONTROLLER = 'AdminSamedayCourierAjax';

    const LOCKER_TEXT_MAX_LENGTH = 255;

    /** @var string[] */
    public static $bulkActions = [
        'bulk_generate_awb',
        'bulk_remove_awb',
        'bulk_currency_alerts',
        'clear_bulk_errors',
        'download_awb_pdf',
        'awb_history',
    ];

    /**
     * @return string
     */
    public static function getRequestedAction()
    {
        return (string) Tools::getValue('action', '');
    }

    /**
     * @param string $action
     *
     * @return bool
     */
    public static function isBulkAction($action)
    {
        return in_array($action, self::$bulkActions, true);
    }

    /**
     * Dispatch based on request parameters. Never returns on success paths that die().
     *
     * @return void
     */
    public static function dispatch()
    {
        $action = self::getRequestedAction();

        if (self::isBulkAction($action)) {
            self::handleBulkAction($action);

            return;
        }

        if ($action === 'change_county') {
            self::handleChangeCounty();

            return;
        }

        if ($action === 'store_locker') {
            self::handleStoreLocker();

            return;
        }

        die('Bad request');
    }

    /**
     * @param string $action
     *
     * @return void
     */
    public static function handleBulkAction($action)
    {
        header('Content-Type: application/json');

        if (!self::authorizeAdminAjaxRequest()) {
            die(json_encode(['success' => false, 'error' => 'Unauthorized']));
        }

        if (!Module::isInstalled(SamedayConstants::MODULE_NAME)) {
            die(json_encode(['success' => false, 'error' => 'Module not installed']));
        }

        /** @var SamedayCourier|false $module */
        $module = Module::getInstanceByName(SamedayConstants::MODULE_NAME);
        if (!$module || !$module->active) {
            die(json_encode(['success' => false, 'error' => 'Module not active']));
        }

        if (!$module->isBulkAwbSupported()) {
            die(json_encode(['success' => false, 'error' => 'Not supported']));
        }

        if ($action === 'download_awb_pdf') {
            $orderId = (int) Tools::getValue('order_id');
            if ($orderId <= 0) {
                die(json_encode(['success' => false, 'error' => 'Missing order_id']));
            }

            $module->downloadAwbPdfForOrder($orderId);
        }

        if ($action === 'awb_history') {
            $awbId = (int) Tools::getValue('awb_id');
            if ($awbId <= 0) {
                die(json_encode(['success' => false, 'error' => 'Missing awb_id']));
            }

            try {
                die(json_encode($module->getAwbHistoryData($awbId)));
            } catch (Exception $e) {
                die(json_encode([
                    'success' => false,
                    'error' => $e->getMessage(),
                ]));
            }
        }

        if ($action === 'clear_bulk_errors') {
            $orderIds = SamedayOrderBulkAwb::clearWithoutGeneratedAwb();
            die(json_encode([
                'success' => true,
                'deleted' => count($orderIds),
                'order_ids' => $orderIds,
            ]));
        }

        if ($action === 'bulk_currency_alerts') {
            $rawOrderIds = Tools::getValue('order_ids', '');
            if (is_array($rawOrderIds)) {
                $orderIds = $rawOrderIds;
            } else {
                $orderIds = preg_split('/\s*,\s*/', (string) $rawOrderIds, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            }

            die(json_encode([
                'success' => true,
                'alerts' => $module->getBulkCurrencyAlerts($orderIds),
            ]));
        }

        $orderId = (int) Tools::getValue('order_id');
        if ($orderId <= 0) {
            die(json_encode(['success' => false, 'error' => 'Missing order_id']));
        }

        if ($action === 'bulk_generate_awb') {
            SamedayOrderBulkAwb::bulkEntry($orderId);
            $result = $module->addAwbBulk($orderId);

            if (empty($result['skipped'])) {
                if (!empty($result['success'])) {
                    SamedayOrderBulkAwb::updateFeedback($orderId, SamedayOrderBulkAwb::STATUS_SUCCESS, [
                        'awb_number' => $result['awb_number'] ?? '',
                    ]);
                } else {
                    SamedayOrderBulkAwb::updateFeedback($orderId, SamedayOrderBulkAwb::STATUS_ERROR, [
                        'error' => $result['error'] ?? 'Unknown error',
                    ]);
                }
            }

            die(json_encode($module->enrichBulkAwbResult($result, $orderId)));
        }

        if ($action === 'bulk_remove_awb') {
            $result = $module->cancelAwbBulk($orderId);

            if (!empty($result['success'])) {
                SamedayOrderBulkAwb::deleteByOrderId($orderId);
            } else {
                SamedayOrderBulkAwb::updateFeedback($orderId, SamedayOrderBulkAwb::STATUS_ERROR, [
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
            }

            die(json_encode($module->enrichBulkAwbResult($result, $orderId)));
        }

        die(json_encode(['success' => false, 'error' => 'Unknown action']));
    }

    /**
     * @return void
     */
    public static function handleChangeCounty()
    {
        if (!self::authorizeAdminAjaxRequest()) {
            die('Bad request!');
        }

        header('Content-Type: application/json');
        die(json_encode([
            'cities' => (new SamedayApiHelper())->getSamedayCities(Tools::getValue('county_id')),
        ]));
    }

    /**
     * @return void
     */
    public static function handleStoreLocker()
    {
        header('Content-Type: application/json');

        if (!self::isValidFrontAjaxToken(Tools::getValue('token'))) {
            die('Bad request!');
        }

        $locker = self::parseLockerPayload(Tools::getValue('locker'));
        $lockerId = $locker ? (int) ($locker->locker_id ?? 0) : 0;
        if ($lockerId <= 0) {
            die(json_encode(['message' => 'Something went wrong and locker could not be saved!']));
        }

        $idCart = (int) Tools::getValue('idCart');
        if ($idCart <= 0 || !self::isCurrentSessionCart($idCart)) {
            die(json_encode(['message' => 'Something went wrong and locker could not be saved!']));
        }

        $lockerPayload = json_encode(
            [
                'locker_id' => $lockerId,
                'locker_name' => self::sanitizeLockerText($locker->locker_name ?? ''),
                'locker_address' => self::sanitizeLockerText($locker->locker_address ?? ''),
                'ooh_type' => (int) ($locker->ooh_type ?? 0),
            ],
            JSON_UNESCAPED_UNICODE
        );

        $samedayCart = new SamedayCart($idCart);
        if (!(int) $samedayCart->id) {
            die(json_encode(['message' => 'Something went wrong and locker could not be saved!']));
        }

        $samedayCart->sameday_locker = $lockerPayload;

        try {
            if (!$samedayCart->save()) {
                die(json_encode(['message' => 'Something went wrong and locker could not be saved!']));
            }
        } catch (Exception $exception) {
            die(json_encode(['message' => 'Something went wrong and locker could not be saved!']));
        }

        die(json_encode(['message' => 'Locker updated!', 'success' => true]));
    }

    /**
     * Accept JSON string or already-decoded array from jQuery form encoding.
     *
     * @param mixed $raw
     *
     * @return object|null
     */
    private static function parseLockerPayload($raw)
    {
        if (is_array($raw)) {
            return (object) $raw;
        }

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw);
        if (json_last_error() === JSON_ERROR_NONE && is_object($decoded)) {
            return $decoded;
        }

        return null;
    }

    /**
     * @param mixed $value
     * @param int $maxLength
     *
     * @return string
     */
    private static function sanitizeLockerText($value, $maxLength = self::LOCKER_TEXT_MAX_LENGTH)
    {
        $value = trim(strip_tags((string) $value));
        $maxLength = (int) $maxLength;
        if ($maxLength > 0 && Tools::strlen($value) > $maxLength) {
            $value = Tools::substr($value, 0, $maxLength);
        }

        return $value;
    }

    /**
     * store_locker may only update the cart belonging to the current FO session.
     *
     * @param int $idCart
     *
     * @return bool
     */
    private static function isCurrentSessionCart($idCart)
    {
        $idCart = (int) $idCart;
        if ($idCart <= 0) {
            return false;
        }

        $context = Context::getContext();
        if (!empty($context->cart) && (int) $context->cart->id === $idCart) {
            return true;
        }

        if (!empty($context->cookie) && (int) $context->cookie->id_cart === $idCart) {
            return true;
        }

        return false;
    }

    /**
     * Employee session + per-session admin CSRF for privileged Ajax.
     *
     * @return bool
     */
    public static function authorizeAdminAjaxRequest()
    {
        $employee = self::resolveBackOfficeEmployee();
        if (!$employee || !(int) $employee->id) {
            return false;
        }

        return self::isValidAdminAjaxToken(Tools::getValue('token'));
    }

    /**
     * @param string $token
     *
     * @return bool
     */
    public static function isValidAdminAjaxToken($token)
    {
        $token = (string) $token;
        if ($token === '') {
            return false;
        }

        $allowed = [
            Tools::getAdminTokenLite(self::ADMIN_AJAX_CONTROLLER),
            Tools::getAdminTokenLite('AdminOrders'),
        ];

        foreach ($allowed as $expected) {
            if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * FO locker tokens: module token on PS9, legacy AdminToken on older PS.
     * Must never authorize AWB/bulk admin actions.
     *
     * @param string $token
     *
     * @return bool
     */
    private static function isValidFrontAjaxToken($token)
    {
        if (SamedayTools::isPrestaShop9()) {
            return SamedayTools::isValidModuleAjaxToken($token);
        }

        return (string) $token === (string) Tools::getAdminToken('Samedaycourier');
    }

    /**
     * Resolve BO employee from the current admin session only.
     *
     * @return Employee|null
     */
    private static function resolveBackOfficeEmployee()
    {
        $context = Context::getContext();
        if (!empty($context->employee) && (int) $context->employee->id > 0) {
            if (method_exists($context->employee, 'isLoggedBack') && $context->employee->isLoggedBack()) {
                return $context->employee;
            }
            if (!method_exists($context->employee, 'isLoggedBack')) {
                return $context->employee;
            }
        }

        return null;
    }
}
