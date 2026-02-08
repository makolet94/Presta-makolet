<?php

class SoraposProductExtra
{
    public static function save($aData)
    {
        Db::getInstance()->delete('caissepos_product_extra', 'id_product=' . (int) $aData['id_product'] .
            ' AND id_product_attribute = ' . (int) $aData['id_product_attribute'] .
            ' AND id_lang = ' . (int) $aData['id_lang']);

        Db::getInstance()->insert('caissepos_product_extra', $aData);
    }

    public static function get($id_product, $id_product_attribute, $id_lang, $id_shop)
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'caissepos_product_extra`
                WHERE id_product = ' . (int) $id_product .
        ' AND id_product_attribute = ' . (int) $id_product_attribute .
        ' AND id_lang = ' . (int) $id_lang .
        ' AND id_shop = ' . (int) $id_shop;

        return Db::getInstance()->getRow($sql);
    }

    public static function getAll($idShop, $iso_code = null)
    {
        $sWhere = '';
        if (!empty($iso_code)) {
            $idLang = (int) Language::getIdByIso($iso_code);
            if (empty($idLang)) {
                return [];
            }

            $sWhere = ' AND p.id_lang = ' . $idLang;
        }

        $sql = 'SELECT *
                FROM ' . _DB_PREFIX_ . 'caissepos_product_extra p
                WHERE p.id_shop = (
                        SELECT MAX(id_shop)
                        FROM ' . _DB_PREFIX_ . 'caissepos_product_extra pe
                        WHERE pe.id_shop IN(0,' . (int) $idShop . ')
                        AND pe.id_lang = p.id_lang
                        AND pe.id_product = p.id_product
                        AND pe.id_product_attribute = p.id_product_attribute
                        ORDER BY pe.id_shop DESC
                    )' . $sWhere;
        return Db::getInstance()->executeS($sql);
    }

    public static function getListByIDs($aIds, $idShop, $iso_code)
    {
        $idLang = (int) Language::getIdByIso($iso_code);
        if (empty($idLang)) {
            return [];
        }

        $sql = 'SELECT *
                FROM ' . _DB_PREFIX_ . 'caissepos_product_extra p
                WHERE p.id_shop = (
                        SELECT MAX(id_shop)
                        FROM ' . _DB_PREFIX_ . 'caissepos_product_extra pe
                        WHERE pe.id_shop IN(0,' . (int) $idShop . ')
                        AND pe.id_lang = p.id_lang
                        AND pe.id_product = p.id_product
                        AND pe.id_product_attribute = p.id_product_attribute
                        ORDER BY pe.id_shop DESC
                    ) AND ids IN ("' . implode('","', $aIds) . '")
                    AND id_lang = ' . (int) $idLang;
        return Db::getInstance()->executeS($sql);
    }
}
