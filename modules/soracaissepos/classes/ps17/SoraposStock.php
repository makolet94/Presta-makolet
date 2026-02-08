<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */
require_once _PS_MODULE_DIR_ . 'soracaissepos/classes/ps17/SymfonyKernelBoot.php';

use PrestaShop\PrestaShop\Adapter\StockManager as StockManagerAdapter;
use PrestaShop\PrestaShop\Core\Stock\StockManager;

if (SoraposTools::isInstalled('advancedstock')) {
    require_once _PS_MODULE_DIR_ . 'advancedstock/classes/Model/AdvancedStockWarehousesProducts.php';
    require_once _PS_MODULE_DIR_ . 'advancedstock/classes/Model/AdvancedStockWarehouses.php';
    require_once _PS_MODULE_DIR_ . 'advancedstock/classes/Model/AdvancedStockStockMovements.php';
}

/**
 * Class SoraposStock for PRESTASHOP 1.7 Only
 */
class SoraposStock
{ 
    private static $instance = null;
    private $PS_ADVANCED_STOCK_MANAGEMENT;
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
        $this->PS_ADVANCED_STOCK_MANAGEMENT = (int) Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT');
        $this->SCDecReason                  = (int) Configuration::get('PS_STOCK_CUSTOMER_ORDER_REASON');
        $this->SCIncReason                  = (int) Configuration::get('PS_STOCK_MVT_INC_REASON_DEFAULT');
        $this->DecimalModule                = (SoraposTools::isInstalled('sw_decimalquantity') ? true : false);
        $this->StockDisabled                = (int) SoraposConfiguration::get('DISABLE_STOCK');
    }

    public function getQuantityAvailableByProductId($idShop, $idWarehouse, $idProduct, $idProductAttribute, $SC_WAREHOUSE_SEARCH_ID)
    {
        if (SoraposTools::isInstalled('ceosadvancedstock')) {

            $params = [
                'id_warehouse' => $idWarehouse,
                'stock'        => 'instock',
                'use_qty_mode' => false,
                'physical'     => false
            ];

            return StockAvailable::getQuantityAvailableByProduct((int) $idProduct, $idProductAttribute, (int) $idShop, $params);
        }

        if (SoraposTools::isInstalled('advancedstock')) {

            $mFindedProduct = AdvancedStockWarehousesProducts::findProduct($idProduct, $idProductAttribute, $idWarehouse);

            if (!empty($mFindedProduct) && is_object($mFindedProduct)) {
                return (int) $mFindedProduct->wi_available_quantity;
            }

            return 0;
        }

        return StockAvailable::getQuantityAvailableByProduct((int) $idProduct, $idProductAttribute, $idShop);
    }

    public function addIdOrderToStockMovement($idDocumentGroup, $idOrder)
    {
        $sql = 'SELECT *
                FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt_sync
                WHERE id_document_group = ' . (int) $idDocumentGroup;

        $aIdMvt = Db::getInstance()->executeS($sql);

        if (empty($aIdMvt)) {
            return false;
        }

        if (empty($idOrder)) {
            return true;
        }

        $ceosmodule = false;
        if (Module::getInstanceByName('ceosadvancedstock')) {
            $ceosmodule = true;
        }

        foreach ($aIdMvt as $m) {
            if ($ceosmodule) {
                Db::getInstance()->update('ceos_stock_mvt', array(
                    'id_order' => (int) $idOrder
                ), 'id_stock_mvt = ' . (int) $m['id_stock_mvt']);
            } else {
                Db::getInstance()->update('stock_mvt', array(
                    'id_order' => (int) $idOrder
                ), 'id_stock_mvt = ' . (int) $m['id_stock_mvt']);
            }
        }

        return true;
    }

    public function setMovement($idDocument, $idDocumentGroup, $idProduct, $idProductAttribute, $idMvt, $quantity, $source, $sDateAdd)
    {
        $sql = 'SELECT id_stock_mvt
                FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt
                WHERE id_document = ' . (int) $idDocument .
            ' AND id_product = ' . (int) $idProduct .
            ' AND id_product_attribute = ' . (int) $idProductAttribute .
            ' AND id_stock_mvt = ' . (int) $idMvt;
        $exist = (int)Db::getInstance()->getValue($sql);

        if (!empty($exist)) {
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
        ));
    }

    public function updateStock($sDateAdd, $idDocument, $sDocumentNumber, $idDocumentGroup, $idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse = null, $idProductAttribute = null)
    {
        if (!empty($this->StockDisabled)) {
            return true;
        }

        if ($way == 'up') {
            if (Module::getInstanceByName('ceosadvancedstock')) {
                $sql = 'SELECT scm.id_stock_mvt, m.price_te, s.id_warehouse, m.id_stock, scm.quantity
                        FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt scm
                        INNER JOIN  ' . _DB_PREFIX_ . 'ceos_stock_mvt m ON m.id_stock_mvt = scm.id_stock_mvt
                        INNER JOIN  ' . _DB_PREFIX_ . 'ceos_stock s ON m.id_stock = s.id_stock
                        WHERE scm.id_document = ' . (int) $idDocument .
                ' AND scm.id_product = ' . (int) $idProduct .
                ' AND scm.id_product_attribute = ' . (int) $idProductAttribute .
                    ' AND scm.source = "ceosadvancedstock" ORDER BY scm.id_stock_mvt DESC';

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
                        $aIDs = [];
                        foreach ($aMvts as $m) {
                            $identifier = $sDocumentNumber . '-' . $m['id_stock_mvt'];
                            $this->updateQuantity($idProduct, $m['quantity'], $idShop, $m['id_warehouse'], $idEmployee, $way, $findFirstWarehouse, $idProductAttribute, null, null, $identifier);
                            $aIDs[] = 'Sora Caisse POS ' . $identifier;
                        }

                        $sql = 'SELECT id_stock_mvt, comment
                                FROM ' . _DB_PREFIX_ . 'ceos_stock_mvt m
                                WHERE m.comment IN ("' . join('","', $aIDs) . '")';

                        $aRes = Db::getInstance()->executeS($sql);

                        if (!empty($aRes)) {
                            foreach ($aRes as $res) {
                                $aCom          = explode('-', $res['comment']);
                                $oldIdStockMvt = end($aCom);
                                if (!isset($aMvts[$oldIdStockMvt])) {
                                    continue;
                                }
                                $aM = $aMvts[$oldIdStockMvt];

                                Db::getInstance()->update('ceos_stock_mvt', array(
                                    'id_stock' => (int) $aM['id_stock'],
                                    'price_te' => $aM['price_te'],
                                    'comment'  => 'Sora Caisse POS ' . pSQL($sDocumentNumber)
                                ), 'id_stock_mvt = ' . (int) $res['id_stock_mvt']);

                                if ($aM['doDelete']) {
                                    Db::getInstance()->delete('caissepos_stock_mvt', 'id_stock_mvt = ' . (int) $oldIdStockMvt);
                                } else {
                                    Db::getInstance()->update('caissepos_stock_mvt', array(
                                        'quantity' => (int) $aM['remain_qty']
                                    ), 'id_stock_mvt = ' . (int) $oldIdStockMvt);
                                }

                            }
                        }
                    }
                }
                return true;
            } else {
                $idWarehouse = 0;

                $sql = 'SELECT scm.id_stock_mvt, m.price_te, scm.quantity
                        FROM ' . _DB_PREFIX_ . 'caissepos_stock_mvt scm
                        INNER JOIN ' . _DB_PREFIX_ . 'stock_mvt m ON m.id_stock_mvt = scm.id_stock_mvt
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
                        foreach ($aMvts as &$m) {
                            $oldIdStockMvt = $m['id_stock_mvt'];
                            $idMvt         = $this->updateQuantity($idProduct, $m['quantity'], $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse, $idProductAttribute, null, null, $sDocumentNumber);

                            Db::getInstance()->update('stock_mvt', array(
                                'price_te'        => $m['price_te']
                            ), 'id_stock_mvt = ' . (int) $idMvt);

                            Db::getInstance()->insert('caissepos_stock_mvt_sync', [
                                'id_stock_mvt'    => $idMvt,
                                'id_document_group' => $idDocumentGroup
                            ]);

                            if ($m['doDelete']) {
                                Db::getInstance()->delete('caissepos_stock_mvt', 'id_stock_mvt = ' . (int) $oldIdStockMvt);
                            } else {
                                Db::getInstance()->update('caissepos_stock_mvt', array(
                                    'quantity' => (int) $m['remain_qty']
                                ), 'id_stock_mvt = ' . (int) $oldIdStockMvt);
                            }
                        }
                    }
                }

                return true;
            }
        } else {
            $mIdMvt = $this->updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse, $idProductAttribute, null, null, $sDocumentNumber);

            $aIdMvt = [];
            if (!is_bool($mIdMvt) && $mIdMvt > 0) {
                $aIdMvt = [['id_stock_mvt' => (int) $mIdMvt, 'physical_quantity' => $quantity]];
                $source = 'prestashop';

                Db::getInstance()->insert('caissepos_stock_mvt_sync', [
                    'id_stock_mvt'    => (int) $mIdMvt,
                    'id_document_group' => $idDocumentGroup
                ]);

            } else {
                if (Module::getInstanceByName('ceosadvancedstock')) {
                    $sql = 'SELECT m.id_stock_mvt, m.physical_quantity
                            FROM ' . _DB_PREFIX_ . 'ceos_stock_mvt m
                            INNER JOIN ' . _DB_PREFIX_ . 'ceos_stock s ON s.id_stock = m.id_stock
                            WHERE m.comment = "Sora Caisse POS ' . pSQL($sDocumentNumber) . '"
                             AND s.id_product = ' . (int) $idProduct .
                    ' AND s.id_product_attribute = ' . (int) $idProductAttribute;

                    $aIdMvt = Db::getInstance()->executeS($sql);
                    $source = 'ceosadvancedstock';
                }
            }

            if (!empty($aIdMvt)) {
                foreach ($aIdMvt as $mvt) {
                    $this->setMovement($idDocument, $idDocumentGroup, $idProduct, $idProductAttribute, $mvt['id_stock_mvt'], $mvt['physical_quantity'], $source, $sDateAdd);
                }
            }
        }
    }

    public function updateQuantity($idProduct, $quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstWarehouse = null, $idProductAttribute = null, $idOrder = null, $idStore = null, $sDocumentNumber = null, $idDocumentGroup = null)
    {
        if (!empty($this->StockDisabled)) {
            return true;
        }

        if ($way == 'down') {
            if (!empty($idDocumentGroup)) {
                $added = $this->addIdOrderToStockMovement($idDocumentGroup, $idOrder);
                if ($added == true) {
                    return true;
                }
            }
        }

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

        if (Module::getInstanceByName('ceosadvancedstock')) {

            $isLocated = CeosadvancedstockWarehouses::productisLocatedInWarehouse($idWarehouse, $idProduct, $idProductAttribute);

            if (empty($isLocated)) {
                if ((int) $findFirstWarehouse == 1 && $way == 'down') {
                    $idWarehouse = (int) CeosadvancedstockWarehouses::getDefaultWarehouseIdByProductId($idProduct, $idProductAttribute, $idShop);
                }
            }

            if (!empty($idWarehouse)) {
                $aMvt = array(
                    'id_order'            => $idOrder,
                    'id_stock_mvt_reason' => ($way == 'down' ? $this->SCDecReason : $this->SCIncReason),
                    'id_ceos_warehouse'   => $idWarehouse,
                    'id_ceos_employee'    => $idEmployee,
                    'comment'             => 'Sora Caisse POS' . (!empty($sDocumentNumber) ? ' ' . $sDocumentNumber : '')
                );

                StockAvailable::updateQuantity((int) $idProduct, $idProductAttribute, $quantity, $idShop, true, $aMvt);
            }
            return true;
        } elseif (SoraposTools::isInstalled('advancedstock')) {

            if (empty($idWarehouse)) {
                return true;
            }

            if ((int) $findFirstWarehouse == 1 && $way == 'down') {

                $mIsInCurWareHouse = AdvancedStockWarehousesProducts::findProduct($idProduct, $idProductAttribute, $idWarehouse);

                //Si le produit n'existe PAS dans l'entrepot en cours et qu'on est pas en mode retour
                //alors on va chercher le 1er id entrepot disponible ou le produit est stocké
                if (empty($mIsInCurWareHouse)) {

                    $mFindedWarehouse = AdvancedStockWarehousesProducts::findProduct($idProduct, $idProductAttribute);

                    if (!empty($mFindedWarehouse) && is_object($mFindedWarehouse)) {
                        $idWarehouse = (int) $mFindedWarehouse->wi_warehouse_id;
                    }
                }

                if (empty($idWarehouse)) {
                    return true;
                }
            }

            if ($way == 'down') {
                if (empty($this->SCDecReason)) {
                    $this->SCDecReason = (int) AdvancedStockStockMovements::TYPE_SYSTEM;
                }
                $idMvt = $this->SCDecReason;
            } else {
                if (empty($this->SCIncReason)) {
                    $this->SCIncReason = (int) AdvancedStockStockMovements::TYPE_CREDITMEMO;
                }

                $idMvt = $this->SCIncReason;
            }

            return $this->moduleadvancedstockUpdateStock($idProduct, $idProductAttribute, $quantity, $idMvt, $idWarehouse, $way, $sDocumentNumber);
        } else {
            $iEmployee               = new Employee($idEmployee);
            $this->context           = Context::getContext();
            $this->context->employee = $iEmployee;

            if (!StockAvailable::dependsOnStock($idProduct)) {
                StockAvailable::updateQuantity((int) $idProduct, $idProductAttribute, $quantity, $idShop);
            }
            $idMovement = false;
            if (!$this->PS_ADVANCED_STOCK_MANAGEMENT) {

                $aMvt = array(
                    'id_order'            => $idOrder,
                    'id_stock_mvt_reason' => ($way == 'down' ? $this->SCDecReason : $this->SCIncReason)
                );

                $idMovement = (int) (new StockManager())->saveMovement($idProduct, $idProductAttribute, $quantity, $aMvt);
            }

            (new StockManagerAdapter())->updatePhysicalProductQuantity(
                (int) $idShop, (int) Configuration::get('PS_OS_ERROR'), (int) Configuration::get('PS_OS_CANCELED'), $idProduct, (int) $idOrder
            );

            return $idMovement;
        }
    }

    /**
     *  PrestaShop ERP BoostMyShop
     */
    private function moduleadvancedstockUpdateStock($idProduct, $idProductAttribute, $quantity, $idMvt, $idWarehouse, $way, $sDocumentNumber)
    {
        $sComment = 'Sora Caisse POS';
        if (!empty($sDocumentNumber)) {
            $sComment .= ' ' . $sDocumentNumber;
        }

        if ($way == 'down') {
            $qtyAvailableToDestock = AdvancedStockStockMovements::calculateQuantityOnHand($idProduct, $idProductAttribute, $idWarehouse);
            if ($qtyAvailableToDestock <= 0) {
                return true;
            } else if ($qtyAvailableToDestock < abs($quantity)) {
                $quantity = $qtyAvailableToDestock;
            }
        }

        AdvancedStockStockMovements::create(
            $idProduct, $idProductAttribute, ($way == 'down' ? (int) $idWarehouse : null), ($way == 'up' ? (int) $idWarehouse : null), abs($quantity), abs($idMvt), $sComment
        );

        return false;
    }

    /**
     *  PrestaShop ERP BoostMyShop
     */
    public static function getWarehouses()
    {
        $aWarehouses = AdvancedStockWarehouses::getAll();

        if (!empty($aWarehouses)) {

            $aData = array();

            foreach ($aWarehouses as $w) {

                if ($w['w_is_active'] == 0) {
                    continue;
                }

                $aData[] = array(
                    'id_warehouse' => $w['w_id'],
                    'name'         => $w['w_name']
                );
            }
            return $aData;
        }

        return false;
    }

    /**
     *  PrestaShop ERP BoostMyShop
     */
    public function moduleadvancedstockGetIncMvtReason()
    {
        return $this->moduleadvancedstockGetMvtReason('up');
    }

    /**
     *  PrestaShop ERP BoostMyShop
     */
    public function moduleadvancedstockGetDecMvtReason()
    {
        return $this->moduleadvancedstockGetMvtReason('down');
    }

    /**
     *  PrestaShop ERP BoostMyShop
     */
    public function moduleadvancedstockGetMvtReason($way)
    {
        $aTypes = AdvancedStockStockMovements::getTypes();

        if (!empty($aTypes)) {

            $aData = array();

            foreach ($aTypes as $t) {
                $aData[] = array(
                    'id_stock_mvt_reason' => (int) $t['type'] * ($way == 'down' ? -1 : 1),
                    'name'                => Translate::getModuleTranslation('advancedstock', $t['label'], 'advancedstockstockmovements')
                );
            }
            return $aData;
        }

        return false;
    }
}
