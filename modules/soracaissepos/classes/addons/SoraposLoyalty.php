<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposLoyalty
 */
class SoraposLoyalty
{

    private static $instance = null;
    private $id_shop;

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new SoraposLoyalty();
        }

        return self::$instance;
    }

    public function getParameters($sMode, $id_customer = 0)
    {
        if ($sMode == 'ps') {
            if (SoraposTools::isInstalled('loyalty')) {
                $aParam  = array('PS_LOYALTY_NONE_AWARD', 'PS_LOYALTY_VOUCHER_CATEGORY', 'PS_LOYALTY_POINT_VALUE');
                $aConfig = Configuration::getMultiple($aParam);

                $aParams = array(
                    'loyaltyNoneAward' => $aConfig['PS_LOYALTY_NONE_AWARD'],
                    'loyaltyAllCat'    => '',
                    'loyaltyCat'       => $aConfig['PS_LOYALTY_VOUCHER_CATEGORY'], /* reduc can be used on this cat list */
                    'pointValue' => $aConfig['PS_LOYALTY_POINT_VALUE']
                );

                return $aParams;
            }
        } elseif ($sMode == 'aior') {
            if (SoraposTools::isInstalled('allinone_rewards')) {
                if ($this->loadLoyaltyModule($sMode)) {
                    if (!empty($id_customer)) {
                        $id_template = (int) MyConf::getIdTemplate('loyalty', $id_customer);
                    } else {
                        $id_template = 0;
                    }

                    $aParams = array(
                        'loyaltyNoneAward' => MyConf::get('RLOYALTY_DISCOUNTED_ALLOWED', null, $id_template),
                        'loyaltyAllCat'    => MyConf::get('RLOYALTY_ALL_CATEGORIES', null, $id_template),
                        'loyaltyCat'       => MyConf::get('RLOYALTY_CATEGORIES', null, $id_template),
                        'pointValue'       => MyConf::get('RLOYALTY_POINT_VALUE', null, $id_template)
                    );

                    return $aParams;
                }
            }
        }

        return false;
    }

    private function loadLoyaltyModule($sMode)
    {
        if ($sMode == 'ps') {
            if (SoraposTools::isInstalled('loyalty')) {
                if (file_exists(_PS_MODULE_DIR_ . 'loyalty/LoyaltyModule.php') &&
                    file_exists(_PS_MODULE_DIR_ . 'loyalty/LoyaltyStateModule.php')) {
                    require_once _PS_MODULE_DIR_ . 'loyalty/LoyaltyModule.php';
                    require_once _PS_MODULE_DIR_ . 'loyalty/LoyaltyStateModule.php';

                    return true;
                }
            }
        } elseif ($sMode == 'aior') {
            if (SoraposTools::isInstalled('allinone_rewards')) {
                if (file_exists(_PS_MODULE_DIR_ . '/allinone_rewards/allinone_rewards.php') &&
                    file_exists(_PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsStateModel.php') &&
                    file_exists(_PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsModel.php') &&
                    file_exists(_PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsTemplateModel.php')) {
                    require_once _PS_MODULE_DIR_ . '/allinone_rewards/allinone_rewards.php';
                    require_once _PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsStateModel.php';
                    require_once _PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsModel.php';
                    require_once _PS_MODULE_DIR_ . '/allinone_rewards/models/RewardsTemplateModel.php';

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * SRE 15/11/2017
     * Récupère le total des crédits d'un client
     * @params <intval> id_customer
     * @return <intval> nombre/montant des crédits
     */
    public function getCreditByCustomer($sMode, $id_customer, $sIsoCode = null)
    {
        if ($this->loadLoyaltyModule($sMode)) {
            if ($sMode == 'ps') {
                return LoyaltyModule::getPointsByCustomer($id_customer);
            } elseif ($sMode == 'aior') {
                $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

                if (empty($idCurrency)) {
                    return 0;
                }

                $aTotalCustomer = RewardsModel::getAllTotalsByCustomer($id_customer);
                return Tools::convertPrice($aTotalCustomer[RewardsStateModel::getValidationId()], new Currency($idCurrency));
            }
        }
    }

    public function saveLoyaltySell($sMode, $simulate, $sDocNumber, $id_customer, $nbPoints, $TotalPrice, $TotalPriceHT, $id_shop, $aCart, $toCredit = 0)
    {

        if (!empty($id_shop)) {
            $this->id_shop = (int) $id_shop;

            if ($TotalPrice >= 0) {
                if ($nbPoints > 0 && $simulate == 0) {
                    $this->updateLoyalty($sMode, $sDocNumber, $id_customer, $nbPoints);
                }

                if ($TotalPrice > 0) {

                    return $this->setLoyaltyCredit($sMode, $simulate, $sDocNumber, $id_customer, $TotalPrice, $TotalPriceHT, $aCart);
                }
            } elseif ($TotalPrice < 0) {

                if ($this->loadLoyaltyModule($sMode)) {
                    //if ($toCredit > 0) {
                    $loyaltyCredit = $this->setLoyaltyCredit($sMode, $simulate, $sDocNumber, $id_customer, ($sMode == 'aior' ? $TotalPrice : 0), ($sMode == 'aior' ? $TotalPriceHT : 0), $aCart, $toCredit);

                    if ($sMode == 'aior') {
                        return $loyaltyCredit;
                    }
                    //}

                    if ($sMode == 'ps') {
                        return $this->setRefundLoyaltyCredit($sMode, $simulate, $sDocNumber, $id_customer, $TotalPrice, $TotalPriceHT);
                    }
                }
            }
        }

        return 0;
    }

    /**
     * SRE 11/06/2013
     * Mets à jour le nombre de points lors d'un achat dans les tables loyalty et loyalty_history
     * @params <string> sMode
     * @params <string> sDocNumber
     * @params <intval> id_customer
     * @params <intval> nbPoints
     * @return <bool>
     */
    public function updateLoyalty($sMode, $sDocNumber, $id_customer, $nbPoints)
    {
        if ($this->loadLoyaltyModule($sMode)) {
            if ($sMode == 'ps') {
                $customerPoints = (int) (LoyaltyModule::getPointsByCustomer($id_customer));
                $totalPoints    = $customerPoints - $nbPoints;

                $sql = 'SELECT `id_loyalty`,`points` FROM `' . _DB_PREFIX_ . 'loyalty`
                        WHERE `id_customer`= ' . (int) $id_customer . '
                        AND `id_loyalty_state`=' . (int) LoyaltyStateModule::getValidationId();

                if ($aResults = Db::getInstance()->ExecuteS($sql)) {
                    foreach ($aResults as $res) {
                        Db::getInstance()->update('loyalty', array(
                            'id_loyalty_state' => (int) LoyaltyStateModule::getConvertId()
                        ), 'id_loyalty = ' . (int) $res['id_loyalty'] . ' AND id_loyalty_state = ' .
                            (int) LoyaltyStateModule::getValidationId());

                        Db::getInstance()->insert('loyalty_history', array(
                            'id_loyalty'       => (int) $res['id_loyalty'],
                            'id_loyalty_state' => (int) LoyaltyStateModule::getConvertId(),
                            'points'           => (int) $res['points'],
                            'date_add'         => pSQL(date('Y-m-d H:i:s'))
                        ));
                    }
                }

                if ($totalPoints > 0) {
                    $loyalty                   = new LoyaltyModule();
                    $loyalty->id_loyalty_state = (int) LoyaltyStateModule::getValidationId();
                    $loyalty->id_customer      = (int) $id_customer;
                    $loyalty->id_order         = (int) $this->getOrderIDbyStoreDocument($sDocNumber);
                    $loyalty->id_cart_rule     = 0;
                    $loyalty->points           = $totalPoints;
                    $loyalty->save();
                }

                return true;
            } elseif ($sMode == 'aior') {
                $id_template = (int) MyConf::getIdTemplate('loyalty', $id_customer);

                if (MyConf::get('RLOYALTY_ACTIVE', null, $id_template) &&
                    $this->_isCustomerAllowed(new Customer((int) $id_customer))) {
                    $cartRule                 = new stdClass();
                    $cartRule->id             = 0;
                    $cartRule->id_customer    = (int) $id_customer;
                    $cartRule->documentNumber = $sDocNumber;

                    $this->AIORregisterDiscount($cartRule, $nbPoints);
                }

                return true;
            }
        }
    }

    /**
     * SRE 11/06/2013
     * Ajoute des points pour le compte d'un client dans les tables loyalty et loyalty_history
     * @params <intval> id_customer
     * @params <intval> TotalPrice (prix total de la transaction)
     * @return <void>
     */
    public function setLoyaltyCredit($sMode, $simulate, $sDocNumber, $id_customer, $TotalPrice, $TotalPriceHT, $aCart, $nbPoints = 0)
    {

        if ($this->loadLoyaltyModule($sMode)) {
            if ($sMode == 'ps') {
                if ($nbPoints == 0) {
                    $nbPoints = LoyaltyModule::getNbPointsByPrice($TotalPrice);
                }

                if ($nbPoints > 0 && $simulate == 0) {
                    $loyalty                   = new LoyaltyModule();
                    $loyalty->id_loyalty_state = (int) LoyaltyStateModule::getValidationId();
                    $loyalty->id_customer      = (int) $id_customer;
                    $loyalty->id_order         = (int) $this->getOrderIDbyStoreDocument($sDocNumber);
                    $loyalty->id_cart_rule     = 0;
                    $loyalty->points           = (int) $nbPoints;
                    $loyalty->save();
                }

                return (int) $nbPoints;
            } elseif ($sMode == 'aior') {

                $id_template = (int) MyConf::getIdTemplate('loyalty', $id_customer);

                if (MyConf::get('RLOYALTY_ACTIVE', null, $id_template) &&
                    $this->_isCustomerAllowed(new Customer((int) $id_customer))) {
                    $module  = Module::getInstanceByName('soracaissepos');
                    $idOrder = $this->getOrderIDbyStoreDocument($sDocNumber);

                    $RLoyaltyType = (int) MyConf::get('RLOYALTY_TYPE', null, $id_template);
                    $RLOYALTY_TAX = MyConf::get('RLOYALTY_TAX', null, $id_template);

                    /* SRE - VRE Au top*/
                    if ($RLoyaltyType != 2) {
                        $s = MyConf::get('RLOYALTY_ALL_CATEGORIES', null, $id_template);
                        if (empty($s)) {
                            $allowedCategories = $this->_getAllowedCategories($id_template);
                            foreach ($aCart['products'] as $o) {
                                $idProduct = explode('-', $o['id_product']);
                                if (!Product::idIsOnCategoryId($idProduct[0], $allowedCategories)) {
                                    $TotalPrice -= $o['pricettc_with_global_reduction'];
                                    $TotalPriceHT -= $o['priceht_with_global_reduction'];
                                }
                            }
                        }
                    }
                    /* SRE - VRE Au top*/
                    if ((($nbPoints > 0 || $TotalPrice < 0) && $simulate == 0 && $RLoyaltyType == 2) ||
                        (($nbPoints > 0 || $TotalPrice < 0) && $RLoyaltyType != 2)) {

                        if ($simulate == 1) {

                            if ($RLOYALTY_TAX == 0) {
                                $TotalPrice = $TotalPriceHT;
                            }

                            if ($RLoyaltyType == 0) {
                                /* Tranche */
                                $RLOYALTY_POINT_RATE  = MyConf::get('RLOYALTY_POINT_RATE', null, $id_template);
                                $RLOYALTY_POINT_VALUE = MyConf::get('RLOYALTY_POINT_VALUE', null, $id_template);
                                /* ceil si montant < 0 */
                                $PriceForReview = ceil($TotalPrice / $RLOYALTY_POINT_RATE);

                                if ($PriceForReview < 0) {
                                    $TotalRefCredit = $PriceForReview * $RLOYALTY_POINT_VALUE;
                                } else {
                                    return 0;
                                }
                            } elseif ($RLoyaltyType == 1) {
                                /* Pourcentage */

                                if ($RLOYALTY_TAX == 0) {
                                    $TotalPrice = $TotalPriceHT;
                                }

                                $RLOYALTY_PERCENTAGE = MyConf::get('RLOYALTY_PERCENTAGE', null, $id_template);
                                $TotalRefCredit      = ($TotalPrice * (float) $RLOYALTY_PERCENTAGE) / 100;
                            }
                        }

                        $TotalCredit = $nbPoints;
                        $sCredit     = sprintf($module->lang('Sora Caisse POS %s credit refund'), $sDocNumber);
                    } else {
                        //Crédit de la récompense

                        /* $RLoyaltyType 2 produit par produit */
                        /* $RLoyaltyType 1 pourcentage panier */
                        /* $RLoyaltyType 0 total du panier */
                        if ($RLoyaltyType == 0) {
                            /* Tranche */

                            if ($RLOYALTY_TAX == 0) {
                                $TotalPrice = $TotalPriceHT;
                            }

                            $RLOYALTY_POINT_RATE  = MyConf::get('RLOYALTY_POINT_RATE', null, $id_template);
                            $RLOYALTY_POINT_VALUE = MyConf::get('RLOYALTY_POINT_VALUE', null, $id_template);
                            /* floor si montant > 0 */
                            $PriceForReview = floor($TotalPrice / $RLOYALTY_POINT_RATE);

                            if ($PriceForReview >= 1) {
                                $TotalCredit = $PriceForReview * $RLOYALTY_POINT_VALUE;
                            } else {
                                return 0;
                            }
                        } elseif ($RLoyaltyType == 1) {
                            /* Pourcentage */

                            if ($RLOYALTY_TAX == 0) {
                                $TotalPrice = $TotalPriceHT;
                            }

                            $RLOYALTY_PERCENTAGE = MyConf::get('RLOYALTY_PERCENTAGE', null, $id_template);
                            $TotalCredit         = ($TotalPrice * (float) $RLOYALTY_PERCENTAGE) / 100;
                        } elseif ($RLoyaltyType == 2) {
                            /* produit par produit */
                            $RLOYALTY_DEFAULT_PRODUCT_REWARD = MyConf::get('RLOYALTY_DEFAULT_PRODUCT_REWARD', null, $id_template);
                            $RLOYALTY_DEFAULT_PRODUCT_TYPE   = MyConf::get('RLOYALTY_DEFAULT_PRODUCT_TYPE', null, $id_template);

                            if (!empty($aCart) && is_array($aCart)) {

                                $idCurrency  = (int) SoraposTools::getIdCurrencyByIsoCode($aCart['global']['isocode']);
                                $TotalCredit = 0;

                                foreach ($aCart['products'] as $o) {

                                    if ((int) $aCart['global']['loyalty_config_onreduced_product'] == 0 && $o['reduction'] != 0) {
                                        continue;
                                    }

                                    $qty = abs($o['add_qty']);

                                    if ($RLOYALTY_TAX == 1) {

                                        $price = $o['pricettc_with_global_reduction'] / $qty;
                                    } else {

                                        $price = $o['priceht_with_global_reduction'] / $qty;
                                    }

                                    $idProduct = explode('-', $o['id_product']);

                                    $pReward = RewardsProductModel::getProductReward($idProduct[0], $price, $qty, $idCurrency, $id_template, 'loyalty');

                                    if ($pReward == 0 && $RLOYALTY_DEFAULT_PRODUCT_REWARD > 0) {

                                        $hasProductRewarded = RewardsProductModel::getProductRewardsList($idProduct[0], 'loyalty');
                                        if (empty($hasProductRewarded)) {
                                            if (empty($RLOYALTY_DEFAULT_PRODUCT_TYPE)) {
                                                $pReward = ($price * (float) $RLOYALTY_DEFAULT_PRODUCT_REWARD) / 100;
                                            } else {
                                                $TotalCredit = $RLOYALTY_DEFAULT_PRODUCT_REWARD;
                                            }
                                        }
                                    }
                                    $TotalCredit += $pReward;
                                }
                            } else {
                                if (empty($RLOYALTY_DEFAULT_PRODUCT_TYPE)) {
                                    $TotalCredit = ($TotalPrice * (float) $RLOYALTY_DEFAULT_PRODUCT_REWARD) / 100;
                                } else {
                                    $TotalCredit = $RLOYALTY_DEFAULT_PRODUCT_REWARD;
                                }
                            }
                        }

                        $sCredit = sprintf($module->lang('Sora Caisse POS %s credit'), $sDocNumber);
                    }

                    if ($TotalCredit != 0 && $simulate == 0) {
                        $this->AIORsetRewards($id_customer, (int) $idOrder, $TotalCredit, $sCredit);
                    }

                    if ($simulate == 1) {
                        if (($nbPoints > 0 || $TotalPrice < 0) && isset($aCart) && isset($aCart['global']) && isset($aCart['global']['isocode'])) {

                            if ($RLoyaltyType == 2) {
                                return abs($TotalCredit);
                            } else {
                                return abs($TotalRefCredit);
                            }
                        }
                    }

                    return (float) $TotalCredit;
                }

                return false;
            }
        }
    }

    public function setRefundLoyaltyCredit($sMode, $simulate, $sDocNumber, $id_customer, $TotalPrice)
    {
        if ($this->loadLoyaltyModule($sMode)) {
            if ($sMode == 'ps') {
                $nbPoints = LoyaltyModule::getNbPointsByPrice(abs($TotalPrice));

                if ($nbPoints > 0) {
                    $nbCustomerPoints = $this->getCreditByCustomer($sMode, $id_customer);

                    if ($nbCustomerPoints > 0) {
                        $totalPoints = 0;

                        if ($nbCustomerPoints < $nbPoints) {
                            $nbPoints = $nbCustomerPoints;
                        }

                        $sql = 'SELECT `id_loyalty`,`points` FROM `' . _DB_PREFIX_ . 'loyalty`
                                WHERE `id_customer`= ' . (int) $id_customer . '
                                AND `id_loyalty_state`=' . (int) LoyaltyStateModule::getValidationId();

                        if ($aResults = Db::getInstance()->ExecuteS($sql)) {
                            $savedPoints = $nbPoints;

                            foreach ($aResults as $res) {
                                $savedPoints = $savedPoints - $res['points'];

                                if ($savedPoints > 0 || $savedPoints < 0) {
                                    if ($simulate == 0) {
                                        Db::getInstance()->update('loyalty', array(
                                            'id_loyalty_state' => (int) LoyaltyStateModule::getCancelId()
                                        ), 'id_loyalty = ' . (int) $res['id_loyalty'] . ' AND id_loyalty_state = ' .
                                            (int) LoyaltyStateModule::getValidationId());

                                        Db::getInstance()->insert('loyalty_history', array(
                                            'id_loyalty'       => (int) $res['id_loyalty'],
                                            'id_loyalty_state' => (int) LoyaltyStateModule::getCancelId(),
                                            'points'           => (int) $res['points'],
                                            'date_add'         => pSQL(date('Y-m-d H:i:s'))
                                        ));
                                    }

                                    if ($savedPoints < 0) {
                                        $totalPoints = abs($savedPoints);
                                        break;
                                    }
                                }
                            }
                        }

                        if ($totalPoints > 0 && $simulate == 0) {
                            $loyalty                   = new LoyaltyModule();
                            $loyalty->id_loyalty_state = (int) LoyaltyStateModule::getValidationId();
                            $loyalty->id_customer      = (int) $id_customer;
                            $loyalty->id_order         = (int) $this->getOrderIDbyStoreDocument($sDocNumber);
                            $loyalty->id_cart_rule     = 0;
                            $loyalty->points           = $totalPoints;
                            $loyalty->save();
                        }
                    }

                    return $nbPoints;
                }
            }
        }
    }

    public function getLoyaltyInformation($sMode, $sIsoCode, $id_customer)
    {
        if ($this->loadLoyaltyModule($sMode)) {
            if ($sMode == 'ps') {
                $idCurrency = (int) SoraposTools::getIdCurrencyByIsoCode($sIsoCode);

                if (empty($idCurrency)) {
                    return false;
                }

                $customerPoints    = LoyaltyModule::getPointsByCustomer($id_customer);
                $loyaltyPointValue = Configuration::get('PS_LOYALTY_POINT_VALUE');
                $aData             = array(
                    'customer_points' => $customerPoints,
                    'point_amount'    => (float) Tools::convertPrice($loyaltyPointValue, new Currency($idCurrency)),
                    'parameters'      => $this->getParameters($sMode),
                    'cardNumber'      => $this->getLoyaltyCardNumberByCustomerId($id_customer)
                );

                return $aData;
            } elseif ($sMode == 'aior') {
                $id_template = (int) MyConf::getIdTemplate('loyalty', $id_customer);

                if (MyConf::get('RLOYALTY_ACTIVE', null, $id_template) &&
                    $this->_isCustomerAllowed(new Customer((int) $id_customer))) {
                    $aTotalCustomer = RewardsModel::getAllTotalsByCustomer($id_customer);
                    $customerCredit = $aTotalCustomer[RewardsStateModel::getValidationId()];
                } else {
                    $customerCredit = 0;
                }

                $aData = array(
                    'customer_points' => $customerCredit,
                    'point_amount'    => $customerCredit,
                    'parameters'      => $this->getParameters($sMode, $id_customer),
                    'cardNumber'      => $this->getLoyaltyCardNumberByCustomerId($id_customer)
                );

                return $aData;
            }
        }
    }

    private function getOrderIDbyStoreDocument($sDocumentNumber)
    {
        $sql = 'SELECT `id_order`
                FROM `' . _DB_PREFIX_ . 'caissepos_orders`
                WHERE `id_shop` = ' . (int) $this->id_shop . '
                AND `document` = "' . pSQL($sDocumentNumber) . '"';

        return (int) Db::getInstance()->getValue($sql);
    }

    public function getLoyaltyCardNumberByCustomerId($idCustomer)
    {
        $sql = 'SELECT `loyaltycard`
                FROM `' . _DB_PREFIX_ . 'caissepos_customer`
                WHERE `id_customer` = ' . (int) $idCustomer;

        return Db::getInstance()->getValue($sql);
    }

    public function countCardByName($sCardNumber, $idCustomer)
    {
        $sql = 'SELECT COUNT(`loyaltycard`)
                FROM `' . _DB_PREFIX_ . 'caissepos_customer`
                WHERE `loyaltycard` = "' . pSQL($sCardNumber) . '"
                AND `id_customer` != ' . (int) $idCustomer;

        return (int) Db::getInstance()->getValue($sql);
    }

    /**
     * SRE 23/05/2018
     * MODULE ALL IN ONE REWARDS (Yann Bonnaillie)
     * Permet de créditer les récompenses
     * @params <intval> idCustomer
     * @params <intval> idOrder | commande PrestaShop
     * @params <float> Amount
     * @params <string> $sReason | ex : TIC-000001
     * @return <bool>
     */
    private function AIORsetRewards($idCustomer, $idOrder, $Amount, $sReason)
    {
        $reward                  = new RewardsModel();
        $reward->id_reward_state = RewardsStateModel::getValidationId();
        $reward->id_customer     = (int) $idCustomer;
        $reward->credits         = $Amount;
        $reward->id_order        = $idOrder;
        $reward->plugin          = 'loyalty';
        $reward->reason          = $sReason;

        if ($reward->save()) {
            unset($reward);
            return true;
        }

        return false;
    }

    /**
     * SRE 24/05/2018
     * updated 28/09/2023
     * MODULE ALL IN ONE REWARDS (Yann Bonnaillie)
     * Ajoute des récompenses dans la cagnotte
     * @params <object> $cartRule | StdClass
     * @params <float> $credits | montant des récompenses à utiliser, dans la devise par défaut
     * @return <void>
     */
    private function AIORregisterDiscount($cartRule, $credits)
    {
        $iAllinoneRewards = Module::getInstanceByName('allinone_rewards');

        if (empty($iAllinoneRewards)) {
            return false;
        }

        $total = 0;

        $module = Module::getInstanceByName('soracaissepos');

        if (version_compare($iAllinoneRewards->version, '5.0.1', '<')) {
            $items = RewardsModel::getAllByIdCustomer((int) $cartRule->id_customer, false, true);
        } else {
            $items = RewardsModel::getAllByIdCustomer((int) $cartRule->id_customer);
        }

        if (is_array($items)) {
            $items = array_reverse($items);
        }

        $validationId = (int) RewardsStateModel::getValidationId();
        foreach ($items as $item) {
            if ($item['id_reward_state'] != $validationId) {
                continue;
            }

            $r                  = new RewardsModel((int) $item['id_reward']);
            $r->id_cart_rule    = (int) $cartRule->id;
            $r->id_reward_state = (int) RewardsStateModel::getConvertId();
            $r->reason          = sprintf($module->lang('Sora Caisse POS %s debit'), $cartRule->documentNumber);
            $r->save();

            $total += (float) $r->credits;
            if ($total >= $credits) {
                break;
            }

        }

        /* si transformation partielle de la dernière récompense, on modifie sa valeur et
        on génère une nouvelle récompense pour restituer la différence */
        if ($total > $credits) {
            $r->credits = $r->credits - ($total - $credits);
            $r->reason  = sprintf($module->lang('Sora Caisse POS %s debit'), $cartRule->documentNumber);
            $r->save();

            $old_id             = $r->id;
            $r->id              = null;
            $r->id_cart_rule    = 0;
            $r->id_reward_state = $validationId;
            $r->credits         = $total - $credits;
            $r->reason          = '';
            if ($r->save(true, false, false)) {
                $module = new allinone_rewards();
                if ($r->plugin != 'free' && method_exists($module->{$r->plugin}, 'duplicateReward')) {
                    $module->{$r->plugin}->duplicateReward($old_id, $r->id);
                }
            }
        }
    }

    /**
     * SRE 24/05/2018
     * MODULE ALL IN ONE REWARDS (Yann Bonnaillie)
     * Vérifie si le client est dans un groupe qui peut utiliser la fidélité
     * @params <object> $customer
     * @params <bool> $bCheckDefault
     * @return <mixed>
     */
    /* check if customer is in a group which is allowed to get loyalty rewards
    if bCheckDefault is true, then return true if the default group is checked
    (to know if we display the rewards for people not logged in)
     */
    private function _isCustomerAllowed($customer, $bCheckDefault = false)
    {
        $allowed_groups = explode(',', Configuration::get('RLOYALTY_GROUPS'));
        if (Validate::isLoadedObject($customer)) {
            // if the customer is linked to a template, then it overrides the groups setting
            if ((int) MyConf::getIdTemplate('loyalty', $customer->id)) {
                return true;
            }
            $customer_groups = $customer->getGroups();
            return sizeof(array_intersect($allowed_groups, $customer_groups)) > 0;
        } elseif ($bCheckDefault && in_array(1, $allowed_groups)) {
            return true;
        }
    }

    /* SRE - VRE Au top*/
    /**
     * SRE 16/01/2024
     * MODULE ALL IN ONE REWARDS (Yann Bonnaillie)
     * Retourne le liste des categories autorisées
     * @param <integer> $id_template
     * @return <array>
     */
    private function _getAllowedCategories($id_template)
    {
        if (MyConf::get('RLOYALTY_ALL_CATEGORIES', null, $id_template)) {
            return null;
        } else {
            $allowed_categories = array();
            $categories         = explode(',', MyConf::get('RLOYALTY_CATEGORIES', null, $id_template));
            foreach ($categories as $category) {
                $allowed_categories[] = array('id_category' => $category);
            }
            return $allowed_categories;
        }
    }

    /* SRE - VRE Au top*/
}
