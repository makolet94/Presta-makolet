<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCustomer
 */
class SoraposCustomer
{

    private $module;
    private $lclassname;
    private $VirtualwalletModule;
    protected $context;

    public function __construct()
    {
        $this->lclassname          = Tools::strtolower(__CLASS__);
        $this->module              = Module::getInstanceByName('soracaissepos');
        $this->VirtualwalletModule = (SoraposTools::isInstalled('swvirtualwallet') ? true : false);
    }

    public function getCustomers($sKeyword, $idShop, $idLang, $bBySiret = false, $sLoyaltyCredit = null, $sIsoCode = null)
    {
        $sLastNameLike = $sFirstNameLike = $sPhoneLike = '';
        $sMobileLike   = $sEmail   = $sSIRETLike   = $sSep   = '';

        $sSearch = trim($sKeyword);

        $sCompanyLike = ' `company` LIKE "' . pSQL($sSearch) . '%"';
        $sLoyaltyCard = ' OR cc.`loyaltycard` LIKE "' . pSQL($sSearch) . '%"';

        if ($bBySiret > 0) {
            $sSIRETLike = ' OR `siret` LIKE "' . pSQL($sSearch) . '%"';
        }

        if (stripos($sSearch, '@') != false) {
            $sEmail = ' `email` LIKE "' . pSQL($sSearch) . '%"';
        } elseif (stripos($sSearch, ' ') === false) {
            $sSep = ' OR ';

            $sEmail         = ' `email` LIKE "' . pSQL($sSearch) . '%"';
            $sLastNameLike  = ' `lastname` LIKE "' . pSQL($sSearch) . '%"';
            $sFirstNameLike = ' `firstname` LIKE "' . pSQL($sSearch) . '%"';

            $sPhoneLike  = ' cc.`phone` LIKE "' . pSQL($sSearch) . '%"';
            $sMobileLike = ' cc.`mobile` LIKE "' . pSQL($sSearch) . '%"';
        } else {
            $words = explode(' ', $sSearch);

            if (Tools::strlen($words[0]) < 3) {
                $sSep = ' OR ';

                $sLastNameLike  = ' OR `lastname` LIKE "' . pSQL($sSearch) . '%"';
                $sFirstNameLike = ' OR `firstname` LIKE "' . pSQL($sSearch) . '%"';
            } else {
                $sSep = ' AND ';

                for ($i = 0; $i < count($words); $i++) {
                    if (!empty($words[$i])) {
                        $sLastNameLike .= ' OR `lastname` LIKE "%' . pSQL($words[$i]) . '%"';
                        $sFirstNameLike .= ' OR `firstname` LIKE "%' . pSQL($words[$i]) . '%"';
                    }
                }
            }
        }

        $sEmail         = (!empty($sEmail) ? ' OR (' . ltrim($sEmail, ' OR') . ')' : '');
        $sLastNameLike  = (!empty($sLastNameLike) ? '(' . ltrim($sLastNameLike, ' OR') . ')' : '0');
        $sFirstNameLike = (!empty($sFirstNameLike) ? $sSep . '(' . ltrim($sFirstNameLike, ' OR') . ')' : '');
        $sCompanyLike   = (!empty($sCompanyLike) ? ' OR (' . ltrim($sCompanyLike, ' OR') . ')' : '');
        $sPhoneLike     = (!empty($sPhoneLike) ? ' OR (' . ltrim($sPhoneLike, ' OR') . ')' : '');
        $sMobileLike    = (!empty($sMobileLike) ? ' OR (' . ltrim($sMobileLike, ' OR') . ')' : '');
        $sLoyaltyCard   = (!empty($sLoyaltyCard) ? ' OR (' . ltrim($sLoyaltyCard, ' OR') . ')' : '');

        $SC_WEBSERVICE_CUSTOMER_RETRIEVE = (int) Configuration::get('SC_WEBSERVICE_CUSTOMER_RETRIEVE', null, 0, 0);

        $sShopManage = '';
        if ($SC_WEBSERVICE_CUSTOMER_RETRIEVE == 1) {
            $sShopManage = ' AND c.`id_shop` = ' . (int) $idShop;
        } else if ($SC_WEBSERVICE_CUSTOMER_RETRIEVE == 2) {
            $sShopManage = Shop::addSqlRestriction(Shop::SHARE_CUSTOMER, 'c');
        }

        $aAnonymous = $this->getAnonymousCustomers($idShop);
        $sAnonymous = '';
        if (!empty($aAnonymous)) {
            foreach ($aAnonymous as $a) {
                $sAnonymous .= (int) $a['value'] . ',';
            }
        }

        $sql = 'SELECT * FROM
            (
            SELECT c.`id_customer`, `lastname` as customer_lastname, `firstname` as customer_firstname,
                c.`company`, `email` as customer_mail, `id_gender` as customer_id_gender, c.`siret` as customer_siret, c.`ape` as customer_ape,
                g.`reduction` as customer_greduction, g.`price_display_method` as customer_price_method,
                gl.`name` as customer_group, g.`id_group` as id_group,
                 cc.phone, cc.mobile, cc.`loyaltycard`, c.id_shop
                FROM `' . _DB_PREFIX_ . 'customer` c
                INNER JOIN `' . _DB_PREFIX_ . 'group` g
                    ON g.`id_group` = c.`id_default_group`
                INNER JOIN `' . _DB_PREFIX_ . 'group_lang` gl
                    ON (gl.`id_group` = c.`id_default_group` AND gl.`id_lang` = ' . (int) $idLang . ')
                LEFT JOIN  `' . _DB_PREFIX_ . 'caissepos_customer` cc
                    ON cc.id_customer = c.id_customer
                WHERE
                    ((' . rtrim($sLastNameLike . $sFirstNameLike . ')' . $sCompanyLike . $sSIRETLike . $sEmail, ' OR') . ')
                     ' . $sShopManage . '
                     AND c.`deleted` = 0
                     ' . (!empty($sAnonymous) ? 'AND c.`id_customer` NOT IN (' . trim(pSQL($sAnonymous), ',') . ')' : '') . '
                     GROUP BY c.`id_customer`

            UNION

            SELECT cc.`id_customer`, c.`lastname` as customer_lastname, c.`firstname` as customer_firstname,
                c.`company`,c.`email` as customer_mail, c.`id_gender` as customer_id_gender, c.`siret` as customer_siret, c.`ape` as customer_ape,
                g.`reduction` as customer_greduction, g.`price_display_method` as customer_price_method,
                gl.`name` as customer_group, g.`id_group` as id_group,
                cc.phone, cc.mobile, cc.`loyaltycard`, c.id_shop
                FROM  `' . _DB_PREFIX_ . 'caissepos_customer` cc
                INNER JOIN `' . _DB_PREFIX_ . 'customer` c
                    ON c.id_customer = cc.id_customer
                INNER JOIN `' . _DB_PREFIX_ . 'group` g
                    ON g.`id_group` = c.`id_default_group`
                INNER JOIN `' . _DB_PREFIX_ . 'group_lang` gl
                    ON (gl.`id_group` = c.`id_default_group` AND gl.`id_lang` = ' . (int) $idLang . ')
                WHERE
                   (' . trim($sPhoneLike . $sMobileLike . $sLoyaltyCard, ' OR') . ')
                    ' . $sShopManage . '
                    ' . (!empty($sAnonymous) ? 'AND cc.`id_customer` NOT IN (' . trim(pSQL($sAnonymous), ',') . ')' : '') . '
                    AND c.`deleted` = 0
                GROUP BY cc.`id_customer`
             ) as cust
             LIMIT 0, 150';

        if ($aRes = Db::getInstance()->executeS($sql)) {

            if ($this->VirtualwalletModule == true) {
                $iVirtualWallet = Module::getInstanceByName('swvirtualwallet');
            }

            $aKeywords = array();
            if (stripos($sSearch, ' ') !== false) {

                $aKeywords = explode(' ', $sSearch);
            }

            foreach ($aRes as $k => $c) {

                if (!empty($aKeywords)) {

                    $sCustomerInfos = implode(' ', $c);
                    $breaking       = false;

                    foreach ($aKeywords as $word) {
                        if (stripos($sCustomerInfos, $word) === false) {
                            unset($aRes[$k]);
                            $breaking = true;
                            continue;
                        }
                    }

                    if ($breaking == true) {
                        continue;
                    }
                }

                $aRes[$k]['customer_purchase'] = 0;

                if ($sLoyaltyCredit == 'ps' || $sLoyaltyCredit == 'aior') {
                    $aRes[$k]['customer_loyalty_credit'] = SoraposLoyalty::getInstance()->getCreditByCustomer($sLoyaltyCredit, $c['id_customer'], $sIsoCode);
                } else {
                    $aRes[$k]['customer_loyalty_credit'] = 0;
                }

                if ($this->VirtualwalletModule == true) {
                    $aRes[$k]['customer_virtualwallet_credit'] = $iVirtualWallet->getTotalAvailableCreditByCustomerId($c['id_customer'], $idShop);
                } else {
                    $aRes[$k]['customer_virtualwallet_credit'] = 0;
                }
            }

            if (!empty($aKeywords)) {
                return array_values($aRes);
            }

            return $aRes;
        }

        return false;
    }

