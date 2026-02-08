<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposStock
 */
class SoraposStock
{

    private static $instance = null;
    private $SCDecReason;
    private $SCIncReason;
    private $DecimalModule;
    private $StockDisabled;

    public static function getInstance()
    {
        if (is_null(self::$instance)) {

            self::$instance = new SoraposStock();
        }

        return self::$instance;
    }

    public function __construct()
    {
        $this->SCDecReason   = (int) Configuration::get('PS_STOCK_CUSTOMER_ORDER_REASON');
        $this->SCIncReason   = (int) Configuration::get('PS_STOCK_MVT_INC_REASON_DEFAULT');
        $this->DecimalModule = (SoraposTools::isInstalled('sw_decimalquantity') ? true : false);
        $this->StockDisabled = (int) SoraposConfiguration::get('DISABLE_STOCK');
    }

    public function getQuantityAvailableByProductId($idShop, $idWarehouse, $idProduct, $idProductAttribute,
        $SC_WAREHOUSE_SEARCH_ID) {
        $StockAvailable = 0;
        $bSimpleStock   = true;

        if (Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT') == 1 &&
            StockAvailable::dependsOnStock((int) $idProduct)) {

            if (!empty($idShop)) {

                $sAdvancedStockManagement = (int) $this->getAdvancedStockManagement($idProduct, $idShop);
            } else {

                $iProduct                 = new Product((int) $idProduct);
                $sAdvancedStockManagement = (int) $iProduct->advanced_stock_management;
                unset($iProduct);
            }

            if ($sAdvancedStockManagement == 1) {

                $manager = StockManagerFactory::getManager();

                if (!empty($idWarehouse) && Warehouse::exists($idWarehouse) && $manager != null) {

                    if ((int) $SC_WAREHOUSE_SEARCH_ID == 1) {

                        //Check si le produit existe dans l'entrepot en cours
                        $bIsInCurWareHouse = $this->checkProductExistByWarehouseId($idProduct, $idProductAttribute,
                            $idWarehouse);

                        //Si le produit n'existe PAS dans l'entrepot en cours
                        //alors on va chercher le 1er id entrepot disponible ou le produit est stocké
                        if ($bIsInCurWareHouse == false) {

                            $idWarehouse = $this->getDefaultWarehouseIdByProductId($idProduct, $idProductAttribute);
                        }

                        if (!empty($idWarehouse)) {

                            $bSimpleStock = false;
                        }
                    } else {

                        $bSimpleStock = false;
                    }
                }
            }
        }

        if ($bSimpleStock === true) {

            $StockAvailable = StockAvailable::getQuantityAvailableByProduct((int) $idProduct, $idProductAttribute,
                $idShop);
        } else {

            $StockAvailable = $manager->getProductRealQuantities((int) $idProduct, (int) $idProductAttribute,
                $idWarehouse, true);
        }

        return $StockAvailable;
    }

    private function getAdvancedStockManagement($idProduct, $idShop)
    {
        $sql = 'SELECT `advanced_stock_management`
                FROM `' . _DB_PREFIX_ . 'product_shop`
                WHERE `id_product` = ' . (int) $idProduct . '
                AND `id_shop` = ' . (int) $idShop;

        if ($advStock = (int) Db::getInstance()->getValue($sql)) {

            return $advStock;
        } else {

            $sql = 'SELECT `advanced_stock_management`
                    FROM `' . _DB_PREFIX_ . 'product`
                    WHERE `id_product` = ' . (int) $idProduct;

            return (int) Db::getInstance()->getValue($sql);
        }
    }

    private function checkProductExistByWarehouseId($idProduct, $idProductAttribute, $idWarehouse)
    {
        $sql = 'SELECT `id_warehouse_product_location`
				FROM `' . _DB_PREFIX_ . 'warehouse_product_location`
				WHERE `id_warehouse`=' . (int) $idWarehouse . '
				AND `id_product`=' . (int) $idProduct .
            (!empty($idProductAttribute) ? ' AND `id_product_attribute`=' . (int) $idProductAttribute : '');

        return (bool) Db::getInstance()->getValue($sql);

    }

