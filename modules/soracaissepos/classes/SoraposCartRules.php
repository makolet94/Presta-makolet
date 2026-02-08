<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCartRules
 */
class SoraposCartRules
{
    public function setCartRule($sDateFrom, $sDateTo, $sName, $sDesc, $amount, $sIsoCode, $type, $idCustomer = 0, $cumulable = null, $bReturnID = false)
    {
        $sCode      = pSQL(Tools::strtoupper(Tools::passwdGen(8)));
        $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

        if (empty($idCurrency)) {
            return false;
        }

        if (is_null($cumulable)) {
            $cumulable = (int) Configuration::get('SC_CARTRULE_CUMUL');
        }

        $iCartRule                          = new CartRule();
        $iCartRule->date_from               = pSQL($sDateFrom);
        $iCartRule->date_to                 = pSQL($sDateTo);
        $iCartRule->description             = pSQL($sDesc);
        $iCartRule->quantity                = 1;
        $iCartRule->quantity_per_user       = 1;
        $iCartRule->priority                = 1;
        $iCartRule->partial_use             = 0;
        $iCartRule->code                    = $sCode;
        $iCartRule->minimum_amount          = 0;
        $iCartRule->minimum_amount_tax      = 0;
        $iCartRule->minimum_amount_currency = $idCurrency;
        $iCartRule->minimum_amount_shipping = 0;
        $iCartRule->country_restriction     = 0;
        $iCartRule->carrier_restriction     = 0;
        $iCartRule->group_restriction       = 0;
        $iCartRule->cart_rule_restriction   = $cumulable;
        $iCartRule->product_restriction     = 0;
        $iCartRule->shop_restriction        = 0;
        $iCartRule->free_shipping           = 0;
        $iCartRule->reduction_percent       = 0;
        $iCartRule->reduction_amount        = abs($amount);
        $iCartRule->reduction_tax           = 1;
        $iCartRule->reduction_currency      = $idCurrency;
        $iCartRule->reduction_product       = 0;
        $iCartRule->gift_product            = 0;
        $iCartRule->gift_product_attribute  = 0;
        $iCartRule->highlight               = 0;
        $iCartRule->active                  = 1;
        $iCartRule->date_add                = pSQL($sDateFrom);
        $iCartRule->date_upd                = pSQL($sDateFrom);

        $aLanguages = Language::getLanguages(false);

        if ($type == 5) {
            // SCPOS GIFTCARD
            if ((int) Configuration::get('SC_CARTRULE_CUST_GIFT') == 1) {
                $iCartRule->id_customer = (int) $idCustomer;
            } else {
                $iCartRule->id_customer = 0;
            }

        } elseif ($type == 6) {
            // SCPOS ORDERSLIP
            if ((int) Configuration::get('SC_CARTRULE_CUST_OS') == 1) {
                $iCartRule->id_customer = (int) $idCustomer;
            } else {
                $iCartRule->id_customer = 0;
            }
        } else {
            $iCartRule->id_customer = (int) $idCustomer;
        }

        foreach ($aLanguages as $l) {
            $iCartRule->name[$l['id_lang']] = pSQL($sDesc);
        }

        if ($iCartRule->add()) {
            if ($bReturnID == true) {
                return $iCartRule->id;
            }
            return $sCode;
        }

        return false;
    }

    public function getCartRuleAvailability($sWebCode)
    {
        $sql = 'SELECT `quantity`
                FROM `' . _DB_PREFIX_ . 'cart_rule`
                WHERE `code` = "' . pSQL($sWebCode) . '" AND `active` = 1';

        $aRes = Db::getInstance()->getValue($sql);

        if ($aRes === false) {
            return 'noexist';
        }

        return $aRes;
    }

    public function useCartRule($sWebCode, $bDisabled = false)
    {
        $aData = [
            'quantity' => 0
        ];

        if ($bDisabled === true) {
            $aData['active'] = 0;
        }

        return Db::getInstance()->update('cart_rule', $aData, 'code = "' . pSQL($sWebCode) . '"');
    }

