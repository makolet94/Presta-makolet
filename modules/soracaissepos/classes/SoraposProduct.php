<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposProduct
 */
class SoraposProduct
{

    private $pm_advancedpack = false;

    public function __construct()
    {

        if (Module::getInstanceByName('pm_advancedpack')) {
            $this->pm_advancedpack = true;
        }
    }

    public function getProducts($mCategory, $idShop, $idWarehouse, $idStore, $idLang, $idEmployee, $price_method, $mIso, $SC_WAREHOUSE_SEARCH_ID, $aProducts = null, $page = 1, $limitend = 0, $sOrderBy = 'name', $sOrderWay = 'ASC', $active = 2, $id_customer = 0, $withoutReduction = 0, $availableForOrder = 2)
    {
        $aProductIndex = SoraposSearchIndexer::getInstance()->getProductsByCategoryId($mCategory, $aProducts, $idShop, $idLang, $idStore, $idEmployee, $sOrderBy, $sOrderWay, $page, $limitend, $active, $availableForOrder
        );

        if (empty($aProductIndex)) {

            return false;
        }

        if ($aProductIndex == 'noindex') {

            return $aProductIndex;
        }

        $aProductList = $this->getProductsProperties($aProductIndex, $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso, $price_method, $id_customer, $withoutReduction);

        if (empty($aProducts)) {

            return $aProductList;
        } else {

            return $aProductList[0];
        }
    }

    public function getProductsByID($aProducts, $idShop, $idStore, $idLang, $idEmployee, $active = 2, $availableForOrder = 2, $bWithoutProperties = true)
    {
        $aProductIndex = SoraposSearchIndexer::getInstance()->getProductsById($aProducts, $idShop, $idLang, $idStore, $idEmployee, $active, $availableForOrder);
        if (empty($aProductIndex)) {
            return false;
        }

        if ($aProductIndex == 'noindex' || (bool)$bWithoutProperties) {
            return $aProductIndex;
        }
    }

    public function searchProducts($sKeyword, $idShop, $idWarehouse, $idStore, $idLang, $idEmployee, $price_method, $SC_WAREHOUSE_SEARCH_ID, $mIso = '', $active = 2, $id_customer = 0, $withoutReduction = 0, $availableForOrder = null)
    {
        $aProductIndex = SoraposSearchIndexer::getInstance()->searchProduct($sKeyword, $idShop, $idStore, $idLang, $idEmployee, $active, $availableForOrder);

        if (empty($aProductIndex)) {

            return false;
        }

        if ($aProductIndex == 'noindex') {

            return $aProductIndex;
        }

        return $this->getProductsProperties($aProductIndex, $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso, $price_method, $id_customer, $withoutReduction);
    }

    /* Code barre ean et upc de 8 à 13 caractères */

    public function getProductByBarCode($sKeyword, $idShop, $idWarehouse, $idStore, $idLang, $idEmployee, $price_method, $SC_WAREHOUSE_SEARCH_ID, $mIso = '', $active = 2, $id_customer = 0, $withoutReduction = 0, $availableForOrder = null)
    {
        $aProductIndex = SoraposSearchIndexer::getInstance()->searchProductByBarcode($sKeyword, $idShop, $idStore, $idLang, $idEmployee, $active, $availableForOrder);

        if (empty($aProductIndex)) {

            return false;
        }

        if ($aProductIndex == 'noindex') {

            return $aProductIndex;
        }

        return $this->getProductsProperties($aProductIndex, $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso, $price_method, $id_customer, $withoutReduction);
    }

    public function getQuantityAvailableForProductList($idShop, $idWarehouse, $aProduct, $SC_WAREHOUSE_SEARCH_ID)
    {
        if (empty($aProduct)) {

            return false;
        }

        $aData = array();
        foreach ($aProduct as $idp) {

            $aIds = explode('-', $idp);

            if (isset($aIds[2])) {

                if (Module::getInstanceByName('sw_reservation')) {

                    $sExtraType = SoraposReservation::getInstance()->getExtraType((int) $aIds[0], (int) (isset($aIds[1]) ? $aIds[1] : 0), (int) $idShop);
                    if ($sExtraType == 'resa') {

                        $iReservation = SoraposReservation::getInstance()->getReservation($aIds[2]);
                        $aData[$idp]  = (int) $iReservation->seats_available;
                        continue;
                    }
                }
                if (Module::getInstanceByName('swproductlocation')) {
                    $qty = SoraposLocationModule::getInstance()->getQuantityAvailable($aIds, (int) $idShop);
                    if ($qty !== false) {
                        $aData[$idp] = $qty;
                        continue;
                    }
                }
            }

            $aData[$idp] = $this->getQuantityAvailableByProductId((int) $idShop, (int) $idWarehouse, (int) $aIds[0], (int) (isset($aIds[1]) ? $aIds[1] : 0), (int) $SC_WAREHOUSE_SEARCH_ID);
        }

        return $aData;
    }

    public function getProductsLink($idShop, $idLang, $aProductsIds)
    {

        if (!empty($aProductsIds)) {

            $iLink    = new Link();
            $aProduct = array();
            foreach ($aProductsIds as $p) {

                $iProduct = new Product((int) $p['id_product']);

                $aProduct[(int) $p['id_product'] . '-' . (int) $p['id_product_attribute']] = $iLink->getProductLink($iProduct, null, null, null, (int) $idLang, (int) $idShop, (int) $p['id_product_attribute']);
            }

            return $aProduct;
        }

        return false;
    }

    public function getProductProperties($aProduct, $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso = null, $price_method = 0, $id_customer = 0, $withoutReduction = 0)
    {
        return $this->getProductsProperties(array($aProduct), $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso, $price_method, $id_customer, $withoutReduction);
    }

