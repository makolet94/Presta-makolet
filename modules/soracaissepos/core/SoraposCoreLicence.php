<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreLicence CORE
 */
class SoraposCoreLicence
{

    public static function getAllEcomKeys()
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'configuration`
                WHERE `name` = "SC_COM_KEY"';

        return Db::getInstance()->executeS($sql);
    }

    public static function getShopListByEcomKeys($aOnlyShopIds = [])
    {
        $aShopList = [];
        $aEcomKeys = self::getAllEcomKeys();

        if (!empty($aEcomKeys)) {
            if (count($aEcomKeys) == 1 && is_null($aEcomKeys[0]['id_shop'])) {
                $comk = Configuration::get('SC_COM_KEY');
                if (!empty($comk)) {
                    $context     = Context::getContext();
                    $aShopList[] = [
                        'shopname' => $context->shop->name,
                        'shopid'   => $context->shop->id
                    ];
                }
            } else {
                foreach ($aEcomKeys as $v) {
                    if ((int) $v['id_shop'] > 0) {
                        $aShops[] = (int) $v['id_shop'];
                    }
                }

                if (!empty($aShops)) {
                    foreach ($aShops as $id_shop) {
                        if (!empty($aOnlyShopIds) && !in_array($id_shop, $aOnlyShopIds)) {
                            continue;
                        }
                        $shop = new Shop($id_shop);

                        $aShopList[] = [
                            'shopname' => $shop->name,
                            'shopid'   => $id_shop
                        ];
                    }
                }
            }
        }

        return $aShopList;
    }
}
