<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposReservation
 */
class SoraposReservation
{

    private $sw_reservation = false;
    private $module;
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new SoraposReservation();
        }

        return self::$instance;
    }

    public function __construct()
    {
        if (SoraposTools::isInstalled('sw_reservation')) {
            include_once(_PS_MODULE_DIR_.'sw_reservation/models/SwReservation.php');
            $this->sw_reservation = true;
            $this->module = Module::getInstanceByName('sw_reservation');
        }
    }

    public function getReservationList($idShop, $idLang, $idProduct)
    {
        if ($this->sw_reservation == true) {
            $aReservation = SwReservation::getReservations($idProduct, $idShop, false);

            if (!empty($aReservation)) {
                foreach ($aReservation as $k => &$r) {
                    /* On bloque les réservations qui sont dans le passé */
                    if (strtotime($r['date_start']) < strtotime(date('Y-m-d'))) {
                        unset($aReservation[$k]);
                        continue;
                    }

                    if ($r['seats_available'] <= 0) {
                        unset($aReservation[$k]);
                        continue;
                    }

                    $r['category'] = '';
                    if (!empty($r['id_category'])) {
                        $iCategory = new Category($r['id_category']);
                        $r['category'] = $iCategory->name[$idLang];
                    }

                    $r['contributor'] = '';
                    if (!empty($r['id_contributor'])) {
                        $iManufacturer = new Manufacturer($r['id_contributor']);
                        $r['contributor'] = $iManufacturer->name;
                    }
                }

                return array_values($aReservation);
            }

            return false;
        }
    }

    public function setReservation($idDoc, $idDocDetail, $idOrder, $idOrderDetail, $idReservation, $idProduct,
        $idCustomer, $idStore, $reservationQty, $idLang, $idAddressDelivery = null, $sComment = null)
    {
        if (empty($idReservation)) {
            return false;
        }

        $iOrder = new Order($idOrder);
        $iReservation = new SwReservation($idReservation);

        if (!empty($iReservation)) {

            $idCustomization = $this->module->createCustomisation($iOrder->id_cart, $idProduct, $idReservation, $reservationQty,
                $idAddressDelivery);

            $aInsert = array(
                'id_product_reservation' => (int)$idReservation,
                'id_shop' => (int)$iReservation->id_shop,
                'id_store' => (int)$idStore,
                'id_customer' => (int)$idCustomer,
                'id_order' => (int)$idOrder,
                'id_order_detail' => (int)$idOrderDetail,
                'id_ticket' => (int)$idDoc,
                'id_ticket_detail' => (int)$idDocDetail,
                'id_product' => (int)$idProduct,
                'id_customization' => (int)$idCustomization,
                'id_category' => (int)$iReservation->id_category,
                'id_contributor' => (int)$iReservation->id_contributor,
                'is_present' => 0,
                'mail_send' => 0,
                'date_start' => $iReservation->date_start,
                'date_end' => $iReservation->date_end,
                'hour_start' => $iReservation->hour_start,
                'hour_end' => $iReservation->hour_end,
                'file_md5' => $iReservation->file_md5,
                'file_original_name' => $iReservation->file_original_name,
                'comment' => pSQL($sComment)
            );

            $iCategory = new Category((int)$iReservation->id_category);
            $sCatAddr = strip_tags(nl2br($iCategory->description[$idLang]));
            $aResa = array();



            for ($i = 1; $i <= (int)$reservationQty; $i++) {
                Db::getInstance()->insert('order_reservation', $aInsert);

                $aResa[] = array(
                    'id_document' => $idDoc,
                    'id_document_detail' => $idDocDetail,
                    'idProduct' => $idProduct,
                    'idCustomization' => $idCustomization,
                    'id_product_reservation' => (int)$idReservation,
                    'idOrderResa' => (int)Db::getInstance()->Insert_ID(),
                    'from' => $iReservation->date_start,
                    'to' => $iReservation->date_end,
                    'fromh' => $iReservation->hour_start,
                    'toh' => $iReservation->hour_end,
                    'event_address' => $sCatAddr
                );
            }

            Db::getInstance()->update('product_reservation',
                array(
                'seats_available' => ((int)$iReservation->seats_available - (int)$reservationQty)
                ), 'id_product_reservation = '.(int)$idReservation);

            return $aResa;
        }
    }

    public function getExtraType($id_product, $id_product_attribute, $id_shop = 0)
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

    public function getReservation($id_product_reservation)
    {
        return new SwReservation($id_product_reservation);
    }

    public function getIdOrderDetail($idOrder, $id_product_reservation)
    {
        $sql = 'SELECT r.`id_order_detail`
                FROM `'._DB_PREFIX_.'order_reservation` r
                WHERE r.`id_order` = '.(int)$idOrder.' AND  r.`id_product_reservation` = '.
            (int)$id_product_reservation;

        return (int)Db::getInstance()->getValue($sql);
    }

    public function refundReservation($id_order_detail, $id_document_detail, $qtyRbt)
    {
        $sql = 'SELECT r.`id_order_reservation`, r.`id_product`, r.`id_product_reservation`, r.`id_customization`,
                c.`quantity_refunded`, c.`quantity_returned`
                FROM `'._DB_PREFIX_.'order_reservation` r
                INNER JOIN `'._DB_PREFIX_.'customization` c
                    ON c.`id_customization` = r.`id_customization` AND c.`id_product` = r.`id_product`
                WHERE r.`id_order_detail` = '.(int)$id_order_detail.' AND  r.`id_ticket_detail` = '.
            (int)$id_document_detail; //.' AND r.`has_refunded` = 0';

        $SW_RESERVATION_MAILALERT = (int)Configuration::get('SW_RESERVATION_MAILALERT');

        if ($aRes = Db::getInstance()->executeS($sql)) {

            $i = 1;
            foreach ($aRes as $r) {

                if ($i == 1) {
                    Db::getInstance()->update('customization',
                        array(
                        'quantity_refunded' => ((int)$r['quantity_refunded'] + abs((int)$qtyRbt)),
                        'quantity_returned' => ((int)$r['quantity_returned'] + abs((int)$qtyRbt))
                        ), 'id_customization = '.(int)$r['id_customization']);
                }

                if ($i <= abs($qtyRbt)) {
                    Db::getInstance()->update('order_reservation',
                        array(
                        'has_refunded' => 1,
                        ), 'id_order_reservation='.(int)$r['id_order_reservation']);


                    $sql = 'SELECT `seats_available`
                            FROM `'._DB_PREFIX_.'product_reservation`
                             WHERE `id_product_reservation` = '.(int)$r['id_product_reservation'];

                    $seatsAvailable = (int)Db::getInstance()->getValue($sql);

                    if ($SW_RESERVATION_MAILALERT > 0 && $seatsAvailable == 0) {
                        $this->module->sendMailAlert($r['id_product'], $r['id_product_reservation']);
                    }

                    Db::getInstance()->update('product_reservation',
                        array(
                        'seats_available' => ($seatsAvailable + 1)
                        ), 'id_product_reservation = '.(int)$r['id_product_reservation']);
                } else {
                    break;
                }

                $i++;
            }
        }

        return true;
    }

}
