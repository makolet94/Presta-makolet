<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposVirtualWallet
 */
class SoraposVirtualWallet
{

    private $swvirtualwallet = false;
    private $module;
    private static $instance;

    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new SoraposVirtualWallet();
        }

        return self::$instance;
    }

    public function __construct()
    {
        if ($module = Module::getInstanceByName('swvirtualwallet')) {
            $this->swvirtualwallet = true;
            $this->module = $module;
        }
    }

    /**
     *  @todo manage multi currency for retrieve SW_VIRTUALWALLET_RATIO
     */
    public function getCreditInformation($sIsoCode, $id_customer, $idShop)
    {
        /* $idCurrency = (int)SoraposTools::getIdCurrencyByIsoCode($sIsoCode); */

        $aData = array(
            'iso' => $sIsoCode,
            'customer_credit' => $this->module->getTotalAvailableCreditByCustomerId($id_customer, $idShop),
            'creditValue' => Configuration::get('SW_VIRTUALWALLET_RATIO')
        );

        return $aData;
    }

    /** Creation de crédits depuis un produit de type wallet */
    public function setCredit($idOrder, $idOrderDetail, $idProduct, $idCustomer, $idShop, $idCurrency, $walletQty)
    {
        if ($this->swvirtualwallet == false) {
            return 0;
        }

        $aPlan = $this->module->getPlanByProductId($idProduct);

        if (!empty($aPlan['credits'])) {

            if ($aPlan['availability'] > 0) {
                $sDateTo = date('Y-m-d 23:59:59', strtotime('+'.$aPlan['availability'].' month'));
            } else {
                $sDateTo = date('2300-m-d 23:59:59');
            }

            $aCredits = unserialize($aPlan['credits']);

            if (Configuration::get('SW_VIRTUALWALLET_TYPE') == 1) {
                /* todo */
                // $credit = (isset($aCredits[$iOrder->id_currency]) && !empty($aCredits[$iOrder->id_currency]) ? $aCredits[$iOrder->id_currency] : 0);
            } else {
                $credit = (isset($aCredits[0]) && !empty($aCredits[0]) ? $aCredits[0] : 0);
            }

            if (!empty($credit)) {
                $newCredit = 0;
                for ($i = 0; $i < $walletQty; $i++) {
                    $newCredit += $credit;
                    Db::getInstance()->insert('swvirtualwallet_credits', array(
                        'id_shop' => (int)$idShop,
                        'active' => 1,
                        'id_order' => (int)$idOrder,
                        'id_order_detail' => (int)$idOrderDetail,
                        'id_currency' => (int)$idCurrency,
                        'id_customer' => (int)$idCustomer,
                        'credit' => $credit,
                        'date_add' => pSQL(date('Y-m-d H:i:s')),
                        'date_to' => pSQL($sDateTo),
                        'availability' => (int)$aPlan['availability'],
                    ));
                }

                return $newCredit;
            }
        }

        return 0;
    }

    public function refundCredit($idOrder, $idOrderDetail, $idCustomer, $idShop)
    {
        if ($this->swvirtualwallet == false) {
            return false;
        }

        $newCredit = 0;

        if ((int)Configuration::get('SW_VIRTUALWALLET_TYPE') == 0) {

            /* Remboursement d'une commande qui a créée du crédit */
            $aOrderCredit = $this->module->getTotalAvailableCreditByOrderId($idOrder, $idShop, 2);
            $credit = 0;

            if (!empty($aOrderCredit)) {

                foreach ($aOrderCredit as $oc) {
                    $credit += $oc['credit'];
                }

                if ($credit > 0) {
                    $aCustomerCredit = $this->module->getTotalListCreditByCustomerId(
                        $idCustomer, $idShop, 1, 'DESC'
                    );

                    if (!empty($aCustomerCredit)) {

                        Db::getInstance()->insert('swvirtualwallet_credits_refund', array(
                            'id_order' => (int)$idOrder,
                            'credit' => pSQL($credit),
                            'date_add' => pSQL(date('Y-m-d H:i:s'))
                        ));

                        foreach ($aCustomerCredit as $cc) {

                            if ($idOrderDetail != (int)$cc['id_order_detail']) {
                                continue;
                            }

                            if ($credit > 0) {

                                $ocredit = $cc['credit'] - $cc['credit_used'];

                                if ($ocredit > $credit) {

                                    $credit_used = $credit;
                                    $credit = 0;
                                } else {
                                    $credit_used = $ocredit;
                                    $credit = $credit - $ocredit;
                                }

                                $aData = array(
                                    'credit_used' => $credit_used,
                                    'used' => 0,
                                );

                                if ($cc['credit'] == $credit_used) {
                                    $aData['used'] = 1;
                                }

                                Db::getInstance()->update('swvirtualwallet_credits', $aData, 'id_credit = '.(int)$cc['id_credit']);

                                $newCredit += $credit_used;
                            } else {
                                break;
                            }
                        }
                    }
                }
            } else {
                /* TODO */
            }

            /* if ($aCartRules = $this->module->getCartRuleByOrderId($idOrder)) {

              $credit = 0;

              foreach ($aCartRules as $cr) {

              $credit += $cr['credit'];
              }

              $refundCredit = $this->module->getRefundByOrderId($idOrder);

              if (!empty($refundCredit)) {

              $credit = $credit - $refundCredit;
              }
              } */
        }

        return $newCredit;
    }

    /** Vente avec utilisation du portefeuille de crédits client */
    public function saveSell($TotalCredit, $id_customer, $id_shop)
    {
        if ($this->swvirtualwallet == false) {
            return false;
        }

        $aCustomerCredit = $this->module->getTotalListCreditByCustomerId($id_customer, $id_shop);

        if (!empty($aCustomerCredit)) {

            foreach ($aCustomerCredit as $cc) {

                $creditAvailable = $cc['credit'] - $cc['credit_used'];

                if ($TotalCredit > 0) {

                    if ($TotalCredit >= $creditAvailable) {

                        $used = 1;
                        $credit_used = $cc['credit'];

                        $TotalCredit = $TotalCredit - $creditAvailable;
                    } else {

                        $used = 0;
                        $credit_used = $cc['credit_used'] + $TotalCredit;

                        $TotalCredit = 0;
                    }

                    Db::getInstance()->update('swvirtualwallet_credits', array(
                        'credit_used' => $credit_used,
                        'used' => $used,
                        ), 'id_credit = '.(int)$cc['id_credit']);
                } else {
                    break;
                }
            }
        }

        return $this->module->getTotalAvailableCreditByCustomerId($id_customer, $id_shop);
    }

    /**  */
    public function saveReturn($TotalCredit, $id_customer, $id_shop, $idStore, $sDocName, $sIsoCode)
    {
        $iSoraposOrder = new SoraposOrder();

        $idOrder = (int)$iSoraposOrder->getOrderIDbyStoreDocument($sDocName, $idStore, $id_shop);

        if (!empty($idOrder)) {
            $iOrder = new Order($idOrder);
            $idCurrency = $iOrder->id_currency;
        } else {
            $idCurrency = (int)SoraposTools::getIdCurrencyByIsoCode($sIsoCode);
        }

        $availability = $this->module->getMaxTimeByCredits($TotalCredit);

        if (!empty($availability)) {

            $sDateTo = date('Y-m-d 23:59:59', strtotime('+'.$availability.' month'));

            Db::getInstance()->insert('swvirtualwallet_credits', array(
                'id_shop' => (int)$id_shop,
                'id_order' => (int)$idOrder,
                'id_order_detail' => 0,
                'id_currency' => (int)$idCurrency,
                'id_customer' => (int)$id_customer,
                'credit' => $TotalCredit,
                'date_add' => pSQL(date('Y-m-d H:i:s')),
                'date_to' => pSQL($sDateTo),
                'availability' => (int)$availability,
                'active' => 1
            ));
        }

        return $this->module->getTotalAvailableCreditByCustomerId($id_customer, $id_shop);
    }
}
