<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposLocationModule
 */
class SoraposLocationModule
{
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new SoraposLocationModule();
        }

        return self::$instance;
    }

    public function countProductLocation($id_product, $id_product_attribute)
    {
        $aSubLocation = SwWarehouseProductLocation::getWarehouseProductLocation($id_product, $id_product_attribute);
        return count($aSubLocation);
    }

    public function getLocation($sProductIds)
    {
        if (!isset($sProductIds)) {
            return false;
        }

        $aIds = explode('-', $sProductIds);

        $aSubLocation = SwWarehouseProductLocation::getWarehouseProductLocation($aIds[0], $aIds[1]);

        $aWarehouseSL = [];
        if (!empty($aSubLocation)) {
            foreach ($aSubLocation as $sl) {

                if (empty($sl['quantity'])) {
                    continue;
                }

                if (!isset($aWarehouseSL[$sl['id_warehouse']])) {
                    $aWarehouseSL[$sl['id_warehouse']] = [];
                }

                $aWarehouseSL[$sl['id_warehouse']][] = [
                        'warehouse_name' => Warehouse::getWarehouseNameById($sl['id_warehouse']),
                        'id' => $sl['id'],
                        'id_warehouse_product_location' => $sl['id_warehouse_product_location'],
                        'sublocation' => $sl['sublocation'],
                        'location' => $sl['location'],
                        'quantity' => $sl['quantity'],
                        'sublocation_name' => SwLocation::getLocationNameById($sl['location']),
                ];
            }
        }

        return $aWarehouseSL;
    }

    public function getQuantityAvailable($aIds, $idShop)
    {
        if (isset($aIds[2])) {
            $sExtraType = $this->getExtraType((int)$aIds[0], (int)(isset($aIds[1]) ? $aIds[1] : 0), (int)$idShop);
            if ($sExtraType == 'pslo') {
                $iSwWarehouseProductLocation = new SwWarehouseProductLocation($aIds[2]);

                if (Validate::isLoadedObject($iSwWarehouseProductLocation)) {
                    return $iSwWarehouseProductLocation->quantity;
                }
            }
        }

        return false;
    }

    public function updateQuantityAvailable($id_sub_location, $quantity, $idOrderDetail, $bReturnWarehouseId = false)
    {
        $iSwWarehouseProductLocation = new SwWarehouseProductLocation($id_sub_location);

        if (Validate::isLoadedObject($iSwWarehouseProductLocation)) {

            $oriQty = $iSwWarehouseProductLocation->quantity;

            $iSwWarehouseProductLocation->quantity = $oriQty - $quantity;

            $bUpdate = $iSwWarehouseProductLocation->update();

            if ($bUpdate == true) {

                if ($quantity > $oriQty) {
                    $quantity_unlocated = $oriQty;
                } else {
                    $quantity_unlocated = $quantity;
                }

                $iSwWarehouseProductLocation->saveOrderDetailAssociation($id_sub_location, $idOrderDetail, $quantity_unlocated);

                if ($bReturnWarehouseId == true) {
                    $whl = new WarehouseProductLocationCore($iSwWarehouseProductLocation->id_warehouse_product_location);
                    return (int)$whl->id_warehouse;
                }
            }

            return $bUpdate;
        }

        return false;
    }

    private function getExtraType($id_product, $id_product_attribute, $id_shop = 0)
    {
        $sql = 'SELECT `extratype`
                FROM `'._DB_PREFIX_.'caissepos_index`
                WHERE `id_product` = '.(int)$id_product.
            ' AND `id_product_attribute` = '.(int)$id_product_attribute;

        if (!empty($id_shop)) {
            $sql .= ' AND `id_shop` = '.(int)$id_shop;
        }

        return Db::getInstance()->getValue($sql);
    }
}