    private function getAnonymousCustomers($idShop)
    {
        $sql = 'SELECT `value`
                FROM ' . _DB_PREFIX_ . 'caissepos_configuration
                WHERE `name` = "ANONYMOUS_CUSTOMER" AND `id_shop` = ' . (int) $idShop;

        return Db::getInstance()->executeS($sql);
    }

    public function reassociateAnonymousCustomer($idShop)
    {
        $sql = 'SELECT `id_customer`
                FROM `' . _DB_PREFIX_ . 'customer` c
                WHERE c.`id_shop` = ' . (int) $idShop .
            ' AND (c.`firstname` = "" OR c.`firstname` = "SCPOS") AND c.`lastname` = "Anonymous"';

        $id_customer = (int) Db::getInstance()->getValue($sql);

        $aRes = SoraposConfiguration::getMultiple('ANONYMOUS_CUSTOMER', 0, true);
        if (empty($aRes)) {
            return false;
        }

        foreach ($aRes as $r) {
            if ($r['value'] != $id_customer) {
                SoraposConfiguration::update('ANONYMOUS_CUSTOMER', $id_customer, $r['id_store'], $idShop);
            }

            $sql = 'SELECT a.`id_address`
                        FROM `' . _DB_PREFIX_ . 'address` a
                        WHERE a.`address1` = "anonymous" AND a.`postcode` = "01000" AND a.`city` = "anonymous" AND a.`id_customer` IN (' . (int) $id_customer . ', 0)
                        ORDER BY a.`id_customer` DESC, a.`id_address` DESC';

            $id_address = (int) Db::getInstance()->getValue($sql);

            SoraposConfiguration::update('ANONYMOUS_ADDRESS', $id_address, $r['id_store'], $idShop);
        }

        return true;
    }