    private function getDefaultWarehouseIdByProductId($idProduct, $idProductAttribute)
    {

        $sql = 'SELECT `id_warehouse`
                FROM `' . _DB_PREFIX_ . 'warehouse_product_location`
                WHERE `id_product`=' . (int) $idProduct .
            (!empty($idProductAttribute) ? ' AND `id_product_attribute`=' . (int) $idProductAttribute : '') . '
                ORDER BY `id_warehouse` ASC';

        return (int) Db::getInstance()->getValue($sql);
    }

    public function addIdOrderToStockMovement($idDocumentGroup, $idOrder, $advStock = 0)
    {
        $sql = 'SELECT *
                FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt_sync
                WHERE id_document_group = ' . (int) $idDocumentGroup;

        $aIdMvt = Db::getInstance()->executeS($sql);

        if (empty($aIdMvt)) {
            return false;
        }

        if ($advStock == 1) {
            if (empty($idOrder)) {
                return true;
            }

            foreach ($aIdMvt as $m) {
                Db::getInstance()->update('stock_mvt', array(
                    'id_order' => (int) $idOrder
                ), 'id_stock_mvt = ' . (int) $m['id_stock_mvt']);
            }

        } else {
       //     Db::getInstance()->delete('caissepos_stock_mvt', 'id_document_group = ' . (int) $idDocumentGroup);
        }

        return true;
    }

    public function setMovement($idDocument, $idDocumentGroup, $idProduct, $idProductAttribute, $idMvt, $quantity, $source, $sDateAdd)
    {

        $sql = 'SELECT id_document
                FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt
                WHERE id_document = ' . (int) $idDocument .
        ' AND id_product = ' . (int) $idProduct .
        ' AND id_product_attribute = ' . (int) $idProductAttribute .
        ' AND id_stock_mvt = ' . (int) $idMvt;
        $exist = (int) Db::getInstance()->getValue($sql);

        if (!empty($exist)) {
            if (is_null($idMvt)) {
                $sql = 'UPDATE ' . _DB_PREFIX_ . 'caissepos_stock_mvt
                        SET quantity = quantity + ' . (int) $quantity . '
                        WHERE id_document = ' . (int) $idDocument .
                ' AND id_product = ' . (int) $idProduct .
                ' AND id_product_attribute = ' . (int) $idProductAttribute .
                    ' AND id_stock_mvt = 0';

                Db::getInstance()->execute($sql);
            }
            return true;
        }

        Db::getInstance()->insert('caissepos_stock_mvt', array(
            'id_document'          => (int) $idDocument,
            'id_document_group'    => (int) $idDocumentGroup,
            'id_product'           => (int) $idProduct,
            'id_product_attribute' => (int) $idProductAttribute,
            'id_stock_mvt'         => (int) $idMvt,
            'quantity'             => (int) $quantity,
            'source'               => pSQL($source),
            'date_add'             => pSQL($sDateAdd)
        ), false, true, Db::REPLACE);
    }

