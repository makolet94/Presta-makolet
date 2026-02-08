<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposSearchIndexer
 */
class SoraposSearchIndexer
{

    private static $instance   = null;
    private $sw_reservation    = false;
    private $swvirtualwallet   = false;
    private $pm_advancedpack   = false;
    private $swproductlocation = false;

    public function __construct()
    {
        if (Module::getInstanceByName('sw_reservation')) {
            $this->sw_reservation = true;
        }

        if (Module::getInstanceByName('swvirtualwallet')) {
            $this->swvirtualwallet = true;
        }

        if (Module::getInstanceByName('pm_advancedpack')) {
            $this->pm_advancedpack = true;
        }

        if (Module::getInstanceByName('swproductlocation')) {
            $this->swproductlocation = true;
        }
    }

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new SoraposSearchIndexer();
        }

        return self::$instance;
    }

    public function getIndexerStatus($aShopList)
    {
        if (!empty($aShopList)) {
            foreach ($aShopList as $shop) {
                $nbPSproducts = $this->getPrestashopProductListIds(false, 0, 0, $shop['shopid'], true);
                $nbSCproducts = $this->countProductsInIndex($shop['shopid']);

                $aResults[] = [
                    'nbProducts'     => (int) $nbPSproducts,
                    'alreadyIndexed' => (int) $nbSCproducts,
                    'shopname'       => $shop['shopname'],
                    'shopid'         => $shop['shopid']
                ];
            }
            return $aResults;
        }
        return false;
    }

    private function checkPmAdvancedPackSQLtableExist()
    {
        $sqlCheckTable = 'SELECT COUNT(*) as count
                        FROM information_schema.tables
                        WHERE table_schema = "' . pSQL(_DB_NAME_) . '"
                        AND table_name = "' . pSQL(_DB_PREFIX_ . 'pm_advancedpack') . '"';

        return Db::getInstance()->getValue($sqlCheckTable);
    }

    public function getPrestashopProductListIds($bRetrieve = false, $idProduct = 0, $idLang = 0, $idShop = 0, $bTotal = false, $limitStart = 0, $limitEnd = 0)
    {
        $sSelect = $Join = $sWhere = '';

        if ($bRetrieve == true) {
            $Join   = ' LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_index` i ON i.`id_product` = p.`id_product` AND i.`id_product_attribute` = IFNULL(pa.`id_product_attribute`, 0) AND i.`id_shop` = ' . (int) $idShop;
            $sWhere = ' AND (i.`id_product` IS NULL AND i.`id_product_attribute` IS NULL)';

            $sExludeIds = SoraposCoreCache::get('indexer/ignore_list/' . (int) $idShop);
            if (!empty($sExludeIds)) {
                $aExcludePIds = explode(',', $sExludeIds);
                $sWhere .= ' AND CONCAT_WS("-",p.`id_product`, pa.`id_product_attribute`) NOT IN ("' . pSQL(join('","', $aExcludePIds)) . '") ';
            }
        }

        $aCatIds = SoraposCategories::getInstance()->getAllowedCategories($idShop);

        if (!empty($aCatIds)) {
            $Join .= ' INNER JOIN `' . _DB_PREFIX_ . 'category_product` AS cp ON cp.`id_product` = p.`id_product`';
            $sWhere .= ' AND cp.id_category IN (' . pSQL(implode(',', $aCatIds)) . ')';
        }

        $advPackExist = $this->checkPmAdvancedPackSQLtableExist();

        if (!empty($advPackExist)) {
            $Join .= ' LEFT JOIN `' . _DB_PREFIX_ . 'pm_advancedpack` AS advp ON advp.`id_pack` = p.`id_product`';
            $sSelect .= ' IF(advp.id_pack > 0, 0, IFNULL(pa.`id_product_attribute`, 0)) as ida';
        } else {
            $sSelect .= ' IFNULL(pa.`id_product_attribute`, 0) as ida';
        }

        $sql = 'SELECT DISTINCT p.`id_product` as idp,' . $sSelect .
        ' FROM `' . _DB_PREFIX_ . 'product` AS p
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` AS pl ON pl.`id_product` = p.`id_product`
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` AS ps
                    ON ( ps.`id_product` = p.`id_product` ' .
        (!empty($idShop) ? ' AND ps.`id_shop` = ' . (int) $idShop : '') . ')
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute` pa
                    ON pa.`id_product` = p.`id_product`
                    ' . pSQL($Join) . '
                WHERE 1 AND pl.name != "" ' . (!empty($idLang) ? ' AND pl.`id_lang`=' . (int) $idLang : '') .
            (!empty($idShop) ? ' AND pl.`id_shop`=' . (int) $idShop : '') .
            ($idProduct > 0 ? ' AND p.`id_product`=' . (int) $idProduct : '') .
            ($sWhere) .
            ' AND ps.`id_category_default` > 0 ORDER BY p.`id_product` ASC, pa.`id_product_attribute` ASC ' .
            ($limitEnd > 0 ? ' LIMIT ' . (int) $limitStart . ',' . (int) $limitEnd : '');

        $aRes = Db::getInstance()->ExecuteS($sql);

        if ($bTotal) {
            return count($aRes);
        }

        return $aRes;
    }

    public function countProductsInIndex($idShop)
    {
        $sql = 'SELECT COUNT(`id_product`)
                FROM `' . _DB_PREFIX_ . 'caissepos_index`
                WHERE `id_shop` = ' . (int) $idShop;

        return Db::getInstance()->getValue($sql);
    }

    public function setProductsToIndex($idShop, $bClear, $bRetrieve, $limitStart = 0, $limitEnd = 0, $SC_DEFAULT_SHOP_LANG = true, $logError = false, $idProduct = null, $idProductAttribute = null)
    {
        if (!empty($SC_DEFAULT_SHOP_LANG)) {
            $languages = array(array('id_lang' => Configuration::get('PS_LANG_DEFAULT')));
        } else {
            $languages = Language::getLanguages(false);
        }

        $context = Context::getContext();

        $bIndexOneProduct = false;
        if (!empty($idProduct)) {
            $bIndexOneProduct = true;
        }

        if ($bIndexOneProduct == true) {
            $bExist = self::checkIfExist((int) $idProduct, $idProductAttribute, $idShop, null);
            if ($bExist == true) {
                Db::getInstance()->delete('caissepos_index', 'id_product=' . (int) $idProduct .
                    (!empty($idProductAttribute) ? ' AND id_product_attribute=' . (int) $idProductAttribute : '') . ' AND id_shop=' . (int) $idShop);
            }
        } else {
            if ($bClear == true) {
                Db::getInstance()->delete('caissepos_index', 'id_shop = ' . (int) $idShop);
            }
        }

        $aCatIds    = SoraposCategories::getInstance()->getAllowedCategories($idShop);
        $sImageType = Configuration::get('SC_DEFAULT_IMAGE');

        $barcodelabelsInstalled = false;
        if ($barcodelabels = Module::getInstanceByName('barcodelabels')) {
            $barcodelabelsInstalled = true;
        }

        $pm_advancedpackValid = false;
        if ($this->pm_advancedpack == true) {
            $pm_advancedpack = Module::getInstanceByName('pm_advancedpack');
            if (Validate::isLoadedObject($pm_advancedpack)) {
                $pm_advancedpackValid = true;
            }
        }

        $bEndIndex        = true;
        $nbIndexedProduct = 0;
        $nbErrorProduct   = 0;

        if ($bIndexOneProduct == true) {
            if ($idProductAttribute > 0) {
                $aIds = [['idp' => $idProduct, 'ida' => $idProductAttribute]];
            } else {
                $aRes = $this->getAttributeIdsByProductID($idProduct);
                if (!empty($aRes)) {
                    foreach ($aRes as $r) {
                        $aIds[] = ['idp' => $r['id_product'], 'ida' => $r['id_product_attribute']];
                    }
                } else {
                    $aIds = [['idp' => $idProduct, 'ida' => 0]];
                }
            }
        }

        foreach ($languages as $language) {
            if ($bIndexOneProduct == false) {
                $aIds = $this->getPrestashopProductListIds($bRetrieve, 0, $language['id_lang'], $idShop, false, $limitStart, $limitEnd);
                if (!empty($aIds)) {
                    $bEndIndex = false;
                }
            } else {
                $bEndIndex = true;
            }
            if (!empty($aIds)) {
                $idLastPackProduct = 0;

                foreach ($aIds as $v) {

                    if (!empty($v['idp'])) {
                        $aExcludePIds[$v['idp']] = $v['idp'];
                        $aExcludeAIds[$v['ida']] = $v['ida'];

                        if ($pm_advancedpackValid == true) {
                            try {
                                $mValidPack = AdvancedPack::isValidPack($v['idp']);

                                if (!empty($mValidPack)) {
                                    $v['ida'] = 0;

                                    if ($idLastPackProduct == $v['idp']) {
                                        continue;
                                    }

                                    $idLastPackProduct = $v['idp'];
                                }

                            } catch (Exception $e) {
                                if ($logError == true) {
                                    $sError = 'Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine() . "\n";
                                    SoraPosTools::addlog($sError, 'indexer', 'indexer');
                                    continue;
                                }
                            }
                        }

                        try {
                            $p = $this->getProduct($v['idp'], $v['ida'], $idShop, $language['id_lang']);

                            if (!empty($p)) {
                                $extraType = $this->getExtraType($p['id_product'], $p['id_product_attribute'], $idShop);

                                $sPack = '';
                                if (Pack::isPack($p['id_product'])) {
                                    $sPack = serialize($this->getPackItems($p['id_product'], $language['id_lang']));
                                }

                                if ($p['id_product_attribute'] > 0) {
                                    $combination = new Combination($p['id_product_attribute']);

                                    if ($combination->wholesale_price > 0) {
                                        $p['wholesale_price'] = $combination->wholesale_price;
                                    }
                                    if (!empty($combination->ecotax)) {
                                        $p['ecotax'] = $combination->ecotax;
                                    }
                                    if (!empty($combination->reference)) {
                                        $p['reference'] = $combination->reference;
                                    }
                                    if (!empty($combination->ean13)) {
                                        $p['ean13'] = $combination->ean13;
                                    }
                                    if ($barcodelabelsInstalled == true && $extraType != 'advp') {
                                        $option = $barcodelabels->getUseEan($p['id_product'], $p['id_product_attribute']);

                                        if (!$barcodelabels->usePrestashopEan($option)) {
                                            $p['ean13'] = $barcodelabels->getCustomEan($p['id_product'], $p['id_product_attribute']);
                                        }
                                    }

                                    if (!empty($combination->upc)) {
                                        $p['upc'] = $combination->upc;
                                    }
                                } else {

                                    if ($barcodelabelsInstalled == true && $extraType != 'advp') {
                                        $option = $barcodelabels->getUseEan($p['id_product']);

                                        if (!$barcodelabels->usePrestashopEan($option)) {
                                            $p['ean13'] = $barcodelabels->getCustomEan($p['id_product']);
                                        }
                                    }
                                }

                                if (!empty($aCatIds)) {
                                    if (!in_array($p['id_category_default'], $aCatIds)) {
                                        $p['id_category_default'] = (int) SoraposCategories::getInstance()->getFirstAssociatedCategoryIdByProductId($p['id_product'], $aCatIds);
                                    }
                                }

                                $bRes = Db::getInstance()->insert('caissepos_index', array(
                                    'id_shop'               => (int) $idShop,
                                    'id_lang'               => (int) $language['id_lang'],
                                    'id_product'            => (int) $p['id_product'],
                                    'id_product_attribute'  => (int) $p['id_product_attribute'],
                                    'id_category_default'   => (int) $p['id_category_default'],
                                    'category_default'      => pSQL($p['category_default']),
                                    'id_manufacturer'       => (int) $p['id_manufacturer'],
                                    'manufacturer_name'     => pSQL($p['manufacturer_name']),
                                    'available_for_order'   => (int) $p['available_for_order'],
                                    'id_tax_rules_group'    => (int) $p['id_tax_rules_group'],
                                    'tax_collection'        => pSQL($p['tax_collection']),
                                    'tax_name'              => pSQL(str_replace('|', '', $p['tax_name'])),
                                    'active'                => (int) $p['active'],
                                    'name'                  => pSQL(str_replace(array('|', '~', '?', '!'), array('', '-', '', ''), $p['full_name'])),
                                    'condition'             => pSQL(str_replace('|', '', $p['condition'])),
                                    'ecotax_tax_excl'       => $p['ecotax'],
                                    'ecotax_tax_collection' => pSQL($p['ecotax_tax_collection']),
                                    'ecotax_tax_name'       => pSQL(str_replace('|', '', $p['ecotax_tax_name'])),
                                    'wholesale_price'       => round($p['wholesale_price'], 6),
                                    'ean13'                 => pSQL($p['ean13']),
                                    'upc'                   => pSQL($p['upc']),
                                    'isbn'                  => (isset($p['isbn']) ? pSQL($p['isbn']) : ''),
                                    'id_decimalunit'        => (int) SoraposDecimal::getIdTypeByProductId((int) $p['id_product']),
                                    'reference'             => pSQL(str_replace('|', '', $p['reference'])),
                                    'supplier_name'         => pSQL(str_replace('|', '', $p['supplier_name'])),
                                    'supplier_reference'    => pSQL(str_replace('|', '', $p['product_supplier_reference'])),
                                    'image'                 => pSQL(SoraposProduct::getImageByProductId($p['id_product'], $p['id_product_attribute'], $sImageType, $p['link_rewrite'], $context)),
                                    'description_short'     => pSQL(strip_tags(str_replace('|', '', $p['description_short']), '<p></p><br><br/><br />'), true),
                                    'description'           => pSQL(strip_tags(str_replace('|', '', $p['description']), '<p></p><br><br/><br />'), true),
                                    'pack_content'          => pSQL($sPack),
                                    'extratype'             => pSQL($extraType)
                                ), false, true, Db::INSERT_IGNORE);

                                if (!$bRes) {
                                    if ($logError == true) {
                                        throw new Exception('(Shop ' . $idShop . ') Unable to insert in indexer for id_product: ' . $v['idp'] . ($v['ida'] > 0 ? ' and id_product_attribute: ' . $v['ida'] : '') . ' please check product intergity in your PrestaShop');
                                    }
                                } else {
                                    $nbIndexedProduct++;
                                }
                            } else {
                                if ($logError == true) {
                                    throw new Exception('(Shop ' . $idShop . ') Unable to retrieve product detail for id_product: ' . $v['idp'] . ($v['ida'] > 0 ? ' and id_product_attribute: ' . $v['ida'] : '') . ' please check product intergity in your PrestaShop');
                                }
                            }

                        } catch (Exception $e) {
                            if ($logError == true) {
                                $sError = '(Shop ' . $idShop . ') Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine();
                                SoraPosCoreLog::add($sError, 'indexer', 'indexer');

                                if ($bRetrieve == true) {
                                    $sIgnoreList = SoraposCoreCache::get('indexer/ignore_list');
                                    if (!empty($sIgnoreList)) {
                                        $aList = explode(',', $sIgnoreList);

                                        if (!in_array($v['idp'] . '-' . $v['ida'], $aList)) {
                                            $aList[] = $sIgnoreList . $v['idp'] . '-' . $v['ida'];
                                        }
                                    } else {
                                        $aList[] = $sIgnoreList . $v['idp'] . '-' . $v['ida'];
                                    }
                                    SoraposCoreCache::save('indexer/ignore_list/' . (int) $idShop, implode(',', $aList));
                                }

                                $nbErrorProduct++;
                                continue;
                            }
                        }
                    }
                }
            }
        }

        if ($bEndIndex == true) {
            $state = 'finish';
        } else {
            $state = 'next';
        }

        return ['state' => $state, 'indexed' => $nbIndexedProduct, 'error' => $nbErrorProduct];
    }

    public function updateProductToIndex($context, $idProduct, $idProductAttribute = null)
    {
        // CHECK PRODUCT INTEGRITY TO PREVENT RESERVED PRODUCT ID WITH EMPTY INFORMATIONS IN PRESTASHOP 1.7+
        if (version_compare(_PS_VERSION_, '1.7.0.0', '>')) {
            $sql = 'SELECT COUNT(`id_product`)
                    FROM `' . _DB_PREFIX_ . 'product_lang`
                    WHERE name != "" AND id_product = ' . (int) $idProduct;

            if ((int) Db::getInstance()->getValue($sql) == 0) {
                return false;
            }
        }

        $aShopList = $this->getIdShopList();
        if (empty($aShopList) && !empty($context->shop->id)) {
            $aShopList[0]['id_shop'] = $context->shop->id;
        }

        // en mode multiboutique, on doit switcher le contexte ce qui peut causer des problème en backoffice
        // DANS TOUS LES CAS - Le mieux est de faire confiance au CRON pour indexer les produits
        $aP = [
            'module'               => 'soracaissepos',
            'controller'           => 'cron',
            'fc'                   => 'module',
            'method'               => 'indexProducts',
            'offset'               => 0,
            'limit'                => 1,
            'token'                => Configuration::get('SC_CRON_TOKEN'),
            'retrieve'             => 1,
            'id_product'           => $idProduct,
            'id_product_attribute' => $idProductAttribute
        ];

        foreach ($aShopList as $st) {
            $iShop         = new Shop($st['id_shop']);
            $aP['id_shop'] = $iShop->id;

            $sQuery = http_build_query($aP);
            file_get_contents(Tools::getShopProtocol() . $iShop->domain_ssl . $iShop->physical_uri . $iShop->virtual_uri . '?' . $sQuery);
        }
    }

    public function deleteProductFromIndex($idProduct, $idProductAttribute = null)
    {
        Db::getInstance()->delete('caissepos_index', 'id_product = ' . (int) $idProduct .
            (!empty($idProductAttribute) ? ' AND id_product_attribute = ' . (int) $idProductAttribute : ''));
    }

    private function getAttributeIdsByProductID($idProduct)
    {
        $sql = 'SELECT `id_product`, `id_product_attribute`
                FROM `' . _DB_PREFIX_ . 'product_attribute`
                WHERE `id_product`=' . (int) $idProduct;

        return Db::getInstance()->ExecuteS($sql);
    }

    private function checkIfExist($idProduct, $idProductAttribute, $idShop, $idLang)
    {
        $idLang = $this->getLangOverride($idShop, $idLang);

        $sql = 'SELECT COUNT(`id_product`)
                FROM `' . _DB_PREFIX_ . 'caissepos_index`
                WHERE `id_product`=' . (int) $idProduct .
                        ($idProductAttribute != null ? ' AND `id_product_attribute`=' . (int) $idProductAttribute : '') .
                        ($idLang != null ? ' AND `id_lang`= ' . (int) $idLang : '') . '
                AND `id_shop` = ' . (int) $idShop;

        $res = Db::getInstance()->getValue($sql);

        if (!empty($res)) {

            return true;
        }

        return false;
    }

    public function getIdShopList()
    {
        $sql = 'SELECT DISTINCT `id_shop`
                FROM `' . _DB_PREFIX_ . 'caissepos_index`';

        return Db::getInstance()->executeS($sql);
    }

    public function getProduct($idProduct, $idProductAttribute, $idShop, $idLang)
    {
        $nb_days_new_product = Configuration::get('PS_NB_DAYS_NEW_PRODUCT');

        if (!Validate::isUnsignedInt($nb_days_new_product)) {
            $nb_days_new_product = 20;
        }

        $psVersion = Tools::substr(_PS_VERSION_, 0, 5);

        if (version_compare($psVersion, '1.6.1', '<')) {
            $versionJoin = 'LEFT JOIN `' . _DB_PREFIX_ . 'image` i
                                ON (i.`id_product` = p.`id_product`)' .
            Shop::addSqlAssociation('image', 'i', false, 'image_shop.cover=1');
        } else {
            $versionJoin = 'LEFT JOIN `' . _DB_PREFIX_ . 'image_shop` image_shop
                                ON (image_shop.`id_product` = p.`id_product` AND image_shop.cover=1
                                AND image_shop.id_shop=' . (int) $idShop . ')';
        }

        $sISBN_field = '';
        if (version_compare($psVersion, '1.7', '>=')) {
            $sISBN_field = ' IFNULL(a.isbn, p.isbn) AS aisbn, ';
        }

        $sql = 'SELECT p.*, product_shop.*, p.`ecotax` as pecotax, su.`name` as supplier_name, psu.id_supplier,
                psu.product_supplier_reference, psu.product_supplier_price_te, stock.out_of_stock,
                IFNULL(stock.quantity, 0) AS quantity, pl.`description`, pl.`description_short`, pl.`available_now`,
                pl.`available_later`, pl.`link_rewrite`, pl.`meta_description`, pl.`meta_keywords`, pl.`meta_title`,
                pl.`name`, image_shop.`id_image` id_image, il.`legend` as legend, m.`name` AS manufacturer_name,
                cl.`name` AS category_default,
                IFNULL(product_shop.`wholesale_price`, p.`wholesale_price`) AS wp,
                DATEDIFF(product_shop.`date_add`, DATE_SUB("' . date('Y-m-d') . ' 00:00:00",
                INTERVAL ' . (int) $nb_days_new_product . ' DAY)) > 0 AS new, product_shop.price AS orderprice,' .
                        (Combination::isFeatureActive() && (int) $idProductAttribute > 0 ? ' pas.* ,' .
                            (version_compare($psVersion, '1.6.0', '>') ? 'IFNULL(pas.id_product, cp.`id_product`) AS id_product,' : '') .
                            'IFNULL(a.`ecotax`, 0) AS aecotax,
                IFNULL(pas.id_product_attribute, 0) AS id_product_attribute,
                IFNULL(pas.id_shop, product_shop.id_shop) AS id_shop,
                IFNULL(a.ean13, p.ean13) AS aean13,
                IFNULL(a.upc, p.upc) AS aupc,' .
                            $sISBN_field .
                            'IFNULL(pas.wholesale_price, product_shop.wholesale_price) AS wholesale_price,
                IFNULL(pas.price, product_shop.price) AS price,
                IFNULL(pas.ecotax, product_shop.ecotax) AS ecotax,
                IFNULL(pas.weight, p.weight) AS weight,
                IFNULL(pas.minimal_quantity, product_shop.minimal_quantity) AS minimal_quantity,
                IFNULL(pas.available_date, product_shop.available_date) AS available_date,
                IFNULL(pas.wholesale_price, a.wholesale_price) AS wpa,
                pas.minimal_quantity AS product_attribute_minimal_quantity,
                CONCAT(pl.name," ",GROUP_CONCAT(DISTINCT al.`name` SEPARATOR \' \'))' : 'pl.`name`') . ' as full_name
                FROM `' . _DB_PREFIX_ . 'product` p
                LEFT JOIN `' . _DB_PREFIX_ . 'category_product` cp
                ON p.`id_product` = cp.`id_product`
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` product_shop
                ON (product_shop.`id_product` = p.`id_product` AND product_shop.`id_shop` = ' . (int) $idShop . ')
                LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                ON (product_shop.`id_category_default` = cl.`id_category`
                AND cl.`id_lang` = ' . (int) $idLang . ' AND cl.id_shop = ' . (int) $idShop . ')
                LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON (p.`id_product` = pl.`id_product`
                AND pl.`id_lang` = ' . (int) $idLang . ' AND pl.id_shop = ' . (int) $idShop . ')' .
                        $versionJoin .
                        'LEFT JOIN `' . _DB_PREFIX_ . 'image_lang` il
                ON (image_shop.`id_image` = il.`id_image`
                AND il.`id_lang` = ' . (int) $idLang . ')
                LEFT JOIN `' . _DB_PREFIX_ . 'manufacturer` m
                ON m.`id_manufacturer` = p.`id_manufacturer`
                LEFT JOIN `' . _DB_PREFIX_ . 'supplier` su
                ON su.`id_supplier` = p.`id_supplier`
                ' . (Combination::isFeatureActive() ? '
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute` AS a
                ON (a.`id_product` = cp.`id_product`)
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute_shop` AS pas
                ON (pas.`id_product_attribute` = a.`id_product_attribute` AND pas.`id_shop` = ' . (int) $idShop . ')
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac
                ON pac.id_product_attribute = pas.id_product_attribute
                LEFT JOIN `' . _DB_PREFIX_ . 'attribute` at ON at.`id_attribute` = pac.`id_attribute`
                LEFT JOIN `' . _DB_PREFIX_ . 'attribute_group` ag
                ON ag.`id_attribute_group` = at.`id_attribute_group`
                LEFT JOIN `' . _DB_PREFIX_ . 'attribute_lang` al
                ON (at.`id_attribute` = al.`id_attribute` AND al.`id_lang` = ' . (int) $idLang . ')' : '')
                        . Product::sqlStock('p', 'pas') . '
                LEFT JOIN `' . _DB_PREFIX_ . 'product_supplier` psu
                ON (psu.`id_supplier` = p.`id_supplier` AND psu.`id_product` = p.`id_product` ' .
                        (Combination::isFeatureActive() ? 'AND psu.id_product_attribute = IFNULL(pas.id_product_attribute, 0)' : '')
                        . ')
                WHERE product_shop.`id_shop` = ' . (int) $idShop .
                ' AND product_shop.`id_product`=' . (int) $idProduct .
                    ((int) $idProductAttribute > 0 ? ' AND pas.`id_product_attribute`=' . (int) $idProductAttribute : '')
                    . ' GROUP BY p.id_product' . (Combination::isFeatureActive() ? ',pas.id_product_attribute' : '');

        $result = Db::getInstance()->executeS($sql, true, false);

        if (!$result) {
            return [];
        }

        if (version_compare($psVersion, '1.7.0', '>')) {
            $context = Context::getContext();
            if (!isset($context->currency) || empty($context->currency)) {
                Context::getContext()->currency = new Currency(Configuration::get('PS_CURRENCY_DEFAULT'));
            }
        }

        $aRes = Product::getProductsProperties($idLang, $result);

        if (!isset($aRes[0])) {
            return [];
        }

        $aProduct = $aRes[0];

        $aConfigEcotax             = Configuration::getMultiple(array('PS_USE_ECOTAX', 'PS_ECOTAX_TAX_RULES_GROUP_ID'));
        $SC_WEBSERVICE_WPRICE_MODE = (int) Configuration::get('SC_WEBSERVICE_WPRICE_MODE', null, 0, 0);

        if (empty($aProduct['full_name'])) {
            $aProduct['full_name'] = $aProduct['name'];
        }

        $aProduct['tax_collection'] = [];
        $aProduct['tax_name']       = '';

        $aProduct['ecotax_tax_collection'] = [];
        $aProduct['ecotax_tax_name']       = '';

        $aProduct['USE_ECOTAX']                = $aConfigEcotax['PS_USE_ECOTAX'];
        $aProduct['ECOTAX_TAX_RULES_GROUP_ID'] = 0;

        if (isset($aProduct['aecotax']) && $aProduct['aecotax'] > 0) {
            $aProduct['ecotax'] = $aProduct['aecotax'];
        } else {
            $aProduct['ecotax'] = $aProduct['pecotax'];
        }

        if ($aConfigEcotax['PS_USE_ECOTAX'] == 1 && $aProduct['ecotax'] > 0) {
            $aProduct['ECOTAX_TAX_RULES_GROUP_ID'] = (int) $aConfigEcotax['PS_ECOTAX_TAX_RULES_GROUP_ID'];

            $aEcotaxTaxes = SoraposProduct::getTaxesCollection((int) $aProduct['ECOTAX_TAX_RULES_GROUP_ID']);
            if (!empty($aEcotaxTaxes)) {
                $aProduct['ecotax_tax_collection'] = $aEcotaxTaxes[$aProduct['ECOTAX_TAX_RULES_GROUP_ID']];
                $aProduct['ecotax_tax_name']       = $aEcotaxTaxes[$aProduct['ECOTAX_TAX_RULES_GROUP_ID']]['name'];
            }
        }

        if ($aProduct['id_tax_rules_group'] > 0) {

            $aTaxes = SoraposProduct::getTaxesCollection($aProduct['id_tax_rules_group']);
            if (!empty($aTaxes)) {
                $aProduct['tax_collection'] = $aTaxes[$aProduct['id_tax_rules_group']];
                $aProduct['tax_name']       = $aTaxes[$aProduct['id_tax_rules_group']]['name'];
            }
        }

        /* Wholesale Price */
        if ($SC_WEBSERVICE_WPRICE_MODE == 1) {

            // Supplier -> Combination -> Product
            if ($aProduct['product_supplier_price_te'] > 0) {
                //si prix d'achat est renseigné dans les fournisseurs
                $aProduct['wholesale_price'] = $aProduct['product_supplier_price_te'];
            } elseif (isset($aProduct['wpa']) && $aProduct['wpa'] > 0) {

                //si prix d'achat est renseigné dans la déclinaison
                $aProduct['wholesale_price'] = $aProduct['wpa'];
            } else {

                //sinon on prend le prix d'achat du produit parent
                $aProduct['wholesale_price'] = $aProduct['wp'];
            }
        } else {

            // Combination -> Product -> Supplier
            if (isset($aProduct['wpa']) && $aProduct['wpa'] > 0) {

                //si prix d'achat est renseigné dans la déclinaison
                $aProduct['wholesale_price'] = $aProduct['wpa'];
            } elseif (isset($aProduct['wp']) && $aProduct['wp'] > 0) {

                //sinon on prend le prix d'achat du produit parent
                $aProduct['wholesale_price'] = $aProduct['wp'];
            } else {

                $aProduct['wholesale_price'] = $aProduct['product_supplier_price_te'];
            }
        }

        if (!empty($aProduct['aean13'])) {
            $aProduct['ean13'] = $aProduct['aean13'];
        }

        if (!empty($aProduct['aupc'])) {
            $aProduct['upc'] = $aProduct['aupc'];
        }

        if (isset($aProduct['aisbn']) && !empty($aProduct['aisbn'])) {
            $aProduct['isbn'] = $aProduct['aisbn'];
        }

        $aProduct['tax_collection']        = (!empty($aProduct['tax_collection']) ? serialize($aProduct['tax_collection']) : '');
        $aProduct['ecotax_tax_collection'] = (!empty($aProduct['ecotax_tax_collection']) ? serialize($aProduct['ecotax_tax_collection']) : '');

        return $aProduct;
    }

    public function getProductsByCategoryId($mCategory, $aProducts, $idShop, $idLang, $idStore, $idEmployee, $sOrderBy = 'name', $sOrderWay = 'ASC', $page = 1, $nbrResult = 0, $active = 2, $availableForOrder = 2)
    {
        $idLang = $this->getLangOverride($idShop, $idLang);

        $sWhere = '';
        if (is_array($aProducts) && !empty($aProducts)) {
            $sWhere .= 'ci.`id_product` = ' . (int) $aProducts['id_product'] .
            ' AND ci.`id_product_attribute` = ' . (int) $aProducts['id_product_attribute'];
        }

        if ($page < 1) {

            $page = 1;
        }

        $sOrder_By  = Validate::isOrderBy($sOrderBy) ? Tools::strtolower($sOrderBy) : 'name';
        $sOrder_Way = Validate::isOrderWay($sOrderWay) ? Tools::strtoupper($sOrderWay) : 'ASC';

        switch ($sOrderBy) {
            case 'name':
                $sOrderBy = 'ci.`name`';
                break;
            default:
                break;
        }

        if ($mCategory == 'favorite') {

            $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`id_category_default`, ci.`extratype`, ci.`condition`,
                1 as isfavorite,
                dt.type as decimalunit,
                stp.`id_tax_rules_group` as stp_id_tax_rules_group, stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency, stp.`price` as stp_price, stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type` 
                FROM `' . _DB_PREFIX_ . 'caissepos_index` ci
                INNER JOIN `' . _DB_PREFIX_ . 'caissepos_favorites` fa
                    ON fa.`id_product` = ci.`id_product`
                        AND fa.`id_product_attribute` = ci.`id_product_attribute`
                        AND fa.`id_store` = ' . (int) $idStore . '
                        AND fa.`id_shop` = ' . (int) $idShop . '
                        AND fa.`id_employee` = ' . (int) $idEmployee . '
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                    ON stp.`id_product` = ci.`id_product`
                        AND stp.`id_product_attribute` = ci.`id_product_attribute`
                        AND stp.`id_store` = ' . (int) $idStore . '
                        AND stp.`id_shop` = ' . (int) $idShop . '
                    WHERE ci.`id_shop` = ' . (int) $idShop .
            ' AND ci.`id_lang` = ' . (int) $idLang .
            ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
            ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
            $sWhere . '  GROUP BY ci.`id_product`, ci.`id_product_attribute` ' .
            (!empty($sOrder_By) ? ' ORDER BY ' . pSQL($sOrder_By) . ' ' . pSQL($sOrder_Way) : '') .
            ' LIMIT ' . (((int) $page - 1) * (int) $nbrResult) . ',' . (int) $nbrResult;
        } else {
            $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`id_category_default`, ci.`extratype`, ci.`condition`,
                dt.type as decimalunit,
                fa.`id_product` as isfavorite,
                stp.`id_tax_rules_group` as stp_id_tax_rules_group, stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency, stp.`price` as stp_price, stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type`
                FROM `' . _DB_PREFIX_ . 'category_product` cp
                INNER JOIN `' . _DB_PREFIX_ . 'caissepos_index` ci
                    ON ci.`id_product` = cp.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_favorites` fa
                    ON fa.`id_product` = ci.`id_product`
                        AND fa.`id_product_attribute` = ci.`id_product_attribute`
                        AND fa.`id_store` = ' . (int) $idStore . '
                        AND fa.`id_shop` = ' . (int) $idShop . '
                        AND fa.`id_employee` = ' . (int) $idEmployee . '
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                    ON stp.`id_product` = ci.`id_product`
                        AND stp.`id_product_attribute` = ci.`id_product_attribute`
                        AND stp.`id_store` = ' . (int) $idStore . '
                        AND stp.`id_shop` = ' . (int) $idShop . '
                    WHERE cp.`id_category` = ' . (int) $mCategory .
            ' AND ci.`id_shop` = ' . (int) $idShop .
            ' AND ci.`id_lang` = ' . (int) $idLang .
            ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
            ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
            $sWhere . '  GROUP BY ci.`id_product`, ci.`id_product_attribute` ' .
            (!empty($sOrder_By) ? ' ORDER BY ' . pSQL($sOrder_By) . ' ' . pSQL($sOrder_Way) : '') .
            ' LIMIT ' . (((int) $page - 1) * (int) $nbrResult) . ', ' . (int) $nbrResult;
        }

        $aRes = Db::getInstance()->executeS($sql);

        if (empty($aRes)) {
            return $this->checkIndexerStatus();
        }

        /* ADV BARCODE */
        $aResults = $this->setAdvancedBarcodeProperties($aRes);
        /* END - ADV BARCODE */

        return $aResults;
    }

    public function getProductById($idProduct, $idProductAttribute, $idShop, $idWsLang, $idStore, $idEmployee = 0, $active = 2, $availableForOrder = 2)
    {
        $idLang         = $this->getLangOverride($idShop, $idWsLang);
        $favoriteSelect = '0 as isfavorite';
        $favoriteJoin   = '';
        if (!empty($idEmployee)) {
            $favoriteSelect = 'fa.`id_product` as isfavorite';
            $favoriteJoin = 'LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_favorites` fa
                ON fa.`id_product` = ci.`id_product`
                AND fa.`id_product_attribute` = ci.`id_product_attribute`
                AND fa.`id_store` = ' . (int) $idStore . '
                AND fa.`id_shop` = ' . (int) $idShop . '
                AND fa.`id_employee` = ' . (int) $idEmployee;
        }

        $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`id_category_default`, ci.`extratype`, ci.`condition`,
                dt.type as decimalunit,
                ' . $favoriteSelect . ',
                stp.`id_tax_rules_group` as stp_id_tax_rules_group, stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency, stp.`price` as stp_price, stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type`
                FROM `' . _DB_PREFIX_ . 'category_product` cp
                INNER JOIN `' . _DB_PREFIX_ . 'caissepos_index` ci
                    ON ci.`id_product` = cp.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit` '
                . $favoriteJoin .
                ' LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                            ON stp.`id_product` = ci.`id_product`
                                AND stp.`id_product_attribute` = ci.`id_product_attribute`
                                AND stp.`id_store` = ' . (int) $idStore . '
                                AND stp.`id_shop` = ' . (int) $idShop . '
                            WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
                ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
                ' AND ci.`id_product` = ' . (int) $idProduct .
                ' AND ci.`id_product_attribute` = ' . (int) $idProductAttribute .
                    ' GROUP BY ci.`id_product`';

        return Db::getInstance()->getRow($sql);
    }

    public function getProductsById($aIdProduct, $idShop, $idWsLang, $idStore, $idEmployee = 0, $active = 2, $availableForOrder = 2)
    {
        if (empty($aIdProduct) || !is_array($aIdProduct)) {
            return false;
        }
        $idLang = $this->getLangOverride($idShop, $idWsLang);

        $aIdProduct = array_map('pSQL', $aIdProduct);

        $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`id_category_default`, ci.`extratype`, ci.`condition`,
                dt.`type` as decimalunit,
                stp.`id_tax_rules_group` as stp_id_tax_rules_group, stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency, stp.`price` as stp_price, stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type`
                FROM `' . _DB_PREFIX_ . 'category_product` cp
                INNER JOIN `' . _DB_PREFIX_ . 'caissepos_index` ci
                    ON ci.`id_product` = cp.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                    ON stp.`id_product` = ci.`id_product`
                        AND stp.`id_product_attribute` = ci.`id_product_attribute`
                        AND stp.`id_store` = ' . (int) $idStore . '
                        AND stp.`id_shop` = ' . (int) $idShop . '
                    WHERE ci.`id_shop` = ' . (int) $idShop .
                    ' AND ci.`id_lang` = ' . (int) $idLang .
                    ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
                    ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
                    ' AND CONCAT_WS("-",ci.`id_product`,ci.`id_product_attribute`) IN ("' . join('","', $aIdProduct) . '") ' .
                        ' GROUP BY ci.`id_product`';

        return Db::getInstance()->executeS($sql);
    }

    public function getTaxCollectionByProductId($idProduct, $idProductAttribute, $idShop, $idLang)
    {
        $sql = 'SELECT ci.`tax_collection`
                FROM `' . _DB_PREFIX_ . 'caissepos_index` ci
                WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                ' AND ci.`id_product` = ' . (int) $idProduct .
                ' AND ci.`id_product_attribute` = ' . (int) $idProductAttribute .
                    ' GROUP BY ci.`id_product`';

        return Db::getInstance()->getValue($sql);
    }

    public function searchProduct($sKeyword, $idShop, $idStore, $idLang, $idEmployee, $active = 2, $availableForOrder = 2)
    {
        $idLang = $this->getLangOverride($idShop, $idLang);

        $sSearch = trim($sKeyword);

        if (empty($sSearch)) {
            return false;
        }

        $sProdLike = $sSupRefLike = $sRefLike = '';

        $words = explode(' ', $sSearch);
        for ($w = 0; $w < count($words); $w++) {

            if (!empty($words[$w])) {
                $sProdLike .= ' AND ci.`name` LIKE "%' . pSQL($words[$w]) . '%"';
                $sSupRefLike .= ' AND ci.`supplier_reference` LIKE "' . pSQL($words[$w]) . '%"';
                $sRefLike .= ' AND ci.`reference` LIKE "' . pSQL($words[$w]) . '%"';
            }
        }

        $sqlProdLike   = ltrim($sProdLike, ' AND');
        $sqlSupRefLike = ltrim($sSupRefLike, ' AND');
        $sqlRefLike    = ltrim($sRefLike, ' AND');

        $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`id_category_default`, ci.`extratype`, ci.`condition`,
                dt.type as decimalunit,
                fa.`id_product` as isfavorite,
                stp.`id_tax_rules_group` as stp_id_tax_rules_group, stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency, stp.`price` as stp_price, stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type`
                FROM  `' . _DB_PREFIX_ . 'caissepos_index` ci
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_favorites` fa
                    ON fa.`id_product` = ci.`id_product`
                        AND fa.`id_product_attribute` = ci.`id_product_attribute`
                        AND fa.`id_store` = ' . (int) $idStore . '
                        AND fa.`id_shop` = ' . (int) $idShop . '
                        AND fa.`id_employee` = ' . (int) $idEmployee . '
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                    ON stp.`id_product` = ci.`id_product`
                        AND stp.`id_product_attribute` = ci.`id_product_attribute`
                        AND stp.`id_store` = ' . (int) $idStore . '
                        AND stp.`id_shop` = ' . (int) $idShop . '
                WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                    ' AND ((' . $sqlProdLike .
                    ') OR (' . $sqlSupRefLike .
                    ') OR (' . $sqlRefLike . '))' .
                    ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
                    ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
                    ' GROUP BY ci.`id_product`, ci.`id_product_attribute` ORDER BY name ASC LIMIT 0, 60';

        $aRes = Db::getInstance()->executeS($sql);

        if (empty($aRes)) {
            return self::checkIndexerStatus();
        }

        /* ADV BARCODE */
        $aResults = $this->setAdvancedBarcodeProperties($aRes);
        /* END - ADV BARCODE */

        return $aResults;
    }

    /* ADV BARCODE */
    private function setAdvancedBarcodeProperties($aProducts)
    {
        $SC_BARCODE_ADV_READER = (int) SoraposConfiguration::get('SC_BARCODE_ADV_READER');

        if ($SC_BARCODE_ADV_READER > 0) {
            $aParams = SoraposConfiguration::getMultipleParameters(['SC_BAREADER_PRODMAPPING', 'SC_BAREADER_PRICECONVERT', 'SC_BAREADER_PRICEROUND']);

            foreach ($aProducts as &$p) {
                $identifier = $aParams['SC_BAREADER_PRODMAPPING'];
                if (!empty($p[$identifier])) {
                    $aOutBarcode = $this->parseBarcodeForReading($p[$identifier], $identifier, false, $p['id_product'], $p['id_product_attribute']);
                    $p           = $this->assignBarcodeParameters($aOutBarcode, $identifier, $p, $aParams);
                }
            }
        }

        return $aProducts;
    }

    private function assignBarcodeParameters($aOutBarcode, $sProductIdentifierType, $product, $aParams)
    {
        if (empty($sProductIdentifierType) || !isset($product[$sProductIdentifierType])) {
            return $product;
        }

        $identifier = $product[$sProductIdentifierType];

        if (isset($aOutBarcode[$identifier]['advbarcode']) &&
            $aOutBarcode[$identifier]['advbarcode'] == 1) {

            if (isset($aOutBarcode[$identifier]['price']) &&
                $aOutBarcode[$identifier]['price'] != 'origin') {
                $final_price = (float) $aOutBarcode[$identifier]['price'] / 100;

                if ((int) $aParams['SC_BAREADER_PRICECONVERT'] === 0) {
                    $aParams['SC_BAREADER_PRICECONVERT'] = 1;
                }

                if ($aParams['SC_BAREADER_PRICEROUND'] == 'roundup') {
                    $price = round(($final_price / $aParams['SC_BAREADER_PRICECONVERT']), 2, PHP_ROUND_HALF_UP);
                } else {
                    $price = round(($final_price / $aParams['SC_BAREADER_PRICECONVERT']), 2, PHP_ROUND_HALF_DOWN);
                }

                $product['barcode_price_tax_incl'] = $price;
            }

            $product['barcode_advanced'] = (int) $aOutBarcode[$identifier]['advbarcode'];

            $product['extratype'] = 'bcread';
            $product['ean13']     = $aOutBarcode[$identifier]['full_ean13'];
        }

        return $product;
    }

    private function parseBarcodeForReading($sBarcode, $sProductIdentifierType = null, $bTouchPrice = true, $idProduct = null, $idProductAttribute = null)
    {
        $aOutBarcode        = [];
        $sProductIdentifier = (string) substr($sBarcode, 0, 7);
        if (empty($sProductIdentifierType)) {
            $sProductIdentifierType = SoraposConfiguration::get('SC_BAREADER_PRODMAPPING');
        }

        if (strlen($sProductIdentifier) == 7) {
            $sql = 'SELECT ci.`id_product`
                FROM  `' . _DB_PREFIX_ . 'caissepos_index` ci
                WHERE ci.`' . pSQL($sProductIdentifierType) . '` = "' . pSQL($sProductIdentifier) . '"';

            if (!empty($idProduct)) {
                $sql .= ' AND ci.`id_product` = ' . (int) $idProduct;
            }

            if (!empty($idProductAttribute)) {
                $sql .= ' AND ci.`id_product_attribute` = ' . (int) $idProductAttribute;
            }

            $sRes = Db::getInstance()->getValue($sql);

            if (!empty($sRes)) {

                if ($bTouchPrice == true) {
                    $sBarcodePrice = (string) substr($sBarcode, 7, 5);

                    if (empty($sBarcodePrice)) {
                        $sBarcodePrice = 'origin';
                    }
                } else {
                    $sBarcodePrice = 'origin';
                }

                $aOutBarcode[$sProductIdentifier] = [
                    'advbarcode' => 1,
                    'identifier' => $sProductIdentifier,
                    'price'      => $sBarcodePrice,
                    'full_ean13' => $sBarcode
                ];

                return $aOutBarcode;
            }
        }

        $aOutBarcode[$sBarcode] = [
            'advbarcode' => 0,
            'identifier' => $sBarcode,
            'price'      => 'origin',
            'full_ean13' => $sBarcode
        ];

        return $aOutBarcode;
    }

    public function searchProductByBarcode($sKeyword, $idShop, $idStore, $idLang, $idEmployee, $active = 2, $availableForOrder = 2)
    {
        $idLang = $this->getLangOverride($idShop, $idLang);

        if (strpos($sKeyword, '*') !== false) {
            $aBarCode = explode('*', $sKeyword);

            if (strpos($aBarCode[0], ',') !== false ||
                strpos($aBarCode[0], '.') !== false) {

                $quantity = (float) $aBarCode[0];
            } else {
                $quantity = (int) $aBarCode[0];
            }

            $sBarCode = $aBarCode[1];
        } else {
            $sBarCode = $sKeyword;
            $quantity = 1;
        }

        $SC_BARCODE_ADV_READER = (int) SoraposConfiguration::get('SC_BARCODE_ADV_READER');

        if ($SC_BARCODE_ADV_READER > 0) {
            $sProductIdentifierType = SoraposConfiguration::get('SC_BAREADER_PRODMAPPING');
            $aOutBarcode            = [];
            if (!is_numeric($sBarCode)) {
                $sBarCodeList = str_replace(array('\n', ';', ' ', '\t'), ',', $sBarCode);
                $aBarCode     = explode(',', trim($sBarCodeList, ','));

                foreach ($aBarCode as $barcode) {
                    $aOutBarcode += $this->parseBarcodeForReading($barcode, $sProductIdentifierType);
                }
            } else {
                $aOutBarcode = $this->parseBarcodeForReading($sBarCode, $sProductIdentifierType);
            }

            if (empty($aOutBarcode)) {
                return false;
            }

            $sUPCList     = '';
            $sBarCodeList = '';
            $sUPCWhere    = '';

            foreach ($aOutBarcode as $barcode) {

                if ($barcode['price'] == 'origin') {
                    $sUPCList .= $barcode['identifier'] . '","';
                } else {
                    $sBarCodeList .= $barcode['identifier'] . '","';
                }
            }

            $sBarCode = trim($sBarCodeList, '",');

            if (!empty($sUPCList)) {
                $sUPC = trim($sUPCList, '",');

                $sUPCWhere = 'ci.`upc` IN ("' . $sUPC . '") OR ci.`isbn` IN ("' . $sUPC . '") OR ci.`ean13` IN ("' . $sUPC . '")';
            }

            $sWhere = '';
            if (!empty($sBarCodeList)) {
                if (!empty($sUPCWhere)) {
                    $sWhere .= ' AND (' . $sUPCWhere . ' OR ';
                } else {
                    $sWhere .= ' AND (';
                }

                $sWhere .= ' ci.`' . pSQL($sProductIdentifierType) . '` IN ("' . $sBarCode . '")';
            } else {
                $sWhere .= ' AND (' . $sUPCWhere;
            }

            $sWhere .= ')';
        } else {

            if (!is_numeric($sBarCode)) {
                $sBarCodeList = str_replace(array('\n', ';', ' ', '\t'), '","', $sBarCode);
                $sBarCode     = trim($sBarCodeList, '",');
            }

            $sWhere = ' AND (ci.`upc` IN ("' . $sBarCode . '") OR ci.`ean13` IN ("' . $sBarCode . '") OR ci.`isbn` IN ("' . $sBarCode . '"))';
        }

        $sql = 'SELECT ci.`id_shop`, ci.`id_product`, ci.`id_product_attribute`,
                ci.`id_lang`, ci.`id_tax_rules_group`, ci.`tax_collection`, ci.`tax_name`, ci.`active`, ci.`name`,
                ci.`ecotax_tax_excl`, ci.`ecotax_tax_collection`, ci.`ecotax_tax_name`,
                ci.`wholesale_price`, ci.`ean13`, ci.`upc`, ci.`isbn`, ci.`reference`, ci.`supplier_name`,
                ci.`supplier_reference`, ci.`image`, ci.`description_short`, ci.`description`, ci.`pack_content`,
                ci.`condition`, fa.`id_product` as isfavorite, ' . $quantity . ' as ean_quantity,
                ci.`id_category_default`, ci.`extratype`,
                dt.type as decimalunit,
                stp.`id_tax_rules_group` as stp_id_tax_rules_group,
                stp.`tax_collection` as stp_tax_collection,
                stp.`id_currency` as stp_id_currency,
                stp.`price` as stp_price,
                stp.`specific` as stp_specific,
                stp.`specific_type` as stp_specific_type, ci.`category_default` as category_default,
                ci.`id_manufacturer` as id_manufacturer, ci.`manufacturer_name` as manufacturer_name,
                cpe.`operation_type`
                FROM  `' . _DB_PREFIX_ . 'caissepos_index` ci
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_product_extra` cpe
                    ON cpe.`id_product` = ci.`id_product` 
                        AND cpe.`id_product_attribute` = ci.`id_product_attribute` 
                        AND cpe.`id_shop` =  ci.`id_shop`
                        AND cpe.`id_lang` = ci.`id_lang`
                LEFT JOIN `' . _DB_PREFIX_ . 'decimal_type` dt
                    ON dt.`id_type` = ci.`id_decimalunit`
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_favorites` fa
                    ON fa.`id_product` = ci.`id_product`
                        AND fa.`id_product_attribute` = ci.`id_product_attribute`
                        AND fa.`id_store` = ' . (int) $idStore . '
                        AND fa.`id_shop` = ' . (int) $idShop . '
                        AND fa.`id_employee` = ' . (int) $idEmployee . '
                LEFT JOIN `' . _DB_PREFIX_ . 'caissepos_store_price` stp
                    ON stp.`id_product` = ci.`id_product`
                        AND stp.`id_product_attribute` = ci.`id_product_attribute`
                        AND stp.`id_store` = ' . (int) $idStore . '
                        AND stp.`id_shop` = ' . (int) $idShop . '
                WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                    $sWhere .
                    ($active < 2 ? ' AND ci.`active` = ' . (int) $active : '') .
                    ($availableForOrder < 2 ? ' AND ci.`available_for_order` = ' . (int) $availableForOrder : '') .
                    ' GROUP BY ci.`id_product`, ci.`id_product_attribute` ORDER BY name ASC LIMIT 0, 150';

        $aRes = Db::getInstance()->ExecuteS($sql);

        if (empty($aRes)) {
            return self::checkIndexerStatus();
        }

        if ($SC_BARCODE_ADV_READER > 0) {
            if (!empty($aOutBarcode)) {
                $SC_BARCODE_ADV_READER = (int) SoraposConfiguration::get('SC_BARCODE_ADV_READER');

                if ($SC_BARCODE_ADV_READER > 0) {
                    $aParams = SoraposConfiguration::getMultipleParameters(['SC_BAREADER_PRODMAPPING', 'SC_BAREADER_PRICECONVERT', 'SC_BAREADER_PRICEROUND']);

                    foreach ($aRes as &$p) {
                        $identifier = $aParams['SC_BAREADER_PRODMAPPING'];
                        if (!empty($p[$identifier])) {
                            $p = $this->assignBarcodeParameters($aOutBarcode, $identifier, $p, $aParams);
                        }
                    }
                }
            }
        }

        return $aRes;
    }

    /* END - ADV BARCODE */

    private function checkIndexerStatus()
    {
        $sql = 'SELECT `id_product` FROM `' . _DB_PREFIX_ . 'caissepos_index`';

        $checkTable = Db::getInstance()->getValue($sql);
        if (empty($checkTable)) {
            return 'noindex';
        }
    }

    private function getPackItems($idProduct, $idLang)
    {
        $aItems    = Pack::getItems($idProduct, $idLang);
        $aItemList = [];
        foreach ($aItems as $iItem) {
            $aItemList[] = array(
                'id_product_item'           => (int) $iItem->id,
                'id_product_attribute_item' => (isset($iItem->id_pack_product_attribute) ? (int) $iItem->id_pack_product_attribute : 0),
                'quantity'                  => $iItem->pack_quantity,
                'name'                      => $iItem->name,
                'condition'                 => $iItem->condition
            );
        }

        return $aItemList;
    }

    private function getLangOverride($idShop, $idOriginalLang)
    {
        $idLang = 0;
        if ((int) Configuration::get('SC_DEFAULT_SHOP_LANG') > 0) {
            $idLang = (int) Configuration::get('PS_LANG_DEFAULT', null, null, (int) $idShop);

            if (empty($idLang)) {
                $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
            }
        }

        if (empty($idLang)) {
            $idLang = (int) $idOriginalLang;
        }

        return $idLang;
    }

    private function getExtraType($idProduct, $idProductAttribute, $idShop)
    {
        $sExtraType = '';
        if ($this->sw_reservation == true) {
            $hasReservation = SwReservation::getReservations((int) $idProduct, (int) $idShop, true);

            if (!empty($hasReservation)) {
                return 'resa';
            }
        }

        if ($this->swvirtualwallet == true) {
            $iVirtualWallet = Module::getInstanceByName('swvirtualwallet');
            $plan           = $iVirtualWallet->getPlanByProductId((int) $idProduct);

            if (isset($plan['availability']) && !empty($plan['availability'])) {
                return 'virw';
            }
        }

        $pm_advancedpackValid = false;
        if ($this->pm_advancedpack == true) {
            $pm_advancedpack = Module::getInstanceByName('pm_advancedpack');

            if (Validate::isLoadedObject($pm_advancedpack)) {
                $pm_advancedpackValid = true;
            }
        }

        if ($pm_advancedpackValid == true) {
            $mValidPack = AdvancedPack::isValidPack($idProduct);

            if (!empty($mValidPack)) {
                return 'advp';
            }
        }

        if ($this->swproductlocation == true) {
            $res = SoraposLocationModule::getInstance()->countProductLocation($idProduct, $idProductAttribute);

            if (!empty($res)) {
                return 'pslo';
            }
        }

        return $sExtraType;
    }

    public static function getProductImageURL($idProduct, $idProductAttribute, $idShop, $idLang)
    {
        $sql = 'SELECT ci.`image`
                FROM  `' . _DB_PREFIX_ . 'caissepos_index` ci
                WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                ' AND ci.`id_product` = ' . (int) $idProduct .
                ' AND ci.`id_product_attribute` = ' . (int) $idProductAttribute;

        return Db::getInstance()->getValue($sql);
    }

    public static function getProductIdCategoryDefault($idProduct, $idProductAttribute, $idShop, $idLang)
    {
        $sql = 'SELECT ci.`id_category_default`
                FROM  `' . _DB_PREFIX_ . 'caissepos_index` ci
                WHERE ci.`id_shop` = ' . (int) $idShop .
                ' AND ci.`id_lang` = ' . (int) $idLang .
                ' AND ci.`id_product` = ' . (int) $idProduct .
                ' AND ci.`id_product_attribute` = ' . (int) $idProductAttribute;

        return (int) Db::getInstance()->getValue($sql);
    }
}
