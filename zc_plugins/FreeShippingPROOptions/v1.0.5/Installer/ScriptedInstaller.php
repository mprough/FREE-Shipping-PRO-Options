<?php
/**
 * @copyright Copyright 2026 PRO-Webs, Inc.
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 */
if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    exit;
}

class ScriptedInstaller extends \Zencart\PluginSupport\ScriptedInstaller
{
    protected function executeUninstall(): bool
    {
        // Keep other shipping methods and their sort order intact if the owner
        // uninstalls here before using Remove under Modules > Shipping.
        $table = TABLE_CONFIGURATION;
        $this->dbConn->Execute(
            "UPDATE $table
                SET configuration_value = TRIM(BOTH ';' FROM REPLACE(
                    CONCAT(';', configuration_value, ';'), ';freeshippingprooptions.php;', ';'))
              WHERE configuration_key = 'MODULE_SHIPPING_INSTALLED'
                AND LOCATE(';freeshippingprooptions.php;', CONCAT(';', configuration_value, ';')) > 0"
        );
        $this->dbConn->Execute(
            "DELETE FROM $table WHERE LOCATE('MODULE_SHIPPING_FREESHIPPINGPROOPTIONS_', configuration_key) = 1"
        );
        return true;
    }
}