    public function updateStock($sDateAdd, $idDocument, $sDocumentNumber, $idDocumentGroup, $idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse = null, $idProductAttribute = null)
    {
        if (!empty($this->StockDisabled)) {
            return true;
        }

        $bSimpleStock = true;
        if (Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT') == 1 && StockAvailable::dependsOnStock((int) $idProduct)) {

            $sAdvancedStockManagement = (int) $this->getAdvancedStockManagement($idProduct, $idShop);

            if ($sAdvancedStockManagement == 1) {
                $bSimpleStock = false;
                if ($way == 'up') {
                    $sql = 'SELECT scm.id_stock_mvt, m.price_te, s.id_warehouse, m.id_stock, scm.quantity
                            FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt scm
                            INNER JOIN  ' . _DB_PREFIX_ . 'stock_mvt m ON m.id_stock_mvt = scm.id_stock_mvt
                            INNER JOIN  ' . _DB_PREFIX_ . 'stock s ON m.id_stock = s.id_stock
                            WHERE scm.id_document = ' . (int) $idDocument .
                    ' AND scm.id_product = ' . (int) $idProduct .
                    ' AND scm.id_product_attribute = ' . (int) $idProductAttribute .
                        ' AND scm.source = "prestashop" ORDER BY scm.id_stock_mvt DESC';

                    $aRes        = Db::getInstance()->executeS($sql);
                    $aMvts       = [];
                    $tmpQuantity = $quantity;

                    if (!empty($aRes)) {
                        foreach ($aRes as $r) {

                            if ($r['quantity'] <= $tmpQuantity) {
                                $r['doDelete']             = true;
                                $r['remain_qty']           = 0;
                                $aMvts[$r['id_stock_mvt']] = $r;
                                $tmpQuantity -= $r['quantity'];

                            } elseif ($r['quantity'] > $tmpQuantity) {
                                $r['remain_qty']           = $r['quantity'] - $tmpQuantity;
                                $r['quantity']             = $tmpQuantity;
                                $r['doDelete']             = false;
                                $aMvts[$r['id_stock_mvt']] = $r;
                                $tmpQuantity               = 0;
                            }

                            if ($tmpQuantity == 0) {
                                break;
                            }
                        }

                        if (!empty($aMvts)) {
                            foreach ($aMvts as $m) {
                                $_POST['sccaptureVars'] = '';
                                $this->updateQuantity($idProduct, $m['quantity'], $idShop, $m['id_warehouse'], $idEmployee, $way, $findFirstWarehouse, $idProductAttribute);
                                $aIdMvt = explode(',', trim($_POST['sccaptureVars'], ','));
                                if (!empty($aIdMvt)) {
                                    $aIdMvt = array_unique($aIdMvt);
                                    unset($_POST['sccaptureVars']);
                                    if (!empty($aIdMvt)) {
                                        Db::getInstance()->update('stock_mvt', array(
                                            'price_te' => $m['price_te']
                                        ), 'id_stock_mvt IN (' . join(',', $aIdMvt) . ')');

                                        foreach ($aIdMvt as $idmvt) {
                                            Db::getInstance()->insert('caissepos_stock_mvt_sync', [
                                                'id_stock_mvt'    => $idmvt,
                                                'id_document_group' => $idDocumentGroup
                                            ]);
                                        }
                                    }
                                }

                                if ($m['doDelete']) {
                                    Db::getInstance()->delete('caissepos_stock_mvt', 'id_stock_mvt = ' . (int) $m['id_stock_mvt']);
                                } else {
                                    Db::getInstance()->update('caissepos_stock_mvt', array(
                                        'quantity' => $m['remain_qty']
                                    ), 'id_stock_mvt = ' . (int) $m['id_stock_mvt']);
                                }
                            }
                        }
                    }
                    return true;

                } else {

                    $_POST['sccaptureVars'] = '';
                    $this->updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse, $idProductAttribute);

                    $aIdMvt = explode(',', trim($_POST['sccaptureVars'], ','));
                    if (empty($aIdMvt) || (isset($aIdMvt[0]) && empty($aIdMvt[0]))) {
                        return false;
                    }

                    $aIdMvt = array_unique($aIdMvt);
                    unset($_POST['sccaptureVars']);

                    if (!empty($aIdMvt)) {
                        $sql = 'SELECT m.id_stock_mvt, m.physical_quantity
                            FROM ' . _DB_PREFIX_ . 'stock_mvt m
                            WHERE m.id_stock_mvt IN (' . join(',', $aIdMvt) . ')';

                        $aIdMvts = Db::getInstance()->executeS($sql);
                        if (!empty($aIdMvts)) {
                            foreach ($aIdMvts as $mvt) {
                                $this->setMovement($idDocument, $idDocumentGroup, $idProduct, $idProductAttribute, $mvt['id_stock_mvt'], $mvt['physical_quantity'], 'prestashop', $sDateAdd);
                                Db::getInstance()->insert('caissepos_stock_mvt_sync', [
                                    'id_stock_mvt'    => $mvt['id_stock_mvt'],
                                    'id_document_group' => $idDocumentGroup
                                ]);
                            }
                        }
                    }

                    return true;
                }
            }
        }

