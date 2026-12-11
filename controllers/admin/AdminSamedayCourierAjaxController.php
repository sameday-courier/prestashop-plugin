<?php
/**
 * Back-office Ajax endpoint for AWB/bulk and configure helpers.
 * Requires a logged-in employee (ModuleAdminController) + admin CSRF token.
 */

class AdminSamedayCourierAjaxController extends ModuleAdminController
{
    /** @var bool */
    public $ajax = true;

    /** @var bool */
    public $bootstrap = false;

    public function initContent()
    {
        // JSON/binary responses only.
    }

    public function display()
    {
        // Handlers die() with their own output.
    }

    public function postProcess()
    {
        include_once dirname(dirname(__DIR__)) . '/libs/sameday-php-sdk/src/Sameday/autoload.php';
        include_once dirname(dirname(__DIR__)) . '/classes/autoload.php';

        $action = SamedayAjaxHandler::getRequestedAction();

        if (SamedayAjaxHandler::isBulkAction($action)) {
            SamedayAjaxHandler::handleBulkAction($action);

            return;
        }

        if ($action === 'change_county') {
            SamedayAjaxHandler::handleChangeCounty();

            return;
        }

        header('Content-Type: application/json');
        die(json_encode(['success' => false, 'error' => 'Bad request']));
    }
}
