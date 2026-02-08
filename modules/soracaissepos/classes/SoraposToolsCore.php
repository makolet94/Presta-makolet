<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposTools CORE
 */
class SoraposToolsCore
{

    public static $sSeparator = '"';

    public function getAvailableCurrencies($aCurrencyIsoCode)
    {
        if (!empty($aCurrencyIsoCode)) {
            $aIsoCode = array();
            foreach ($aCurrencyIsoCode as $c) {
                $aIsoCode[] = $c['code'];
            }

            $sql = 'SELECT `iso_code`
                    FROM `' . _DB_PREFIX_ . 'currency`
                    WHERE `iso_code` IN ("' . implode('","', $aIsoCode) . '")
                    GROUP BY `iso_code` ORDER BY `iso_code`';

            return Db::getInstance()->executeS($sql);
        }

        return false;
    }

    public static function getIdCurrencyByIsoCode($sIsoCode)
    {
        $sql = 'SELECT `id_currency`
                FROM `' . _DB_PREFIX_ . 'currency`
                WHERE `iso_code` = "' . pSQL($sIsoCode) . '"';

        return (int) Db::getInstance()->getValue($sql);
    }

    public function getShopList()
    {
        return Shop::getShops();
    }

    public function getWarehouseList($idShop = null)
    {
        if (empty($idShop)) {
            $bIgnoreShop = true;
        } else {
            $bIgnoreShop = false;
        }

        if (version_compare(_PS_VERSION_, '1.7.0', '<')) {
            if ((int) Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT') == 1) {
                return Warehouse::getWarehouses($bIgnoreShop, $idShop);
            }
        } elseif (SoraposTools::isInstalled('ceosadvancedstock')) {
            if (Module::getInstanceByName('ceosadvancedstock')) {
                return CeosadvancedstockWarehouses::getWarehouses(true, false, $bIgnoreShop, $idShop);
            }
        } elseif (SoraposTools::isInstalled('advancedstock')) {

            return SoraposStock::getWarehouses();
        }
        return false;
    }

    public function getTaxList($array_value = 1, $idShop = null)
    {
        if ((int) Configuration::get('SC_STOREPRICE_ALLTAX', null, 0, 0) == 1) {
            $bOnlyActiveTax = false;
        } else {

            $bOnlyActiveTax = true;
        }

        $aTaxes = SoraposProduct::getTaxesCollection(null, $bOnlyActiveTax, $idShop);

        if ($array_value == 1) {
            return array_values($aTaxes);
        }

        return $aTaxes;
    }

    public function getCountryList($idLang)
    {
        return Country::getCountries($idLang, true, false, false);
    }

    public static function scroundf($value, $round, $size)
    {
        return sprintf('%.' . $size . 'f', Tools::ps_round($value, $round));
    }

    public static function scroundd($value, $size)
    {
        return sprintf('%0' . $size . 'd', $value);
    }

    public static function unserializeFromInput($sValue)
    {
        if (empty($sValue)) {
            return false;
        }

        return unserialize(preg_replace("/\|/i", '"', $sValue));
    }

    public static function unserializeFromInput2($mVar, $autocorrect = true)
    {

        if (!empty($mVar) && $mVar != '[]') {
            try {
                $un = @unserialize(preg_replace("/\|/i", '"', $mVar));

                if (empty($un)) {
                    throw new Exception('xx');
                }

                return $un;
            } catch (Exception $ex) {
                if ($autocorrect === true) {
                    $mVarCorrect = self::rebuiltSerializeIntegrity($mVar, '|');
                    return self::unserializeFromInput2($mVarCorrect, false);
                }
                return false;
            }
        }

        return false;
    }

    public static function decryptPDF($sString)
    {
        return base64_decode(strtr($sString, '-_', '+/'));
    }

