<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param SamedayCourier $module
 *
 * @return bool
 */
function upgrade_module_1_8_15($module)
{
    if (!method_exists($module, 'installAdminAjaxTab') || !$module->installAdminAjaxTab()) {
        return false;
    }

    if (method_exists('Tools', 'clearSf2Cache')) {
        Tools::clearSf2Cache();
    }

    if (method_exists('Tools', 'clearCache')) {
        Tools::clearCache();
    }

    return true;
}
