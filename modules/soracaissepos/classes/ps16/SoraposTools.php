<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */
require_once _PS_MODULE_DIR_ . 'soracaissepos/classes/SoraposToolsCore.php';

/**
 * Class SoraposTools PrestaShop 1.5 et 1.6
 */
class SoraposTools extends SoraposToolsCore
{

    private static $instance = null;

    public static function getInstance()
    {
        if (is_null(self::$instance)) {

            self::$instance = new SoraposTools();
        }

        return self::$instance;
    }

    public static function displayPrice($price)
    {
        return Tools::displayPrice($price);
    }

    public static function isInstalled($module_name, $isEnabled = true)
    {
        if (Module::isInstalled($module_name)) {
            if ((bool)$isEnabled === true && method_exists('Module', 'isEnabled')) {
                if (!Module::isEnabled($module_name)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    public static function isPasswd($passwd)
    {
        return Validate::isPasswd($passwd);
    }

    public static function jsonDecode($mValue, $bArrayFormat = true)
    {
        return Tools::jsonDecode($mValue, $bArrayFormat);
    }

    public static function jsonEncode($mValue)
    {
        return Tools::jsonEncode($mValue);
    }

}