    public function initializeCustomer($idLang, $idShop, $idCustomer = 0)
    {
        $aData = array();

        $aData['groups'] = Group::getGroups($idLang, $idShop);

        $sql = 'SELECT g.`id_gender`, g.`type`, gl.`name`  FROM ' . _DB_PREFIX_ . 'gender g
                INNER JOIN `' . _DB_PREFIX_ . 'gender_lang` gl ON gl.`id_gender` = g.`id_gender`
                WHERE gl.`id_lang` = ' . (int) $idLang;

        $aData['genders'] = Db::getInstance()->executeS($sql);

        $aData['customer'] = '';
        if (!empty($idCustomer)) {
            $iCustomer = new Customer($idCustomer);

            if (Validate::isLoadedObject($iCustomer)) {
                $iGroup = new Group($iCustomer->id_default_group);

                $aData['customer'] = array(
                    'id'               => (int) $iCustomer->id,
                    'id_gender'        => (int) $iCustomer->id_gender,
                    'lastname'         => $iCustomer->lastname,
                    'firstname'        => $iCustomer->firstname,
                    'company'          => $iCustomer->company,
                    'email'            => $iCustomer->email,
                    'siret'            => $iCustomer->siret,
                    'birthday'         => $iCustomer->birthday,
                    'id_default_group' => (int) $iCustomer->id_default_group,
                    'newsletter'       => (int) $iCustomer->newsletter,
                    'optin'            => (int) $iCustomer->optin,
                    'note'             => $iCustomer->note,
                    'greduction'       => $iGroup->reduction,
                    'price_method'     => (int) $iGroup->price_display_method
                );

                $sql = 'SELECT `phone`, `mobile`, `loyaltycard`
                        FROM ' . _DB_PREFIX_ . 'caissepos_customer
                        WHERE `id_customer` = ' . (int) $idCustomer;

                $aCustomInfo = Db::getInstance()->getRow($sql);

                if (!empty($aCustomInfo)) {
                    $aData['customer']['phone']       = $aCustomInfo['phone'];
                    $aData['customer']['mobile']      = $aCustomInfo['mobile'];
                    $aData['customer']['loyaltycard'] = $aCustomInfo['loyaltycard'];
                } else {
                    $aData['customer']['phone']       = '';
                    $aData['customer']['mobile']      = '';
                    $aData['customer']['loyaltycard'] = '';
                }

            }
        }

        return $aData;
    }

