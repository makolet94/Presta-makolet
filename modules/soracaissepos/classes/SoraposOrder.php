<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposOrder
 */
class SoraposOrder
{

    private $PS_ADVANCED_STOCK_MANAGEMENT;
    private $DecimalModule;
    private $ReservationModule;
    private $VirtualwalletModule;
    private $Swcheckoutsummary;
    private $Swproductlocation;
    private $CeosAdvancedStock;

    public function __construct()
    {

        if (version_compare(_PS_VERSION_, '1.7.0', '<')) {

            $this->PS_ADVANCED_STOCK_MANAGEMENT = (int) Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT');
        } else {

            /* PrestaShop ERP BoostMyShop compatibility */
            if (SoraposTools::isInstalled('advancedstock') || SoraposTools::isInstalled('ceosadvancedstock')) {

                $this->PS_ADVANCED_STOCK_MANAGEMENT = 3;
            }
        }

        $this->DecimalModule       = (SoraposTools::isInstalled('sw_decimalquantity') ? true : false);
        $this->ReservationModule   = (SoraposTools::isInstalled('sw_reservation') ? true : false);
        $this->VirtualwalletModule = (SoraposTools::isInstalled('swvirtualwallet') ? true : false);
        $this->Swcheckoutsummary   = (SoraposTools::isInstalled('swcheckoutsummary') ? true : false);
        $this->Swproductlocation   = (SoraposTools::isInstalled('swproductlocation') ? true : false);
        $this->CeosAdvancedStock   = (SoraposTools::isInstalled('ceosadvancedstock') ? true : false);
    }