        // STOCK SIMPLE ONLY
        if ($bSimpleStock == true) {
            if ($way == 'up') {
                $this->updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse, $idProductAttribute);
            } else {
                $this->updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse, $idProductAttribute);
                $this->setMovement($idDocument, $idDocumentGroup, $idProduct, $idProductAttribute, null, $quantity, 'prestashop', $sDateAdd);
            }
        }
    }

    public function updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse,
        $idProductAttribute = null, $idOrder = null, $idStore = null, $sDocumentNumber = null, $idDocumentGroup = null) {
        if (!empty($this->StockDisabled)) {
            return true;
        }

        $advStock      = (int) Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT');
        $dependOnStock = StockAvailable::dependsOnStock((int) $idProduct);

        if ($way == 'down') {
            if (!empty($idDocumentGroup)) {
                $added = $this->addIdOrderToStockMovement($idDocumentGroup, $idOrder, $advStock);
                if ($added == true) {
                    return true;
                }
            }
        }

        $return = 0;

        if (!empty($idWarehouse) && $advStock == 1 && !empty($dependOnStock)) {
            if (!empty($idStore)) {
                $STOCK_MOVEMENT_DEC = (int) SoraposConfiguration::get('STOCK_MOVEMENT_DEC', (int) $idStore);
                $STOCK_MOVEMENT_INC = (int) SoraposConfiguration::get('STOCK_MOVEMENT_INC', (int) $idStore);

                if (!empty($STOCK_MOVEMENT_DEC)) {
                    $this->SCDecReason = $STOCK_MOVEMENT_DEC;
                }

                if (!empty($STOCK_MOVEMENT_INC)) {
                    $this->SCIncReason = $STOCK_MOVEMENT_INC;
                }
            }

            $sAdvancedStockManagement = $this->getAdvancedStockManagement($idProduct, $idShop);

            if ($sAdvancedStockManagement == 1) {

                //Check si le produit existe dans l'entrepot en cours
                $bIsInCurWareHouse = $this->checkProductExistByWarehouseId($idProduct, $idProductAttribute, $idWarehouse);

                if (!Pack::isPack((int) $idProduct) && (int) $findFirstWarehouse == 1 && $way == 'down') {

                    //Si le produit n'existe PAS dans l'entrepot en cours et qu'on est pas en mode retour
                    //alors on va chercher le 1er id entrepot disponible ou le produit est stocké
                    if ($bIsInCurWareHouse == false) {

                        $idWarehouse = $this->getDefaultWarehouseIdByProductId($idProduct, $idProductAttribute);
                    }
                }

                //Si on a un idWarehouse alors on mets a jour le stock
                if (!empty($idWarehouse)) {

                    $return = $this->updateAdvancedStock($idProduct, $quantity, $idWarehouse, $idEmployee, $way,
                        $idProductAttribute, $idOrder, $idShop);
                }
            }
        } elseif (Pack::isPack((int) $idProduct) && !empty($idWarehouse) && $advStock == 1) {
            // Si le pack n'est pas géré par les stocks avancés, mais que les items sont en stock avancés
            $manager = StockManagerFactory::getManager();

            if ($this->warehouseExists($idWarehouse) && $manager != null) {

                $iWarehouse = new Warehouse($idWarehouse);
                $iEmployee  = new Employee((int) $idEmployee);

                $this->context           = Context::getContext();
                $this->context->employee = $iEmployee;
                $this->updatePackQuantities($manager, $iWarehouse, $iEmployee, $idOrder, $idProduct, $idProductAttribute, $way, $quantity, $idShop);
            }
        }

        if ((!empty($dependOnStock) && !Pack::isPack((int) $idProduct)) || empty($dependOnStock)) {

            if (($way == 'down' && $quantity > 0) || ($way == 'up' && $quantity < 0)) {
                $quantity = $quantity * (-1);
            }

            if ($way == 'up' && $quantity < 0) {
                $quantity = $quantity * (-1);
            }

            if ($this->DecimalModule == true) {

                $quantity = (float) $quantity;
            } else {

                $quantity = (int) $quantity;
            }

            /* Execution du Hook Prestashop "actionUpdateQuantity" pour actualiser les quantités des flux MarketPlace (Ebay,Amazon,FNAC,etc.)
            Fait par StockAvailable::updateQuantity */

            StockAvailable::updateQuantity((int) $idProduct, $idProductAttribute, $quantity, $idShop);
            $return = true;
        }

        if ($advStock == 1 && !empty($dependOnStock)) {
            // synchronizes
            StockAvailable::synchronize((int) $idProduct);
        }

        return $return;
    }

    private function removeProduct($iManager, $quantity, $idProduct, $idProductAttribute, $iWarehouse, $sReason,
        $idOrder, $iEmployee = null) {

        $cParams = SoraposTools::getNumberOfParameters('StockManager', 'removeProduct');

        if ($cParams > 7) {

            return $iManager->removeProduct($idProduct, $idProductAttribute, $iWarehouse, $quantity, $sReason, true,
                (int) $idOrder, 0, $iEmployee);
        } else {
            return $iManager->removeProduct($idProduct, $idProductAttribute, $iWarehouse, $quantity, $sReason, true,
                (int) $idOrder);
        }
    }

    private function updatePackQuantities($manager, $iWarehouse, $iEmployee, $idOrder, $idProduct, $idProductAttribute, $way, $quantity, $idShopReturn, $price_te = 0)
    {
        if ($way == 'down') {
            $product       = new Product((int) $idProduct);
            $dependOnStock = StockAvailable::dependsOnStock((int) $idProduct);

            $PS_PACK_STOCK_TYPE = (int) Configuration::get('PS_PACK_STOCK_TYPE');

            if ($product->pack_stock_type == 3) {
                $product->pack_stock_type = $PS_PACK_STOCK_TYPE;
            }

            /*
             * Decrement des produits du pack (1)  ($product->pack_stock_type == 2 fait par le mouvement global si pack parent dépend du stock avancé)
             */
            if ($product->pack_stock_type == 1 || ($product->pack_stock_type == 2/*&& !$dependOnStock*/)) {

                $PS_LANG_DEFAULT = (int) Configuration::get('PS_LANG_DEFAULT', null, null, $idShopReturn);

                $pack_products = Pack::getItems((int) $idProduct, $PS_LANG_DEFAULT);

                foreach ($pack_products as $pack_product) {
                    if ($pack_product->advanced_stock_management == 1) {

                        /*
                         * Force la synchronisation des stocks simple avant de manipuler les packs
                         */
                        $aPacks = Pack::getPacksContainingItem(
                            $pack_product->id,
                            $pack_product->id_pack_product_attribute,
                            $PS_LANG_DEFAULT
                        );

                        foreach ($aPacks as $pack) {
                            StockAvailable::synchronize($pack->id);
                        }
                        /*
                         * END - Force la synchronisation des stocks simple avant de manipuler les packs
                         */

                        $this->removeProduct($manager, $pack_product->pack_quantity * $quantity, $pack_product->id,
                            $pack_product->id_pack_product_attribute, $iWarehouse, $this->SCDecReason,
                            (int) $idOrder, $iEmployee, true);
                    }
                }
            }

            /* Decrement du pack Parent */
            if ($product->pack_stock_type == 0/*|| $product->pack_stock_type == 2*/) {
                if ($product->advanced_stock_management == 1) {
                    if ($dependOnStock) {
                        $bReturn = $this->removeProduct($manager, $quantity, $idProduct, $idProductAttribute, $iWarehouse,
                            $this->SCDecReason, (int) $idOrder, $iEmployee, true);

                        return $bReturn;
                    }
                }

                return true;
            }

            return true;
        } else {
            $PS_PACK_STOCK_TYPE = (int) Configuration::get('PS_PACK_STOCK_TYPE');
            if ((int) $idOrder > 0) {   
                $product            = new Product((int) $idProduct);

                if ($product->pack_stock_type == 3) {
                    $product->pack_stock_type = $PS_PACK_STOCK_TYPE;
                }

                /*
                 * Increment des produits du pack ou les 2
                 */
                if ($product->pack_stock_type == 1 || $product->pack_stock_type == 2) {

                    $pack_products = Pack::getItems((int) $idProduct,
                        Configuration::get('PS_LANG_DEFAULT', null, null, $idShopReturn));

                    foreach ($pack_products as $pack_product) {
                        if ($pack_product->advanced_stock_management == 1) {
                            $mvts = StockMvt::getNegativeStockMvts($idOrder, $pack_product->id,
                                $pack_product->id_pack_product_attribute,
                                $pack_product->pack_quantity * $quantity, $iWarehouse->id);

                            if (!empty($mvts)) {
                                foreach ($mvts as $mvt) {
                                    $manager->addProduct($pack_product->id, 0,
                                        new Warehouse($mvt['id_warehouse']), $pack_product->pack_quantity * $quantity,
                                        $this->SCIncReason, $mvt['price_te'], true, null);
                                }
                            }
                        }
                    }
                }

                /* Increment du pack Parent */
                if ($product->pack_stock_type == 0 || $product->pack_stock_type == 2) {
                    if ($product->advanced_stock_management == 1) {
                        $dependOnStock = StockAvailable::dependsOnStock((int) $idProduct);
                        if ($dependOnStock) {
                            $mvts = StockMvt::getNegativeStockMvts($idOrder, $idProduct, $idProductAttribute, $quantity, $iWarehouse->id);
                            if (!empty($mvts)) {
                                foreach ($mvts as $mvt) {
                                    $manager->addProduct($idProduct, $idProductAttribute, $iWarehouse,
                                        $quantity, $this->SCIncReason, $mvt['price_te'], true, null);
                                }
                            }
                        }
                    }
                }

                return true;
            } else {
                $product = new Product((int) $idProduct);

                if ($product->pack_stock_type == 3) {
                    $product->pack_stock_type = $PS_PACK_STOCK_TYPE;
                }

                /*
                 * Increment des produits du pack ou les 2
                 */
                if ($product->pack_stock_type == 1 || $product->pack_stock_type == 2) {

                    $pack_products = Pack::getItems((int) $idProduct,
                        Configuration::get('PS_LANG_DEFAULT', null, null, $idShopReturn));
                    foreach ($pack_products as $pack_product) {

                        if ($pack_product->advanced_stock_management == 1) {
                            $manager->addProduct($pack_product->id, 0, $iWarehouse,
                                $pack_product->pack_quantity * $quantity, $this->SCIncReason, (float) $price_te,
                                true, null);
                        }
                    }
                }

                /* Increment du pack Parent */
                if ($product->pack_stock_type == 0 || $product->pack_stock_type == 2) {
                    if ($product->advanced_stock_management == 1) {
                        $dependOnStock = StockAvailable::dependsOnStock((int) $idProduct);
                        if ($dependOnStock) {
                            return $manager->addProduct($idProduct, $idProductAttribute, $iWarehouse, $quantity,
                                $this->SCIncReason, (float) $price_te, true, null);
                        }
                    }
                }

                return true;
            }
        }
    }

    private function updateAdvancedStock($idProduct, $quantity, $idWarehouse, $idEmployee, $way,
        $idProductAttribute = null, $idOrder = null, $idShopReturn = null) {

        $manager = StockManagerFactory::getManager();

        if ($this->warehouseExists($idWarehouse) && $manager != null) {

            $iWarehouse = new Warehouse($idWarehouse);
            $iEmployee  = new Employee((int) $idEmployee);

            $this->context           = Context::getContext();
            $this->context->employee = $iEmployee;

            if ($this->DecimalModule == true) {

                $quantity = (float) abs($quantity);
            } else {

                $quantity = (int) abs($quantity);
            }

            if ($way == 'down') {

                $TotalPhysical = $this->getProductPhysicalQuantities($idProduct, $idProductAttribute,
                    array($idWarehouse), true);

                if ($TotalPhysical > 0 && $TotalPhysical < $quantity) {
                    /* On enleve toutes le quantités physique si les quantités vendus sont supérieures ou égale au physique */
                    $quantity = $TotalPhysical;
                }

                if (Pack::isPack((int) $idProduct)) {

                    return $this->updatePackQuantities($manager, $iWarehouse, $iEmployee, $idOrder, $idProduct, $idProductAttribute, $way, $quantity, $idShopReturn);
                } else {

                    $bReturn = $this->removeProduct($manager, $quantity, $idProduct, $idProductAttribute, $iWarehouse,
                        $this->SCDecReason, (int) $idOrder, $iEmployee);

                    return $bReturn;
                }
                return false;
            } else {
                if ((int) $idOrder > 0) {

                    /* Gestion des packs */
                    if (Pack::isPack((int) $idProduct)) {
                        return $this->updatePackQuantities($manager, $iWarehouse, $iEmployee, $idOrder, $idProduct, $idProductAttribute, $way, $quantity, $idShopReturn);
                    }

                    $mvts = StockMvt::getNegativeStockMvts((int) $idOrder, $idProduct, $idProductAttribute, $quantity, $idWarehouse);
                    if (!empty($mvts)) {
                        foreach ($mvts as $mvt) {
                            $manager->addProduct($idProduct, $idProductAttribute, $iWarehouse, $quantity,
                                $this->SCIncReason, $mvt['price_te'], true, null);
                        }
                    }

                    return true;
                } else {

                    $PS_PACK_STOCK_TYPE = (int) Configuration::get('PS_PACK_STOCK_TYPE');

                    $price_te = $this->getLastPriceTE($idProduct, $idProductAttribute, $idWarehouse);

                    /* Gestion des packs */
                    if (Pack::isPack((int) $idProduct)) {
                        return $this->updatePackQuantities($manager, $iWarehouse, $iEmployee, $idOrder, $idProduct, $idProductAttribute, $way, $quantity, $idShopReturn, $price_te);
                    }

                    $bReturn = $manager->addProduct($idProduct, $idProductAttribute, $iWarehouse, $quantity,
                        $this->SCIncReason, (float) $price_te, true, null);

                    $this->synchronizePack($manager, $idProduct, $idProductAttribute, $PS_PACK_STOCK_TYPE,
                        $this->SCIncReason, true, $iWarehouse);

                    return $bReturn;
                }
            }
        }
    }

    private function synchronizePack($manager, $id_product, $id_product_attribute, $PS_PACK_STOCK_TYPE,
        $id_stock_mvt_reason, $is_usable, $warehouse) {

        $quantity_in_stock = $this->computeProductQuantityInStock($warehouse, $id_product, $id_product_attribute,
            $is_usable);

        if (Pack::isPacked($id_product, $id_product_attribute)) {

            $packs = Pack::getPacksContainingItem(
                $id_product, $id_product_attribute, (int) Configuration::get('PS_LANG_DEFAULT')
            );

            foreach ($packs as $pack) {

                // Decrease stocks of the pack only if pack is in linked stock mode (option called 'Decrement both')
                if (
                    !((int) $pack->pack_stock_type == 2) &&
                    !(
                        (int) $pack->pack_stock_type == 3 &&
                        (int) $PS_PACK_STOCK_TYPE == 2
                    )
                ) {

                    continue;
                }

                if ($pack->advanced_stock_management == 1) {

                    $product_warehouses = Warehouse::getPackWarehouses($pack->id);

                    $warehouse_stock_found = false;
                    $removedProducts       = array();
                    foreach ($product_warehouses as $product_warehouse) {

                        if (!$warehouse_stock_found) {

                            if (Warehouse::exists($product_warehouse)) {

                                $current_warehouse = new Warehouse($product_warehouse);

                                $TotalPhysical = $this->getProductPhysicalQuantities($pack->id, null,
                                    array($current_warehouse->id), $is_usable);
                                $quantity_delta = $quantity_in_stock - $TotalPhysical;

                                if ($quantity_delta < 0) {

                                    $removedProducts[] = $manager->removeProduct(
                                        $pack->id, null, $current_warehouse, abs($quantity_delta), $this->SCDecReason,
                                        $is_usable, 0, 1);
                                    StockAvailable::synchronize((int) $pack->id);
                                } elseif ($quantity_delta > 0) {

                                    $price_te          = $this->getLastPriceTE($pack->id, null, $current_warehouse->id);
                                    $removedProducts[] = $manager->addProduct($pack->id, null, $current_warehouse,
                                        $quantity_delta, $id_stock_mvt_reason, (float) $price_te, true, null);
                                    StockAvailable::synchronize((int) $pack->id);
                                }

                                // The product was found on this warehouse. Stop the stock searching.
                                $warehouse_stock_found = !empty($removedProducts[count($removedProducts) - 1]);
                            }
                        }
                    }
                }
            }
        }
    }

    private function computeProductQuantityInStock(Warehouse $warehouse, $id_product, $id_product_attribute,
        $shouldHandleUsableQuantity) {
        $physicalProductQuantityInStock = $this->getProductPhysicalQuantities($id_product, $id_product_attribute,
            $warehouse->id, false);
        $usableProductQuantityInStock = $this->getProductUsableQuantities($id_product, $id_product_attribute,
            $warehouse->id);

        $productQuantityInStock = $physicalProductQuantityInStock;

        if ($shouldHandleUsableQuantity) {

            $productQuantityInStock = $usableProductQuantityInStock;
        }

        return (int) $productQuantityInStock;
    }

    private function getLastPriceTE($idProduct, $idProductAttribute, $idWarehouse)
    {
        $sql = 'SELECT `price_te` FROM `' . _DB_PREFIX_ . 'stock`
                WHERE `id_warehouse`=' . (int) $idWarehouse . '
                AND `id_product`=' . (int) $idProduct . '
                AND `id_product_attribute` = ' . (int) $idProductAttribute . '
                ORDER BY `id_stock` DESC';

        $price_te = Db::getInstance()->getValue($sql);

        if ($price_te <= 0) {

            $product = new Product((int) $idProduct);
            if (!empty($idProductAttribute)) {

                $iCombination = new Combination($idProductAttribute);

                if ($iCombination->wholesale_price > 0) {

                    $price_te = $iCombination->wholesale_price;
                } else {

                    $price_te = $product->wholesale_price;
                }

                unset($iCombination);
            } else {
                $price_te = $product->wholesale_price;
            }
        }

        return $price_te;
    }

    private function getProductPhysicalQuantities($id_product, $id_product_attribute, $ids_warehouse = null,
        $usable = false) {
        if (!is_null($ids_warehouse)) {

            // in case $ids_warehouse is not an array
            if (!is_array($ids_warehouse)) {

                $ids_warehouse = array($ids_warehouse);
            }

            // casts for security reason
            $ids_warehouse = array_map('intval', $ids_warehouse);
            if (!count($ids_warehouse)) {

                return 0;
            }
        } else {

            $ids_warehouse = array();
        }

        $query = new DbQuery();
        $query->select('SUM(' . ($usable ? 's.usable_quantity' : 's.physical_quantity') . ')');
        $query->from('stock', 's');
        $query->where('s.id_product = ' . (int) $id_product);
        $query->where('s.id_product_attribute = ' . (int) $id_product_attribute);

        if (count($ids_warehouse)) {

            $query->where('s.id_warehouse IN(' . implode(', ', $ids_warehouse) . ')');
        }

        $quantity = Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue($query);

        if ($this->DecimalModule == true) {

            return (float) $quantity;
        } else {

            return (int) $quantity;
        }
    }

    private function getProductUsableQuantities($id_product, $id_product_attribute, $ids_warehouse = null)
    {
        return $this->getProductPhysicalQuantities($id_product, $id_product_attribute, $ids_warehouse, true);
    }

    private function warehouseExists($id_warehouse)
    {
        $sql = 'SELECT `id_warehouse`
                FROM `' . _DB_PREFIX_ . 'warehouse`
                WHERE `id_warehouse` = ' . (int) $id_warehouse . '
                    AND `deleted` = 0';

        return (int) Db::getInstance()->getValue($sql);
    }
}
