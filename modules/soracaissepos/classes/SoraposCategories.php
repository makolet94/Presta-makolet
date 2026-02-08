<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCategories
 */
class SoraposCategories {

    private static $instance;
    private $max_depth = null;

    public static function getInstance() {
        if (!isset(self::$instance)) {
            self::$instance = new SoraposCategories();
        }

        return self::$instance;
    }

    private function recurseCategoryForInclude($boxName, $indexedCategories, $categories, $current, $id_category = 1, $deltaDepth = 0, $id_category_default = null, &$done = null, $has_suite = array(), &$aCat = array()) {
        /* static $irow; */
        if (empty($this->max_depth)) {
            $this->max_depth = (int) Configuration::getGlobalValue('SC_MAXDEPTH_CATEGORY');
            if (empty($this->max_depth)) {
                $this->max_depth = 6;
            }
        }

        if (!isset($done[$current['infos']['id_parent']])) {
            $done[$current['infos']['id_parent']] = 0;
        }

        $done[$current['infos']['id_parent']] += 1;

        $todo = sizeof($categories[$current['infos']['id_parent']]);
        $doneC = $done[$current['infos']['id_parent']];

        $level = $current['infos']['level_depth'] + 1;

        if ($current['infos']['level_depth'] > 0) {
            $curLevel = $current['infos']['level_depth'] - 1 - $deltaDepth;
            $sub = 0;
            for ($i = 0; $i < $curLevel; $i++) {
                $sub++;
            }

            $aCat[$id_category] = array(
                'id_category' => (int) $id_category,
                'class' => 'cat-' . $sub,
                'sub' => $sub,
                'name' => htmlentities($current['infos']['name'], ENT_NOQUOTES, 'utf-8'),
                'depth' => $curLevel,
                'id_parent' => $current['infos']['id_parent'],
            );
        }

        if ($level > 1) {
            $has_suite[] = ($todo == $doneC ? 0 : 1);
        }

        if ($level > $this->max_depth) {
            return $aCat;
        }

        if (isset($categories[$id_category])) {
            foreach (array_keys($categories[$id_category]) as $key) {
                if ($key != 'infos') {
                    $this->recurseCategoryForInclude($boxName, $indexedCategories, $categories, $categories[$id_category][$key], $key, $deltaDepth, $id_category_default, $done, $has_suite, $aCat);
                }
            }
        }

        return $aCat;
    }

    public function getCategories($params) {
        if (!isset($params['active'])) {
            $params['active'] = true;
        }

        $sWhere = '';
        $deltaDepth = 0;
        $index = array();

        $aCatIds = SoraposCategories::getInstance()->getAllowedCategories((int) $params['id_shop']);

        if (!empty($aCatIds)) {
            $sWhere = 'AND c.id_category IN (' . pSQL(implode(',', $aCatIds)) . ')';
        }

        $cat = Category::getCategories((int) $params['id_lang'], (bool) $params['active'], true, $sWhere);

        $current = current(current($cat));

        if (!empty($params['id_shop']) && !empty($aCatIds)) {
            $deltaDepth = ($current['infos']['level_depth'] - 1);
        }

        //Si jamais la catégorie Acceuil (ou enfant de racine) est désactivé, on vient quand même la merger avec le reste
        if (!isset($cat[$current['infos']['id_category']])) {
            $aAccueil = Category::getCategories((int) $params['id_lang'], 0, true, 'AND c.id_parent = ' . pSQL($current['infos']['id_category']), '', 'LIMIT 1');
            if (!empty($aAccueil)) {
                $cat[$current['infos']['id_category']] = $aAccueil[$current['infos']['id_category']];
            }
        }

        return $this->recurseCategoryForInclude('categ', $index, $cat, $current, $current['infos']['id_category'], $deltaDepth);
    }

