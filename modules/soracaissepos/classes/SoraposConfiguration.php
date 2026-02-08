<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposConfiguration
 */
class SoraposConfiguration
{

    public static function get($sName, $idStore = 0)
    {
        $sByStore = ($idStore > 0 ? ' AND `id_store`=' . (int) $idStore : '');

        $sql = 'SELECT `value`
                FROM `' . _DB_PREFIX_ . 'caissepos_configuration`
                WHERE `name`="' . pSQL($sName) . '" AND `id_shop` IN (' . (int) Context::getContext()->shop->id . ', 0)' .
                $sByStore;

        return Db::getInstance()->getValue($sql);
    }

    public static function getMultiple($sName, $idStore = 0, $bForceShopId = false)
    {
        if ($bForceShopId == true) {
            $sShopList = ' = ' . (int) Context::getContext()->shop->id;
        } else {
            $sShopList = ' IN (' . (int) Context::getContext()->shop->id . ', 0)';
        }

        $sByStore = ($idStore > 0 ? ' AND `id_store`=' . (int) $idStore : '');

        $sql = 'SELECT `value`, `id_store`
                FROM `' . _DB_PREFIX_ . 'caissepos_configuration`
                WHERE `name`="' . pSQL($sName) . '"  AND `id_shop`' . $sShopList . $sByStore;

        return Db::getInstance()->executeS($sql);
    }

    public static function update($sName, $mValue, $idStore = 0, $idShop = null)
    {
        $exist = self::getMultiple($sName, $idStore, true);
        $sByStore = ($idStore > 0 ? ' AND `id_store`=' . (int) $idStore : '');

        if (!empty($exist)) {

            if (is_null($idShop)) {
                $idShop = Context::getContext()->shop->id;
            }

            return Db::getInstance()->update('caissepos_configuration', array(
                        'value' => pSQL($mValue)
                            ), '`name`="' . pSQL($sName) . '"  AND `id_shop` =' . (int) $idShop . $sByStore);
        } else {
            Db::getInstance()->delete('caissepos_configuration', '`name`="' . pSQL($sName) . '"  AND `id_shop` = 0' .
                    $sByStore);

            return self::insert($sName, $mValue, $idStore, $idShop);
        }
    }

    public static function insert($sName, $mValue, $idStore = 0, $idShop = null)
    {
        if (is_null($idShop)) {
            $idShop = Context::getContext()->shop->id;
        }
        return Db::getInstance()->insert('caissepos_configuration', array(
                    'value' => pSQL($mValue),
                    'name' => pSQL($sName),
                    'id_store' => (int) $idStore,
                    'id_shop' => (int) $idShop,
        ));
    }
    /* ADV BARCODE */

    public static function getMultipleParameters($aName, $idStore = 0, $bForceShopId = false)
    {
        if ($bForceShopId == true) {
            $sShopList = ' = ' . (int) Context::getContext()->shop->id;
        } else {
            $sShopList = ' IN (' . (int) Context::getContext()->shop->id . ', 0)';
        }

        $sByStore = ($idStore > 0 ? ' AND `id_store`=' . (int) $idStore : '');

        $sql = 'SELECT `name`, `value`
                FROM `' . _DB_PREFIX_ . 'caissepos_configuration`
                WHERE `name` IN ("' . implode('","', $aName) . '")  AND `id_shop`' . $sShopList . $sByStore;

        $aRes = Db::getInstance()->executeS($sql);
        $aData = [];
        if (!empty($aRes)) {
            foreach ($aRes as $value) {
                $aData[$value['name']] = $value['value'];
            }
        } else {
            foreach ($aName as $name) {
                $aData[$name] = null;
            }
        }

        return $aData;
    }
    /* END - ADV BARCODE */
}
