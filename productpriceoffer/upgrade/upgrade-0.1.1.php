<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_1_1($module): bool
{
    // Both changes reuse the existing database schema.
    return true;
}