    private function getProductsProperties($aProductList, $idShop, $idWarehouse, $SC_WAREHOUSE_SEARCH_ID, $mIso = null, $price_method = 0, $id_customer = 0, $withoutReduction = 0)
    {
        if (!is_int($mIso)) {

            $idCurrency = SoraposTools::getIdCurrencyByIsoCode($mIso);
        } else {

            $idCurrency = $mIso;
        }

        if (empty($idCurrency)) {

            return false;
        }

        $SC_WEBSERVICE_COUNTRYID = Configuration::get('SC_WEBSERVICE_COUNTRYID', null, 0, 0);

        $iTempCountry = $iTempShop = null;
        $context      = Context::getContext();

        if (!empty($SC_WEBSERVICE_COUNTRYID)) {
            if (isset($context->country)) {
                $iTempCountry = $context->country;
            }

            Context::getContext()->country = new Country($SC_WEBSERVICE_COUNTRYID);
        }

        if (isset($context->shop)) {
            $iTempShop = $context->shop;
        }

        Context::getContext()->shop = new Shop($idShop);

        $bConvert = false;
        if ($idCurrency != $context->currency->id) {

            $bConvert                       = true;
            $iConvertedToCurrency           = new Currency($idCurrency);
            Context::getContext()->currency = $iConvertedToCurrency;
        }

        if (!empty($aProductList)) {

            $aConfig = Configuration::getMultiple(array(
                'PS_USE_ECOTAX',
                'PS_ECOTAX_TAX_RULES_GROUP_ID',
                'PS_ADVANCED_STOCK_MANAGEMENT')
            );
            $SC_WEBSERVICE_WHOLESALEPRICE_RETRIEVE = (int) Configuration::get('SC_WEBSERVICE_WPRICE_RETRIEVE', null, 0, 0);

            $pm_advancedpackValid = false;
            if ($this->pm_advancedpack == true) {
                $pm_advancedpack = Module::getInstanceByName('pm_advancedpack');

                if (Validate::isLoadedObject($pm_advancedpack)) {
                    $pm_advancedpackValid = true;
                }
            }

            foreach ($aProductList as $key => $p) {

                $specific      = array();
                $taxCollection = (!empty($p['stp_tax_collection']) ? $p['stp_tax_collection'] : $p['tax_collection']);

                $aProductList[$key]['tax_collection_temp'] = $taxCollection;
                $aProductList[$key]['tax_name_temp']       = $p['tax_name'];

                if ($aConfig['PS_ECOTAX_TAX_RULES_GROUP_ID'] > 0) {

                    $aProductList[$key]['ecotax_tax_collection_temp'] = $p['ecotax_tax_collection'];
                    $aProductList[$key]['ecotax_tax_name_temp']       = $p['ecotax_tax_name'];
                } else {

                    $aProductList[$key]['ecotax_tax_collection_temp'] = '';
                    $aProductList[$key]['ecotax_tax_name_temp']       = '';
                }

                /* Le tax collection est = a celui de l'index */
                /* price method TAX */
                if ($price_method == 0) {

                    $bWithTax = true;
                } else {

                    $bWithTax                                    = false;
                    $aProductList[$key]['tax_collection']        = '';
                    $aProductList[$key]['tax_name']              = '';
                    $aProductList[$key]['ecotax_tax_collection'] = '';
                    $aProductList[$key]['ecotax_tax_name']       = '';
                }
                /* ADV BARCODE */

                /* BARCODE PRICE */
                if (isset($p['barcode_advanced']) && !empty($p['barcode_advanced']) && isset($p['barcode_price_tax_incl'])) {

                    if (isset($p['stp_tax_collection']) && !empty($p['stp_id_tax_rules_group'])) {
                        $aTaxCollection = unserialize($p['stp_tax_collection']);

                        $aProductList[$key]['stp_id_currency']   = '';
                        $aProductList[$key]['stp_price']         = '';
                        $aProductList[$key]['stp_specific']      = '';
                        $aProductList[$key]['stp_specific_type'] = '';
                    } else {
                        $aTaxCollection = unserialize($p['tax_collection']);
                    }

                    $aProductList[$key]['price_tax_excl'] = self::calculatePrice(
                        $p['barcode_price_tax_incl'], $aTaxCollection, 'excl'
                    );

                    $aProductList[$key]['price_without_reduction'] = $p['barcode_price_tax_incl'];
                    $aProductList[$key]['price_tax_incl']          = $p['barcode_price_tax_incl'];
                    $aProductList[$key]['reduction']               = 0;
                    $specific                                      = array('reduction_type' => 'amount', 'reduction' => 0);

                    unset($aProductList[$key]['barcode_price_tax_incl']);
                }
                /* END - ADV BARCODE */elseif (isset($p['stp_tax_collection']) &&
                    (!empty($p['stp_price']) || !empty($p['stp_id_tax_rules_group']))) {

                    if (!empty($p['stp_tax_collection'])) {

                        $aTaxCollection = unserialize($p['stp_tax_collection']);
                    } else {

                        $aTaxCollection = array('name' => '');
                    }

                    /* STORE PRICE SURCHARGE TVA UNIQUEMENT */
                    if ((empty($p['stp_price']) || $p['stp_price'] == 0) && !empty($p['stp_id_tax_rules_group'])) {

                        if (!empty($withoutReduction)) {

                            $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false
                            );

                            $aProductList[$key]['price_tax_incl'] = $aProductList[$key]['price_without_reduction'];

                            $sHtPrice = self::calculatePrice(
                                $aProductList[$key]['price_tax_incl'], $aTaxCollection, 'excl'
                            );

                            $aProductList[$key]['price_tax_excl'] = $sHtPrice;
                            $aProductList[$key]['reduction']      = 0;
                            $specific                             = array('reduction_type' => 'amount', 'reduction' => 0);
                        } elseif (empty($id_customer)) {

                            $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false
                            );
                            $aProductList[$key]['price_tax_incl'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2
                            );

                            $sHtPrice = self::calculatePrice(
                                $aProductList[$key]['price_tax_incl'], $aTaxCollection, 'excl'
                            );

                            $aProductList[$key]['price_tax_excl'] = $sHtPrice - $p['ecotax_tax_excl'];

                            $aProductList[$key]['reduction'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, true, true, 1, true, false, null, null, $specific
                            );
                        } elseif ((int) $id_customer > 0) {

                            $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false, 1, false, $id_customer, null, null, $specific, true, false
                            );
                            $aProductList[$key]['price_tax_incl'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, false, true, 1, false, $id_customer, null, null, $specific, true, false
                            );
                            $aProductList[$key]['reduction'] = Product::getPriceStatic(
                                (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, true, true, 1, true, $id_customer, null, null, $specific
                            );

                            /* Reduction catégorie */
                            $aGroupIds = Customer::getGroupsStatic($id_customer);
                            $reduction = 0;
                            foreach ($aGroupIds as $id_group) {

                                $reduction = $this->getGroupCategoryReduction($id_group, $p['id_category_default']);

                                if ($reduction > 0) {

                                    $sWrPrice  = $aProductList[$key]['price_without_reduction'];
                                    $sTtcPrice = $aProductList[$key]['price_tax_incl'];

                                    $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic(
                                        (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, true, 1, false, $id_customer, null, null, $specific, true, false
                                    );
                                    $aProductList[$key]['price_tax_incl'] = Product::getPriceStatic(
                                        (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, false, true, 1, false, $id_customer, null, null, $specific, true, true
                                    );
                                    $aProductList[$key]['reduction'] = $sWrPrice - $sTtcPrice;

                                    $specific = array('reduction' => $reduction, 'reduction_type' => 'percentage');

                                    break;
                                }
                            }

                            $sPriceHT = self::calculatePrice(
                                $aProductList[$key]['price_tax_incl'], $aTaxCollection, 'excl'
                            );

                            $aProductList[$key]['price_tax_excl'] = $sPriceHT - $p['ecotax_tax_excl'];
                        }

                        $aProductList[$key]['tax_collection'] = $p['stp_tax_collection'];
                        $aProductList[$key]['tax_name']       = $aTaxCollection['name'];
                        $aProductList[$key]['tax_name_temp']  = $aTaxCollection['name'];
                    } else {

                        /* STORE PRICE CLASSIQUE */
                        $priceTaxExcl           = $p['stp_price'];
                        $reductionAmountTaxExcl = 0;
                        if (!empty($p['stp_specific']) && !empty($p['stp_specific_type'])) {

                            if ($p['stp_specific_type'] == 'percentage') {

                                $priceTaxExcl = Tools::ps_round(
                                    $p['stp_price'] - ($p['stp_price'] * $p['stp_specific']), 6
                                );
                                $reductionAmountTaxExcl = $p['stp_price'] - $priceTaxExcl;
                            } else {

                                $reductionAmountTaxExcl = self::calculatePrice($p['stp_specific'], $aTaxCollection, 'excl');
                                $priceTaxExcl           = Tools::ps_round($p['stp_price'] - $reductionAmountTaxExcl, 6);
                            }

                            $priceTaxExcl -= $p['ecotax_tax_excl'];
                        }

                        if ($bWithTax) {

                            $aProductList[$key]['tax_collection'] = $p['stp_tax_collection'];
                            $aProductList[$key]['tax_name']       = $aTaxCollection['name'];
                            $aProductList[$key]['tax_name_temp']  = $aTaxCollection['name'];

                            $sPriceTaxInclWithoutReduction = Tools::ps_round(self::calculatePrice(($p['stp_price']), $aTaxCollection), 2);
                            $sPriceTaxIncl                 = Tools::ps_round(
                                self::calculatePrice(($priceTaxExcl + $p['ecotax_tax_excl']), $aTaxCollection), 2
                            );
                            $aProductList[$key]['reduction'] = $sPriceTaxInclWithoutReduction - $sPriceTaxIncl;
                        } else {

                            $sPriceTaxInclWithoutReduction   = $p['stp_price'];
                            $sPriceTaxIncl                   = $priceTaxExcl + $p['ecotax_tax_excl'];
                            $aProductList[$key]['reduction'] = $reductionAmountTaxExcl;
                        }

                        $aProductList[$key]['price_tax_excl']          = $priceTaxExcl;
                        $aProductList[$key]['price_without_reduction'] = $sPriceTaxInclWithoutReduction;

                        if (!empty($withoutReduction)) {

                            $aProductList[$key]['price_tax_incl'] = $sPriceTaxInclWithoutReduction;
                            $aProductList[$key]['reduction']      = 0;
                            $specific                             = array('reduction_type' => 'amount', 'reduction' => 0);
                        } else {

                            $aProductList[$key]['price_tax_incl'] = $sPriceTaxIncl;
                            $specific                             = array(
                                'reduction_type' => $p['stp_specific_type'],
                                'reduction'      => $p['stp_specific']
                            );
                        }
                    }
                } else {

                    if (!empty($withoutReduction)) {

                        $aProductList[$key]['price_tax_excl']          = Product::getPriceStatic((int) $p['id_product'], false, (int) $p['id_product_attribute'], 6, null, false, false) - $p['ecotax_tax_excl'];
                        $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false);
                        $aProductList[$key]['price_tax_incl']          = $aProductList[$key]['price_without_reduction'];
                        $aProductList[$key]['reduction']               = 0;
                        $specific                                      = array('reduction_type' => 'amount', 'reduction' => 0);
                    } elseif (empty($id_customer)) {

                        $aReduction = $this->getQuantityReductionByProduct((int) $p['id_product'], (int) $p['id_product_attribute'], 1, $id_customer, 0, $idShop);
                        if (isset($aReduction['method']) && $aReduction['method'] == 'pricefixed') {
                            $aProductList[$key]['price_tax_excl']          = $aReduction['value_ht'];
                            $aProductList[$key]['price_tax_incl']          = $aReduction['value'];
                            $aProductList[$key]['price_without_reduction'] = $aReduction['value'];
                            $aProductList[$key]['reduction']               = 0;
                        } else {
                            $aProductList[$key]['price_tax_excl']          = Product::getPriceStatic((int) $p['id_product'], false, (int) $p['id_product_attribute'], 6) - $p['ecotax_tax_excl'];
                            $aProductList[$key]['price_tax_incl']          = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2);
                            $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false);
                            $aProductList[$key]['reduction']               = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, true, true, 1, true, false, null, null, $specific);    
                        
                            if (isset($specific['reduction']) && isset($specific['reduction_tax']) && $specific['reduction_type'] == 'amount') {
                                if ($specific['reduction_tax'] == 0) {
                                    $specific['reduction'] = $aProductList[$key]['reduction'];
                                }
                            }
                        }

                
                    } elseif ((int) $id_customer > 0) {

                        $aProductList[$key]['price_tax_excl']          = Product::getPriceStatic((int) $p['id_product'], false, (int) $p['id_product_attribute'], 6, null, false, true, 1, false, $id_customer, null, null, $specific, true, false) - $p['ecotax_tax_excl'];
                        $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, false, 1, false, $id_customer, null, null, $specific, true, false);
                        $aProductList[$key]['price_tax_incl']          = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, true, 1, false, $id_customer, null, null, $specific, true, false);
                        $aProductList[$key]['reduction']               = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 6, null, true, true, 1, true, $id_customer, null, null, $specific);

                        if (isset($specific['reduction']) && isset($specific['reduction_tax']) && $specific['reduction_type'] == 'amount') {
                            if ($specific['reduction_tax'] == 0) {
                                $specific['reduction'] = $aProductList[$key]['reduction'];
                            }
                        }

                        /* Reduction catégorie */
                        $aGroupIds = Customer::getGroupsStatic($id_customer);

                        $reduction = 0;
                        foreach ($aGroupIds as $id_group) {

                            $reduction = $this->getGroupCategoryReduction($id_group, $p['id_category_default']);

                            if ($reduction > 0) {

                                $aProductList[$key]['price_tax_excl'] = Product::getPriceStatic((int) $p['id_product'], false, (int) $p['id_product_attribute'], 6, null, false, true, 1, false, $id_customer, null, null, $specific, true, false) - $p['ecotax_tax_excl'];

                                $aProductList[$key]['price_without_reduction'] = Product::getPriceStatic(
                                    (int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, true, 1, false, $id_customer, null, null, $specific, true, false);

                                $aProductList[$key]['price_tax_incl'] = Product::getPriceStatic((int) $p['id_product'], $bWithTax, (int) $p['id_product_attribute'], 2, null, false, true, 1, false, $id_customer, null, null, $specific, true, false, null, true);

                                $sWrPrice  = $aProductList[$key]['price_without_reduction'];
                                $sTtcPrice = $aProductList[$key]['price_tax_incl'];
                                /* PrestaShop Bug Fix if category group reduction not working */
                                if ($sWrPrice <= $sTtcPrice) {

                                    $aProductList[$key]['price_tax_incl'] = Tools::ps_round(
                                        $sTtcPrice - ($sTtcPrice * $reduction), 2
                                    );

                                    $aProductList[$key]['price_tax_excl'] = Tools::ps_round(
                                        self::calculatePrice($sTtcPrice, unserialize($aProductList[$key]['tax_collection']), 'excl'), 6
                                    );
                                }

                                $aProductList[$key]['reduction'] = $sWrPrice - $sTtcPrice;
                                $specific                        = array('reduction' => $reduction, 'reduction_type' => 'percentage');

                                break;
                            }
                        }
                    }
                }

                $aProductList[$key]['specific_prices'] = $specific;

                if ($pm_advancedpackValid == true) {
                    if ($p['extratype'] == 'advp') {

                        if (!empty($id_customer)) {
                            Context::getContext()->customer = new Customer((int) $id_customer);
                        }

                        $aProductList[$key]['price_tax_excl'] = AdvancedPack::getPackPrice($p['id_product'], false);
                        $aProductList[$key]['price_tax_incl'] = AdvancedPack::getPackPrice($p['id_product'], true);

                        if (!empty($id_customer)) {
                            Context::getContext()->customer = null;
                        }
                    }
                }

                /* conversion devise */
                if ($bConvert == true) {

                    $aProductList[$key]['price_without_reduction'] = Tools::convertPriceFull(
                        $aProductList[$key]['price_without_reduction'], null, $iConvertedToCurrency
                    );

                    $aProductList[$key]['price_tax_excl'] = Tools::convertPriceFull(
                        $aProductList[$key]['price_tax_excl'], null, $iConvertedToCurrency, false
                    );

                    $aProductList[$key]['price_tax_incl'] = Tools::convertPriceFull(
                        $aProductList[$key]['price_tax_incl'], null, $iConvertedToCurrency
                    );

                    $aProductList[$key]['reduction'] = Tools::convertPriceFull(
                        $aProductList[$key]['reduction'], null, $iConvertedToCurrency
                    );
                }

                $aProductList[$key]['USE_ECOTAX']                = (int) $aConfig['PS_USE_ECOTAX'];
                $aProductList[$key]['ECOTAX_TAX_RULES_GROUP_ID'] = (int) $aConfig['PS_ECOTAX_TAX_RULES_GROUP_ID'];
                $aProductList[$key]['quantity']                  = $this->getQuantityAvailableByProductId($idShop, $idWarehouse, (int) $p['id_product'], (int) $p['id_product_attribute'], $SC_WAREHOUSE_SEARCH_ID);
                if ($SC_WEBSERVICE_WHOLESALEPRICE_RETRIEVE > 0 && !empty($idWarehouse) &&
                    $aConfig['PS_ADVANCED_STOCK_MANAGEMENT'] == 1) {

                    $dependOnStock = StockAvailable::dependsOnStock((int) $p['id_product']);

                    if (!empty($dependOnStock)) {

                        $wPrice = $this->getWholesalePrice($idWarehouse, (int) $p['id_product'], (int) $p['id_product_attribute'], 1);

                        if (!empty($wPrice)) {

                            $aProductList[$key]['wholesale_price'] = $wPrice;
                        }
                    }
                }
            }
        }

        if (!empty($iTempCountry)) {
            Context::getContext()->country = $iTempCountry;
        }
        if (!empty($iTempShop)) {
            Context::getContext()->shop = $iTempShop;
        }
        return $aProductList;
    }

    protected function getStockCollection($id_product, $id_product_attribute, $id_warehouse = null)
    {
        if (class_exists('PrestaShopCollection')) {

            $stocks = new PrestaShopCollection('Stock');
        } else {

            $stocks = new Collection('Stock');
        }

        $stocks->where('id_product', '=', $id_product);
        $stocks->where('id_product_attribute', '=', $id_product_attribute);
        if ($id_warehouse) {

            $stocks->where('id_warehouse', '=', $id_warehouse);
        }

        return $stocks;
    }

    private function getWholesalePrice($idWarehouse, $idProduct, $idProductAttribute, $quantity)
    {
        if (!Warehouse::exists($idWarehouse)) {

            return 0;
        }

        $warehouse = new Warehouse($idWarehouse);

        $stock_collection = $this->getStockCollection($idProduct, $idProductAttribute, $idWarehouse);
        $stock_collection->getAll();

        // check if the collection is loaded
        if (count($stock_collection) <= 0) {

            return 0;
        }

        $stock_history_qty_available    = array();
        $quantity_to_decrement_by_stock = array();

        // switch on MANAGEMENT_TYPE
        switch ($warehouse->management_type) {
            // case CUMP mode
            case 'WA':
                // There is one and only one stock for a given product in a warehouse in this mode
                $stock  = $stock_collection->current();
                $wPrice = $stock->price_te;
                break;

            case 'LIFO':
            case 'FIFO':
                // for each stock, parse its mvts history to calculate the quantities left for each positive mvt,
                // according to the instant available quantities for this stock
                foreach ($stock_collection as $stock) {

                    $left_quantity_to_check = $stock->physical_quantity;
                    if ($left_quantity_to_check <= 0) {

                        continue;
                    }

                    $aRes = Db::getInstance(_PS_USE_SQL_SLAVE_)->query('
                            SELECT sm.`id_stock_mvt`, sm.`date_add`, sm.`physical_quantity`,
                                    IF ((sm2.`physical_quantity` is null), sm.`physical_quantity`,
                                    (sm.`physical_quantity` - SUM(sm2.`physical_quantity`))) as qty
                            FROM `' . _DB_PREFIX_ . 'stock_mvt` sm
                            LEFT JOIN `' . _DB_PREFIX_ . 'stock_mvt` sm2 ON sm2.`referer` = sm.`id_stock_mvt`
                            WHERE sm.`sign` = 1
                            AND sm.`id_stock` = ' . (int) $stock->id . '
                            GROUP BY sm.`id_stock_mvt`
                            ORDER BY sm.`date_add` DESC'
                    );

                    while ($row = Db::getInstance()->nextRow($aRes)) {

                        // continue - in FIFO mode, we have to retreive the oldest positive mvts
                        // for which there are left quantities
                        if ($warehouse->management_type == 'FIFO') {

                            if ($row['qty'] == 0) {

                                continue;
                            }
                        }

                        // converts date to timestamp
                        $date      = new DateTime($row['date_add']);
                        $timestamp = $date->format('U');

                        // history of the mvt
                        $stock_history_qty_available[$timestamp] = array(
                            'id_stock'     => $stock->id,
                            'id_stock_mvt' => (int) $row['id_stock_mvt'],
                            'qty'          => (int) $row['qty']
                        );

                        // break - in LIFO mode, checks only the necessary history to
                        // handle the global quantity for the current stock
                        if ($warehouse->management_type == 'LIFO') {

                            $left_quantity_to_check -= (int) $row['qty'];
                            if ($left_quantity_to_check <= 0) {

                                break;
                            }
                        }
                    }
                }

                if ($warehouse->management_type == 'LIFO') {

                    // orders stock history by timestamp to get newest history first
                    krsort($stock_history_qty_available);
                } else {

                    // orders stock history by timestamp to get oldest history first
                    ksort($stock_history_qty_available);
                }

                // checks each stock to manage the real quantity to decrement for each of them
                foreach ($stock_history_qty_available as $entry) {

                    if ($entry['qty'] >= $quantity) {

                        $quantity_to_decrement_by_stock[$entry['id_stock']][$entry['id_stock_mvt']] = $quantity;
                        $quantity                                                                   = 0;
                    } else {

                        $quantity_to_decrement_by_stock[$entry['id_stock']][$entry['id_stock_mvt']] = $entry['qty'];
                        $quantity -= $entry['qty'];
                    }

                    if ($quantity <= 0) {

                        break;
                    }
                }

                // for each stock, decrements it and logs the mvts
                foreach ($stock_collection as $stock) {

                    if (array_key_exists($stock->id, $quantity_to_decrement_by_stock) &&
                        is_array($quantity_to_decrement_by_stock[$stock->id])) {

                        $wPrice = $stock->price_te;
                    }
                }
                break;
        }

        return $wPrice;
    }

    private function getQuantityAvailableByProductId($idShop, $idWarehouse, $idProduct, $idProductAttribute, $SC_WAREHOUSE_SEARCH_ID)
    {
        return SoraposStock::getInstance()->getQuantityAvailableByProductId($idShop, $idWarehouse, $idProduct, $idProductAttribute, $SC_WAREHOUSE_SEARCH_ID);
    }

    private function getGroupCategoryReduction($id_group, $id_category)
    {
        return Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue('
        SELECT `reduction`
        FROM `' . _DB_PREFIX_ . 'group_reduction`
        WHERE `id_group` = ' . (int) $id_group . ' AND `id_category` = ' . (int) $id_category);
    }

    public function setFavoriteProduct($idProduct, $idProductAttribute, $idStore, $idEmployee, $idShop)
    {
        $sql = 'SELECT `id_product`
                FROM `' . _DB_PREFIX_ . 'caissepos_favorites`
                WHERE `id_product` = ' . (int) $idProduct . '
                AND `id_product_attribute` = ' . (int) $idProductAttribute . '
                AND `id_store` = ' . (int) $idStore . '
                AND `id_shop` = ' . (int) $idShop . '
                AND `id_employee` = ' . (int) $idEmployee;

        $sRes = Db::getInstance()->getValue($sql);

        if (!empty($sRes)) {

            Db::getInstance()->delete('caissepos_favorites', '`id_product` = ' . (int) $idProduct . ' AND `id_product_attribute` = ' .
                (int) $idProductAttribute . ' AND `id_store` = ' . (int) $idStore . ' AND `id_shop` = ' .
                (int) $idShop . ' AND `id_employee` = ' . (int) $idEmployee);

            return 2;
        } else {
            Db::getInstance()->insert('caissepos_favorites', array(
                'id_product'           => (int) $idProduct,
                'id_product_attribute' => (int) $idProductAttribute,
                'id_store'             => (int) $idStore,
                'id_shop'              => (int) $idShop,
                'id_employee'          => (int) $idEmployee
            ));
            return 1;
        }
    }

    public static function getTaxesCollection($idTaxRulesGroup = null, $bOnlyActive = true, $idShop = null, $idCountry = null)
    {
        // Force cast integer because PrestaShop return int / string / bool
        if (!is_null($idTaxRulesGroup)) {
            $idTaxRulesGroup = (int) $idTaxRulesGroup;
        }

        if (!empty($idShop)) {
            $sql = 'SELECT DISTINCT g.`id_tax_rules_group`, g.`name`, g.`active`
                    FROM `' . _DB_PREFIX_ . 'tax_rules_group` g
                    INNER JOIN `' . _DB_PREFIX_ . 'tax_rules_group_shop` gs
                        ON gs.`id_tax_rules_group` = g.`id_tax_rules_group` AND gs.`id_shop` = ' . (int) $idShop .
                ' WHERE
                    ' . ($bOnlyActive ? ' g.`active` = 1' : '1');

            if (version_compare(_PS_VERSION_, '1.6.1.0', '>') && empty($idTaxRulesGroup)) {

                $sql .= ' AND g.`deleted` = 0';
            }

            $sql .= ' ORDER BY `name` ASC';

            $tax_rules_groups = Db::getInstance()->executeS($sql);
        } else {

            //$tax_rules_groups = TaxRulesGroup::getTaxRulesGroups($bOnlyActive);

            $sql = 'SELECT DISTINCT g.`id_tax_rules_group`, g.`name`, g.`active`
                    FROM `' . _DB_PREFIX_ . 'tax_rules_group` g' .
            Shop::addSqlAssociation('tax_rules_group', 'g') .
                ' WHERE
                    ' . ($bOnlyActive ? ' g.`active` = 1' : '1');

            if (empty($idTaxRulesGroup)) {

                $sql .= ' AND g.`deleted` = 0';
            }

            $sql .= ' ORDER BY `name` ASC';

            $tax_rules_groups = Db::getInstance()->executeS($sql);
        }

        $tax_rates = array();

        if ($idTaxRulesGroup === null || $idTaxRulesGroup === 0) {

            $tax_rates = array(
                0 => array(
                    'id_tax_rules_group' => 0,
                    'rates'              => array(0),
                    'id_tax'             => array(0),
                    'computation_method' => 0,
                    'name'               => 'No tax',
                    'active'             => 1
                )
            );
        }

        foreach ($tax_rules_groups as $tax_rules_group) {

            $id_tax_rules_group = (int) $tax_rules_group['id_tax_rules_group'];
            if ($idTaxRulesGroup === null || $idTaxRulesGroup == $id_tax_rules_group) {

                $tax_calculator = self::getTaxCalculator($id_tax_rules_group, $idCountry);

                if (($bOnlyActive == true && !empty($tax_rules_group['active'])) || $bOnlyActive == false) {

                    $tax_rates[$id_tax_rules_group] = array(
                        'id_tax_rules_group' => (int) $id_tax_rules_group,
                        'rates'              => array(),
                        'id_tax'             => array(),
                        'computation_method' => (int) $tax_calculator->computation_method,
                        'name'               => str_replace(array("\n", "\r", "\t", "  "), array('', '', '', ' '), $tax_rules_group['name']),
                        'active'             => (int) $tax_rules_group['active']
                    );

                    if (isset($tax_calculator->taxes) && count($tax_calculator->taxes)) {

                        foreach ($tax_calculator->taxes as $tax) {
                            $tax_rates[$id_tax_rules_group]['rates'][]  = (float) $tax->rate;
                            $tax_rates[$id_tax_rules_group]['id_tax'][] = (float) $tax->id;
                        }
                    } else {

                        $tax_rates[$id_tax_rules_group]['rates'][]  = 0;
                        $tax_rates[$id_tax_rules_group]['id_tax'][] = 0;
                    }
                }
            }
        }

        return $tax_rates;
    }

    public static function getTaxCalculator($id_tax_rules_group, $idCountry = null)
    {
        $tax_enabled = Configuration::get('PS_TAX');

        if (!$tax_enabled) {

            return new TaxCalculator(array());
        }

        if (empty($idCountry)) {
            $SC_WEBSERVICE_COUNTRYID = Configuration::get('SC_WEBSERVICE_COUNTRYID', null, 0, 0);
        } else {
            $SC_WEBSERVICE_COUNTRYID = $idCountry;
        }

        $sIdCountry = 0;

        if (empty($SC_WEBSERVICE_COUNTRYID)) {

            if (isset(Context::getContext()->country)) {

                $iCountry   = Context::getContext()->country;
                $sIdCountry = $iCountry->id;
            }
        } else {

            $sIdCountry = $SC_WEBSERVICE_COUNTRYID;
        }

        $taxes = array();

        $sql = 'SELECT tr.* FROM `' . _DB_PREFIX_ . 'tax_rule` tr
		JOIN `' . _DB_PREFIX_ . 'tax_rules_group` trg ON (tr.`id_tax_rules_group` = trg.`id_tax_rules_group`)
		WHERE tr.`id_tax_rules_group` = ' . (int) $id_tax_rules_group;

        if (version_compare(_PS_VERSION_, '1.6.1.0', '>')) {

            $sql .= ' AND trg.`deleted` = 0';
        }

        if (!empty($sIdCountry)) {

            $sql .= ' AND tr.`id_country` = ' . (int) $sIdCountry;
        }

        $rows = Db::getInstance()->executeS($sql . ' AND  trg.`active` = 1 GROUP BY tr.`id_tax_rules_group`');

        if (empty($rows)) {

            $rows = Db::getInstance()->executeS($sql . ' AND  trg.`active` = 0 GROUP BY tr.`id_tax_rules_group`');
        }

        $behavior  = 0;
        $first_row = true;

        foreach ($rows as $row) {

            $tax = new Tax((int) $row['id_tax']);

            $taxes[] = $tax;

            // the applied behavior correspond to the most specific rules
            if ($first_row) {

                $behavior  = $row['behavior'];
                $first_row = false;
            }

            if ($row['behavior'] == 0) {

                break;
            }
        }

        $result = new TaxCalculator($taxes, $behavior);

        return $result;
    }

    private function isQuantityReductionProduct($idProduct, $idProductAttribute = 0)
    {
        $sql = 'SELECT `from_quantity`
                FROM `' . _DB_PREFIX_ . 'specific_price`
                WHERE `id_product` = ' . (int) $idProduct .
            ((int) $idProductAttribute > 0 ? ' AND id_product_attribute = ' . (int) $idProductAttribute : '') . '
                AND `from_quantity` > 1';

        $qty = Db::getInstance()->getValue($sql);

        if (!empty($qty)) {

            return true;
        } else {

            $sql = 'SELECT `from_quantity`
                FROM `' . _DB_PREFIX_ . 'specific_price`
                WHERE `id_product` = ' . (int) $idProduct . '
                AND id_product_attribute = 0
                AND `from_quantity` > 1';

            if ($qty = Db::getInstance()->getValue($sql)) {

                return true;
            }
        }

        return false;
    }

    public function getQuantityReductionByProduct($idProduct, $idProductAttribute, $quantity, $idCustomer, $idStore = 0, $idShop = 0, $idLang = 0)
    {
        if ($quantity < 0) {
            $quantity = $quantity * -1;
        }

        $aSpecificPrice = array();
        $aReduction     = array('method' => 'noreduction', 'type' => '', 'value' => '');
        $context        = Context::getContext();

        if (empty($idLang)) {
            $idLang  = $context->language->id;
        }

        $priceht = Product::getPriceStatic((int) $idProduct, false, (int) $idProductAttribute, 6, null, false, true, $quantity, false, $idCustomer, null, null, $aSpecificPrice, true, true/* false */, $context, true);

        if (!empty($aSpecificPrice)) {

            if ($aSpecificPrice['from_quantity'] >= 1) {

                if ($aSpecificPrice['from_quantity'] == 1) {
                    /* Reduction catégorie */
                    $aGroupIds = Customer::getGroupsStatic($idCustomer);

                    $reduction = 0;
                    $iProduct  = new Product($idProduct);
                    foreach ($aGroupIds as $id_group) {

                        $reduction = $this->getGroupCategoryReduction($id_group, $iProduct->id_category_default);

                        if ($reduction > 0) {
                            $aReduction = array(
                                'type'   => 'percent',
                                'value'  => $reduction,
                                'method' => 'pricecategoryreduction'
                            );
                            return $aReduction;
                        }
                    }
                }

                if ($aSpecificPrice['reduction_type'] == 'percentage') {
                    $aSpecificPrice['reduction'] = $aSpecificPrice['reduction'] * 100;
                }

                if ($aSpecificPrice['reduction'] != 0) {
                    if ($aSpecificPrice['reduction_type'] == 'amount' && isset($aSpecificPrice['reduction']) && isset($aSpecificPrice['reduction_tax'])) {
                        if ($aSpecificPrice['reduction_tax'] == 0) {

                            $sTax = SoraposSearchIndexer::getInstance()->getTaxCollectionByProductId($idProduct, $idProductAttribute, $idShop, $idLang);
                            if (!empty($sTax)) {
                                $aTaxes = unserialize($sTax);

                                if (is_array($aTaxes)) {
                                    $aSpecificPrice['reduction'] = self::calculatePrice($aSpecificPrice['reduction'], $aTaxes, 'incl');
                                    $aSpecificPrice['price']     = round($aSpecificPrice['price'], 2);
                                }
                            }
                        }
                    }

                    if ($aSpecificPrice['reduction'] < 0) {
                        return $aReduction;
                    }

                    $aReduction = array(
                        'type'   => $aSpecificPrice['reduction_type'],
                        'value'  => $aSpecificPrice['reduction'],
                        'method' => 'degressive'
                    );
                } else {
                    $aSpecificPrice['pricettc'] = $aSpecificPrice['price'];

                    if ($aSpecificPrice['reduction_type'] == 'amount' && isset($aSpecificPrice['price'])) {

                        $sTax = SoraposSearchIndexer::getInstance()->getTaxCollectionByProductId($idProduct, $idProductAttribute, $idShop, $idLang);
                        if (!empty($sTax)) {
                            $aTaxes = unserialize($sTax);

                            if (is_array($aTaxes)) {
                                $aSpecificPrice['pricettc'] = self::calculatePrice($aSpecificPrice['price'], $aTaxes, 'incl');
                                $aSpecificPrice['pricettc'] = round($aSpecificPrice['pricettc'], 2);
                            }
                        }
                    }

                    if ($aSpecificPrice['price'] < 0) {
                        return $aReduction;
                    }

                    $aReduction = array(
                        'type'   => '',
                        'value'  => $aSpecificPrice['pricettc'],
                        'value_ht'  => $aSpecificPrice['price'],
                        'method' => 'pricefixed'
                    );
                }
            }
        } elseif ($this->isQuantityReductionProduct($idProduct, $idProductAttribute)) {

            /* si le produit a des règles dégressive mais qu'elles ne sont pas applicable */
            $aStorePrice = self::getStorePrice($idProduct, $idProductAttribute, $idStore, $idShop);
            if (!empty($aStorePrice)) {

                /* STORE PRICE SURCHARGE TVA UNIQUEMENT */
                if ((empty($aStorePrice['price']) || $aStorePrice['price'] == 0) &&
                    !empty($aStorePrice['id_tax_rules_group'])) {

                    $aTaxCollection = unserialize($aStorePrice['tax_collection']);
                    $priceht        = self::calculatePrice(Product::getPriceStatic((int) $idProduct, true, (int) $idProductAttribute, 2), $aTaxCollection, 'excl');
                } else if (isset($aStorePrice['specific_type']) && !empty($aStorePrice['specific_type']) && isset($aStorePrice['specific']) && !empty($aStorePrice['specific'])) {
                    return array(
                        'type'   => $aStorePrice['specific_type'],
                        'value'  => $aStorePrice['specific'],
                        'method' => 'degressive'
                    );
                } else if (isset($aStorePrice['price'])) {
                    $priceht = $aStorePrice['price'];
                }
            }

            /* Reduction catégorie */
            $aGroupIds = Customer::getGroupsStatic($idCustomer);

            $reduction = 0;
            $iProduct  = new Product($idProduct);
            foreach ($aGroupIds as $id_group) {

                $reduction = $this->getGroupCategoryReduction($id_group, $iProduct->id_category_default);

                if ($reduction > 0) {
                    $aReduction = array(
                        'type'   => 'percent',
                        'value'  => $reduction,
                        'method' => 'pricecategoryreduction'
                    );
                    return $aReduction;
                }
            }

            $aReduction = array(
                'type'   => '',
                'value'  => $priceht,
                'method' => 'priceorigin'
            );
        }
        
        return $aReduction;
    }

    public function getAttributeIdsByProductID($idProduct)
    {
        $sql = 'SELECT `id_product`, `id_product_attribute`
                FROM `' . _DB_PREFIX_ . 'product_attribute`
                WHERE `id_product`=' . (int) $idProduct;

        return Db::getInstance()->ExecuteS($sql);
    }

    public static function getPsProductByKeyword($sKeyword, $SupplierId = 0, $CategoryId = 0, $bWithAttribute = true)
    {
        $aProductsIds = $aResultsProd = array();
        $context      = Context::getContext();

        if ($bWithAttribute == true) {

            $sAttributeName = $sProductNameByAttributeName = '';

            /* RECHERCHE CODE BARRE EAN13 */
            if (is_numeric(Tools::substr($sKeyword, -13))) {

                //On cherche tous les produits ou déclinaisons avec le code EAN13
                //car dans certains cas on peut avoir des doublons
                $sql  = 'SELECT id_product FROM `' . _DB_PREFIX_ . 'product` WHERE ean13=' . pSQL($sKeyword);
                $sql2 = 'SELECT id_product,id_product_attribute FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE ean13=' .
                pSQL($sKeyword);

                $aResults = array_merge(Db::getInstance()->ExecuteS($sql), Db::getInstance()->ExecuteS($sql2));

                if (!empty($aResults)) {

                    for ($i = 0; $i < count($aResults); $i++) {

                        $aProductsIds[] = $aResults[$i]['id_product'] . '-' .
                            (!empty($aResults[$i]['id_product_attribute']) ? $aResults[$i]['id_product_attribute'] : 0);
                    }

                    return $aProductsIds;
                }
            }

            /* RECHERCHE NOM, FOURNISSEUR, REFERENCE, REFERENCE FOURNISSEUR */

            $words = explode(' ', $sKeyword);

            $sAttLike = '';
            for ($w = 0; $w < count($words); $w++) {

                $sAttLike .= ' AND `name` LIKE "%' . pSQL($words[$w]) . '%"';
            }

            if (!empty($sAttLike)) {

                $sql = 'SELECT `name` FROM `' . _DB_PREFIX_ . 'attribute_lang`
                WHERE `id_lang`=' . (int) $context->language->id . '
                ' . $sAttLike . '
                 GROUP BY `name` ORDER BY `id_attribute` ASC';

                if ($aResults = Db::getInstance()->ExecuteS($sql)) {

                    foreach ($aResults as $attribute) {

                        //Mise en minuscule des chaines $attribute['name'] et $sKeyword
                        $sAtt = str_replace(' ', '', Tools::strtolower($attribute['name']));
                        //16 mg
                        $sVal = str_replace(' ', '', Tools::strtolower($sKeyword));
                        //energy drink 10ml 16 mg

                        if (Tools::strlen($sAtt) >= 3 && Tools::strlen($sVal) >= 3) {

                            if (preg_match('/\b' . $sAtt . '\b/i', $sVal)) {

                                //echo 'La chaine '.$attribute['name'].' a été trouvée dans la chaîne '.$sKeyword.'';
                                //Préparation des noms d'attributs pour la requête SQL avec IN
                                $sAttributeName .= '"' . $attribute['name'] . '",';
                                //Suppression du nom de déclinaison dans $sKeyword
                                $sKeyword = str_replace($sAtt, '', $sVal);
                                //Préparation de la requête SQL des noms de prod ayant le même nom qu'une déclinaison
                                //ex produit simple -> Pantalon Bleu | produit à déclinaison Ipod Nano Bleu
                                $sProductNameByAttributeName .= ' OR pl.`name` LIKE "' . pSQL($attribute['name']) . '%"';
                            }
                        }
                    }
                }

                //Préparation de la requête sur les déclinaisons avec -> IN ("","")
                //Suppresssion de la dernière virgule de la chaine $sAname si elle n'est pas vide
                if (!empty($sAttributeName)) {

                    $sAttributeName = ' AND al.`name` IN (' . Tools::substr($sAttributeName, 0, -1) . ')';
                }
            }

            $aPwords      = explode(' ', Tools::strtolower($sKeyword));
            $sProductName = $sAttributeReference = $sProductReference = /* $sSupplierReference = */'';
            for ($w = 0; $w < count($aPwords); $w++) {

                $sProductName .= ' AND pl.`name` LIKE "%' . pSQL($aPwords[$w]) . '%"';
                $sAttributeReference .= ' OR pa.`reference` LIKE "' . pSQL($aPwords[$w]) . '%"';
                $sProductReference .= ' OR p.`reference` LIKE "' . pSQL($aPwords[$w]) . '%"';
            }

            //REQUETE POUR LA RECHERHCE PAR NOM ET REFERENCE
            $sql = 'SELECT DISTINCT p.`id_product` as idp, pa.`id_product_attribute` as ida
                FROM `' . _DB_PREFIX_ . 'product` AS p
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` AS psh ON psh.`id_product` = p.`id_product`
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` AS pl ON pl.`id_product` = p.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute` pa ON pa.`id_product` = p.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pc
                    ON pc.`id_product_attribute` = pa.`id_product_attribute`
                LEFT JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.`id_attribute` = pc.`id_attribute`
                LEFT JOIN `' . _DB_PREFIX_ . 'product_supplier` ps ON ps.`id_product` = p.`id_product`
                WHERE pl.`id_shop`=' . (int) $context->shop->id .
            ' AND psh.`id_shop`=' . (int) $context->shop->id .
            ' AND pl.`id_lang`=' . (int) $context->language->id .
                (!empty($sKeyword) ? ' AND (' . ltrim($sProductName, ' AND') .
                $sAttributeName .
                $sProductNameByAttributeName .
                $sAttributeReference .
                $sProductReference . ')' : '') .
                (!empty($SupplierId) && $SupplierId > 0 ? ' AND ps.`id_supplier` =' . (int) $SupplierId : '') .
                (!empty($SupplierId) && $SupplierId == -1 ? ' AND p.`id_supplier`= 0' : '') .
                (!empty($CategoryId) ? ' AND psh.`id_category_default` = ' . (int) $CategoryId : '') .
                ' GROUP BY p.`id_product`, pa.`id_product_attribute`';
        } else {

            $aPwords      = explode(' ', Tools::strtolower($sKeyword));
            $sProductName = $sProductReference = /* $sSupplierReference = */'';
            for ($w = 0; $w < count($aPwords); $w++) {

                $sProductName .= ' AND pl.`name` LIKE "%' . pSQL($aPwords[$w]) . '%"';
                $sProductReference .= ' OR p.`reference` LIKE "' . pSQL($aPwords[$w]) . '%"';
            }

            //REQUETE POUR LA RECHERHCE PAR NOM ET REFERENCE
            $sql = 'SELECT DISTINCT p.`id_product` as idp, 0 as ida
                FROM `' . _DB_PREFIX_ . 'product` AS p
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` AS psh ON psh.`id_product` = p.`id_product`
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` AS pl ON pl.`id_product` = p.`id_product`
                LEFT JOIN `' . _DB_PREFIX_ . 'product_supplier` ps ON ps.`id_product` = p.`id_product`
                WHERE pl.`id_shop`=' . (int) $context->shop->id .
            ' AND psh.`id_shop`=' . (int) $context->shop->id .
            ' AND pl.`id_lang`=' . (int) $context->language->id .
                (!empty($sKeyword) ? ' AND (' . ltrim($sProductName, ' AND') .
                $sProductReference . ')' : '') .
                (!empty($SupplierId) && $SupplierId > 0 ? ' AND ps.`id_supplier` =' . (int) $SupplierId : '') .
                (!empty($SupplierId) && $SupplierId == -1 ? ' AND p.`id_supplier`= 0' : '') .
                (!empty($CategoryId) ? ' AND psh.`id_category_default` = ' . (int) $CategoryId : '') .
                ' GROUP BY p.`id_product`';
        }

        $aResults = Db::getInstance()->ExecuteS($sql);

        if (!empty($aResults)) {

            foreach ($aResults as $res) {

                $aResultsProd[] = $res['idp'] . '-' . (int) $res['ida'];
            }

            return $aResultsProd;
        }
    }

    public static function getStorePrice($idProduct, $idProductAttribute, $idStore, $idShop = 0)
    {
        $sql = 'SELECT `id_store`, `id_product`, `id_product_attribute`, `id_tax_rules_group`, `price`, `specific`,
                `specific_type`, `tax_collection`
                FROM `' . _DB_PREFIX_ . 'caissepos_store_price`
                WHERE `id_product` = ' . (int) $idProduct . '
                AND `id_product_attribute` = ' . (int) $idProductAttribute . '
                AND `id_store` = ' . (int) $idStore . '
                AND `id_shop` = ' . (int) $idShop;

        $aRes = Db::getInstance()->getRow($sql);

        if (!empty($aRes)) {

            $aTaxCollection = SoraposProduct::getTaxesCollection($aRes['id_tax_rules_group']);

            $aRes['price_wtwnr'] = sprintf('%.2f', SoraposProduct::calculatePrice($aRes['price'], $aTaxCollection), 2);

            if ($aRes['specific_type'] == 'percentage') {

                $aRes['price_wtwr'] = sprintf('%.2f', $aRes['price_wtwnr'] - ($aRes['price_wtwnr'] * $aRes['specific']), 2);
                $aRes['specific']   = sprintf('%.2f', ($aRes['specific'] * 100), 2);
            } else {

                $aRes['price_wtwr'] = sprintf('%.2f', $aRes['price_wtwnr'] - $aRes['specific'], 2);
            }
        }

        return $aRes;
    }

    public static function calculatePrice($Price, $aTaxes, $way = 'incl')
    {
        if (empty($aTaxes) || !is_array($aTaxes) || $Price == 0) {
            return $Price;
        }

        if (is_int(key($aTaxes))) {
            $aTaxes = current($aTaxes);
            if (empty($aTaxes) || !is_array($aTaxes)) {
                return $Price;
            }
        }

        if ($way == "") {
            $way = 'incl';
        }

        if ($way == 'incl' || $way == 'excl') {
            if (isset($aTaxes['id_tax_rules_group']) && $aTaxes['id_tax_rules_group'] > 0) {
                switch ($aTaxes['computation_method']) {
                    case 1:
                        /* [computation_method] => 1 --> Taxe combiné 100€ + (10% + 5% => 15%) => 115€ */
                        $totalTax = 0;
                        foreach ($aTaxes['rates'] as $tax) {
                            $totalTax += $tax;
                        }

                        $taxRate = ($totalTax / 100) + 1;

                        if ($way == 'incl') {
                            $Price_tax = ($Price * $taxRate);
                        } else {
                            $Price_tax = ($Price / $taxRate);
                        }

                        break;
                    case 2:
                        /* [computation_method] => 2 -> Taxe l'une après l'autre : 100€ + 10% => 110€ + 5% => 115,50€ */
                        $Price_tax = $Price;
                        foreach ($aTaxes['rates'] as $tax) {
                            $taxRate = ($tax / 100) + 1;
                            if ($way == 'incl') {
                                $Price_tax = ($Price_tax * $taxRate);
                            } else {
                                $Price_tax = ($Price_tax / $taxRate);
                            }
                        }

                        break;
                    default:
                        /* [computation_method] => 0 --> Taxe unique */
                        $taxRate = ($aTaxes['rates'][0] / 100) + 1;

                        if ($way == 'incl') {
                            $Price_tax = ($Price * $taxRate);
                        } else {
                            $Price_tax = ($Price / $taxRate);
                        }

                        break;
                }

                return Tools::ps_round($Price_tax, 6);
            }
        }

        return $Price;
    }

    public static function getImageByProductId($idProduct, $idProductAttribute, $sType, $sRewrite, $context)
    {
        $IdCover = $IdImage = 0;

        //RECUPERATION IMAGE DES DECLINAISONS
        if ($idProductAttribute > 0) {
            $sql = 'SELECT i.`id_image`
                    FROM `' . _DB_PREFIX_ . 'product_attribute_image` i
                    ' . Shop::addSqlAssociation('image', 'i') . '
                    WHERE `id_product_attribute` = ' . (int) $idProductAttribute;

            $IdCover = Db::getInstance()->getValue($sql);

            //On vérifie si la déclinaison à une image...
            if (!empty($IdCover)) {
                $IdImage = (int) $IdCover;
            }
        }

        /* RECUPERATION IMAGE DES PRODUITS SIMPLES
        ou si c'est une déclinaison sans image on affiche l'image 'Cover' du Produit principal */
        if (empty($IdCover)) {
            $aImage = Image::getCover($idProduct);
            if (!empty($aImage)) {
                $IdImage = (int) $aImage['id_image'];
            }
        }

        if ($IdImage > 0) {
            return $context->link->getImageLink($sRewrite, $IdImage, $sType);
        }
    }

    public static function getTaxesCollectionByCountryIso($params)
    {
        if (isset($params['id_tax_rules_group']) && isset($params['isocode']) && isset($params['id_shop'])) {
            $idCountry = Country::getByIso($params['isocode']);

            if (empty($idCountry)) {
                return false;
            }

            return self::getTaxesCollection($params['id_tax_rules_group'], true, $params['id_shop'], $idCountry);
        }
    }
}
