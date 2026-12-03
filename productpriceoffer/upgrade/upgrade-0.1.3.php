<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_1_3($module): bool
{
    // CSV import and export use the existing competitor and category tables.
    return true;
}
