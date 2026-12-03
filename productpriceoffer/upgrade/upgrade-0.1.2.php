<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_1_2($module): bool
{
    return ProductPriceOfferStore::upgradeReporting() && $module->registerHook('displayBeforeBodyClosingTag');
}