    public function setCustomer($aWs)
    {
        $error                   = 0;
        $sField                  = '';
        $this->context           = Context::getContext();
        $this->context->language = new Language($aWs['id_lang']);

        $aRequiredDefinition = SoraposTools::getRequiredDefinition('Customer');

        if (!Validate::isInt($aWs['id_shop'])) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Unable to find id shop', $this->lclassname)
            );
            return $aData;
        }

        if (empty($aWs['lastname'])) {
            $sField .= $this->module->l('Lastname', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($aWs['firstname'])) {
            $sField .= $this->module->l('Firstname', $this->lclassname) . ', ';
            $error++;
        }

        if ($error > 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Fields %s are required', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        } elseif ($error == 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Field %s is required', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        }

        if (!Validate::isName($aWs['lastname'])) {
            $sField .= $this->module->l('Lastname', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isName($aWs['firstname'])) {
            $sField .= $this->module->l('Firstname', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isGenericName($aWs['company'])) {
            $sField .= $this->module->l('Company', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['birth_day']) && !empty($aWs['birth_month']) && !empty($aWs['birth_year'])) {
            $aWs['birth_month'] = sprintf('%02d', $aWs['birth_month']);
            $aWs['birth_day']   = sprintf('%02d', $aWs['birth_day']);

            if (!Validate::isBirthDate($aWs['birth_year'] . '-' . $aWs['birth_month'] . '-' . $aWs['birth_day'])) {
                $sField .= $this->module->l('Birthday', $this->lclassname) . ', ';
                $error++;
            }
        } elseif (in_array('birthday', $aRequiredDefinition) == true) {
            $aWs['birth_year']  = '1970';
            $aWs['birth_month'] = '01';
            $aWs['birth_day']   = '01';
        }

        if (!Validate::isEmail($aWs['email'])) {
            $sField .= $this->module->l('Email', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['passwd']) && !SoraposTools::isPasswd($aWs['passwd'])) {
            $sField .= $this->module->l('Password', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['id_default_group']) && !Validate::isInt($aWs['id_default_group'])) {
            $sField .= $this->module->l('Customer default group', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['news']) && !Validate::isInt($aWs['news'])) {
            $sField .= $this->module->l('Newsletter', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['opt']) && !Validate::isInt($aWs['opt'])) {
            $sField .= $this->module->l('Optin', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['note']) && !Validate::isCleanHtml($aWs['note'])) {
            $sField .= $this->module->l('Note', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['siret']) && (int) $aWs['search_customer_by_siret'] == 1 &&
            $aWs['siret'] != '0' && !Validate::isSiret($aWs['siret'])) {
            $sField .= $this->module->l('SIRET', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($aWs['ape']) &&
            $aWs['ape'] != '0' && !Validate::isApe($aWs['ape'])) {
            $sField .= $this->module->l('APE', $this->lclassname) . ', ';
            $error++;
        }

        if ($error > 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Fields %s are invalid', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        } elseif ($error == 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Field %s is invalid', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        }

        $aCustomerDefaultMails = SoraposTools::jsonDecode($aWs['customer_default_mail'], true);

        if (!in_array($aWs['email'], $aCustomerDefaultMails)) {
            if (empty($aWs['id_customer'])) {
                if (Customer::customerExists($aWs['email']) == true) {
                    $aData = array(
                        'msgtype' => 'error',
                        'msg'     => $this->module->l('Customer mail already exist', $this->lclassname)
                    );
                    return $aData;
                }
            } else {
                $customerExist = Customer::customerExists($aWs['email'], true);

                if (!empty($customerExist) && $customerExist != (int) $aWs['id_customer']) {
                    $aData = array(
                        'msgtype' => 'error',
                        'msg'     => $this->module->l('Customer mail already exist', $this->lclassname)
                    );
                    return $aData;
                }
            }
        }

        $iCustomer = new Customer($aWs['id_customer']);

        $iCustomer->id_gender = (int) $aWs['gender'];
        if (isset($iCustomer->id_lang)) {
            $iCustomer->id_lang = (int) $aWs['id_lang'];
        }
        $iCustomer->lastname  = Tools::strtoupper($aWs['lastname']);
        $iCustomer->firstname = Tools::ucfirst(Tools::strtolower($aWs['firstname']));
        $iCustomer->company   = $aWs['company'];

        if (!empty($aWs['birth_day']) && !empty($aWs['birth_month']) && !empty($aWs['birth_year'])) {
            $iCustomer->birthday = $aWs['birth_year'] . '-' . $aWs['birth_month'] . '-' . $aWs['birth_day'];
        }

        $iCustomer->email = $aWs['email'];

        if (!empty($aWs['id_customer'])) {
            if (!empty($aWs['passwd'])) {
                $iCustomer->passwd = md5(_COOKIE_KEY_ . $aWs['passwd']);
            }
            if (empty($iCustomer->passwd)) {
                $aWs['passwd']     = Tools::passwdGen();
                $iCustomer->passwd = md5(_COOKIE_KEY_ . $aWs['passwd']);
            }
        } else {
            if (empty($aWs['passwd'])) {
                $aWs['passwd'] = Tools::passwdGen();
            }

            $iCustomer->passwd = md5(_COOKIE_KEY_ . $aWs['passwd']);
        }

        $iCustomer->id_default_group = (int) $aWs['id_default_group'];
        $aGroups                     = $iCustomer->getGroups();
        if (!in_array($aWs['id_default_group'], $aGroups)) {
            $aGroups[] = $aWs['id_default_group'];
            $iCustomer->updateGroup($aGroups);
        }

        if (!empty($aWs['news'])) {
            if ($iCustomer->newsletter == 0) {
                $lastNewsState                  = 0;
                $iCustomer->newsletter          = (int) $aWs['news'];
                $iCustomer->newsletter_date_add = date('Y-m-d H:i:s');
            } else {
                $lastNewsState = 1;
            }
        } else {
            $lastNewsState         = $iCustomer->newsletter;
            $iCustomer->newsletter = 0;
        }

        $iCustomer->optin   = (int) $aWs['opt'];
        $iCustomer->note    = $aWs['note'];
        $iCustomer->website = (!empty($aWs['website']) ? $aWs['website'] : '');
        if (!empty($aWs['siret'])) {
            $iCustomer->siret = $aWs['siret'];
        }
        $iCustomer->ape = (!empty($aWs['ape']) ? $aWs['ape'] : '');
        //Compatibility with Axome web agency module
        $iCustomer->ax_phone = '0000000000';
        //Compatibility with other module...
        $iCustomer->interest = $iCustomer->establishment = '-';
        $iCustomer->id_shop  = (int) $aWs['id_shop'];

        if (!empty($aWs['id_customer'])) {
            $bSave = $iCustomer->update();

            if ($bSave) {
                //$aCustomerDefaultMails = SoraposTools::jsonDecode($aWs['customer_default_mail'], true);

                if (!in_array($aWs['email'], $aCustomerDefaultMails) &&
                    (int) $aWs['customer_account_mail'] == 1 && !empty($aWs['passwd'])) {
                    $aParams = array(
                        '{firstname}'  => $iCustomer->firstname,
                        '{lastname}'   => $iCustomer->lastname,
                        '{email}'      => $aWs['email'],
                        '{passwd}'     => $aWs['passwd'],
                        '{store_name}' => Tools::stripslashes($aWs['store_name'])
                    );

                    if (!empty($aWs['id_store'])) {
                        $swstoreproduct = SoraposTools::isInstalled('swstoreproduct');

                        if ($swstoreproduct) {
                            $idPSStore = SoraposConfiguration::get('PRESTA_STORE', $aWs['id_store']);

                            if (!empty($idPSStore)) {
                                $iStore = new Store($idPSStore);

                                if (isset($iStore->review_url)) {
                                    if (isset($iStore->review_url[$aWs['id_lang']])) {
                                        $aParams['{review_url}'] = $iStore->review_url[$aWs['id_lang']];
                                    } else {
                                        $aParams['{review_url}'] = '';
                                    }
                                }
                            }
                        }
                    }

                    $iShop = new Shop($aWs['id_shop']);

                    $aEmail = array(
                        array(
                            'subject' => sprintf($this->module->l('Your Account has been updated on %s', $this->lclassname), $iShop->name),
                            'email'   => $aWs['email']
                        )
                    );

                    if (!empty($aWs['mail_send_copy_to']) && Validate::isEmail($aWs['mail_send_copy_to'])) {
                        $aEmail[] = array(
                            'subject' => sprintf($this->module->l('-- COPY -- Account updated for %s on %s', $this->lclassname), $iCustomer->lastname . ' ' . $iCustomer->firstname, $iShop->name),
                            'email'   => $aWs['mail_send_copy_to']
                        );
                    }

                    SoraposMail::sendMail($aEmail, 'scposupdateaccount', $aWs['id_shop'], $aWs['id_lang'], $aParams, array(), $aWs['mail_sender']);
                }
            }
        } else {
            $bSave = $iCustomer->add();
            if ($bSave) {
                $idCustomer    = $this->getLastCustomerID();
                $iCustomer->id = (int) $idCustomer;

                if (!empty($aWs['customergroup_add'])) {

                    $aGroups = SoraposTools::jsonDecode($aWs['customergroup_add'], true);

                    if (!is_array($aGroups)) {
                        $aGroups = array();
                    }
                } else {
                    $aGroups = array();
                }

                $aGroups[] = (int) $aWs['id_default_group'];
                $iCustomer->addGroups($aGroups);

                if (!in_array($aWs['email'], $aCustomerDefaultMails) &&
                    (int) $aWs['customer_account_mail'] == 1 && !empty($aWs['passwd'])) {
                    $aParams = array(
                        '{firstname}'  => $iCustomer->firstname,
                        '{lastname}'   => $iCustomer->lastname,
                        '{email}'      => $aWs['email'],
                        '{passwd}'     => $aWs['passwd'],
                        '{store_name}' => Tools::stripslashes($aWs['store_name'])
                    );

                    if (!empty($aWs['id_store'])) {
                        $swstoreproduct = SoraposTools::isInstalled('swstoreproduct');

                        if ($swstoreproduct) {
                            $idPSStore = SoraposConfiguration::get('PRESTA_STORE', $aWs['id_store']);

                            if (!empty($idPSStore)) {
                                $iStore = new Store($idPSStore);

                                if (isset($iStore->review_url)) {
                                    if (isset($iStore->review_url[$aWs['id_lang']])) {
                                        $aParams['{review_url}'] = $iStore->review_url[$aWs['id_lang']];
                                    } else {
                                        $aParams['{review_url}'] = '';
                                    }
                                }
                            }
                        }
                    }

                    $iShop = new Shop($aWs['id_shop']);

                    $aEmail = array(
                        array(
                            'subject' => sprintf($this->module->l('Your new Account on %s', $this->lclassname), $iShop->name),
                            'email'   => $aWs['email']
                        )
                    );

                    if (!empty($aWs['mail_send_copy_to']) && Validate::isEmail($aWs['mail_send_copy_to'])) {
                        $aEmail[] = array(
                            'subject' => sprintf($this->module->l('-- COPY -- New Account for %s on %s', $this->lclassname), $iCustomer->lastname . ' ' . $iCustomer->firstname, $iShop->name),
                            'email'   => $aWs['mail_send_copy_to']
                        );
                    }

                    SoraposMail::sendMail($aEmail, 'scposnewaccount', $aWs['id_shop'], $aWs['id_lang'], $aParams, array(), $aWs['mail_sender']);
                }
            }
        }

        if ($bSave && !empty($aWs['news'])) {

            Hook::exec('actionScSoraposCustomerNewsletter', array(
                'customer'        => $iCustomer,
                'lastnewsstate'   => (int) $lastNewsState,
                'newsletterstate' => $aWs['news'],
                'shop_id'         => $aWs['id_shop'],
                'store_id'        => $aWs['id_store'],
                'store_name'      => $aWs['store_name'],
                'mail_sender'     => $aWs['mail_sender']
            )
            );
        }

        if (empty($iCustomer->id) || !Validate::isInt($iCustomer->id)) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Unable to find id customer', $this->lclassname)
            );
            return $aData;
        }

        if (!$bSave) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Error while saving customer', $this->lclassname)
            );
            return $aData;
        }

        $aLoyalty = array();
        if (!empty($aWs['loyaltyConf'])) {
            $aLoyalty = SoraposTools::jsonDecode($aWs['loyaltyConf'], true);
        }

        if ((!empty($aWs['phone']) && Validate::isPhoneNumber($aWs['phone'])) ||
            (!empty($aWs['mobile']) && Validate::isPhoneNumber($aWs['mobile'])) ||
            (!empty($aLoyalty) && isset($aLoyalty['customer_cardNumber']))) {
            $sql = 'SELECT `id_caissepos_customer`, `loyaltycard`, `phone`,  `mobile`
                    FROM `' . _DB_PREFIX_ . 'caissepos_customer`
                    WHERE `id_customer` = ' . (int) $iCustomer->id;

            $caisseCustomer = Db::getInstance()->getRow($sql);

            if (empty($caisseCustomer['id_caissepos_customer'])) {
                Db::getInstance()->insert('caissepos_customer', array(
                    'id_customer' => (int) $iCustomer->id,
                    'phone'       => (Validate::isPhoneNumber($aWs['phone']) ? pSQL($aWs['phone']) : ''),
                    'mobile'      => (Validate::isPhoneNumber($aWs['mobile']) ? pSQL($aWs['mobile']) : ''),
                    'loyaltycard' => pSQL($aLoyalty['customer_cardNumber'])
                ));
            } elseif (($aLoyalty['customer_cardNumber'] != $caisseCustomer['loyaltycard']) ||
                ($aWs['phone'] != $caisseCustomer['phone']) ||
                ($aWs['mobile'] != $caisseCustomer['mobile'])) {
                Db::getInstance()->update('caissepos_customer', array(
                    'phone'       => (Validate::isPhoneNumber($aWs['phone']) ? pSQL($aWs['phone']) : ''),
                    'mobile'      => (Validate::isPhoneNumber($aWs['mobile']) ? pSQL($aWs['mobile']) : ''),
                    'loyaltycard' => pSQL($aLoyalty['customer_cardNumber'])
                ), 'id_caissepos_customer = ' . (int) $caisseCustomer['id_caissepos_customer']);
            }

            if (!empty($aLoyalty) && isset($aLoyalty['customer_group']) && !empty($aLoyalty['customer_cardNumber'])) {
                $aCustGroup = explode('-', $aLoyalty['customer_group']);

                if (!empty($aCustGroup[0])) {
                    $row = array('id_customer' => (int) $iCustomer->id, 'id_group' => (int) $aCustGroup[0]);
                    Db::getInstance()->insert('customer_group', $row, false, true, Db::INSERT_IGNORE);

                    if (isset($aCustGroup[1])) {
                        if ((int) $aCustGroup[1] == 1) {
                            $iCustomer->id_default_group = (int) $aCustGroup[0];
                            $iCustomer->update();
                        }
                    }
                }
            }
        }

        $iGroup = new Group($iCustomer->id_default_group);

        $aCustomer = array(
            'id_customer'  => (int) $iCustomer->id,
            'lastname'     => $iCustomer->lastname,
            'firstname'    => $iCustomer->firstname,
            'siret'        => $iCustomer->siret,
            'ape'          => $iCustomer->ape,
            'mail'         => $iCustomer->email,
            'greduction'   => $iGroup->reduction,
            'price_method' => (int) $iGroup->price_display_method
        );

        return $aCustomer;
    }

    private function getLastCustomerID()
    {
        $sql = 'SELECT `id_customer`
                FROM `' . _DB_PREFIX_ . 'customer`
                ORDER BY `id_customer` DESC';

        return (int) Db::getInstance()->getValue($sql);
    }

    public function getFormatedAddressList($idLang, $idCustomer)
    {
        if (empty($idCustomer) || !Validate::isInt($idCustomer)) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Unable to find id customer', $this->lclassname)
            );
            return $aData;
        }

        $iCustomer = new Customer($idCustomer);

        $aAddressList = $iCustomer->getAddresses($idLang);

        $aData = array();

        if (!empty($aAddressList)) {
            foreach ($aAddressList as $a) {
                $aData[] = self::getFormatedAddress($a['id_address'], $idLang);
            }

            return $aData;
        }

        return false;
    }

    public static function getFormatedAddress($idAddress, $idLang)
    {
        $iAddress = new Address((int) $idAddress);

        $aAddressFormat = AddressFormat::getOrderedAddressFields((int) $iAddress->id_country);
        $sAddressFields = AddressFormat::getFormattedAddressFieldsValues($iAddress, $aAddressFormat, (int) $idLang);

        $sAddress = AddressFormat::generateAddress($iAddress, array(), "\n", ' ');

        $iCountry = new Country($iAddress->id_country);

        return array(
            'id_address'       => $idAddress,
            'id_country'       => $iAddress->id_country,
            'id_state'         => $iAddress->id_state,
            'dni'              => $iAddress->dni,
            'vat_number'       => $iAddress->vat_number,
            'formated_address' => $sAddress,
            'address_fields'   => $sAddressFields,
            'countryIso'       => $iCountry->iso_code
        );
    }

    public function getCountryStatesByCountryId($idCountry)
    {
        if ((int) $idCountry > 0) {
            return State::getStatesByIdCountry($idCountry);
        }

        return false;
    }

    public function setAddress($idLang, $idCustomer, $sFirstname, $sLastname, $sAddress1, $mPostCode, $sCity, $sAlias, $idCountry, $idAddress = 0, $idState = 0, $sPhone = '', $sMobile = '', $sCompany = '', $sAddress2 = '', $sVatNumber = '', $sDni = '', $sOther = '')
    {
        $error  = 0;
        $sField = '';

        if (empty($sLastname)) {
            $sField .= $this->module->l('Lastname', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($sFirstname)) {
            $sField .= $this->module->l('Firstname', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($sAddress1)) {
            $sField .= $this->module->l('Address', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($sAlias)) {
            $sField .= $this->module->l('Alias', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($sCity)) {
            $sField .= $this->module->l('City', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($idCountry) || !Validate::isInt($idCountry)) {
            $sField .= $this->module->l('Country', $this->lclassname) . ', ';
            $error++;
        }

        if (empty($sPhone) && empty($sMobile)) {
            $sField .= $this->module->l('Home phone or Mobile phone', $this->lclassname) . ', ';
            $error++;
        }

        if ($error > 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Fields %s are required', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        } elseif ($error == 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Field %s is required', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        }

        $iCountry = new Country($idCountry);

        if (!Validate::isInt($idCustomer)) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Unable to find id customer', $this->lclassname)
            );
            return $aData;
        }

        if (!empty($idState) && !Validate::isInt($idState)) {
            $sField .= $this->module->l('State', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isName($sLastname)) {
            $sField .= $this->module->l('Lastname', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isName($sLastname)) {
            $sField .= $this->module->l('Firstname', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isGenericName($sCompany)) {
            $sField .= $this->module->l('Company', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isGenericName($sVatNumber)) {
            $sField .= $this->module->l('VAT number', $this->lclassname) . ', ';
            $error++;
        }

        if (!Validate::isAddress($sAddress1)) {
            $sField .= $this->module->l('Address', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($sAddress2) && !Validate::isAddress($sAddress2)) {
            $sField .= $this->module->l('Address(2)', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($mPostCode)) {
            if ($iCountry->need_zip_code > 0 &&
                (!Validate::isPostCode($mPostCode) || $iCountry->checkZipCode($mPostCode) == false)) {
                $sField .= $this->module->l('Postcode', $this->lclassname) . ', ';
                $error++;
            }
        }

        if (!Validate::isCityName($sCity)) {
            $sField .= $this->module->l('City', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($sPhone) && !Validate::isPhoneNumber($sPhone)) {
            $sField .= $this->module->l('Home phone', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($sMobile) && !Validate::isPhoneNumber($sMobile)) {
            $sField .= $this->module->l('Mobile phone', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($sDni)) {
            if (version_compare(_PS_VERSION_, '1.7.0', '<')) {
                if (method_exists('Validate', 'isDniLite') && !Validate::isDniLite($sDni)) {
                    $sField .= $this->module->l('DNI (DNI / NIF / NIE)', $this->lclassname) . ', ';
                    $error++;
                }
            } else {
                if (method_exists('Validate', 'isDniLite') && !Validate::isDniLite($sDni)) {
                    $sField .= $this->module->l('DNI (DNI / NIF / NIE)', $this->lclassname) . ', ';
                    $error++;
                }
            }
        }

        if (!empty($sOther) && !Validate::isMessage($sOther)) {
            $sField .= $this->module->l('Other information', $this->lclassname) . ', ';
            $error++;
        }

        if (!empty($sAlias) && !Validate::isGenericName($sAlias)) {
            $sField .= $this->module->l('Alias', $this->lclassname) . ', ';
            $error++;
        }

        if ($error > 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Fields %s are invalid', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        } elseif ($error == 1) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Field %s is invalid', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        }

        $iAddress = new Address((int) $idAddress);

        $sDate                  = date('Y-m-d H:i:s');
        $iAddress->id_customer  = (int) $idCustomer;
        $iAddress->id_country   = $idCountry;
        $iAddress->id_state     = $idState;
        $iAddress->alias        = $sAlias;
        $iAddress->company      = $sCompany;
        $iAddress->lastname     = $sLastname;
        $iAddress->firstname    = $sFirstname;
        $iAddress->vat_number   = $sVatNumber;
        $iAddress->address1     = $sAddress1;
        $iAddress->address2     = $sAddress2;
        $iAddress->postcode     = ($iCountry->need_zip_code > 0 ? $mPostCode : '');
        $iAddress->city         = $sCity;
        $iAddress->other        = $sOther;
        $iAddress->phone        = $sPhone;
        $iAddress->phone_mobile = $sMobile;
        $iAddress->dni          = $sDni;

        if (!empty($idAddress)) {
            $iAddress->date_upd = $sDate;
            $bSave              = $iAddress->update();
        } else {
            $iAddress->date_add = $sDate;
            $bSave              = $iAddress->add();

            $iAddress->id = $this->getLastAddressID();
        }

        if (empty($iAddress->id) || !Validate::isInt($iAddress->id)) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => $this->module->l('Unable to find id address', $this->lclassname)
            );
            return $aData;
        }

        if (!$bSave) {
            $aData = array(
                'msgtype' => 'error',
                'msg'     => sprintf($this->module->l('Error while saving Address', $this->lclassname), Tools::substr($sField, 0, -1))
            );
            return $aData;
        }

        $aAddressFormat = AddressFormat::getOrderedAddressFields((int) $iAddress->id_country);
        $sAddressFields = AddressFormat::getFormattedAddressFieldsValues($iAddress, $aAddressFormat, (int) $idLang);

        $aData = array(
            'id_address'       => (int) $iAddress->id,
            'id_country'       => (int) $iAddress->id_country,
            'id_state'         => (int) $iAddress->id_state,
            'formated_address' => AddressFormat::generateAddress($iAddress, array(), "\n", ' '),
            'address_fields'   => $sAddressFields,
            'countryIso'       => $iCountry->iso_code
        );

        return $aData;
    }

    private function getLastAddressID()
    {
        $sql = 'SELECT `id_address`
                FROM `' . _DB_PREFIX_ . 'address`
                ORDER BY `id_address` DESC';

        return (int) Db::getInstance()->getValue($sql);
    }

    public function sendDocumentByMail($sEmail, $idShop, $idLang, $sCopyMail, $sFirstname, $sLastname, $sStoreName, $sDocumentName, $sAttachment, $sExt, $sMailSender = '', $idStore = 0)
    {
        $this->context           = Context::getContext();
        $this->context->language = new Language($idLang);

        if (Validate::isEmail($sEmail)) {
            $aParams = array(
                '{firstname}'     => $sFirstname,
                '{lastname}'      => $sLastname,
                '{store_name}'    => Tools::stripslashes($sStoreName),
                '{document_name}' => $sDocumentName
            );

            if (!empty($idStore)) {
                $swstoreproduct = SoraposTools::isInstalled('swstoreproduct');

                if ($swstoreproduct) {
                    $idPSStore = SoraposConfiguration::get('PRESTA_STORE', $idStore);

                    if (!empty($idPSStore)) {
                        $iStore = new Store($idPSStore);

                        if (isset($iStore->review_url)) {
                            if (isset($iStore->review_url[$idLang])) {
                                $aParams['{review_url}'] = $iStore->review_url[$idLang];
                            } else {
                                $aParams['{review_url}'] = '';
                            }
                        }
                    }
                }
            }

            $iShop = new Shop($idShop);

            $aEmail = array(
                array(
                    'subject' => sprintf($this->module->l('Your Document %s from %s', $this->lclassname), $sDocumentName, $iShop->name),
                    'email'   => $sEmail
                )
            );

            if (!empty($sCopyMail) && Validate::isEmail($sCopyMail)) {
                $aEmail[] = array(
                    'subject' => sprintf(
                        $this->module->l('-- COPY -- Document %s send for %s on %s', $this->lclassname), $sDocumentName, $sLastname . ' ' . $sFirstname, $iShop->name
                    ),
                    'email'   => $sCopyMail
                );
            }

            $aFileAttachment = array(
                array(
                    'filecontent' => SoraposTools::decryptPDF($sAttachment),
                    'name'        => $sDocumentName . '.' . $sExt,
                    'filename'    => $sDocumentName . '.' . $sExt
                )
            );

            SoraposMail::sendMail($aEmail, 'scposdocument', $idShop, $idLang, $aParams, $aFileAttachment, $sMailSender);

            return true;
        }

        return false;
    }

    public function getCustomerGroupList($idLang, $idShop = null)
    {
        return Group::getGroups((int) $idLang, $idShop);
    }
}