    public function createOrder($idShop, $idStore, $idLang, $idEmp, $sDateAdd, $aInfo, $aCart, $sDefaultMail, $sIsoCode)
    {
        $DISABLE_ORDER = SoraposConfiguration::get('DISABLE_ORDER');

        $idCustomer        = (int) $this->getDefaultCustomerId($aCart, $idStore, $sDefaultMail);
        $idAddressDelivery = (int) $this->getDefaultAddressId($idCustomer, $aCart, $idStore, 'delivery');

        $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

        if ($this->Swcheckoutsummary == true/* && $this->ReservationModule == false */) {
            $this->updateSummaryIndex($idEmp, array($idStore));
        }

        if (isset($aCart['ccinfo']) && !empty($aCart['ccinfo'])) {

            return $this->validateClickAndCollectOrder($idShop, $idStore, $idLang, $idEmp, $sDateAdd, $aInfo, $aCart, $sDefaultMail, $sIsoCode);
        } elseif ((int) $aInfo['updateOrder'] > 0) {

            if (!empty($DISABLE_ORDER)) {

                if ((int) $aInfo['updateStock'] > 0) {

                    return $this->updateAllStock($idShop, $aCart, $idEmp, 'up', $aInfo, $idCustomer, $idStore, $idLang, $idAddressDelivery, $aInfo['document_number']);
                } else {

                    return true;
                }
            } else {
                return $this->updateOrder(
                    $idShop, $idStore, $idEmp, $sDateAdd, $aInfo, $aCart, $sDefaultMail, $sIsoCode
                );
            }
        } else {

            if (isset($aInfo['document_ws_key']) && !empty($aInfo['document_ws_key']) && isset($aCart['customer']) && isset($aCart['customer']['id_customer']) &&
                !empty($aCart['customer']['id_customer'])) {

                $this->saveDocumentForCustomer($aInfo, $aCart, $sDateAdd, $idShop, $idStore, $idCurrency, $idEmp);
            }

            if (!empty($DISABLE_ORDER)) {

                if ((int) $aInfo['updateStock'] > 0) {

                    return $this->updateAllStock($idShop, $aCart, $idEmp, 'down', $aInfo, $idCustomer, $idStore, $idLang, $idAddressDelivery, $aInfo['document_number']);
                } else {

                    return true;
                }
            }
        }

        if ((int) $aInfo['createOrder'] == 0) {
            if ((int) $aInfo['updateStock'] > 0) {

                return $this->updateAllStock($idShop, $aCart, $idEmp, 'down', $aInfo, $idCustomer, $idStore, $idLang, $idAddressDelivery, $aInfo['document_number']);
            } else {

                return true;
            }
        }

        $idAddressInvoice = (int) $this->getDefaultAddressId($idCustomer, $aCart, $idStore, 'invoice');

        if (empty($idCurrency)) {

            return false;
        }

        if (isset($aInfo['exchange'])) {
            $exchange = $aInfo['exchange'];
        } else {
            $exchange = false;
        }

        $totalPaid = 0;
        if (!empty($aCart['payments'])) {

            foreach ($aCart['payments'] as $k => $t) {

                foreach ($t as $l => $p) {
                    if ($exchange == true) {
                        if ($p['amount'] < 0 && $p['info'] != 'exchange') {
                            unset($aCart['payments'][$k][$l]);
                        }
                    }
                    $totalPaid += abs($p['amount']);
                }
            }
        }

        if ($exchange == true) {
            $totalReceiptAll = $aCart['global']['total_receipt'] + abs($aCart['global']['total_return_tax_incl']);
        } else {
            $totalReceiptAll = abs($aCart['global']['total_receipt']);
        }

        $idPaid = 0;
        if (SoraposTools::scroundf($totalPaid, 2, 2) >= SoraposTools::scroundf($totalReceiptAll, 2, 2)) {
            $idPaid = 1;
        }

        if (!empty($aInfo['psOrderState'])) {

            $idOrderState = (int) $aInfo['psOrderState'];
        } else {

            $idOrderState = $this->getPSOrderState($aInfo['mode'], $aInfo['recall_mode'], $aInfo['transform_mode'], $idPaid, $exchange);
        }

        $sReference = $this->getStoreReference($idStore, $idShop, $aInfo['document_number'], (bool) Configuration::get('SC_ORDER_REF_MODE'));

        $iCurrency = new Currency($idCurrency);

        $idCarrier = (int) Configuration::get('SC_PSORDER_CARRIER');

        if (empty($idCarrier)) {

            $idCarrier = (int) Configuration::get('PS_CARRIER_DEFAULT');
        }

        if ($idCarrier <= 0) {
            $idCarrier = 0;
        }

        $Shipping_cost_tax_excl = 0;
        $Shipping_cost_tax_incl = 0;

        $idShopGroup = (int) $this->getIdGroupShopByIdShop($idShop);

        $iCart                      = new Cart();
        $iCart->id_shop_group       = (int) $idShopGroup;
        $iCart->id_shop             = (int) $idShop;
        $iCart->id_address_delivery = (int) $idAddressDelivery;
        $iCart->id_address_invoice  = (int) $idAddressInvoice;
        $iCart->id_carrier          = (int) $idCarrier;
        $iCart->id_currency         = (int) $iCurrency->id;
        $iCart->id_customer         = (int) $idCustomer;
        $iCart->id_lang             = (int) $idLang;

        if ($iCart->add()) {

            if (!isset($iCart->id) || empty($iCart->id)) {

                $iCart->id = Db::getInstance()->Insert_ID();
            }

            if (empty($iCart->id)) {
                return false;
            }
        } else {

            return false;
        }

        $iOrder                      = new Order();
        $iOrder->product_list        = null;
        $iOrder->current_state       = (int) $idOrderState;
        $iOrder->id_address_delivery = (int) $idAddressDelivery;
        $iOrder->id_address_invoice  = (int) $idAddressInvoice;
        $iOrder->id_shop_group       = $idShopGroup;
        $iOrder->id_shop             = (int) $idShop;
        $iOrder->id_currency         = (int) $iCurrency->id;
        $iOrder->id_lang             = (int) $idLang;
        $iOrder->id_customer         = (int) $idCustomer;
        $iOrder->id_carrier          = (int) $idCarrier;
        $iOrder->secure_key          = md5(uniqid(rand(), true));
        $iOrder->payment             = pSQL($aInfo['document_number']);
        $iOrder->module              = 'soracaissepos';
        $iOrder->conversion_rate     = $iCurrency->conversion_rate;

        if ($exchange == true) {
            // if ($aCart['global']['total_receipt_ht'] < 0) {
            $total_paid_tax_incl = $aCart['global']['total_receipt'] + abs($aCart['global']['total_return_tax_incl']);
            $total_paid_tax_excl = $aCart['global']['total_receipt_ht'] + abs($aCart['global']['total_return_tax_excl']);
            $tpaid               = $aCart['global']['total_receipt'] + abs($aCart['global']['total_return_tax_incl']);
            //  }
        } else {
            $total_paid_tax_incl = abs($aCart['global']['total_receipt']);
            $total_paid_tax_excl = abs($aCart['global']['total_receipt_ht']);
            $tpaid               = abs($aCart['global']['total_receipt']);
        }

        $iOrder->total_paid_tax_incl = SoraposTools::scroundf($total_paid_tax_incl, 2, 2);
        $iOrder->total_paid_tax_excl = SoraposTools::scroundf($total_paid_tax_excl, 2, 2);
        $iOrder->total_paid          = $tpaid;
        $iOrder->total_paid_real     = $totalPaid;

        $iOrder->total_products          = abs($aCart['global']['totalht_receipt_without_global_reduction']);
        $iOrder->total_products_wt       = abs($aCart['global']['total_receipt_without_global_reduction']);
        $iOrder->total_shipping          = 0;
        $iOrder->total_shipping_tax_incl = 0;
        $iOrder->total_shipping_tax_excl = 0;
        $iOrder->carrier_tax_rate        = 0;
        $iOrder->total_wrapping          = 0;
        $iOrder->total_wrapping_tax_incl = 0;
        $iOrder->total_wrapping_tax_excl = 0;
        $iOrder->valid                   = 1;
        $iOrder->date_add                = $sDateAdd;
        $iOrder->date_upd                = $sDateAdd;
        $iOrder->reference               = pSQL($sReference);
        $iOrder->id_cart                 = (int) $iCart->id;
        $iOrder->recyclable              = (int) Configuration::get('PS_RECYCLABLE_PACK');

        if ($iOrder->add()) {

            if (!isset($iOrder->id) || empty($iOrder->id)) {

                $iOrder->id = Db::getInstance()->Insert_ID();
            }
        } else {

            return false;
        }

        $totalReductionHT = $totalReductionTTC = $totalPriceHThr = $totalPriceTTChr = 0;

        $aList = array();

        if ($this->CeosAdvancedStock) {
            Module::getInstanceByName('ceosadvancedstock');
        }

        foreach ($aCart['products'] as $c) {

            if (isset($c['extratype']) && $c['extratype'] == 'carrier') {
                $iOrder->id_carrier              = (int) $aCart['global']['ccid_carrier'];
                $iOrder->total_shipping          = abs($c['pricettc']);
                $iOrder->total_shipping_tax_incl = abs($c['pricettc']);
                $iOrder->total_shipping_tax_excl = abs($c['priceht']);

                $Shipping_cost_tax_excl = $iOrder->total_shipping_tax_excl;
                $Shipping_cost_tax_incl = $iOrder->total_shipping_tax_incl;

                if (!empty($c['tax_collection'])) {

                    $aTaxCollection = $c['tax_collection'];
                    // $iOrderDetail->tax_name = pSQL(Tools::substr($aTaxCollection['name'], 0, 15));
                    $iOrder->carrier_tax_rate = (float) round($this->getTotalRate($aTaxCollection), 2);
                }

                $iOrder->update();

                /*
                 *
                 */
                continue;
            }

            $idWarehouse = $percentage = $ReductionAmountHT = $ReductionAmountTTC = $ecotaxTTC = $ecotaxRate = 0;

            $idp = explode('-', $c['id_product']);

            if ($idp[0] == 99999994 || $idp[0] == 99999995 || $idp[0] == 99999996 || $idp[0] == 99999997) {
                continue;
            }
            $iOrderDetail = new OrderDetail();

            $iOrderDetail->id_order             = (int) $iOrder->id;
            $iOrderDetail->product_id           = (int) $idp[0];
            $iOrderDetail->product_attribute_id = ((int) $idp[1] > 0 ? (int) $idp[1] : null);

            if (!Validate::isCatalogName($c['name'])) {
                $c['name'] = str_replace(['^', '[', '<', '>', ';', '=', '#', '{', '}', ']'], '', $c['name']);
                if (empty($c['name'])) {
                    $c['name'] = 'invalid name';
                }
            }

            $iOrderDetail->product_name = pSQL($c['name']);

            if ($this->DecimalModule === true) {

                $iOrderDetail->product_quantity          = abs((float) $c['add_qty']);
                $iOrderDetail->product_quantity_in_stock = (float) Product::getQuantity($idp[0], $idp[1]);
            } else {

                $iOrderDetail->product_quantity          = abs((int) $c['add_qty']);
                $iOrderDetail->product_quantity_in_stock = (int) Product::getQuantity($idp[0], $idp[1]);
            }

            $iOrderDetail->product_ean13              = (!empty($c['ean']) ? pSQL($c['ean']) : null);
            $iOrderDetail->product_upc                = (!empty($c['upc']) ? pSQL($c['upc']) : null);
            $iOrderDetail->product_reference          = (!empty($c['reference']) ? pSQL($c['reference']) : null);
            $iOrderDetail->product_supplier_reference = (!empty($c['supplier_reference']) ? pSQL($c['supplier_reference']) : null);
            $iOrderDetail->product_weight             = $this->getProductWeight((int) $idp[0], (int) $idp[1]);

            if (!empty($this->PS_ADVANCED_STOCK_MANAGEMENT)) {

                $iProduct = new Product((int) $idp[0]);

                $advancedStockManagement = (int) $iProduct->advanced_stock_management;
                unset($iProduct);

                if ($advancedStockManagement == 1 || $this->PS_ADVANCED_STOCK_MANAGEMENT == 3) {

                    $idWarehouse = (int) $aInfo['id_warehouse'];
                }

                if ((int) $aInfo['updateStock'] == 1 && $this->Swproductlocation && $c['extratype'] == 'pslo' &&
                    isset($idp[2])) {
                    $idWarehouse = SoraposLocationModule::getInstance()->updateQuantityAvailable($idp[2], $iOrderDetail->product_quantity, (int) $iOrderDetail->id, true);
                }
            }

            if ($exchange == true && $c['priceht'] < 0) {
                $absQty = abs($c['add_qty']);

                $iOrderDetail->unit_price_tax_excl = abs($c['priceht']) / $absQty;
                $iOrderDetail->unit_price_tax_incl = abs($c['pricettc']) / $absQty;

                $iOrderDetail->total_refunded_tax_excl = abs($c['priceht']);
                $iOrderDetail->total_refunded_tax_incl = abs($c['pricettc']);
                $iOrderDetail->product_quantity_return = $absQty;

                // On ignore $totalPriceHThr et $totalPriceTTChr pour les produits échangés

            } else {
                $iOrderDetail->unit_price_tax_excl = abs($c['unit_price_tax_excl']);
                $iOrderDetail->unit_price_tax_incl = abs($c['price_without_reduction']);

                $totalPriceHThr += $iOrderDetail->unit_price_tax_excl * abs($c['add_qty']);
                $totalPriceTTChr += $iOrderDetail->unit_price_tax_incl * abs($c['add_qty']);
            }

            $iOrderDetail->id_warehouse           = $idWarehouse;
            $iOrderDetail->product_price          = abs($c['pricettc']);
            $iOrderDetail->total_price_tax_incl   = abs($c['pricettc']);
            $iOrderDetail->total_price_tax_excl   = abs($c['priceht']);
            $iOrderDetail->original_product_price = $iOrderDetail->unit_price_tax_excl;
            //   $iOrderDetail->unit_price_tax_incl    = abs($c['price_without_reduction']);
            //   $iOrderDetail->unit_price_tax_excl    = abs($c['unit_price_tax_excl']);

            if ($c['reduction_type'] == 'percentage') {

                $percentage = abs($c['reduction']);
            }

            $iOrderDetail->reduction_percent = $percentage;

            $reductionAmount = ($iOrderDetail->unit_price_tax_incl * abs($c['add_qty'])) - abs($c['pricettc']);

            $iOrderDetail->reduction_amount = (float) SoraposTools::scroundf($reductionAmount, 2, 2);

            if ($iOrderDetail->reduction_amount > 0) {

                $ReductionAmountHT = (float) SoraposTools::scroundf(
                    ($iOrderDetail->unit_price_tax_excl * abs($c['add_qty'])) - abs($c['priceht']), 6, 6
                );
                $ReductionAmountTTC = $iOrderDetail->reduction_amount;
            }

            $iOrderDetail->reduction_amount_tax_excl = abs($ReductionAmountHT);
            $iOrderDetail->reduction_amount_tax_incl = abs($ReductionAmountTTC);

            $totalReductionHT += abs($ReductionAmountHT);
            $totalReductionTTC += abs($ReductionAmountTTC);

            if ($c['ecotax_ttc'] != 0) {

                $aEcotaxTaxCollection = $c['ecotax_tax_collection'];
                $ecotaxTTC            = (float) SoraposTools::scroundf($c['ecotax_ttc'], 2, 2);
                $ecotaxRate           = (float) $this->getTotalRate($aEcotaxTaxCollection);
            }

            $iOrderDetail->ecotax          = abs($ecotaxTTC);
            $iOrderDetail->ecotax_tax_rate = abs($ecotaxRate);

            $iOrderDetail->discount_quantity_applied = 0;

            if (!empty($c['tax_collection'])) {

                $aTaxCollection         = $c['tax_collection'];
                $iOrderDetail->tax_name = pSQL(Tools::substr($aTaxCollection['name'], 0, 15));
                $iOrderDetail->tax_rate = (float) round($this->getTotalRate($aTaxCollection), 2);

                if (property_exists('OrderDetail', 'id_tax_rules_group')) {

                    $iOrderDetail->id_tax_rules_group = (int) $aTaxCollection['id_tax_rules_group'];
                }

                $iOrderDetail->tax_computation_method = (int) $aTaxCollection['computation_method'];
            } else {

                $iOrderDetail->tax_name               = '';
                $iOrderDetail->tax_rate               = 0;
                $iOrderDetail->tax_computation_method = 0;
            }

            $iOrderDetail->total_shipping_price_tax_excl = 0;
            $iOrderDetail->total_shipping_price_tax_incl = 0;
            $iOrderDetail->purchase_supplier_price       = (float) abs(SoraposTools::scroundf($c['wholesale_price'], 6, 6));

            $iOrderDetail->id_shop = (int) $idShop;

            $iOrderDetail->save();
            if ($this->CeosAdvancedStock) {
                CeosadvancedstockWarehouses::addOrderDetailWarehouse($iOrderDetail->id, $iOrder->id, $idWarehouse, $iOrderDetail->product_quantity);
                /*
                 * On supprime l'id_warehouse dans order_detail pour ne pas bloquer
                 * la fonctionnalité de remboursement partiel sur les commandes
                 */
                Db::getInstance()->update('order_detail', [
                    'id_warehouse' => 0
                ], 'id_order_detail = ' . (int) $iOrderDetail->id);
            }

            if ((int) $aInfo['updateStock'] == 1) {

                /* For update stock method */
                $iOrderDetail->product_quantity = abs($c['add_qty']);
                $this->updateStock($idShop, $iOrder, $iOrderDetail, $idOrderState, $idEmp, 'down', $aInfo['id_warehouse'], (int) $aInfo['warehouse_available'], $idStore, $aInfo['document_number'], $aCart['global']['id_document_group']);
            }

            $unit_amount  = SoraposTools::scroundf($iOrderDetail->unit_price_tax_incl - abs($iOrderDetail->unit_price_tax_excl), 6, 6);
            $total_amount = SoraposTools::scroundf(abs($c['pricettc']) - abs($c['priceht']), 6, 6);

            if (!empty($c['tax_collection'])) {

                $this->setOrderDetailTax($iOrderDetail->id, $aTaxCollection['id_tax_rules_group'], $unit_amount, $total_amount);
            }

            if ((int) $aInfo['updateStock'] == 1 && $this->ReservationModule && $c['extratype'] == 'resa' &&
                isset($idp[2])) {

                if (!isset($aList['sw_reservation'])) {

                    $aList['sw_reservation'] = array('list' => array());
                }

                $aList['sw_reservation']['list'][] = SoraposReservation::getInstance()->setReservation((int) $c['id_document'], (int) $c['id_document_detail'], $iOrder->id, $iOrderDetail->id, (int) $idp[2], (int) $idp[0], (int) $idCustomer, (int) $idStore, abs($c['add_qty']), $idLang, $idAddressDelivery, $c['comment']);
            } elseif ((int) $aInfo['updateStock'] == 1 && $this->VirtualwalletModule && $c['extratype'] == 'virw') {

                if (!isset($aList['swvirtualwallet'])) {

                    $aList['swvirtualwallet'] = array('list' => array());
                }

                $aList['swvirtualwallet']['list'][] = SoraposVirtualWallet::getInstance()->setCredit($iOrder->id, $iOrderDetail->id, (int) $idp[0], $idCustomer, $idShop, $iCurrency->id, abs($c['add_qty']));
            }

            unset($iOrderDetail);
        }

        Db::getInstance()->delete('caissepos_stock_mvt', 'id_document_group = ' . (int) $aCart['global']['id_document_group']);
        Db::getInstance()->delete('caissepos_stock_mvt_sync', 'id_document_group = ' . (int) $aCart['global']['id_document_group']);

        if (!empty($aCart['payments'])) {

            foreach ($aCart['payments'] as $t) {

                foreach ($t as $pmnt) {

                    $iPayment                  = new OrderPayment();
                    $iPayment->order_reference = pSQL($sReference);
                    $iPayment->id_currency     = (int) $iCurrency->id;
                    $iPayment->amount          = SoraposTools::scroundf((isset($pmnt['change']) ? abs($pmnt['amount']) - abs($pmnt['change']) : abs($pmnt['amount'])), 2, 2);
                    $iPayment->payment_method  = pSQL($pmnt['type']);
                    $iPayment->conversion_rate = (int) $iCurrency->conversion_rate;
                    $iPayment->transaction_id  = pSQL($aInfo['document_number']);
                    $iPayment->card_number     = '';
                    $iPayment->card_brand      = '';
                    $iPayment->card_expiration = '';
                    $iPayment->card_holder     = '';
                    $iPayment->date_add        = $sDateAdd;
                    $iPayment->save();
                }
            }
        }

        $this->addOrderHistory($iOrder->id, $idEmp, $idOrderState);

        $totalReductionHT += (abs($aCart['global']['totalht_receipt_without_global_reduction']) - abs($aCart['global']['total_receipt_ht']));
        $totalReductionTTC += (abs($aCart['global']['total_receipt_without_global_reduction']) - abs($aCart['global']['total_receipt']));

        // $Order = new Order((int)$iOrder->id);
        $iOrder->valid                    = 1;
        $iOrder->total_discounts          = SoraposTools::scroundf(abs($totalReductionTTC), 2, 2);
        $iOrder->total_discounts_tax_incl = SoraposTools::scroundf(abs($totalReductionTTC), 2, 2);
        $iOrder->total_discounts_tax_excl = SoraposTools::scroundf(abs($totalReductionHT), 6, 6);
        $iOrder->total_products           = SoraposTools::scroundf(abs($totalPriceHThr), 6, 6);
        $iOrder->total_products_wt        = SoraposTools::scroundf(abs($totalPriceTTChr), 2, 2);

        $iOrder->update();

        if ($iOrder->id_carrier > 0) {

            $order_carrier                         = new OrderCarrier();
            $order_carrier->id_order               = (int) $iOrder->id;
            $order_carrier->id_carrier             = (int) $iOrder->id_carrier;
            $order_carrier->weight                 = (float) $iOrder->getTotalWeight();
            $order_carrier->shipping_cost_tax_excl = $Shipping_cost_tax_excl;
            $order_carrier->shipping_cost_tax_incl = $Shipping_cost_tax_incl;
            $order_carrier->add();
        }

        $DELIVERY_NOTE_ON_ORDER = SoraposConfiguration::get('DELIVERY_NOTE_ON_ORDER');

        if (!empty($DELIVERY_NOTE_ON_ORDER)) {

            $order_state = new OrderState($iOrder->current_state);

            if ((isset($order_state->pdf_delivery) && !empty($order_state->pdf_delivery)) ||
                (isset($order_state->delivery) && !empty($order_state->delivery))) {

                $iOrderInvoice                          = new OrderInvoice();
                $iOrderInvoice->id_order                = $iOrder->id;
                $iOrderInvoice->number                  = 0;
                $iOrderInvoice->delivery_date           = $sDateAdd;
                $iOrderInvoice->total_discount_tax_excl = $iOrder->total_discounts_tax_excl;
                $iOrderInvoice->total_discount_tax_incl = $iOrder->total_discounts_tax_incl;
                $iOrderInvoice->total_paid_tax_excl     = $iOrder->total_paid_tax_excl;
                $iOrderInvoice->total_paid_tax_incl     = $iOrder->total_paid_tax_incl;
                $iOrderInvoice->total_products          = $iOrder->total_products;
                $iOrderInvoice->total_products_wt       = $iOrder->total_products_wt;
                $iOrderInvoice->total_shipping_tax_excl = 0;
                $iOrderInvoice->total_shipping_tax_incl = 0;
                $iOrderInvoice->total_wrapping_tax_excl = $iOrder->total_wrapping_tax_excl;
                $iOrderInvoice->total_wrapping_tax_incl = $iOrder->total_wrapping_tax_incl;
                $iOrderInvoice->add();

                $iOrder->setDelivery();
                $this->setDeliveryPayment($iOrder->id);

                if (version_compare(_PS_VERSION_, '1.6.1.1', '<=')) {

                    $this->setIdOrderInvoiceInOrderDetails($iOrder->id);
                }
            }
        }

        $this->addToSoraCaisse($iOrder->id, $idShop, $idStore, $aInfo['document_number'], $sDateAdd, $idEmp);

        $this->orderAfter('CREATE', $iOrder->id, $idStore, $idShop, $idEmp);
        Hook::exec('actionSoraCaissePOSCreateOrder', array(
            'iOrder'   => $iOrder,
            'id_shop'  => $idShop,
            'id_store' => $idStore,
            'idEmp'    => $idEmp
        ), null, false, true, false, $idShop);

        if (!empty($aList)) {

            return $aList;
        }

        return true;
    }