    public function getCategoriesByShop($aParams) {
        if (!isset($aParams['active'])) {
            $aParams['active'] = true;
        }

        $index = array();
        $cat = $this->getCategoriesFromShopId((int) $aParams['id_shop'], (int) $aParams['id_lang'], (bool) $aParams['active']);
        $current = current(current($cat));

        //Si jamais la catégorie Acceuil (ou enfant de racine) est désactivé, on vient quand même la merger avec le reste
        if (!isset($cat[$current['infos']['id_category']])) {
            $aAccueil = $this->getCategoriesFromShopId((int) $aParams['id_shop'], (int) $aParams['id_lang'], false, true, 'AND c.id_parent = ' . pSQL($current['infos']['id_category']), '', 'LIMIT 1');
            if (!empty($aAccueil)) {
                $cat[$current['infos']['id_category']] = $aAccueil[$current['infos']['id_category']];
            }
        }
        return $this->recurseCategoryForInclude('categ', $index, $cat, $current, $current['infos']['id_category']);
    }

    private function getCategoriesFromShopId($idShop, $id_lang = false, $active = true, $order = true, $sql_filter = '', $sql_sort = '', $sql_limit = '') {
        if (!Validate::isBool($active)) {
            die(Tools::displayError());
        }
        $result = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS('
			SELECT *
			FROM `' . _DB_PREFIX_ . 'category` c
                        INNER JOIN `' . _DB_PREFIX_ . 'category_shop` category_shop
                           ON (category_shop.id_category = c.id_category AND category_shop.id_shop = ' . (int) $idShop . ')
			LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON c.`id_category` = cl.`id_category` AND cl.id_shop = ' . (int) $idShop . '
			WHERE 1 ' . $sql_filter . ' ' . ($id_lang ? 'AND `id_lang` = ' . (int) $id_lang : '') . '
			' . ($active ? 'AND `active` = 1' : '') . '
			' . (!$id_lang ? 'GROUP BY c.id_category' : '') . '
			' . ($sql_sort != '' ? $sql_sort : 'ORDER BY c.`level_depth` ASC, category_shop.`position` ASC') . '
			' . ($sql_limit != '' ? $sql_limit : '')
        );

        if (!$order) {
            return $result;
        }

        $categories = array();
        foreach ($result as $row) {
            $categories[$row['id_parent']][$row['id_category']]['infos'] = $row;
        }

        return $categories;
    }

    public function getAllChildrenCategoryIds($idCategory) {
        $iCat = new Category($idCategory);

        $sql = 'SELECT c.`id_category`
                FROM `' . _DB_PREFIX_ . 'category` c
                WHERE c.`nleft` > ' . (int) $iCat->nleft .
                ' AND c.`nright` < ' . (int) $iCat->nright;

        $aCat = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);

        $aData = [];
        if (!empty($aCat)) {
            foreach ($aCat as $c) {
                $aData[] = $c['id_category'];
            }
        }

        return $aData;
    }

    public function getFirstAssociatedCategoryIdByProductId($idProduct, $aCatIds) {
        $sql = 'SELECT cp.`id_category`
                FROM `' . _DB_PREFIX_ . 'category_product` cp
                WHERE cp.`id_product` = ' . (int) $idProduct .
                ' AND cp.`id_category` IN (' . pSQL(implode(',', $aCatIds)) . ')
                ORDER BY cp.`position` ASC';

        return (int) Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue($sql);
    }

    public function getAllowedCategories($idShop) {
        $SC_ROOT_CATEGORY = Configuration::getGlobalValue('SC_ROOT_CATEGORY');

        if (!empty($SC_ROOT_CATEGORY)) {
            $aRc = explode('|', $SC_ROOT_CATEGORY);
            foreach ($aRc as $value) {
                $aData = explode('-', $value);
                if ($aData[0] == $idShop) {
                    $aCatIds = $this->getAllChildrenCategoryIds($aData[1]);

                    if (!empty($aCatIds)) {
                        array_unshift($aCatIds, $aData[1]);
                    } else {
                        $aCatIds = [$aData[1]];
                    }

                    return $aCatIds;
                }
            }
        }

        return false;
    }

}
