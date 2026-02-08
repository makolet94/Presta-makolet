<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposPmAdvancedPack
 */
class SoraposPmAdvancedPack
{

    private $pm_advancedpack = false;
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new SoraposPmAdvancedPack();
        }

        return self::$instance;
    }

    public function __construct()
    {
        if (Module::getInstanceByName('pm_advancedpack')) {
            $this->pm_advancedpack = true;
        }
    }

    public function getPack($id_product, $id_customer, $id_shop, $id_store, $id_lang, $id_warehouse, $price_method, $currency_sign, $warehouse_available, $product_reduction)
    {
        if ($this->pm_advancedpack != true) {
            return false;
        }

        $aIds = explode('-', $id_product);

        if (isset($id_customer) && !empty($id_customer)) {
            Context::getContext()->customer = new Customer($id_customer);
        }

        $aFixedPrice = AdvancedPack::getPackFixedPrice($aIds[0]);

        $fixedPrice = null;
        if (!empty($aFixedPrice) && isset($aFixedPrice[Group::getCurrent()->id])) {
            $fixedPrice = $aFixedPrice[Group::getCurrent()->id];
        }

        if (empty($fixedPrice) && isset($id_customer) && !empty($id_customer)) {
            Context::getContext()->customer = null;
        }

        $aPack = AdvancedPack::getPackContent((int) $aIds[0], (isset($aIds[1]) ? (int) $aIds[1] : 0), true);

        if (!empty($aPack)) {
            $aData = [
                'pack'     => [
                    'idPack'             => $aIds[0],
                    'AllowRemoveProduct' => (int) AdvancedPack::getPackAllowRemoveProduct($aIds[0]),
                    'pricettc'           => AdvancedPack::getPackPrice($aIds[0]),
                    'fixedPrice'         => (!empty($fixedPrice) ? 1 : 0)
                ],
                'products' => []
            ];

            $iPosIndexer = SoraposSearchIndexer::getInstance();
            $iSoraposProduct = new SoraposProduct();

            foreach ($aPack as $p) {
                $aIndex = $iPosIndexer->getProductById($p['id_product'], $p['default_id_product_attribute'], $id_shop, $id_lang, $id_store);

                $aProduct = $iSoraposProduct->getProductProperties($aIndex, $id_shop, $id_warehouse, $warehouse_available, $currency_sign, $price_method, $id_customer, $product_reduction, true);

                $aPr = current($aProduct);

                $aPr['price_tax_excl']          = $p['priceInfos']['productPackPrice'] * $p['quantity'];
                $aPr['price_tax_incl']          = $p['priceInfos']['productPackPriceWt'] * $p['quantity'];
                $aPr['price_without_reduction'] = $p['priceInfos']['productClassicPriceWt'] * $p['quantity'];

                if (!empty($fixedPrice)) {
                    $aPr['reduction']       = 0;
                    $aPr['specific_prices'] = '';
                } elseif ($p['use_reduc'] == 1) {
                    $aPr['specific_prices']['reduction_type'] = $p['reduction_type'];
                    $aPr['specific_prices']['reduction']      = $p['reduction_amount'];

                    $aPr['reduction'] = $aPr['price_without_reduction'] - $aPr['price_tax_incl'];

                } elseif (isset($p['reduction_amount']) && $p['use_reduc'] == 0) {
                    $aPr['specific_prices']['reduction_type'] = $p['reduction_type'];
                    $aPr['specific_prices']['reduction']      = $p['reduction_amount'];

                    $aPr['reduction'] = $aPr['price_without_reduction'] - $aPr['price_tax_incl'];
                }

                $p['priceInfos']['id_product_pack'] = $p['id_product_pack'];

                $aPr['packInfos'] = $p['priceInfos'];

                $aPr['packInfos']['use_reduc'] = $p['use_reduc'];

                if (!isset($p['combinationsInformations']) || empty($p['combinationsInformations'])) {
                    $sql = 'SELECT `id_product_attribute`
                            FROM `' . _DB_PREFIX_ . 'product_attribute`
                            WHERE `id_product` = ' . (int) $p['id_product'];

                    $aRes = Db::getInstance()->executeS($sql);

                    if (!empty($aRes)) {
                        $p['combinationsInformations'] = [];

                        foreach ($aRes as $r) {
                            $p['combinationsInformations'][$r['id_product_attribute']] = [
                                'reduction_amount' => '0.000000',
                                'reduction_type'   => ''
                            ];
                        }
                    }
                }

                if (isset($p['combinationsInformations'])) {

                    $aPr['sub'] = [];

                    foreach ($p['combinationsInformations'] as $idCombination => $c) {

                        $aIndex = $iPosIndexer->getProductById($p['id_product'], $idCombination, $id_shop, $id_lang, $id_store);

                        $aSub = $iSoraposProduct->getProductProperties($aIndex, $id_shop, $id_warehouse, $warehouse_available, $currency_sign, $price_method, $id_customer, $product_reduction, true);

                        $apSub = current($aSub);

                        $productsPack = AdvancedPack::getPackContent($aIds[0], null, true, [$p['id_product_pack'] => $idCombination]);

                        if (!empty($productsPack)) {
                            foreach ($productsPack as $sp) {
                                if ($sp['id_product_pack'] == $p['id_product_pack']) {
                                    $p['priceInfos'] = $sp['priceInfos'];
                                }
                            }
                        }

                        $p['priceInfos']['id_product_pack'] = $p['id_product_pack'];

                        $apSub['price_tax_excl']          = $p['priceInfos']['productPackPrice'] * $p['quantity'];
                        $apSub['price_tax_incl']          = $p['priceInfos']['productPackPriceWt'] * $p['quantity'];
                        $apSub['price_without_reduction'] = $p['priceInfos']['productClassicPriceWt'] * $p['quantity'];

                        if (!empty($fixedPrice)) {
                            $apSub['specific_prices']['reduction_type'] = $c['reduction_type'];
                            $apSub['specific_prices']['reduction']      = $c['reduction_amount'];
                        } elseif ($p['use_reduc'] == 1) {
                            $apSub['specific_prices']                   = [];
                            $apSub['specific_prices']['reduction_type'] = $p['reduction_type'];
                            $apSub['specific_prices']['reduction']      = $p['reduction_amount'];
                            $apSub['reduction']                         = $apSub['price_without_reduction'] - $apSub['price_tax_incl'];
                        } elseif (isset($c['reduction_type']) && !empty($c['reduction_type']) && $p['use_reduc'] == 0) {
                            $apSub['specific_prices']                   = [];
                            $apSub['specific_prices']['reduction_type'] = $c['reduction_type'];
                            $apSub['specific_prices']['reduction']      = $c['reduction_amount'];
                            $apSub['reduction']                         = $apSub['price_without_reduction'] - $apSub['price_tax_incl'];
                        } elseif (isset($p['reduction_type']) && !empty($p['reduction_type']) && $p['use_reduc'] == 0) {
                            $apSub['specific_prices']                   = [];
                            $apSub['specific_prices']['reduction_type'] = $p['reduction_type'];
                            $apSub['specific_prices']['reduction']      = $p['reduction_amount'];
                            $apSub['reduction']                         = $apSub['price_without_reduction'] - $apSub['price_tax_incl'];
                        }

                        $apSub['packInfos']              = $p['priceInfos'];
                        $apSub['packInfos']['use_reduc'] = $p['use_reduc'];
                        $aPr['sub'][]                    = $apSub;
                    }
                }

                $aData['products'][] = $aPr;
            }

            return $aData;
        }

        return false;
    }

    public function refreshPackPrice($id_pack, $id_customer, $attribute_list, $exclude_list)
    {

        if (isset($id_customer) && !empty($id_customer)) {
            Context::getContext()->customer = new Customer($id_customer);
        }

        $aExcludeList = [];

        if (isset($exclude_list) && is_array($exclude_list)) {
            $aExcludeList = $exclude_list;
        }
        $pHT  = AdvancedPack::getPackPrice($id_pack, false, true, true, 6, $attribute_list, [], $aExcludeList, false);
        $pTTC = AdvancedPack::getPackPrice($id_pack, true, true, true, 6, $attribute_list, [], $aExcludeList, false);

        $aData = [];

        $productsPack = AdvancedPack::getPackContent($id_pack, null, true, $attribute_list);

        foreach ($productsPack as $pp) {
            if (isset($attribute_list[$pp['id_product_pack']])) {
                $pp['priceInfos']['id_product']           = (int) $pp['id_product'];
                $pp['priceInfos']['id_product_attribute'] = (int) $attribute_list[$pp['id_product_pack']];
                $aData[$pp['id_product_pack']]            = $pp['priceInfos'];
            }
        }

        return [
            'price_ht'  => $pHT,
            'price_ttc' => $pTTC,
            'products'  => $aData
        ];
    }
}