    private function orderAfter($sType, $idOrder, $idStore, $idShop, $idEmployee)
    {
        $sCallBackUrl = SoraposConfiguration::get(Tools::strtoupper($sType) . '_ORDER_CALLBACK_URL', (int) $idStore);

        if (!empty($sCallBackUrl)) {

            $sURL = str_replace(array('{id_order}', '{id_shop}', '{id_employee}'), array((int) $idOrder, (int) $idShop, (int) $idEmployee), $sCallBackUrl);

            if (stripos($sURL, '{admintoken=') !== false) {

                $aUrl = explode('{admintoken=', $sURL);

                if (isset($aUrl[1]) && !empty($aUrl[1])) {

                    $aController = explode('}', $aUrl[1]);
                }

                if (isset($aController[0]) && !empty($aController[0])) {

                    $classId   = (int) Tab::getIdFromClassName($aController[0]);
                    $sURLToken = Tools::getAdminToken($aController[0] . (int) $classId . (int) $idEmployee);
                    $sURL      = str_replace('{admintoken=' . $aController[0] . '}', $sURLToken, $sURL);
                }
            }

            /* No return, no error, for integrity process reason */
            Tools::file_get_contents($sURL);
        }
    }

    private function updateOrder($idShop, $idStore, $idEmployee, $sDateAdd, $aInfo, $aCart, $sDefaultMailAccount, $sIsoCode)
    {
        $idCustomer        = (int) $this->getDefaultCustomerId($aCart, $idStore, $sDefaultMailAccount);
        $idAddressInvoice  = (int) $this->getDefaultAddressId($idCustomer, $aCart, $idStore, 'invoice');
        $idAddressDelivery = (int) $this->getDefaultAddressId($idCustomer, $aCart, $idStore, 'delivery');
        $idCurrency        = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);
        $aList             = array();

        if (empty($idCurrency)) {
            return false;
        }

        $idOrder = (int) $this->getOrderIDbyStoreDocument($aInfo['document_number'], $idStore, $idShop);

        if (empty($idOrder)) {
            return false;
        }

        if (isset($aInfo['exchange'])) {
            $exchange = $aInfo['exchange'];
        } else {
            $exchange = false;
        }

        $iCurrency = new Currency($idCurrency);
        $iOrder    = new Order($idOrder);

        $iOrder->id_address_delivery = (int) $idAddressDelivery;
        $iOrder->id_address_invoice  = (int) $idAddressInvoice;
        $iOrder->id_customer         = (int) $idCustomer;

        $totalPaid = 0;
        if (!empty($aCart['payments'])) {
            foreach ($aCart['payments'] as $k => $t) {

                foreach ($t as $l => $p) {
                    if ($exchange == true) {
                        if ($p['amount'] < 0 && $p['info'] != 'exchange') {
                            unset($aCart['payments'][$k][$l]);
                        }
                    }
                    $totalPaid += abs($p['amount']);
                }
            }
        }

        if ($exchange == true) {
            $totalReceiptAll = $aCart['global']['total_receipt'] + abs($aCart['global']['total_return_tax_incl']);
        } else {
            $totalReceiptAll = abs($aCart['global']['total_receipt']);
        }

        $idPaid = 0;
        if (SoraposTools::scroundf($totalPaid, 2, 2) >= SoraposTools::scroundf($totalReceiptAll, 2, 2)) {
            $idPaid = 1;
        }

        if (!empty($aInfo['psOrderState'])) {

            $idOrderState = (int) $aInfo['psOrderState'];
        } else {

            $idOrderState = $this->getPSOrderState($aInfo['mode'], $aInfo['recall_mode'], $aInfo['transform_mode'], $idPaid, $exchange);
        }

        if ($idOrderState > 0) {

            $iOrder->current_state = (int) $idOrderState;
        }

        $iOrder->date_upd = $sDateAdd;

        if (!$iOrder->update()) {
            return false;
        }

        if ((int) $aInfo['updateStock'] == 1 && ((int) $aInfo['mode'] == 2 && $aInfo['recall_mode'] == 2) ||
            ((int) $aInfo['mode'] == 1 && $aInfo['recall_mode'] == 1) ||
            ((int) $aInfo['mode'] == 3 && $aInfo['recall_mode'] == 10)) {

            if (((int) $aInfo['mode'] == 1 && $aInfo['recall_mode'] == 1) ||
                ((int) $aInfo['mode'] == 3 && $aInfo['recall_mode'] == 10)) {

                if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
                    /* pass null by default because __consctuct method require one parameter in certain PrestaShop Version */
                    $iOrderReturn              = new OrderReturn(null);
                    $iOrderReturn->id_customer = (int) $idCustomer;
                    $iOrderReturn->id_order    = (int) $idOrder;
                    $iOrderReturn->state       = 5;
                    $iOrderReturn->question    = (isset($aCart['document']['comment']) ? $aCart['document']['comment'] : '');
                    $iOrderReturn->date_add    = $sDateAdd;
                    $iOrderReturn->date_upd    = $sDateAdd;

                    if ($iOrderReturn->add()) {

                        if (!isset($iOrderReturn->id) || empty($iOrderReturn->id)) {

                            $iOrderReturn->id = Db::getInstance()->Insert_ID();
                        }
                    }
                }
            }

            if ($this->CeosAdvancedStock) {
                Module::getInstanceByName('ceosadvancedstock');
            }