    public function getAdvancedCartRuleAvailability($sWebCode, $sIsoCode)
    {
        if (SoraposTools::isInstalled('soracaisseposadvancedgifcard')) {
            $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

            if (empty($idCurrency)) {
                return false;
            }

            $sDate = date('Y-m-d H:i:s');

            $sql = 'SELECT `reduction_amount`
                FROM `' . _DB_PREFIX_ . 'caissepos_giftcard_detail` gcd
                INNER JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`code` = gcd.`webcode`
                WHERE gcd.`webcode` = "' . pSQL($sWebCode) . '" AND cr.`quantity` = 1 AND cr.`active` = 1
                    AND cr.`date_from` <= "' . pSQL($sDate) . '" AND cr.`date_to` >= "' . pSQL($sDate) .
            '" AND cr.`reduction_currency` = ' . (int) $idCurrency;

            return Db::getInstance()->getValue($sql);
        }

        return false;
    }

    public function duplicateOrderslip($useCartRules, $aOrderslip, $aCartRules = [], $type)
    {
        $return = $webcode = false;
        //Creation ou utilisation des cartrules
        if (!empty($useCartRules)) {
            if ($useCartRules < 0) {
                $return = $this->useCartRule($aOrderslip['code']);
            } else {
                if (!empty($aCartRules)) {
                    list($sDateFrom, $sDateTo, $sName, $sDesc, $amount, $sIsoCode, $idCustomer) = array_values($aCartRules);

                    $webcode = $this->setCartRule($sDateFrom, $sDateTo, $sName, $sDesc, $amount, $sIsoCode, $type, $idCustomer);
                    $return  = $webcode;
                }
            }
        }

        if (!empty($aOrderslip)) {
            $iSoraposOrder    = new SoraposOrder();
            $id_order_created = $iSoraposOrder->getOrderIDbyStoreDocument($aOrderslip['ori_document_created'], $aOrderslip['id_store'], $aOrderslip['id_shop']);
            if (!empty($aOrderslip['document_used'])) {
                $id_order_used = $iSoraposOrder->getOrderIDbyStoreDocument($aOrderslip['document_used'], $aOrderslip['id_store'], $aOrderslip['id_shop']);
            } else {
                $id_order_used = 0;
            }
            if (!empty($aOrderslip['code']) && empty($webcode)) {
                $webcode = $aOrderslip['code'];
            }
            $aInsert = array(
                'id_orderslip'         => $aOrderslip['id_orderslip'],
                'id_store'             => $aOrderslip['id_store'],
                'id_shop'              => $aOrderslip['id_shop'],
                'id_currency'          => (int) Currency::getIdByIsoCode($aOrderslip['currency_code']),
                'currency_code'        => $aOrderslip['currency_code'],
                'ori_document_created' => $aOrderslip['ori_document_created'],
                'document_created'     => $aOrderslip['document_created'],
                'id_order_created'     => $id_order_created,
                'document_used'        => $aOrderslip['document_used'],
                'id_order_used'        => $id_order_used,
                'name'                 => $aOrderslip['name'],
                'code'                 => $webcode,
                'id_cart_rules'        => (int) CartRule::getIdByCode($webcode),
                'amount'               => abs($aOrderslip['amount']),
                'amount_used'          => abs($aOrderslip['amount_used']),
                'date_from'            => $aOrderslip['date_from'],
                'date_to'              => $aOrderslip['date_to'],
                'date_created'         => $aOrderslip['date_created'],
                'date_used'            => $aOrderslip['date_used']
            );
            $res = Db::getInstance()->insert(
                'caissepos_orderslip', $aInsert, false, false, Db::REPLACE
            );
            if (empty($return)) {
                $return = $res;
            }
        }
        return $return;
    }
}