    public static function decimalIsInteger($sValue)
    {
        if (is_numeric($sValue)) {

            if (strpos($sValue, '.') === false) {
                return true;
            } else {
                $aValue = explode('.', $sValue);

                if ((int) $aValue[1] == 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function isMd5($sVar)
    {
        if (!empty($sVar)) {
            if (Tools::strlen($sVar) == 32 && ctype_alnum($sVar)) {
                return true;
            }
        }

        return false;
    }

    public static function addJsDef($aData)
    {
        if (!empty($aData)) {
            if ((int) Configuration::get('PS_JS_DEFER') == 1 && version_compare(_PS_VERSION_, '1.6.1.2 ', '>=')) {
                Media::addJsDef($aData);
            } else {
                $sJsDef = '<script type="text/javascript">' . "\n";
                foreach ($aData as $var => $def) {

                    $sJsDef .= ' var ' . $var . ' = "' . $def . '"; ' . "\n";
                }

                $sJsDef .= '</script>' . "\n";

                return $sJsDef;
            }
        }

        return false;
    }

    public function autoAddHookToPresta($sHookName, $sModuleName, $aShopList = null)
    {
        $return = false;

        $idHook = Hook::getIdByName($sHookName);

        if (!$idHook) {
            $new_hook            = new Hook();
            $new_hook->name      = pSQL($sHookName);
            $new_hook->title     = pSQL($sHookName);
            $new_hook->live_edit = (bool) preg_match('/^display/i', $new_hook->name);
            $new_hook->position  = (bool) $new_hook->live_edit;
            $new_hook->add();
            $idHook = $new_hook->id;
            if (!$idHook) {
                return false;
            }
        }

        $sql = 'SELECT `id_module` FROM `' . _DB_PREFIX_ . 'module` WHERE `name` = "' . pSQL($sModuleName) . '"';

        if ($idModule = Db::getInstance()->getValue($sql)) {
            if (is_null($aShopList)) {
                $aShopList = Shop::getShops(true, null, true);
            }

            foreach ($aShopList as $shop_id) {
                /* Check if already register */
                $sql = 'SELECT hm.`id_module`
                            FROM `' . _DB_PREFIX_ . 'hook_module` hm, `' . _DB_PREFIX_ . 'hook` h
                            WHERE hm.`id_module` = ' . (int) ($idModule) . ' AND h.`id_hook` = ' . (int) $idHook . '
                            AND h.`id_hook` = hm.`id_hook` AND `id_shop` = ' . (int) $shop_id;

                if (Db::getInstance()->getValue($sql)) {
                    continue;
                }

                /* Get module position in hook */
                $sql = 'SELECT MAX(`position`) AS position
                        FROM `' . _DB_PREFIX_ . 'hook_module`
                        WHERE `id_hook` = ' . (int) $idHook . ' AND `id_shop` = ' . (int) $shop_id;

                if (!$position = Db::getInstance()->getValue($sql)) {
                    $position = 0;
                }

                /* Register module in hook */
                $return &= Db::getInstance()->insert('hook_module', array(
                    'id_module' => (int) $idModule,
                    'id_hook'   => (int) $idHook,
                    'id_shop'   => (int) $shop_id,
                    'position'  => (int) ($position + 1)
                ));
            }

            return $return;
        }
    }
    
    public static function getNumberOfParameters($sClass, $sMethod)
    {
        $fct = new ReflectionMethod($sClass, $sMethod);
        return $fct->getNumberOfParameters();
    }

    public static function getNumberOfRequiredParameters($sClass, $sMethod)
    {
        $fct = new ReflectionMethod($sClass, $sMethod);
        return $fct->getNumberOfRequiredParameters();
    }

    public static function getRequiredDefinition($sClassName)
    {
        $aData  = array();
        $iClass = new $sClassName();

        if (isset($iClass::$definition)) {
            $aDef = $iClass::$definition;
            if (isset($aDef['fields'])) {
                foreach ($aDef['fields'] as $k => $d) {
                    if (isset($d['required']) && !empty($d['required'])) {
                        $aData[] = $k;
                    }
                }
            }
        }

        return $aData;
    }

    public static function rebuiltSerializeIntegrity($sSerialize, $sSeparator = '"')
    {
        self::$sSeparator = $sSeparator;

        $fixed = preg_replace_callback(
            "/s:([0-9]+):\\self::$sSeparator(.*?)\\self::$sSeparator;/", function ($matches) {
                return 's:' . strlen($matches[2]) . ':' . self::$sSeparator . $matches[2] . self::$sSeparator . ';';
            }, $sSerialize
        );
        return $fixed;
    }

    public static function getCarriers($idLang, $active = false)
    {
        if (!empty($idLang)) {
            return Carrier::getCarriers($idLang, $active);
        }
        return false;
    }

    public static function getBaseURL()
    {
        $protocol_link = (Configuration::get('PS_SSL_ENABLED') || Tools::usingSecureMode()) ? 'https://' : 'http://';
        return $protocol_link . Tools::getShopDomainSsl() . __PS_BASE_URI__;
    }

    public static function returnAjax($mValue)
    {
        echo SoraPosTools::jsonEncode($mValue);
        die;
    }

}