            foreach (OrderDetail::getList($idOrder) as $o) {

                foreach ($aCart['products'] as $c) {

                    $idp = explode('-', $c['id_product']);

                    if ($idp[0] == 99999995 || $idp[0] == 99999996 || $idp[0] == 99999997) {
                        continue;
                    }

                    if ((int) $idp[0] == (int) $o['product_id'] && (int) $idp[1] == (int) $o['product_attribute_id']) {

                        if ((int) $aInfo['updateStock'] == 1 && $this->ReservationModule &&
                            $c['extratype'] == 'resa' && isset($idp[2]) && isset($c['o_id_document_detail'])) {

                            $idOrderDetail = SoraposReservation::getInstance()->getIdOrderDetail($idOrder, $idp[2]);

                            if ($idOrderDetail != $o['id_order_detail']) {

                                continue;
                            }
                        }

                        $iOrderDetail = new OrderDetail($o['id_order_detail']);

                        if ($this->DecimalModule === true) {

                            $iOrderDetail->product_quantity_refunded += abs((float) $c['add_qty']);
                            //$iOrderDetail->product_quantity_return = abs((float) $c['add_qty']);
                        } else {

                            $iOrderDetail->product_quantity_refunded += abs((int) $c['add_qty']);
                            // $iOrderDetail->product_quantity_return = abs((int) $c['add_qty']);
                        }

                        if (isset($iOrderDetail->total_refunded_tax_excl)) {
                            $iOrderDetail->total_refunded_tax_excl += abs($c['priceht']);
                            $iOrderDetail->total_refunded_tax_incl += abs($c['pricettc']);
                        }

                        $iOrderDetail->update();

                        /* for updateStock method */
                        $iOrderDetail->product_quantity  = abs($c['add_qty']);
                        $iOrderDetail->oproduct_quantity = abs($o['product_quantity']);

                        if ($this->CeosAdvancedStock) {
                            $aReturnInfos = CeosadvancedstockWarehouses::getOrderDetailForReturn($idOrder, $o['product_id'], $o['product_attribute_id']);
                            if (!empty($aReturnInfos)) {
                                $o['id_warehouse'] = (int) $aReturnInfos[0]['id_warehouse'];
                            }
                        }

                        if (((int) $aInfo['mode'] == 1 && $aInfo['recall_mode'] == 1) ||
                            ((int) $aInfo['mode'] == 3 && $aInfo['recall_mode'] == 10)) {

                            if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
                                if (!empty($iOrderReturn->id)) {

                                    if ($this->DecimalModule === true) {

                                        $quantity = (float) $c['add_qty'];
                                    } else {

                                        $quantity = (int) $c['add_qty'];
                                    }

                                    Db::getInstance()->insert('order_return_detail', array(
                                        'id_order_return'  => (int) $iOrderReturn->id,
                                        'id_order_detail'  => (int) $o['id_order_detail'],
                                        'product_quantity' => abs($quantity),
                                        'id_customization' => 0
                                    ));
                                }
                            }
                        }

                        if ((int) $aInfo['updateStock'] == 1 && $this->ReservationModule && $c['extratype'] == 'resa' &&
                            isset($idp[2]) && isset($c['o_id_document_detail'])) {

                            SoraposReservation::getInstance()->refundReservation((int) $o['id_order_detail'], (int) $c['o_id_document_detail'], (int) $c['add_qty']);
                        } elseif ((int) $aInfo['updateStock'] == 1 && $this->VirtualwalletModule &&
                            $c['extratype'] == 'virw') {

                            if (!isset($aList['swvirtualwallet'])) {

                                $aList['swvirtualwallet'] = array('list' => array());
                            }

                            $aList['swvirtualwallet']['list'][] = SoraposVirtualWallet::getInstance()->refundCredit($idOrder, $o['id_order_detail'], $idCustomer, $idShop);
                        } elseif ((int) $aInfo['updateStock'] == 1 && $this->Swproductlocation && $c['extratype'] == 'pslo' &&
                            isset($idp[2])) {
                            $o['id_warehouse'] = SoraposLocationModule::getInstance()->updateQuantityAvailable($idp[2], $iOrderDetail->product_quantity, (int) $o['id_order_detail'], true);
                        }

                        if ((int) $aInfo['updateStock'] == 1 && abs($c['add_qty']) > 0) {

                            $this->updateStock($idShop, $iOrder, $iOrderDetail, $idOrderState, $idEmployee, 'up', $o['id_warehouse'], (int) $aInfo['warehouse_available'], $idStore, $aInfo['document_number'], $aCart['global']['id_document_group']);
                        } elseif (abs($c['add_qty']) > 0) {
                            if ($this->CeosAdvancedStock) {
                                if (!empty($o['id_warehouse'])) {
                                    CeosadvancedstockWarehouses::setRefundQuantity($o['id_order_detail'], $o['id_warehouse'], $iOrderDetail->product_quantity_refunded);
                                }
                            }
                        }

                    }
                }
            }
        }

        if (isset($aInfo['updatePayment']) && $aInfo['updatePayment'] == 1) {

            $this->deleteAllPaymentByOrderReference($iOrder->reference);

            if (!empty($aCart['payments'])) {

                foreach ($aCart['payments'] as $t) {

                    foreach ($t as $pmnt) {

                        if (!empty($pmnt['dateadded'])) {
                            $sPmntDate = $pmnt['dateadded'];
                        } else {

                            $sPmntDate = $sDateAdd;
                        }

                        $iPayment                  = new OrderPayment();
                        $iPayment->order_reference = pSQL($iOrder->reference);
                        $iPayment->id_currency     = (int) $iCurrency->id;
                        $iPayment->amount          = SoraposTools::scroundf((isset($pmnt['change']) ? abs($pmnt['amount']) - abs($pmnt['change']) : abs($pmnt['amount'])), 2, 2);
                        $iPayment->payment_method  = pSQL($pmnt['type']);
                        $iPayment->conversion_rate = (int) $iCurrency->conversion_rate;
                        $iPayment->transaction_id  = pSQL($aInfo['document_number']);
                        $iPayment->card_number     = '';
                        $iPayment->card_brand      = '';
                        $iPayment->card_expiration = '';
                        $iPayment->card_holder     = '';
                        $iPayment->date_add        = $sPmntDate;
                        $iPayment->add(false);
                    }
                }
            }

            $DELIVERY_NOTE_ON_ORDER = SoraposConfiguration::get('DELIVERY_NOTE_ON_ORDER');

            if (!empty($DELIVERY_NOTE_ON_ORDER)) {

                $this->setDeliveryPayment($iOrder->id, true);
            }
        }

        if ($idOrderState > 0) {

            $this->addOrderHistory($iOrder->id, $idEmployee, $idOrderState);
        }

        $this->orderAfter('UPDATE', $iOrder->id, $idStore, $idShop, $idEmployee);

        if (!empty($aList)) {

            return $aList;
        }

        return true;
    }

    private function addToSoraCaisse($idOrder, $idShop, $idStore, $sDocument, $sDateAdd, $idEmp)
    {
        Db::getInstance()->insert('caissepos_orders', array(
            'id_order'    => (int) $idOrder,
            'document'    => pSQL($sDocument),
            'id_store'    => (int) $idStore,
            'id_shop'     => (int) $idShop,
            'id_employee' => (int) $idEmp,
            'date_add'    => pSQL($sDateAdd)
        ));

        //On joue deux requêtes de MAJ car les lignes de commandes ne sont créer qu'après les lignes de bon d'achat
        Db::getInstance()->update('caissepos_orderslip', array(
            'id_order_created' => (int) $idOrder
        ), 'ori_document_created = "' . pSQL($sDocument) . '"');

        Db::getInstance()->update('caissepos_orderslip', array(
            'id_order_used' => (int) $idOrder
        ), 'document_used = "' . pSQL($sDocument) . '"');
    }

    public static function isSoraCaisseOrder($idOrder)
    {
        $sql = 'SELECT `id_caisse_orders`, `id_order`, `id_store`, `date_add`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders`
                WHERE `id_order` = ' . (int) $idOrder;

        return Db::getInstance()->getRow($sql);
    }

    public static function getOrderStates($idLang, $bInvoice = false, $aInArray = [])
    {
        $aOrderStates = OrderState::getOrderStates($idLang);
        if ($bInvoice == false) {
            foreach ($aOrderStates as $k => $s) {
                if ((int) $s['invoice'] != 0) {
                    unset($aOrderStates[$k]);
                }
            }
        }

        if (!empty($aOrderStates) && !empty($aInArray)) {

            foreach ($aOrderStates as $k => $s) {
                if (!in_array($s['id_order_state'], $aInArray)) {
                    unset($aOrderStates[$k]);
                }
            }
        }

        return array_values($aOrderStates);
    }

    public function getPrestaShopOrderStates($idLang)
    {
        return self::getOrderStates($idLang);
    }

    public function getPrestaShopClickCollectOrderStates($idLang, $bInvoice = true)
    {
        return self::getOrderStates($idLang, $bInvoice);
    }

    public function getPrestaShopOrdersStatesByDocumentsIds($idLang, $aDocIds)
    {
        $sql = 'SELECT co.`id_order`, co.`document`, sl.`name`, s.`color`, o.`current_state`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders` co
                INNER JOIN `' . _DB_PREFIX_ . 'orders` o
                    ON o.`id_order` = co.`id_order`
                LEFT JOIN `' . _DB_PREFIX_ . 'order_state` s
                    ON s.`id_order_state` = o.`current_state`
                LEFT JOIN `' . _DB_PREFIX_ . 'order_state_lang` sl
                    ON sl.`id_order_state` = o.`current_state` AND sl.`id_lang` = ' . (int) $idLang . '
                WHERE co.document IN ("' . implode('","', $aDocIds) . '")';

        return Db::getInstance()->executeS($sql);
    }

    public function updateSummaryIndex($idEmployee, $aStores)
    {
        if ($this->Swcheckoutsummary == true) {

            Module::getInstanceByName('swcheckoutsummary')->updateSummaryIndex($idEmployee, $aStores);
            return true;
        }

        return false;
    }

    public function changeOrderStateByDocumentName($idStore, $sDocumentName, $idOrderState, $idEmployee, $idAddressDelivery, $idAddressInvoice, $bReturnStateInfo = false, $idShop = null)
    {
        $idOrder = (int) $this->getOrderIDbyStoreDocument($sDocumentName, $idStore, $idShop);

        if (!empty($idOrder)) {

            $iOrder                = new Order($idOrder);
            $iOrder->current_state = (int) $idOrderState;
            if (empty($iOrder->id_address_delivery)) {

                $iOrder->id_address_delivery = (int) $idAddressDelivery;
            }

            if (empty($iOrder->id_address_invoice)) {

                $iOrder->id_address_invoice = (int) $idAddressInvoice;
            }
            $bUpdate = $iOrder->update();

            if ($bUpdate == true) {

                $this->addOrderHistory($iOrder->id, $idEmployee, $idOrderState);

                if (!empty($bReturnStateInfo)) {

                    $iOrderState = new OrderState($idOrderState);

                    $aData = array(
                        'name'  => $iOrderState->name,
                        'color' => $iOrderState->color
                    );

                    return $aData;
                }

                return true;
            }
        }

        return false;
    }

    private function updateStock($idShop, $iOrder, $iOrderDetail, $idOrderState, $idEmployee, $way, $idWarehouse, $findFirstAvailableWarehouse, $idStore, $sDocumentNumber, $idDocumentGroup = null)
    {
        if ($this->DecimalModule === false && !SoraposTools::decimalIsInteger($iOrderDetail->product_quantity)) {

            return false;
        }

        if ($idOrderState != Configuration::get('PS_OS_CANCELED') &&
            $idOrderState != Configuration::get('PS_OS_ERROR')) {

            SoraposStock::getInstance()->updateQuantity($iOrderDetail->product_id, $iOrderDetail->product_quantity, $idShop, $idWarehouse, $idEmployee, $way, $findFirstAvailableWarehouse, $iOrderDetail->product_attribute_id, $iOrder->id, $idStore, $sDocumentNumber, $idDocumentGroup);
        }
    }

    private function updateAllStock($idShop, $aCart, $idEmployee, $way, $aInfo, $idCustomer = 0, $idStore = 0, $idLang = 0, $idAddressDelivery = 0, $sDocumentNumber = null)
    {

        if (!empty($aCart) && isset($aCart['products']) && !empty($aCart['products'])) {

            $aList = array();

            foreach ($aCart['products'] as $c) {

                $idp = explode('-', $c['id_product']);

                if ($idp[0] == 99999995 || $idp[0] == 99999996 || $idp[0] == 99999997) {
                    continue;
                }

                if ($this->DecimalModule === false && !SoraposTools::decimalIsInteger($c['add_qty'])) {
                    continue;
                }

                if ($this->ReservationModule && $c['extratype'] == 'resa' && isset($idp[2])) {

                    if (!isset($aList['sw_reservation'])) {
                        $aList['sw_reservation'] = array('list' => array());
                    }

                    $aList['sw_reservation']['list'][] = SoraposReservation::getInstance()->setReservation(
                        (int) $c['id_document'], (int) $c['id_document_detail'], 0, 0, (int) $idp[2], (int) $idp[0], (int) $idCustomer, (int) $idStore, abs($c['add_qty']), $idLang, $idAddressDelivery, $c['comment']
                    );
                } elseif ((int) $aInfo['updateStock'] == 1 && $this->Swproductlocation && $c['extratype'] == 'pslo' &&
                    isset($idp[2])) {
                    $aInfo['id_warehouse'] = SoraposLocationModule::getInstance()->updateQuantityAvailable($idp[2], $c['add_qty'], 0, true);
                }

                SoraposStock::getInstance()->updateQuantity($idp[0], $c['add_qty'], $idShop, (int) $aInfo['id_warehouse'], $idEmployee, $way, (int) $aInfo['warehouse_available'], (int) $idp[1], null, $idStore, $sDocumentNumber);
            }

            if (!empty($aList)) {
                return $aList;
            }
        }

        return true;
    }

    private function getDefaultCustomerId($aCart, $idStore, $sDefaultMailAccount)
    {
        if (isset($aCart['customer']) && isset($aCart['customer']['id_customer']) &&
            !empty($aCart['customer']['id_customer'])) {

            return (int) $aCart['customer']['id_customer'];
        } else {

            $defaultCustomerId = (int) SoraposConfiguration::get('ANONYMOUS_CUSTOMER', $idStore);

            if (empty($defaultCustomerId)) {

                $iCustomer = new Customer();

                $aRequiredDefinition = SoraposTools::getRequiredDefinition('Customer');

                $iCustomer->passwd        = Tools::encrypt(Tools::passwdGen());
                $iCustomer->firstname     = 'SCPOS';
                $iCustomer->lastname      = 'Anonymous';
                $iCustomer->email         = $sDefaultMailAccount;
                $iCustomer->newsletter    = false;
                $iCustomer->interest      = '-';
                $iCustomer->establishment = '-';
                $iCustomer->website       = '';
                $iCustomer->siret         = '0';
                $iCustomer->ape           = '';

                if (in_array('birthday', $aRequiredDefinition) == true) {

                    $iCustomer->birthday = '1970-01-01';
                }

                $iCustomer->save();

                SoraposConfiguration::insert('ANONYMOUS_CUSTOMER', $iCustomer->id, $idStore);

                return (int) $iCustomer->id;
            }

            return (int) $defaultCustomerId;
        }
    }

    private function getDefaultAddressId($idCustomer, $aCart, $idStore, $sType)
    {
        if (isset($aCart['address_' . $sType]) && isset($aCart['address_' . $sType]['id_address']) &&
            !empty($aCart['address_' . $sType]['id_address'])) {

            return (int) $aCart['address_' . $sType]['id_address'];
        } else {

            $defaultAddressId = (int) SoraposConfiguration::get('ANONYMOUS_ADDRESS', $idStore);

            if (empty($defaultAddressId)) {

                $iAddress               = new Address();
                $iAddress->alias        = 'anonymous';
                $iAddress->id_customer  = (int) $idCustomer;
                $iAddress->firstname    = 'Store';
                $iAddress->lastname     = 'Anonymous';
                $iAddress->address1     = 'anonymous';
                $iAddress->postcode     = '01000';
                $iAddress->city         = 'anonymous';
                $iAddress->id_country   = Configuration::get('PS_COUNTRY_DEFAULT');
                $iAddress->phone        = '0100000000';
                $iAddress->phone_mobile = '0600000000';
                $iAddress->save();

                SoraposConfiguration::insert('ANONYMOUS_ADDRESS', $iAddress->id, $idStore);

                return (int) $iAddress->id;
            }

            return (int) $defaultAddressId;
        }
    }

    private function getIdGroupShopByIdShop($idShop)
    {
        $sql = 'SELECT `id_shop_group`
                FROM `' . _DB_PREFIX_ . 'shop`
                WHERE `id_shop` = ' . (int) $idShop;

        return (int) Db::getInstance()->getValue($sql);
    }

    private function getTotalRate($mTaxCollection)
    {
        if (empty($mTaxCollection)) {

            return 0;
        }

        if (!is_array($mTaxCollection)) {

            $aTaxCollection = SoraposTools::unserializeFromInput($mTaxCollection);
        } else {

            $aTaxCollection = $mTaxCollection;
        }

        /* Tax l'une apres l'autre */
        if ((int) $aTaxCollection['computation_method'] == 2) {

            $taxes = 1;
            foreach ($aTaxCollection['rates'] as $tax) {

                $taxes *= (1 + (abs($tax) / 100));
            }

            /* ex : 20.00000 pour taxes 20% */
            return (float) ($taxes - 1) * 100;
        } else {

            $taxes = 0;

            foreach ($aTaxCollection['rates'] as $tax) {
                $taxes += abs($tax);
            }

            /* ex : 20.00000 pour taxes 20% */
            return (float) $taxes;
        }
    }

    public static function getSoraCaisseOrderStates()
    {
        $sql = 'SELECT `id_caisse_order_state`, `id_presta_state`, `state`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders_state`';

        return Db::getInstance()->executeS($sql);
    }

    private function getPSOrderState($idSoraState, $idRecall, $idTransform, $paid, $exchange)
    {
        $sql = 'SELECT `id_presta_state`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders_state`
                WHERE `id_sora_state` = ' . (int) $idSoraState .
        ' AND `id_sora_recall` = ' . (int) $idRecall .
        ' AND `id_sora_transform` = ' . (int) $idTransform .
        ' AND `paid` = ' . (int) $paid .
        ' AND `exchange` = ' . (int) $exchange;

        return (int) Db::getInstance()->getValue($sql);
    }

    private function getStoreReference($idStore, $idShop, $sDocumentNumber, $bDocumentMode = false)
    {
        if ($bDocumentMode == true) {
            /* Pas compatible Multi-boutique avec multi ecomkey */
            return str_replace(array('-', 'I'), array('', ''), $sDocumentNumber);
        } else {

            do {
                $reference = strtoupper(Tools::passwdGen(9, 'NO_NUMERIC'));
            } while (Order::getByReference($reference)->count());

            return $reference;
        }
    }

    private function setOrderDetailTax($id_order_detail, $id_tax_rules_group, $unit_amount, $total_amount)
    {
        $aTaxCollection = SoraposProduct::getTaxesCollection($id_tax_rules_group);

        if (!empty($aTaxCollection)) {

            foreach ($aTaxCollection as $txc) {

                if (!empty($txc['id_tax'])) {

                    foreach ($txc['id_tax'] as $taxId) {

                        if ($taxId > 0) {

                            Db::getInstance()->insert('order_detail_tax', array(
                                'id_order_detail' => (int) $id_order_detail,
                                'id_tax'          => (int) $taxId,
                                'unit_amount'     => $unit_amount,
                                'total_amount'    => $total_amount
                            ));
                        }
                    }
                }
            }
        }
    }

    public function getOrderIDbyStoreDocument($sDocumentNumber, $idStore, $idShop = null)
    {
        $sql = 'SELECT `id_order`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders`
                WHERE `document` = "' . pSQL($sDocumentNumber) . '"
                AND `id_store` = ' . (int) $idStore . (!empty($idShop) ? ' AND `id_shop` = ' . (int) $idShop : '');

        return (int) Db::getInstance()->getValue($sql);
    }

    private function deleteAllPaymentByOrderReference($sOrderReference)
    {
        Db::getInstance()->delete('order_payment', 'order_reference = "' . pSQL($sOrderReference) . '"');
        return false;
    }

    private function getProductWeight($idProduct, $idProductAttribute = null)
    {
        $weight = 0;
        if (!empty($idProductAttribute)) {

            $sql = 'SELECT `weight`
                    FROM `' . _DB_PREFIX_ . 'product_attribute`
                    WHERE `id_product` = ' . (int) $idProduct .
            ' AND `id_product_attribute` = ' . (int) $idProductAttribute;

            $weight = Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue($sql);
        }

        if (empty($weight) || (float) $weight <= 0) {

            $sql = 'SELECT `weight`
                    FROM `' . _DB_PREFIX_ . 'product`
                    WHERE `id_product` = ' . (int) $idProduct;

            $weight = Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue($sql);
        }

        return (float) $weight;
    }

    private function addOrderHistory($idOrder, $idEmployee, $idOrderState)
    {
        $sql = 'SELECT `id_order_state`
		FROM `' . _DB_PREFIX_ . 'order_history`
		WHERE `id_order` = ' . (int) $idOrder . '
		ORDER BY `date_add` DESC, `id_order_history` DESC';

        $lastOs = (int) Db::getInstance()->getValue($sql);

        if ($lastOs != $idOrderState) {

            Db::getInstance()->insert('order_history', array(
                'id_order'       => (int) $idOrder,
                'id_order_state' => (int) $idOrderState,
                'id_employee'    => (int) $idEmployee,
                'date_add'       => date('Y-m-d H:i:s')
            ));
        }
    }

    public static function changeDeliveryNoteState($state)
    {

        $sql = 'SELECT `id_presta_state`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders_state`
                WHERE `id_sora_recall` NOT IN (1,10)';

        $aRes = Db::getInstance()->executeS($sql);

        if (!empty($aRes)) {

            $aData = array();
            foreach ($aRes as $status) {
                $aData[] = $status['id_presta_state'];
            }

            if (version_compare(_PS_VERSION_, '1.6.1.1', '>')) {

                $sField = 'pdf_delivery';
            } else {

                $sField = 'delivery';
            }

            Db::getInstance()->update('order_state', array(
                $sField => (int) $state
            ), 'id_order_state IN (' . pSQL(implode(',', $aData)) . ')');
        }
    }

    private function getIdOrderInvoiceByIdOrder($idOrder)
    {
        $sql = 'SELECT `id_order_invoice`
                FROM `' . _DB_PREFIX_ . 'order_invoice`
                WHERE `id_order` = ' . (int) $idOrder;

        return Db::getInstance()->getValue($sql);
    }

    private function setIdOrderInvoiceInOrderDetails($idOrder)
    {
        $idOrderInvoice = (int) $this->getIdOrderInvoiceByIdOrder($idOrder);

        if (empty($idOrderInvoice)) {

            return false;
        }

        Db::getInstance()->update('order_detail', array(
            'id_order_invoice' => (int) $idOrderInvoice
        ), 'id_order = ' . (int) $idOrder);
    }

    private function setDeliveryPayment($idOrder, $bResetPayments = false)
    {
        $idOrderInvoice = (int) $this->getIdOrderInvoiceByIdOrder($idOrder);

        if (empty($idOrderInvoice)) {

            return false;
        }

        if ($bResetPayments == true) {

            Db::getInstance()->delete('order_invoice_payment', 'id_order = ' . (int) $idOrder);
        }

        $sql = 'SELECT DISTINCT op.id_order_payment
                FROM `' . _DB_PREFIX_ . 'order_payment` op
                INNER JOIN `' . _DB_PREFIX_ . 'orders` o ON (o.reference = op.order_reference)
                LEFT JOIN `' . _DB_PREFIX_ . 'order_invoice_payment` oip ON (oip.id_order_payment = op.id_order_payment)
                WHERE (oip.id_order != ' . (int) $idOrder . ' OR oip.id_order IS NULL) AND o.id_order = ' . (int) $idOrder;

        $id_order_payments = Db::getInstance()->executeS($sql);

        if (!empty($id_order_payments)) {

            foreach ($id_order_payments as $order_payment) {

                Db::getInstance()->insert('order_invoice_payment', array(
                    'id_order_invoice' => (int) $idOrderInvoice,
                    'id_order_payment' => (int) $order_payment['id_order_payment'],
                    'id_order'         => (int) $idOrder
                ));
            }
        }
    }

    public static function getPSOrdersByState($aParams)
    {

        if (isset($aParams['id_lang'])) {
            $id_lang = (int) $aParams['id_lang'];
        } else {
            return false;
        }

        if (isset($aParams['id_shop'])) {
            $id_shop = (int) $aParams['id_shop'];
        } else {
            return false;
        }

        if (isset($aParams['keyword']) && !empty($aParams['keyword'])) {
            $keyword = $aParams['keyword'];
        } else {
            $keyword = '';
        }

        if (isset($aParams['datefrom']) && !empty($aParams['datefrom'])) {
            $dateFrom = $aParams['datefrom'];
        } else {
            $dateFrom = false;
        }

        if (isset($aParams['dateto']) && !empty($aParams['dateto'])) {
            $dateTo = $aParams['dateto'];
        } else {
            $dateTo = false;
        }

        if (isset($aParams['offset'])) {
            $offset = (int) $aParams['offset'];
        } else {
            return false;
        }

        if (isset($aParams['aState']) && is_array($aParams['aState'])) {
            $sState = implode(',', $aParams['aState']);
        } else {
            $sState = false;
        }

        if (isset($aParams['aCarrier']) && is_array($aParams['aCarrier'])) {
            $sCarrier = implode(',', $aParams['aCarrier']);
        } else {
            $sCarrier = false;
        }

        if (isset($aParams['limit'])) {
            $limit = (int) $aParams['limit'];
        } else {
            $limit = 20;
        }

        $sLastNameLike = $sFirstNameLike = '';

        $sSearch = trim($keyword);

        if (stripos($sSearch, '@') != false) {
            $sEmail = ' c.`email` LIKE "' . pSQL($sSearch) . '%"';
        } elseif (stripos($sSearch, ' ') === false) {
            $sSep = ' OR ';

            $sEmail         = ' c.`email` LIKE "' . pSQL($sSearch) . '%"';
            $sLastNameLike  = ' c.`lastname` LIKE "' . pSQL($sSearch) . '%"';
            $sFirstNameLike = ' c.`firstname` LIKE "' . pSQL($sSearch) . '%"';
        } else {
            $words = explode(' ', $sSearch);

            if (Tools::strlen($words[0]) < 3) {
                $sSep = ' OR ';

                $sLastNameLike  = ' OR c.`lastname` LIKE "' . pSQL($sSearch) . '%"';
                $sFirstNameLike = ' OR c.`firstname` LIKE "' . pSQL($sSearch) . '%"';
            } else {
                $sSep = ' AND ';

                for ($i = 0; $i < count($words); $i++) {
                    if (!empty($words[$i])) {
                        $sLastNameLike .= ' OR c.`lastname` LIKE "%' . pSQL($words[$i]) . '%"';
                        $sFirstNameLike .= ' OR c.`firstname` LIKE "%' . pSQL($words[$i]) . '%"';
                    }
                }
            }
        }

        $sEmail         = (!empty($sEmail) ? ' OR (' . ltrim($sEmail, ' OR') . ')' : '');
        $sLastNameLike  = (!empty($sLastNameLike) ? '(' . ltrim($sLastNameLike, ' OR') . ')' : '0');
        $sFirstNameLike = (!empty($sFirstNameLike) ? $sSep . '(' . ltrim($sFirstNameLike, ' OR') . ')' : '');

        $sql = 'SELECT o.id_order, o.reference, o.date_add, c.firstname, c.lastname, c.email, o.total_paid, o.total_paid_real, osl.name as "state_name", cr.name as "carrier_name", os.color
                FROM `' . _DB_PREFIX_ . 'orders` o
                INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = o.id_customer
                INNER JOIN `' . _DB_PREFIX_ . 'order_state` os ON os.id_order_state = o.current_state
                INNER JOIN `' . _DB_PREFIX_ . 'order_state_lang` osl ON osl.id_order_state = o.current_state AND osl.id_lang = ' . (int) $id_lang . '
                INNER JOIN `' . _DB_PREFIX_ . 'carrier` cr ON cr.id_carrier = o.id_carrier
                WHERE 1
                AND o.id_shop = ' . (int) $id_shop;

        if (!empty($sState)) {
            $sql .= ' AND o.current_state IN (' . $sState . ')';
        }

        if (!empty($sCarrier)) {
            $sql .= ' AND o.id_carrier IN (' . $sCarrier . ')';
        }

        if (!empty($keyword)) {
            $sql .= ' AND (' . rtrim($sLastNameLike . $sFirstNameLike . $sEmail, ' OR');
            $sql .= ' OR o.reference = "' . $keyword . '")';
        }

        if (!empty($dateFrom)) {
            $sql .= ' AND o.date_add > "' . $dateFrom . '"';
        }

        if (!empty($dateTo)) {
            $sql .= ' AND o.date_add < "' . $dateTo . '"';
        }
        $sql .= ' ORDER BY o.`date_add` ASC LIMIT ' . (int) $offset . ',' . (int) $limit;
        return Db::getInstance()->executeS($sql);
    }

    public function getClickAndCollectOrderDetails($id_order, $id_store, $isocode, $cc_state_out)
    {
        if (isset($id_order) && !empty($id_order)) {
            $iOrder = new Order((int) $id_order);

            if (!Validate::isLoadedObject($iOrder)) {
                return false;
            }

            if (!is_int($isocode)) {

                $idCurrency = SoraposTools::getIdCurrencyByIsoCode($isocode);
            } else {

                $idCurrency = (int) $isocode;
            }

            if ($idCurrency != $iOrder->id_currency) {
                return '-1';
            }

            $iCustomer = new Customer($iOrder->id_customer);

            if (Validate::isLoadedObject($iCustomer)) {
                $iGroup = new Group($iCustomer->id_default_group);

                $aCustomer = [
                    'id_customer'      => $iOrder->id_customer,
                    'id_default_group' => $iCustomer->id_default_group,
                    'lastname'         => $iCustomer->lastname,
                    'firstname'        => $iCustomer->firstname,
                    'birthday'         => $iCustomer->birthday,
                    'email'            => $iCustomer->email,
                    'price_method'     => (int) $iGroup->price_display_method,
                    'siret'            => $iCustomer->siret,
                    'ape'              => $iCustomer->ape
                ];
            } else {
                $aCustomer = [];
            }

            $aPayments = $iOrder->getOrderPayments();

            if (!empty($aPayments)) {
                foreach ($aPayments as $k => $pm) {
                    // Pour des raisons de sécurité on ne récupère PAS les informations bancaire des clients
                    if (isset($pm->card_number)) {
                        unset($aPayments[$k]->card_number);
                    }
                    if (isset($pm->card_brand)) {
                        unset($aPayments[$k]->card_brand);
                    }
                    if (isset($pm->card_expiration)) {
                        unset($aPayments[$k]->card_expiration);
                    }
                    if (isset($pm->card_holder)) {
                        unset($aPayments[$k]->card_holder);
                    }
                    // END Pour des raisons de sécurité on ne récupère PAS les informations bancaire des clients
                }
            }

            $carrier = new Carrier((int) $iOrder->id_carrier);

            $sql = 'SELECT `shipping_cost_tax_excl`, `shipping_cost_tax_incl`, `tracking_number`
                    FROM `' . _DB_PREFIX_ . 'order_carrier`
                    WHERE `id_order` = ' . (int) $iOrder->id . ' AND `id_carrier` = ' . (int) $iOrder->id_carrier;

            $aCarrier = Db::getInstance()->getRow($sql);

            if (!empty($aCarrier)) {
                $carrier->shipping_cost_tax_incl = $aCarrier['shipping_cost_tax_incl'];
                $carrier->shipping_cost_tax_excl = $aCarrier['shipping_cost_tax_excl'];
                $carrier->tracking_number        = $aCarrier['tracking_number'];
                $carrier->carrier_tax_rate       = $iOrder->carrier_tax_rate;
            }
            if (!isset($carrier->id_tax_rules_group)) {
                $carrier->id_tax_rules_group = (int) $carrier->getIdTaxRulesGroup();
            }
            $aTaxes = SoraposProduct::getTaxesCollection($carrier->id_tax_rules_group);

            $carrier->tax_collection = $aTaxes[$carrier->id_tax_rules_group];
            $carrier->tax_name       = $aTaxes[$carrier->id_tax_rules_group]['name'];

            $carrier->delay = $carrier->delay[$iOrder->id_lang];

            if (file_exists(_PS_SHIP_IMG_DIR_ . (int) $iOrder->id_carrier . '.jpg')) {
                $carrier->image_url = SoraposTools::getBaseURL() . 'img/s/' . (int) $iOrder->id_carrier . '.jpg';
            } else {
                $carrier->image_url = '';
            }

            $aStatesId = [];

            if (!empty($cc_state_out)) {
                foreach ($cc_state_out as $st) {
                    $aStatesId[] = $st;
                }
            }

            $aOrder = [
                'order'            => $iOrder,
                'customer'         => $aCustomer,
                'address_invoice'  => SoraposCustomer::getFormatedAddress($iOrder->id_address_invoice, $iOrder->id_lang),
                'address_delivery' => SoraposCustomer::getFormatedAddress($iOrder->id_address_delivery, $iOrder->id_lang),
                'payments'         => $aPayments,
                'carrier'          => $carrier,
                'cc_state_out'     => self::getOrderStates($iOrder->id_lang, true, $aStatesId)
            ];

            $aProduct = $iOrder->getProducts();

            if (!empty($aProduct)) {

                $aConfigEcotax = Configuration::getMultiple(array('PS_ECOTAX_TAX_RULES_GROUP_ID'));

                foreach ($aProduct as &$p) {
                    $p['image_url'] = SoraposSearchIndexer::getProductImageURL($p['product_id'], $p['product_attribute_id'], $p['id_shop'], $iOrder->id_lang);

                    $p['supplier_name'] = Supplier::getNameById($p['id_supplier']);

                    $aP = SoraposSearchIndexer::getInstance()->getProductById($p['product_id'], $p['product_attribute_id'], $p['id_shop'], $iOrder->id_lang, $id_store);

                    if (!empty($aP)) {
                        $p['id_category_default'] = $aP['id_category_default'];
                        $p['category_default']    = $aP['category_default'];
                        $p['id_manufacturer']     = $aP['id_manufacturer'];
                        $p['manufacturer_name']   = $aP['manufacturer_name'];
                        $p['operation_type']      = $aP['operation_type'];
                    } else {
                        $p['id_category_default'] = 0;
                        $p['category_default']    = '';
                        $p['id_manufacturer']     = 0;
                        $p['manufacturer_name']   = '';
                        $p['operation_type']      = '';
                    }

                    if ($this->DecimalModule == true) {
                        $idType = SoraposDecimal::getIdTypeByProductId($p['product_id']);

                        if (!empty($idType)) {
                            $iSoraposDecimal   = new SoraposDecimal($idType, $iOrder->id_lang);
                            $p['decimal_unit'] = $iSoraposDecimal->type[$iOrder->id_lang];
                        }
                    }

                    $aTaxes = SoraposProduct::getTaxesCollection($p['id_tax_rules_group']);

                    $p['tax_collection'] = $aTaxes[$p['id_tax_rules_group']];
                    $p['tax_name']       = $aTaxes[$p['id_tax_rules_group']]['name'];

                    if ($p['ecotax'] > 0) {
                        $aEcotaxTaxes = SoraposProduct::getTaxesCollection((int) $aConfigEcotax['PS_ECOTAX_TAX_RULES_GROUP_ID']);

                        $p['ecotax_tax_collection'] = $aEcotaxTaxes[$aConfigEcotax['PS_ECOTAX_TAX_RULES_GROUP_ID']];
                    } else {
                        $p['ecotax_tax_collection'] = [];
                    }

                    unset($p['image']);

                    $p['unit_price_tax_excl'] = $p['original_product_price'];
                    $p['unit_price_tax_incl'] = SoraposProduct::calculatePrice($p['unit_price_tax_excl'], $aTaxes, 'incl');
                }
            }

            $aOrder['products'] = $aProduct;

            return $aOrder;
        }
    }

    public function changeClickAndCollectOrderState($id_order, $id_state, $id_employee)
    {

        if (isset($id_order)) {
            $id_order = (int) $id_order;
        } else {
            return false;
        }

        if (isset($id_state)) {
            $id_state = (int) $id_state;
        } else {
            return false;
        }

        if (isset($id_employee)) {
            $id_employee = (int) $id_employee;
        } else {
            return false;
        }

        $order = new Order($id_order);

        if (Validate::isLoadedObject($order)) {

            $order_state = new OrderState($id_state);

            if (Validate::isLoadedObject($order_state)) {
                $current_order_state = $order->getCurrentOrderState();

                if ($current_order_state->id != $order_state->id) {

                    Context::getContext()->employee = new Employee($id_employee);

                    // Create new OrderHistory
                    $history                 = new OrderHistory();
                    $history->id_order       = $order->id;
                    $history->id_employee    = $id_employee;
                    $history->id_order_state = (int) $order_state->id;
                    $history->changeIdOrderState((int) $order_state->id, $order->id);

                    // Save all changes
                    if ($history->add()) {
                        // synchronizes quantities if needed..
                        if (Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT')) {
                            foreach ($order->getProducts() as $product) {
                                if (StockAvailable::dependsOnStock($product['product_id'])) {
                                    StockAvailable::synchronize($product['product_id'], (int) $product['id_shop']);
                                }
                            }
                        }
                    }
                }

                return true;
            }
        }
    }

    public function getClickAndCollectPrestaShopInvoice($id_order)
    {
        if (isset($id_order)) {
            $id_order = (int) $id_order;
        } else {
            return false;
        }

        $aOrder = $this->isSoraCaisseOrder($id_order);

        if (!empty($aOrder)) {
            return 1;
        }

        if (!is_dir(_PS_CACHE_DIR_ . 'tcpdf/')) {
            mkdir(_PS_CACHE_DIR_ . 'tcpdf/');
        }

        $order = new Order($id_order);

        if (!Validate::isLoadedObject($order)) {
            return false;
        }

        if ($order->invoice_number == 0) {
            return 1;
        }

        $order_invoice_list = $order->getInvoicesCollection();
        Hook::exec('actionPDFInvoiceRender', array('order_invoice_list' => $order_invoice_list));

        $pdf = new PDF($order_invoice_list, PDF::TEMPLATE_INVOICE, Context::getContext()->smarty);

        $sPDF = $pdf->render('S');

        $sString = base64_encode($sPDF);
        return strtr($sString, '+/', '-_');
    }

    private function validateClickAndCollectOrder($idShop, $idStore, $idLang, $idEmp, $sDateAdd, $aInfo, $aCart, $sDefaultMail, $sIsoCode)
    {
        $iOriOrder = new Order($aCart['ccinfo']['id_order']);

        if (Validate::isLoadedObject($iOriOrder)) {

            $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

            if (empty($idCurrency)) {
                return false;
            }

            $iCurrency = new Currency($idCurrency);

            /*
             * Pas de facture et pas de paiement initiaux :
             * On modifie la commande PrestaShop existante
             *  - On ajoute les paiements
             *  - On modifie l'entete de commande (Address, etc.)
             *  - On remplace la liste des produits de la commande
             */
            if (empty($iOriOrder->invoice_number) && $iOriOrder->total_paid_real < 0.000001) {
                $totalPaid = 0;
                if (!empty($aCart['payments'])) {

                    $this->deleteAllPaymentByOrderReference($iOriOrder->reference);

                    foreach ($aCart['payments'] as $t) {

                        foreach ($t as $pmnt) {

                            if (!empty($pmnt['dateadded'])) {

                                $sPmntDate = $pmnt['dateadded'];
                            } else {

                                $sPmntDate = $sDateAdd;
                            }

                            $iPayment                  = new OrderPayment();
                            $iPayment->order_reference = pSQL($iOriOrder->reference);
                            $iPayment->id_currency     = (int) $iCurrency->id;
                            $iPayment->amount          = SoraposTools::scroundf((isset($pmnt['change']) ? abs($pmnt['amount']) - abs($pmnt['change']) : abs($pmnt['amount'])), 2, 2);
                            $iPayment->payment_method  = pSQL($pmnt['type']);
                            $iPayment->conversion_rate = (int) $iCurrency->conversion_rate;
                            $iPayment->transaction_id  = pSQL($aInfo['document_number']);
                            $iPayment->card_number     = '';
                            $iPayment->card_brand      = '';
                            $iPayment->card_expiration = '';
                            $iPayment->card_holder     = '';
                            $iPayment->date_add        = $sPmntDate;
                            $iPayment->add(false);

                            $totalPaid += abs($pmnt['amount']);
                        }
                    }
                }

                $idOrderState = $this->getPSOrderState($aInfo['mode'], $aInfo['recall_mode'], $aInfo['transform_mode'], 2, false);

                $iOriOrder->id_address_delivery = (int) $aCart['address_delivery']['id_address'];
                $iOriOrder->id_address_invoice  = (int) $aCart['address_invoice']['id_address'];
                $iOriOrder->payment             = pSQL($aInfo['document_number']);
                $iOriOrder->current_state       = (int) $idOrderState;
                $iOriOrder->module              = 'soracaissepos';
                $iOriOrder->total_paid_tax_incl = abs(SoraposTools::scroundf($aCart['global']['total_receipt'], 2, 2));
                $iOriOrder->total_paid_tax_excl = abs(SoraposTools::scroundf($aCart['global']['total_receipt_ht'], 2, 2));
                $iOriOrder->total_paid_real     = $totalPaid;
                $iOriOrder->total_paid          = abs($aCart['global']['total_receipt']);
                $iOriOrder->total_products      = abs($aCart['global']['totalht_receipt_without_global_reduction']);
                $iOriOrder->total_products_wt   = abs($aCart['global']['total_receipt_without_global_reduction']);
                $iOriOrder->date_upd            = $sDateAdd;
                $iOriOrder->update();

                $aOd = OrderDetail::getList($iOriOrder->id);

                if (!empty($aOd)) {
                    foreach ($aOd as $o) {

                        $iOriOrderDetail = new OrderDetail($o['id_order_detail']);
                        $iOriOrderDetail->delete();
                    }
                }

                $totalReductionHT = $totalReductionTTC = $totalPriceHThr = $totalPriceTTChr = 0;

                foreach ($aCart['products'] as $c) {

                    $idWarehouse = $percentage = $ReductionAmountHT = $ReductionAmountTTC = $ecotaxTTC = $ecotaxRate = 0;

                    $idp = explode('-', $c['id_product']);

                    if ($c['add_qty'] < 0.00001 || $idp[0] == 99999994 || $idp[0] == 99999995 || $idp[0] == 99999996 || $idp[0] == 99999997) {

                        continue;
                    }

                    $iOrderDetail = new OrderDetail();

                    $iOrderDetail->id_order             = (int) $iOriOrder->id;
                    $iOrderDetail->product_id           = (int) $idp[0];
                    $iOrderDetail->product_attribute_id = ((int) $idp[1] > 0 ? (int) $idp[1] : null);

                    if (!Validate::isCatalogName($c['name'])) {
                        $c['name'] = str_replace(['^', '[', '<', '>', ';', '=', '#', '{', '}', ']'], '', $c['name']);
                        if (empty($c['name'])) {
                            $c['name'] = 'invalid name';
                        }
                    }

                    $iOrderDetail->product_name = pSQL($c['name']);

                    if ($this->DecimalModule === true) {

                        $iOrderDetail->product_quantity          = abs((float) $c['add_qty']);
                        $iOrderDetail->product_quantity_in_stock = (float) Product::getQuantity($idp[0], $idp[1]);
                    } else {

                        $iOrderDetail->product_quantity          = abs((int) $c['add_qty']);
                        $iOrderDetail->product_quantity_in_stock = (int) Product::getQuantity($idp[0], $idp[1]);
                    }

                    $iOrderDetail->product_ean13              = (!empty($c['ean']) ? pSQL($c['ean']) : null);
                    $iOrderDetail->product_upc                = (!empty($c['upc']) ? pSQL($c['upc']) : null);
                    $iOrderDetail->product_reference          = (!empty($c['reference']) ? pSQL($c['reference']) : null);
                    $iOrderDetail->product_supplier_reference = (!empty($c['supplier_reference']) ? pSQL($c['supplier_reference']) : null);
                    $iOrderDetail->product_weight             = $this->getProductWeight((int) $idp[0], (int) $idp[1]);

                    if (!empty($this->PS_ADVANCED_STOCK_MANAGEMENT)) {

                        $iProduct = new Product((int) $idp[0]);

                        $advancedStockManagement = (int) $iProduct->advanced_stock_management;
                        unset($iProduct);

                        if ($advancedStockManagement == 1 || $this->PS_ADVANCED_STOCK_MANAGEMENT == 3) {

                            $idWarehouse = (int) $aInfo['id_warehouse'];
                        }
                    }

                    $iOrderDetail->id_warehouse           = $idWarehouse;
                    $iOrderDetail->product_price          = abs($c['pricettc']);
                    $iOrderDetail->original_product_price = abs($c['unit_price_tax_excl']);
                    $iOrderDetail->unit_price_tax_incl    = abs($c['price_without_reduction']);
                    $iOrderDetail->unit_price_tax_excl    = abs($c['unit_price_tax_excl']);
                    $iOrderDetail->total_price_tax_incl   = abs($c['pricettc']);
                    $iOrderDetail->total_price_tax_excl   = abs($c['priceht']);

                    if ($c['reduction_type'] == 'percentage') {

                        $percentage = abs($c['reduction']);
                    }

                    $iOrderDetail->reduction_percent = $percentage;

                    $reductionAmount = (abs($c['price_without_reduction']) * abs($c['add_qty'])) - abs($c['pricettc']);

                    $iOrderDetail->reduction_amount = (float) SoraposTools::scroundf($reductionAmount, 2, 2);

                    if ($iOrderDetail->reduction_amount > 0) {

                        $ReductionAmountHT = (float) SoraposTools::scroundf(
                            (abs($c['unit_price_tax_excl']) * abs($c['add_qty'])) - abs($c['priceht']), 6, 6
                        );
                        $ReductionAmountTTC = $iOrderDetail->reduction_amount;
                    }

                    $iOrderDetail->reduction_amount_tax_excl = abs($ReductionAmountHT);
                    $iOrderDetail->reduction_amount_tax_incl = abs($ReductionAmountTTC);

                    $totalReductionHT += abs($ReductionAmountHT);
                    $totalReductionTTC += abs($ReductionAmountTTC);
                    $totalPriceHThr += abs($c['unit_price_tax_excl']) * abs($c['add_qty']);
                    $totalPriceTTChr += abs($c['price_without_reduction']) * abs($c['add_qty']);

                    if ($c['ecotax_ttc'] != 0) {

                        $aEcotaxTaxCollection = $c['ecotax_tax_collection'];
                        $ecotaxTTC            = (float) SoraposTools::scroundf($c['ecotax_ttc'], 2, 2);
                        $ecotaxRate           = (float) $this->getTotalRate($aEcotaxTaxCollection);
                    }

                    $iOrderDetail->ecotax                    = abs($ecotaxTTC);
                    $iOrderDetail->ecotax_tax_rate           = abs($ecotaxRate);
                    $iOrderDetail->discount_quantity_applied = 0;

                    if (!empty($c['tax_collection'])) {

                        $aTaxCollection         = $c['tax_collection'];
                        $iOrderDetail->tax_name = pSQL(Tools::substr($aTaxCollection['name'], 0, 15));
                        $iOrderDetail->tax_rate = (float) round($this->getTotalRate($aTaxCollection), 2);

                        if (property_exists('OrderDetail', 'id_tax_rules_group')) {

                            $iOrderDetail->id_tax_rules_group = (int) $aTaxCollection['id_tax_rules_group'];
                        }

                        $iOrderDetail->tax_computation_method = (int) $aTaxCollection['computation_method'];
                    } else {

                        $iOrderDetail->tax_name               = '';
                        $iOrderDetail->tax_rate               = 0;
                        $iOrderDetail->tax_computation_method = 0;
                    }

                    $iOrderDetail->total_shipping_price_tax_excl = 0;
                    $iOrderDetail->total_shipping_price_tax_incl = 0;
                    $iOrderDetail->purchase_supplier_price       = (float) abs(SoraposTools::scroundf($c['wholesale_price'], 6, 6));
                    $iOrderDetail->id_shop                       = (int) $idShop;

                    $iOrderDetail->save();

                    if ((int) $aInfo['updateStock'] == 1) {

                        /* For update stock method */
                        $iOrderDetail->product_quantity = abs($c['add_qty']);
                        $this->updateStock($idShop, $iOriOrder, $iOrderDetail, $idOrderState, $idEmp, 'down', $aInfo['id_warehouse'], (int) $aInfo['warehouse_available'], $idStore, $aInfo['document_number']);
                    }

                    $unit_amount  = SoraposTools::scroundf(abs($c['price_without_reduction']) - abs($c['unit_price_tax_excl']), 6, 6);
                    $total_amount = SoraposTools::scroundf(abs($c['pricettc']) - abs($c['priceht']), 6, 6);

                    if (!empty($c['tax_collection'])) {

                        $this->setOrderDetailTax($iOrderDetail->id, $aTaxCollection['id_tax_rules_group'], $unit_amount, $total_amount);
                    }

                    unset($iOrderDetail);
                }

                $totalReductionHT += (abs($aCart['global']['totalht_receipt_without_global_reduction']) - abs($aCart['global']['total_receipt_ht']));
                $totalReductionTTC += (abs($aCart['global']['total_receipt_without_global_reduction']) - abs($aCart['global']['total_receipt']));

                $iOriOrder->total_discounts          = SoraposTools::scroundf(abs($totalReductionTTC), 2, 2);
                $iOriOrder->total_discounts_tax_incl = SoraposTools::scroundf(abs($totalReductionTTC), 2, 2);
                $iOriOrder->total_discounts_tax_excl = SoraposTools::scroundf(abs($totalReductionHT), 6, 6);
                $iOriOrder->total_products           = SoraposTools::scroundf(abs($totalPriceHThr), 6, 6);
                $iOriOrder->total_products_wt        = SoraposTools::scroundf(abs($totalPriceTTChr), 2, 2);

                $iOriOrder->update();

                Db::getInstance()->delete('order_cart_rule', 'id_order = ' . (int) $iOriOrder->id);

                $this->addOrderHistory($iOriOrder->id, $idEmp, $idOrderState);

                $this->addToSoraCaisse($iOriOrder->id, $idShop, $idStore, $aInfo['document_number'], $sDateAdd, $idEmp);

                $DELIVERY_NOTE_ON_ORDER = SoraposConfiguration::get('DELIVERY_NOTE_ON_ORDER');

                if (!empty($DELIVERY_NOTE_ON_ORDER)) {

                    $this->setDeliveryPayment($iOriOrder->id, true);
                }

                if ($iOriOrder->id_carrier > 0) {

                    $sql = 'SELECT `id_order_carrier`
                            FROM `' . _DB_PREFIX_ . 'order_carrier`
                            WHERE `id_order` = ' . (int) $iOriOrder->id;

                    $aRes = Db::getInstance()->executeS($sql);

                    if (!empty($aRes)) {
                        foreach ($aRes as $oc) {
                            $order_carrier         = new OrderCarrier($oc['id_order_carrier']);
                            $order_carrier->weight = (float) $iOriOrder->getTotalWeight();
                            $order_carrier->update();
                        }
                    }
                }

                return true;
            } else {
                /*
                 * Commande avec paiement partiel ou total :
                 * On annule la commande et on en re crée une autre
                 *  - On crée un avoir si la commande a une facture...
                 *  - On crée une règle panier qui montre au client que sa commande a fait
                 *     l'objet d'un bon de réduction applicable à la nouvelle commande
                 *  - On crée la nouvelle commande (attachée à Sora Caisse)
                 *  - On utilise le bon de réduction
                 */
                $aPSSCstates = self::getSoraCaisseOrderStates();

                $aStates = [];

                foreach ($aPSSCstates as $s) {
                    $aStates[] = $s['id_presta_state'];
                }

                if (!in_array($iOriOrder->current_state, $aStates)) {

                    $idOrderState = $this->getPSOrderState($aInfo['mode'], $aInfo['recall_mode'], $aInfo['transform_mode'], 3, false);

                    $iOriOrder->current_state = (int) $idOrderState;
                    $iOriOrder->update();

                    $this->addOrderHistory($iOriOrder->id, $idEmp, $idOrderState);

                    /*
                     * Si la commande a une facture, on génère un avoir
                     */
                    if ($iOriOrder->hasInvoice()) {
                        $aOd = OrderDetail::getList($iOriOrder->id);

                        if (!empty($aOd)) {

                            $product_list = array();

                            foreach ($aOd as $o) {

                                $iOriOrderDetail = new OrderDetail($o['id_order_detail']);

                                $product_list[$o['id_order_detail']] = array(
                                    'id_order_detail' => $o['id_order_detail'],
                                    'quantity'        => $o['product_quantity'],
                                    'unit_price'      => $o['unit_price_tax_excl'],
                                    'amount'          => ($o['unit_price_tax_incl'] * $o['product_quantity'])
                                );
                            }

                            if (!empty($product_list)) {

                                $shipping   = null;
                                $choosen    = false;
                                $voucher    = 0;
                                $bOrderSlip = OrderSlip::create($iOriOrder, $product_list, $shipping, $voucher, $choosen);

                                if ($bOrderSlip == true) {
                                    Db::getInstance()->update('order_slip', [
                                        'order_slip_type' => 1
                                    ], 'id_order = ' . (int) $iOriOrder->id);
                                }
                            }
                        }
                    }

                    $module            = Module::getInstanceByName('soracaissepos');
                    $iSoraposCartRules = new SoraposCartRules();
                    $sDate             = date('Y-m-d');
                    $sName             = sprintf($module->lang('Order slip on %s'), $iOriOrder->reference);
                    $OSamount          = 0;
                    foreach ($aCart['payments'] as $type => $pt) {
                        if ($type == 'cca') {
                            foreach ($pt as $pmnt) {
                                $OSamount += $pmnt['amount'];
                            }
                        }
                    }

                    $sWebCode = $iSoraposCartRules->setCartRule(
                        $sDate . ' 00:00:00', $sDate . ' 23:59:59', $sName, $sName, $OSamount, $sIsoCode, $iOriOrder->id_customer, 0, false
                    );

                    $aCart['global']['ccid_carrier'] = (int) $aCart['ccinfo']['id_carrier'];

                    if (isset($aCart['ccinfo']) && !empty($aCart['ccinfo'])) {
                        unset($aCart['ccinfo']);
                    }

                    $aInfo['psOrderState'] = $this->getPSOrderState($aInfo['mode'], $aInfo['recall_mode'], $aInfo['transform_mode'], 2, false);

                    $this->createOrder($idShop, $idStore, $idLang, $idEmp, $sDateAdd, $aInfo, $aCart, $sDefaultMail, $sIsoCode);

                    if (!empty($sWebCode)) {
                        $iSoraposCartRules->useCartRule($sWebCode, true);
                    }

                    return true;
                }
            }
        }

        return false;
    }

    private function saveDocumentForCustomer($aInfo, $aCart, $sDateAdd, $idShop, $idStore, $idCurrency, $idEmp)
    {
        if (isset($aCart['customer']) &&
            isset($aCart['customer']['id_customer']) &&
            !empty($aCart['customer']['id_customer'])) {
            SoraposCustomerDocument::save([
                'id_document'            => (int) $aCart['global']['id_document'],
                'id_customer'            => (int) $aCart['customer']['id_customer'],
                'id_shop'                => (int) $idShop,
                'id_store'               => (int) $idStore,
                'id_currency'            => (int) $idCurrency,
                'id_employee'            => (int) $idEmp,
                'id_document_group'      => (int) $aCart['global']['id_document_group'],
                'id_type'                => (int) $aCart['global']['document_id_type'],
                'document_name'          => pSQL($aInfo['document_number']),
                'total_receipt_tax_incl' => $aCart['global']['total_receipt'],
                'ecomkey'                => Configuration::get('SC_COM_KEY'),
                'document_ws_key'        => pSQL($aInfo['document_ws_key']),
                'store_name'             => pSQL($aInfo['store_name']),
                'document_date'          => pSQL($sDateAdd)
            ]);
        }
    }
}
