<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class Soracaissepos
 */
class Soracaissepos extends Module
{

    public static $mnane = 'soracaissepos';
    public $integrity_key;
    public $available_lang;
    public $hash;
    public $patch_version;

    public function __construct()
    {
        if (!defined('_SC_POS_DEV_')) {
            define('_SC_POS_DEV_', false);
        }

        if (_SC_POS_DEV_ == true) {
            error_reporting(E_ALL);
            ini_set('display_errors', true);
        }

        if (!defined('_SORAPOS_DB_PREFIX_')) {
            define('_SORAPOS_DB_PREFIX_', 'caissepos_');
        }

        $this->name                   = self::$mnane;
        $this->version = '3.1.8';
        $this->author                 = 'Sora Websoft';
        $this->tab                    = 'merchandizing';
        $this->displayName            = 'Sora Caisse® POS';
        $this->description            = $this->l('Centralize and optimize your business and e-business with Sora Caisse POS');
        $this->integrity_key = '4dc6b0d8f58142c01950b7c0e5c31df9'; //ps17
        $this->bootstrap              = true;
        $this->ps_versions_compliancy = array('min' => '1.6', 'max' => '8.9.9');

        require_once _PS_MODULE_DIR_ . 'soracaissepos/helpers/helper.php';

        $this->autoloadRegister();

        if (SoraposTools::isInstalled($this->name)) {
            $this->available_lang = array('fr', 'en', 'es');
            $this->hash           = md5(date('Y-m') . 'wsconnectoriskittyspaw' . date('Ym'));

            if ((int) SoraposConfiguration::get('VERSION_UPDATED') == 1) {
                SoraposCoreApi::getInstance()->checkPatch($this->version);
            }

            $this->patch_version = SoraposConfiguration::get('PATCH_VERSION', 0, 0);
        }

        parent::__construct();

        if (SoraposTools::isInstalled($this->name)) {
            if ((int) SoraposConfiguration::get('VERSION_UPDATED') == 0) {
                SoraposConfiguration::update('VERSION_UPDATED', 1, 0, 0);
                /* @todo REMOVE IN 3.1.9 */
                if (version_compare($this->version, '3.1.8', '=')) {
                    $iSoraposTools = new SoraposTools();
                    $iSoraposTools->autoAddHookToPresta('actionObjectImageAddAfter', $this->name);
                    $iSoraposTools->autoAddHookToPresta('actionObjectImagenUpdateAfter', $this->name);
                    $iSoraposTools->autoAddHookToPresta('actionObjectImageDeleteAfter', $this->name);

                    // On change l'override FrontController pour permettre aux cron de Sora Caisse POS de fonctionner
                    // même avec le site en maintenance
                    $this->removeOverride('FrontController');
                    $this->addOverride('FrontController');
                }
                /* END @todo REMOVE IN 3.1.9 */
                /*
            $aStatesList = array(
            'exchange_receipt'         => array(
            'delivery'          => false,
            'color'             => '#1ee645',
            'shipped'           => true,
            'exchange'          => 1,
            'paid'              => true,
            'id_sora_state'     => array(1, 1),
            'id_sora_recall'    => array(0, 1),
            'id_sora_transform' => array(0, 0),
            'id_sora_paid'      => array(1, 1),
            'lang'              => array(
            'en' => 'Store - Sale associated to an exchange',
            'es' => 'Tienda - Venta asociada a un intercambio',
            'fr' => 'Magasin - Vente liée à un échange'
            ),
            'coment'            => ['Vente liée à un échange', 'Vente liée à un échange']
            ),
            'exchange_invoice'         => array(
            'delivery'          => false,
            'color'             => '#1ee645',
            'shipped'           => true,
            'exchange'          => 1,
            'paid'              => true,
            'id_sora_state'     => array(3, 3),
            'id_sora_recall'    => array(0, 3),
            'id_sora_transform' => array(0, 0),
            'id_sora_paid'      => array(1, 1),
            'lang'              => array(
            'en' => 'Store - Invoice associated to an exchange',
            'es' => 'Tienda - Facturación asociada a un intercambio',
            'fr' => 'Magasin - Facture liée à un échange'
            ),
            'coment'            => ['Facture liée à un échange', 'Facture liée à un échange']
            ),
            'exchange_pending_invoice' => array(
            'delivery'          => false,
            'color'             => '#197ee6',
            'shipped'           => true,
            'paid'              => true,
            'exchange'          => 1,
            'id_sora_state'     => array(3, 3),
            'id_sora_recall'    => array(0, 3),
            'id_sora_transform' => array(0, 0),
            'id_sora_paid'      => array(0, 0),
            'lang'              => array(
            'en' => 'Store - Pending invoice associated to an exchange',
            'es' => 'Tienda - Facturación en curso asociada a un intercambio',
            'fr' => 'Magasin - Facture en cours liée à un échange'
            ),
            'coment'            => ['Facture en cours liée à un échange', 'Facture en cours liée à un échange']
            )

            );
            $this->createStates($aStatesList);
             */

            }
        }
        /*
    if($_SERVER['REMOTE_ADDR'] == '51.38.56.30'){
    header("HTTP/1.1 500 Internal Server Error");
    //echo json_encode(array('error' => 'Internal Server Error'));
    echo('Manual debug error message (Sora Caisse POS constructor)');
    die;
    }*/
    }

    public function install()
    {
        if (file_exists(_PS_MODULE_DIR_ . 'soracaissepos/override/classes/Product.php')) {
            unlink(_PS_MODULE_DIR_ . 'soracaissepos/override/classes/Product.php');
        }

        if (!parent::install() ||
            !SoraposCoreInstaller::getInstance($this)->install()) {
            return false;
        }
        return true;
    }

    public function uninstall()
    {
        if (!parent::uninstall() ||
            !SoraposCoreInstaller::getInstance($this)->uninstall()) {
            return false;
        }
        return true;
    }

    public function autoloadRegister()
    {
        require_once _PS_MODULE_DIR_ . $this->name . '/core/SoraposCoreAutoload.php';
        $iCore = SoraposCoreAutoload::getInstance($this->name);
        spl_autoload_register([$iCore, 'autoload']);
    }

    public function getContent()
    {
        if (version_compare(_PS_VERSION_, '1.5.9.9', '<=')) {
            if (Tools::getValue('ajax')) {
                $method = Tools::getValue('action');

                if (!empty($method)) {
                    $method = 'ajaxProcess' . ucfirst($method);
                }

                if (!empty($method) && method_exists($this, $method)) {
                    $this->{$method}();
                    die;
                }
            }
        }

        if (Tools::getValue('renderlog') == '1') {
            echo SoraposCoreLog::get(Tools::getValue('file'), Tools::getValue('uri'), Tools::getValue('type'));
            die;
        } elseif (Tools::getValue('downloadlog') == '1') {
            echo SoraposCoreFileManager::getDownloadProcess('secure/log/' . Tools::getValue('uri'), Tools::getValue('file'), Tools::getValue('type'));
        }

        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            $moduleManagerBuilder = PrestaShop\PrestaShop\Core\Addon\Module\ModuleManagerBuilder::getInstance();
            $moduleManager        = $moduleManagerBuilder->build();
            $bEnabled             = $moduleManager->isEnabled($this->name);

        } else {
            $bEnabled = Module::isEnabled($this->name);
        }
        if ($bEnabled == false) {
            if (version_compare(_PS_VERSION_, '1.7.3', '>=')) {
                $router = PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance()->get('router');

                $sURLActivate = Tools::getHttpHost(true) . $router->generate('admin_module_manage_action', [
                    'action'      => 'enable',
                    'module_name' => 'soracaissepos'
                ]);
            } else {
                $sURLActivate = Context::getContext()->link->getAdminLink('AdminModules', true, [], [
                    'module_name' => 'soracaissepos',
                    'configure'   => 'soracaissepos',
                    'enable'      => 'soracaissepos'
                ]);
            }

            $this->context->smarty->assign([
                'activateurl' => $sURLActivate
            ]);
            $this->context->controller->warnings[] = $this->l('Sora Caisse POS module is disabled');
            return $this->display(__FILE__, 'views/templates/admin/module_disabled.tpl');
        }

        if (Tools::isSubmit('checkForNewPatch')) {
            SoraposCoreApi::getInstance()->checkPatch($this->version, true);
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitClearCache')) {
            SoraposCoreCache::clearDirectory();
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitSyncOrderslip')) {
            if ($this->syncOrderslip()) {
                Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                    '&configure=' . $this->name . '&conf=4');
            }
        }

        if (Tools::isSubmit('submitResetEcomKey')) {
            Configuration::deleteByName('SC_COM_KEY');
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitUpdateDatabase')) {
            $this->autoUpgradeConnector();
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') . '&configure=' . $this->name);
        }

        if (Tools::isSubmit('submitSoraStorePrice')) {
            Configuration::updateValue('SC_STOREPRICE_ALLTAX', Tools::getValue('usealltax'), false, 0, 0);
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitSoraBarcodeReader')) {

            SoraposConfiguration::update('SC_BARCODE_ADV_READER', (int) Tools::getValue('barcodeadvreader'), 0, 0);
            SoraposConfiguration::update('SC_BAREADER_PRODMAPPING', Tools::getValue('barcodeproductmapping'), 0, 0);
            SoraposConfiguration::update('SC_BAREADER_PRICECONVERT', (float) Tools::getValue('barcodepriceconvert', 1), 0, 0);
            SoraposConfiguration::update('SC_BAREADER_PRICEROUND', Tools::getValue('barcodepriceround'), 0, 0);

            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitSoraWs')) {
            Configuration::updateValue('SC_WEBSERVICE_COUNTRYID', Tools::getValue('pricecountry'), false, 0, 0);
            Configuration::updateValue('SC_WEBSERVICE_WPRICE_RETRIEVE', Tools::getValue('wholesalepriceretrieve'), false, 0, 0);
            Configuration::updateValue('SC_WEBSERVICE_WPRICE_MODE', Tools::getValue('wholesalepricemode'), false, 0, 0);
            Configuration::updateValue('SC_WEBSERVICE_CUSTOMER_RETRIEVE', Tools::getValue('customerretrieve'), false, 0, 0);

            $maxdepthcategory = (int) Tools::getValue('maxdepthcategory', 6);
            if ($maxdepthcategory >= 2 && $maxdepthcategory <= 6) {
                Configuration::updateValue('SC_MAXDEPTH_CATEGORY', $maxdepthcategory, false, 0, 0);
            }

            Configuration::deleteByName('SC_WEBSERVICE_URL');
            if (Tools::getIsset($_POST['ws_id_store'])) {
                $aScStoreIdWs = Tools::getValue('ws_id_store');
                $aFoUrl       = Tools::getValue('fo_url');

                for ($i = 0; $i < count($aScStoreIdWs); $i++) {
                    SoraposConfiguration::update('SC_WEBSERVICE_URL', $aFoUrl[$i], (int) $aScStoreIdWs[$i]);
                }
            }

            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                '&configure=' . $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitSoraStockStates')) {
            $aPsStates = Tools::getValue('psorderstate');
            $aScStates = Tools::getValue('scorderstate');

            if (is_array($aPsStates) && is_array($aScStates)) {
                for ($i = 0; $i < count($aScStates); $i++) {
                    Db::getInstance()->update(_SORAPOS_DB_PREFIX_ . 'orders_state', array(
                        'id_presta_state' => (int) $aPsStates[$i]
                    ), 'id_caisse_order_state = ' . (int) $aScStates[$i]);
                }
            }

            if (Tools::getValue('create_update_order_id_store')) {
                $aScStoreId     = Tools::getValue('create_update_order_id_store');
                $aScCreateOrder = Tools::getValue('create_order_url');
                $aScUpdateOrder = Tools::getValue('update_order_url');

                for ($i = 0; $i < count($aScStoreId); $i++) {
                    SoraposConfiguration::update('CREATE_ORDER_CALLBACK_URL', $aScCreateOrder[$i], (int) $aScStoreId[$i]);
                    SoraposConfiguration::update('UPDATE_ORDER_CALLBACK_URL', $aScUpdateOrder[$i], (int) $aScStoreId[$i]);
                }
            }

            if (Tools::getValue('psmovement_id_store')) {

                $aScStoreId = Tools::getValue('psmovement_id_store');
                $aScMvtDEC  = Tools::getValue('psmovementsell');
                $aScMvtINC  = Tools::getValue('psmovementreturn');

                for ($i = 0; $i < count($aScStoreId); $i++) {
                    SoraposConfiguration::update('STOCK_MOVEMENT_DEC', $aScMvtDEC[$i], (int) $aScStoreId[$i]);
                    SoraposConfiguration::update('STOCK_MOVEMENT_INC', $aScMvtINC[$i], (int) $aScStoreId[$i]);
                }
            }

            SoraposConfiguration::update('DISABLE_ORDER', Tools::getValue('disable_order'));
            SoraposConfiguration::update('HIDE_ORDER', Tools::getValue('hide_order'), 0, 0);
            SoraposConfiguration::update('DELIVERY_NOTE_ON_ORDER', Tools::getValue('bl_orders'), 0, 0);
            SoraposOrder::changeDeliveryNoteState(Tools::getValue('bl_orders'));

            SoraposConfiguration::update('DISABLE_STOCK', Tools::getValue('disable_stock'));
            Configuration::updateValue('SC_PSORDER_CARRIER', (int) Tools::getValue('psordercarrier'));

            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') . '&configure=' .
                $this->name . '&conf=4');
        }

        if (Tools::isSubmit('submitDecimalType') && empty($this->context->controller->errors)) {

            $sContextLangUnit = Tools::getValue('decimaltype_' . $this->context->language->id);

            if (!empty($sContextLangUnit)) {
                if ($id_type = Tools::getValue('id_decimaltype')) {
                    $iSoraposDecimal = new SoraposDecimal((int) $id_type);
                    $upd             = true;
                } else {
                    $iSoraposDecimal = new SoraposDecimal();
                    $upd             = false;
                }

                $languages = Language::getLanguages(false);

                foreach ($languages as $lang) {
                    $sLangType                               = Tools::getValue('decimaltype_' . $lang['id_lang']);
                    $iSoraposDecimal->type[$lang['id_lang']] = (!empty($sLangType) ? $sLangType : $sContextLangUnit);
                }

                if ($upd == true) {
                    $bSaved = $iSoraposDecimal->update();
                } else {
                    $bSaved = $iSoraposDecimal->add();
                }

                if (!$bSaved) {
                    $this->context->controller->errors[] = $this->l('Decimal quantity units: An error occurred while attempting to save decimal unit.');
                } else {
                    Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') .
                        '&configure=' . $this->name . '&conf=4');
                }
            } else {
                $this->context->controller->errors[] = $this->l('Decimal quantity units: Quantity type cannot be empty fore context language');
            }
        }

        if (Tools::isSubmit('submitSoraCartRules')) {
            Configuration::updateValue('SC_CARTRULE_CUMUL', (int) Tools::getValue('cart_rules_cumulative'));
            Configuration::updateValue('SC_CARTRULE_CUST_GIFT', (int) Tools::getValue('cart_rules_customer_gift'));
            Configuration::updateValue('SC_CARTRULE_CUST_OS', (int) Tools::getValue('cart_rules_customer_os'));
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') . '&configure=' .
                $this->name . '&conf=4');
        }
        if (Tools::isSubmit('submitSoraCustomers')) {
            Configuration::updateValue('SC_DOCUMENT_CUST', (int) Tools::getValue('document_customer_access'));
            Configuration::updateValue('SC_DOCUMENT_ADMIN_CUST', (int) Tools::getValue('admin_document_customer_access'));
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') . '&configure=' .
                $this->name . '&conf=4');
        }
        if (Tools::isSubmit('submitAssociateCustomer')) {
            $iSoraposCustomer = new SoraposCustomer();
            $iSoraposCustomer->reassociateAnonymousCustomer($this->context->shop->id);
            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules') . '&configure=' .
                $this->name . '&conf=4');
        }

        Hook::exec('actionScPosPostProcess', []);
        return $this->renderIndexForm();
    }

    public function renderIndexForm()
    {
        $sLang      = $this->l('module %s, version %s - PrestaShop %s compatible');
        $sPatchDate = date('Y-m-d H:i', SoraposConfiguration::get('PATCH_LAST_CHECK', 0, 0));

        $mStoreList = SoraposApi::getInstance()->getAvailableStoreList();

        $mShopList = null;

        $this->context->smarty->assign(array(
            'interface_link' => $this->context->link->getAdminLink('AdminSoraCaissePos')
        ));

        if (empty($mStoreList)) {
            $mStoreList = $this->l('You must connect to Sora Caisse POS at least once before use this fonction') .
            $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/noconnect.tpl');
        } else {
            if (is_array($mStoreList)) {
                $aStores = array_values(array_flip($mStoreList));
                $aShop   = SoraposApi::getInstance()->getAvailableShopListByStoreList($aStores);

                if (empty($aShop)) {
                    $mShopList = $this->l('You must connect to Sora Caisse POS and add shop association into your store(s) settings') .
                    $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/noconnect.tpl');
                }
            }
        }

        $SC_ROOT_CATEGORY = Configuration::getGlobalValue('SC_ROOT_CATEGORY');

        $aRc = explode('|', $SC_ROOT_CATEGORY);

        $aShops            = Shop::getShops();
        $aCategoriesByShop = [];
        foreach ($aShops as $s) {
            if (isset($aShop) && is_array($aShop) && in_array($s['id_shop'], $aShop)) {
                $mIdRoot = '';
                if (!empty($aRc)) {
                    foreach ($aRc as $value) {
                        $aData = explode('-', $value);
                        if ($aData[0] == $s['id_shop']) {
                            $mIdRoot = $aData[1];
                            break;
                        }
                    }
                }

                $aCategoriesByShop[$s['id_shop']] = [
                    'name'     => $s['name'],
                    'selected' => $mIdRoot,
                    'cats'     => SoraposCategories::getInstance()->getCategoriesByShop([
                        'id_shop' => $s['id_shop'],
                        'id_lang' => $this->context->language->id,
                        'active'  => false
                    ])
                ];
            }
        }

        $bddVersion = $this->getBddVersion();
        $misMatch   = 0;
        if (!empty($bddVersion)) {
            if (version_compare($this->version, $bddVersion, '!=')) {
                $misMatch = 1;
            }
        }

        $PS_ADVANCED_STOCK_MANAGEMENT = 0;
        if (version_compare(_PS_VERSION_, '1.7.0', '<')) {
            $PS_ADVANCED_STOCK_MANAGEMENT = (int) Configuration::get('PS_ADVANCED_STOCK_MANAGEMENT');
            $aAdvStockInc                 = $aAdvStockDec                 = $aStockMovements                 = [];
        } else {
            /* PrestaShop ERP BoostMyShop compatibility */
            if (SoraposTools::isInstalled('advancedstock')) {
                $PS_ADVANCED_STOCK_MANAGEMENT = 3;
            } else {
                $PS_ADVANCED_STOCK_MANAGEMENT = 2;
            }
        }

        if (!empty($PS_ADVANCED_STOCK_MANAGEMENT)) {
            if ($PS_ADVANCED_STOCK_MANAGEMENT < 3) {
                // loads labels (incremenation)
                $aAdvStockInc = StockMvtReason::getStockMvtReasonsWithFilter($this->context->language->id, array(Configuration::get('PS_STOCK_MVT_TRANSFER_TO')), 1);
                // loads labels (decremenation)
                $aAdvStockDec = StockMvtReason::getStockMvtReasonsWithFilter($this->context->language->id, array(Configuration::get('PS_STOCK_MVT_TRANSFER_FROM')), -1);
            } else {
                $iSoraposStock = SoraposStock::getInstance();
                $aAdvStockInc  = $iSoraposStock->moduleadvancedstockGetIncMvtReason();
                $aAdvStockDec  = $iSoraposStock->moduleadvancedstockGetDecMvtReason();
            }

            $aStockMovements = $this->getStockMovements();
        }

        /* ADV BARCODE */
        $idCurrency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $iCurrency  = new Currency($idCurrency);
        /* END - ADV BARCODE */

        $sel_maxdepthcategory = (int) Configuration::get('SC_MAXDEPTH_CATEGORY', null, 0, 0);
        $aShopList            = SoraposCoreLicence::getShopListByEcomKeys();
        //     $aShopList = [$aShopList[0]];

        $aRetrieve        = [0, 1];
        $cronToken        = Configuration::getGlobalValue('SC_CRON_TOKEN');
        $aShopListForCron = array_merge([['shopid' => null]], $aShopList);
        $aIndexerCronURL  = ['global' => ['rebuild' => [], 'update' => []], 'shop' => ['rebuild' => [], 'update' => []]];
        foreach ($aShopListForCron as $s) {
            foreach ($aRetrieve as $retrieve) {

                $group = ($s['shopid'] == 0 ? 'global' : 'shop');
                $type  = ($retrieve == 0 ? 'rebuild' : 'update');
                $aP    = [
                    'method'   => 'indexProducts',
                    'offset'   => 0,
                    'limit'    => 500,
                    'token'    => $cronToken,
                    'retrieve' => $retrieve
                ];

                if ($group == 'shop') {
                    $aP['id_shop'] = $s['shopid'];

                    $aIndexerCronURL[$group][$type][] = [
                        'shopname' => $s['shopname'],
                        'url'      => 'curl -L --max-redirs -1 "' . $this->context->link->getModuleLink('soracaissepos', 'cron', $aP) . '"'
                    ];
                } else {
                    $aIndexerCronURL[$group][$type] = 'curl -L --max-redirs -1 "' . $this->context->link->getModuleLink('soracaissepos', 'cron', $aP) . '"';
                }
            }
        }

        $this->context->smarty->assign(array(
            'SCPOS_NOTICE'                   => 'https://www.sora-caisse.com/sora.pdf',
            'SCPOS_REQUIRED'                 => SoraposCorePrerequisites::checkPhpConfiguration(),
            '_SC_POS_DEV_'                   => (int) _SC_POS_DEV_,
            'SC_MODULE_DIR'                  => _MODULE_DIR_ . 'soracaissepos/',
            'footerimg'                      => $this->_path . 'views/img/logo.png',
            'swVersion'                      => (version_compare(_PS_VERSION_, '1.6.0.0', '<') ? 1 : 0),
            'footerlinefirst'                => sprintf($this->l('Developped by %s'), $this->author),
            'footerlinesecond'               => sprintf($sLang, $this->displayName, $this->version, Tools::substr(_PS_VERSION_, 0, 3)),
            'footerlinethird'                => sprintf($this->l('patch %s on %s'), $this->patch_version, $sPatchDate),
            'aSoraCaisseOrderStates'         => SoraposOrder::getSoraCaisseOrderStates(),
            'aPrestaShopOrderCarrier'        => Carrier::getCarriers($this->context->language->id),
            'aPrestaShopOrderStates'         => $this->getPrestaShopOrderStates(),
            'statuses_link'                  => $this->context->link->getAdminLink('AdminStatuses'),
            'aStoresCallbacks'               => $this->getCallBacksUrl(),
            'aStoresWsUrl'                   => $this->getWsUrl(),
            'aStores'                        => $mStoreList,
            'sShop'                          => $mShopList,
            'finish'                         => (int) Tools::getValue('finish'),
            'fo_url'                         => Configuration::get('SC_WEBSERVICE_URL', null, 0, 0),
            'aCountries'                     => Country::getCountries($this->context->language->id, true),
            'sel_country'                    => Configuration::get('SC_WEBSERVICE_COUNTRYID', null, 0, 0),
            'sel_maxdepthcategory'           => (empty($sel_maxdepthcategory) ? 6 : $sel_maxdepthcategory),
            'sel_wholesalepriceretrieve'     => (int) Configuration::get('SC_WEBSERVICE_WPRICE_RETRIEVE', null, 0, 0),
            'sel_wholesalepricemode'         => (int) Configuration::get('SC_WEBSERVICE_WPRICE_MODE', null, 0, 0),
            'sel_customerretrieve'           => (int) Configuration::get('SC_WEBSERVICE_CUSTOMER_RETRIEVE', null, 0, 0),
            'adv_stock_management'           => $PS_ADVANCED_STOCK_MANAGEMENT,
            'multi_shop_management'          => (int) Configuration::get('PS_MULTISHOP_FEATURE_ACTIVE'),
            'disable_order'                  => SoraposConfiguration::get('DISABLE_ORDER'),
            'hide_order'                     => SoraposConfiguration::get('HIDE_ORDER'),
            'bl_orders'                      => SoraposConfiguration::get('DELIVERY_NOTE_ON_ORDER'),
            'disable_stock'                  => SoraposConfiguration::get('DISABLE_STOCK'),
            'usealltax'                      => Configuration::get('SC_STOREPRICE_ALLTAX', null, 0, 0),
            'sel_carrier'                    => Configuration::get('SC_PSORDER_CARRIER'),
            'server_ip'                      => $_SERVER['SERVER_ADDR'],
            'ImageList'                      => $this->getBestImageSize(),
            'ImageType'                      => Configuration::get('SC_DEFAULT_IMAGE'),
            'mismatchVersion'                => $misMatch,
            'decimalForm'                    => $this->getDecimalUnitForm(),
            'decimalList'                    => SoraposDecimal::getList($this->context->language->id),
            'aAdvStockInc'                   => $aAdvStockInc,
            'aAdvStockDec'                   => $aAdvStockDec,
            'aStockMovements'                => $aStockMovements,
            'cart_rules_cumulative'          => (int) Configuration::get('SC_CARTRULE_CUMUL'),
            'cart_rules_customer_gift'       => (int) Configuration::get('SC_CARTRULE_CUST_GIFT'),
            'cart_rules_customer_os'         => (int) Configuration::get('SC_CARTRULE_CUST_OS'),
            'document_customer_access'       => (int) Configuration::get('SC_DOCUMENT_CUST'),
            'admin_document_customer_access' => (int) Configuration::get('SC_DOCUMENT_ADMIN_CUST'),
            'aShopsCategories'               => $aCategoriesByShop,
            'aShopList'                      => $aShopList,
            'aIndexerCronURL'                => $aIndexerCronURL,
            /* ADV BARCODE */
            'currency'                       => $iCurrency,
            'barcodeadvreader'               => (int) SoraposConfiguration::get('SC_BARCODE_ADV_READER'),
            'barcodeproductmapping'          => SoraposConfiguration::get('SC_BAREADER_PRODMAPPING'),
            'barcodepriceconvert'            => SoraposConfiguration::get('SC_BAREADER_PRICECONVERT'),
            'barcodepriceround'              => SoraposConfiguration::get('SC_BAREADER_PRICEROUND')
            /* END - ADV BARCODE */
        ));

        if (_SC_POS_DEV_ == 1) {
            $this->context->smarty->assign(array(
                'dev_melinmode' => (int) Configuration::get('SC_DEV_MERLIN_MODE')
            ));
        }

        return $this->display(__FILE__, 'views/templates/admin/configuration.tpl');
    }

    private function getDecimalUnitForm()
    {
        $default_lang = (int) Configuration::get('PS_LANG_DEFAULT');

        $qtyTypeHint = $this->l('Insert Quantity type for associated type on products');
        $fields_form = array(
            'input'  => array(
                array(
                    'type' => 'hidden',
                    'name' => 'id_decimaltype'
                ),
                array(
                    'label' => $this->l('Quantity type'),
                    'type'  => 'text',
                    'name'  => 'decimaltype',
                    'lang'  => true,
                    'col'   => '6',
                    'hint'  => (version_compare(_PS_VERSION_, '1.6.0', '<') ? $qtyTypeHint : array($qtyTypeHint))
                )
            ),
            'submit' => array(
                'title' => $this->l('Save')
            )
        );

        $helper             = new HelperForm();
        $helper->module     = $this;
        $helper->identifier = 'id_type';
        $helper->token      = Tools::getAdminTokenLite('AdminModules');

        foreach (Language::getLanguages(false) as $lang) {

            $helper->languages[] = array(
                'id_lang'    => $lang['id_lang'],
                'iso_code'   => $lang['iso_code'],
                'name'       => $lang['name'],
                'is_default' => ($default_lang == $lang['id_lang'] ? 1 : 0)
            );
        }

        $helper->currentIndex             = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language    = $default_lang;
        $helper->allow_employee_form_lang = $default_lang;
        $helper->toolbar_scroll           = true;
        $helper->title                    = $this->displayName;
        $helper->submit_action            = 'submitDecimalType';
        $helper->fields_value             = $this->getDecimalUnitFormValues();

        return $helper->generateForm(array(array('form' => $fields_form)));
    }

    public function getDecimalUnitFormValues()
    {
        $fields_value = [];
        $id_type      = (int) Tools::getValue('id_decimaltype');

        if (!empty($id_type)) {
            $iSoraposDecimal = new SoraposDecimal($id_type);
        } else {
            $iSoraposDecimal = new SoraposDecimal();
        }

        foreach (Language::getLanguages(false) as $lang) {

            if (isset($iSoraposDecimal->type[(int) $lang['id_lang']])) {
                $type = $iSoraposDecimal->type[(int) $lang['id_lang']];
            } else {
                $type = '';
            }

            $fields_value['decimaltype'][(int) $lang['id_lang']] = Tools::getValue('decimaltype_' . (int) $lang['id_lang'], $type);
        }

        $fields_value['id_decimaltype'] = (int) Tools::getValue('id_decimaltype', $iSoraposDecimal->id_type);

        return $fields_value;
    }

    private function getBddVersion()
    {
        $sql = 'SELECT `value`
                FROM `' . _DB_PREFIX_ . _SORAPOS_DB_PREFIX_ . 'configuration`
                WHERE `name` = "VERSION"';
        return Db::getInstance()->getValue($sql);
    }

    private function getBestImageSize()
    {
        $aImagesType = ImageType::getImagesTypes('products');
        $bestWidth   = 120;
        $bestheight  = 120;
        $maxWidth    = 800;
        $maxheight   = 800;
        $aData       = [];
        if (!empty($aImagesType)) {
            foreach ($aImagesType as $img) {
                if (($img['width'] >= $bestWidth && $img['width'] <= $maxWidth) ||
                    ($img['height'] >= $bestheight && $img['height'] <= $maxheight)) {
                    $aData[] = array(
                        'value'  => $img['name'],
                        'width'  => $img['width'],
                        'height' => $img['height']
                    );
                }
            }
        }

        return $aData;
    }

    public function ajaxProcessGetSoraCaisseIndexerStatus()
    {
        $aShopList = SoraposCoreLicence::getShopListByEcomKeys();

        if (!empty($aShopList)) {
            $aResults = SoraposSearchIndexer::getInstance()->getIndexerStatus($aShopList);
        }

        if (!empty($aResults)) {
            SoraPosTools::returnAjax(['type' => 'success', 'message' => $aResults]);
        }

        SoraPosTools::returnAjax(['type' => 'error', 'message' => $this->l('No shop found from Sora Caisse POS licence')]);
    }

    public function ajaxProcessSetSoraCaisseIndex()
    {
        if (Tools::getValue('mode') == 'count') {

            SoraposCoreCache::clearDirectory('indexer');
            SoraPosCoreLog::rm('indexer', 'indexer');
            SoraPosCoreLog::rm('indexer-error', 'indexer', 'html');
            $aSelectedShop = Tools::getValue('shoplist');

            $aShopList = SoraposCoreLicence::getShopListByEcomKeys($aSelectedShop);
            if (!empty($aShopList)) {
                $aResults = SoraposSearchIndexer::getInstance()->getIndexerStatus($aShopList);

                if (!empty($aResults)) {
                    Configuration::updateValue('SC_DEFAULT_SHOP_LANG', Tools::getValue('only_default_lang'));
                    if (Tools::getValue('psimageindex') != '') {
                        Configuration::updateValue('SC_DEFAULT_IMAGE', Tools::getValue('psimageindex'));
                    }
                    if (Tools::getValue('psrootcategoryindex') != '') {
                        Configuration::updateGlobalValue('SC_ROOT_CATEGORY', trim(Tools::getValue('psrootcategoryindex'), '|'));
                    }

                    SoraPosTools::returnAjax(['type' => 'success', 'message' => $aResults]);
                }
            }

            SoraPosTools::returnAjax(['type' => 'error', 'message' => $this->l('No shop found from Sora Caisse POS licence')]);

        } elseif (Tools::getValue('mode') == 'index') {

            $idShop = (int) Tools::getValue('id_shop');

            if (empty($idShop)) {
                SoraPosTools::returnAjax(['type' => 'error', 'message' => $this->l('No shop found')]);
            }

            $sLimitStart      = (int) Tools::getValue('offset');
            $sLimitEnd        = (int) Tools::getValue('limit');
            $bRetrieve        = (bool) Tools::getValue('retrieve');
            $errors           = (int) Tools::getValue('errors');
            $bOnlyDefaultLang = (bool) Configuration::get('SC_DEFAULT_SHOP_LANG');

            $bClear = false;
            if ($bRetrieve == false && $sLimitStart == 0) {
                $bClear = true;
            }

            $aResult = SoraposSearchIndexer::getInstance()->setProductsToIndex($idShop, $bClear, $bRetrieve, $sLimitStart, $sLimitEnd, $bOnlyDefaultLang, true);

            $aResult['title'] = $this->l('Indexing completed');
            if ($errors > 0) {
                $aResult['message'] = $this->l('Errors were detected during the process.') . "\n\n";
                $aResult['logurl']  = '';

                if (SoraposCoreLog::exist('indexer', 'indexer')) {
                    $aResult['message'] .= $this->l('In order to see the problems encountered with your PrestaShop products, click on the following link to download the log file:');
                    $aResult['logurl'] = $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name . '&downloadlog=1&type=log&file=indexer&uri=indexer';
                }
            }

            SoraPosTools::returnAjax($aResult);
        }
    }

    public function ajaxProcessAddLog()
    {
        $sFile   = Tools::getValue('file');
        $uri     = Tools::getValue('ltype');
        $type    = Tools::getValue('type');
        $content = Tools::getValue('content');

        SoraposCoreLog::add($content, $sFile, $uri, $type);
        $logurl = $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name . '&renderlog=1&type=' . $type . '&file=' . $sFile . '&uri=' . $uri;
        SoraPosTools::returnAjax(['type' => 'error', 'message' => $logurl]);
    }

    public function hookdisplayBackOfficeHeader($params)
    {
        if (method_exists($this->context->controller, 'addCSS')) {
            $this->context->controller->addCSS($this->_path . 'views/css/backoffice.css');
        }

        if (method_exists($this->context->controller, 'addJquery')) {
            $this->context->controller->addJquery();
        }

        $sJsDef = '';

        if (Tools::strtolower(Tools::getValue('controller')) == 'adminmodules' &&
            Tools::getValue('configure') == $this->name) {
            if (version_compare(_PS_VERSION_, '1.6.0.0', '<')) {
                $this->context->controller->addCSS($this->_path . 'views/css/backoffice15.css');
            }

            $this->context->controller->addCSS(array(
                $this->_path . 'views/css/lib/swsimpletabs.css',
                $this->_path . 'views/css/lib/sweetalert2.min.css',
                $this->_path . 'views/css/jquery.confirm.css',
                $this->_path . 'views/css/configuration.css'
            ));

            $sJsDef .= SoraposTools::addJsDef(array(
                'sc_url'                               => $this->context->link->getAdminLink('AdminModules'),
                'sc_rshop'                             => $this->context->shop->id,
                'sc_lang_indexing'                     => addslashes($this->l('Indexing products of shop:')),
                'sc_lang_yes_index'                    => addslashes($this->l('Yes')),
                'sc_lang_no_index'                     => addslashes($this->l('No')),
                'sc_decimal_unit_link'                 => $this->context->link->getAdminLink('AdminSoraCaisseSoraposDecimalUnit'),
                'sc_lang_confirm_delete'               => addslashes($this->l('Confirm delete')),
                'sc_lang_confirm_delete_decimal_unit'  => addslashes($this->l('Are you sure do you want delete this decimal unit ?')),
                'sc_lang_confirm_delete_decimal_unit2' => addslashes($this->l('All decimal on associated products will be removed')),
                'sc_lang_indexed'                      => addslashes($this->l('indexed')),
                'sc_lang_error'                        => addslashes($this->l('error')),
                'sc_lang_errors'                       => addslashes($this->l('errors')),
                'sc_lang_indexed_products'             => addslashes($this->l('Indexed products')),
                'sc_lang_must_choose_shop'             => addslashes($this->l('You must choose at least one shop for start indexing')),
                'sc_loader'                            => $this->_path . 'views/img/loading.gif'
            ));

            $this->context->controller->addJS(array(
                $this->_path . 'views/js/lib/swsimpletabs.js',
                $this->_path . 'views/js/lib/sweetalert2.min.js',
                $this->_path . 'views/js/jquery.confirm.js',
                $this->_path . 'views/js/tools.js',
                $this->_path . 'views/js/adminmodule.js'
            ));
        } elseif (Tools::strtolower(Tools::getValue('controller')) == 'adminorders') {

            $aScOrder = SoraposOrder::isSoraCaisseOrder(Tools::getValue('id_order'));

            if (!empty($aScOrder['id_order'])) {
                $sStatesTxt = $this->l('This order is linked to Sora Caisse action, only PrestaShop states that do not generate invoices are allowed');
                $sJsDef .= SoraposTools::addJsDef(array(
                    'sc_lang_state_info' => addslashes($sStatesTxt)
                ));

                $this->context->controller->addCSS($this->_path . 'views/css/orders.css');
                $this->context->controller->addJS($this->_path . 'views/js/orders.js');

                if (version_compare(_PS_VERSION_, '1.5.9.9', '<=')) {
                    $this->context->controller->addJS($this->_path . 'views/js/orders15.js');
                }

                if (Tools::getValue('scmsg')) {
                    $this->context->controller->errors[] = $sStatesTxt;
                }
            }

        } elseif (Tools::strtolower(Tools::getValue('controller')) == 'admininvoices') {

            $aScStates = SoraposOrder::getSoraCaisseOrderStates();
            $aStates   = [];
            foreach ($aScStates as $s) {
                $aStates[] = $s['id_presta_state'];
            }

            $sJsDef .= SoraposTools::addJsDef(array(
                'sc_states_list' => implode(',', $aStates),
                'sc_version_15'  => version_compare(_PS_VERSION_, '1.5.9.9', '<=')
            ));

            $this->context->controller->addCSS($this->_path . 'views/css/invoices.css');
            $this->context->controller->addJS($this->_path . 'views/js/invoices.js');
        } elseif (Tools::strtolower(Tools::getValue('controller')) == 'adminstatuses' &&
            Tools::getValue('id_order_state') > 0) {
            if ($this->checkSoraCaisseState(Tools::getValue('id_order_state')) == true) {
                $sJsDef .= SoraposTools::addJsDef(array(
                    'sc_lang_statuses_info' => addslashes($this->l('This status is linked to Sora Caisse status, you can only change Status name, Icon and Color'))
                ));

                $this->context->controller->addJS($this->_path . 'views/js/statuses.js');
            }
            // } elseif (Tools::strtolower(Tools::getValue('controller')) == 'adminsoracaissepos') {
            //    $this->context->controller->addCSS($this->_path . 'views/css/adminsoracaissepos.css');
            //    $this->context->controller->addJS($this->_path . 'views/js/adminsoracaissepos.js');
        } elseif (Tools::strtolower(Tools::getValue('controller')) == 'admincustomers') {
            $this->context->controller->addJqueryPlugin(array('fancybox'));
            $this->context->controller->addJS($this->_path . 'views/js/admincustomers.js');

            if (Tools::getValue('id_customer') && Tools::getValue('dldoc') && Tools::getValue('doc')) {
                $idCustomer = Tools::getValue('id_customer');
                $docKey     = SoraposCustomerDocument::getDocumentKeysById(strrev(Tools::getValue('doc')), $idCustomer, Tools::getValue('dldoc'), $this->context->shop->id);
                if (!empty($docKey)) {
                    $mRes = SoraposCustomerDocument::getCustomerDocument($idCustomer, Tools::getValue('dldoc'), $docKey);
                    if (is_array($mRes)) {
                        $this->context->controller->addCSS($this->_path . 'views/css/adminlitedisplay.css');
                        if (isset($mRes['error']) && !empty($mRes['error'])) {
                            $this->context->controller->errors[] = $mRes['error'];
                        } else {
                            $this->context->controller->errors[] = $this->l('Error, unable retrieve document');
                        }
                    } else {
                        if (Tools::getValue('view')) {
                            SoraposCustomerDocument::displayPDFfromRaw($mRes, $docKey['document_name']);
                        } else {
                            SoraposCustomerDocument::downloadPDF($mRes, $docKey['document_name']);
                        }
                    }
                } else {
                    $this->context->controller->errors[] = $this->l('Document not found');
                }
            }
        }

        if (!empty($sJsDef)) {
            return $sJsDef;
        }
    }

    public function hookdisplayAdminCustomers($params)
    {

        if (!Configuration::get('SC_DOCUMENT_ADMIN_CUST')) {
            return;
        }

        $idCustomer = Tools::getValue('id_customer');

        if (empty($idCustomer)) {

            return;
        }
        SoraposCustomerDocument::refreshData($idCustomer, ['id_employee' => $this->context->employee->id]);

        $aPurchases = SoraposCustomerDocument::getDocumentPresenterByCustomerId($this->context, true, $idCustomer);

        $this->context->smarty->assign([
            'aPurchases' => $aPurchases
        ]);

        if (version_compare(_PS_VERSION_, '1.7.0', '>=')) {
            return $this->display(__FILE__, 'admin-customer-account.tpl');
        }

        return $this->display(__FILE__, 'ps16/admin-customer-account.tpl');
    }

    public function hookDisplayHeader($params)
    {
        if (Configuration::get('SC_DOCUMENT_CUST')) {
            if (isset($this->context->controller->php_self)) {
                if ($this->context->controller->php_self == 'my-account') {
                    $this->context->controller->addCSS($this->_path . 'views/css/front/myaccount.css');
                } elseif ($this->context->controller->php_self == 'history') {
                    $this->context->controller->addCSS($this->_path . 'views/css/front/history.css');
                    Media::addJsDef(array(
                        'baseurl' => Tools::getHttpHost(true) . __PS_BASE_URI__
                    ));
                    $this->context->controller->addJS($this->_path . 'views/js/front/history.js');
                }
            }
        }
    }

    public function hookDisplayCustomerAccount($params)
    {
        if (Configuration::get('SC_DOCUMENT_CUST')) {
            $this->smarty->assign([
                'soraposcontrollerlink' => $this->context->link->getModuleLink($this->name, 'posstoreaccount')
            ]);

            if (version_compare(_PS_VERSION_, '1.7.0', '>=')) {
                return $this->display(__FILE__, 'customer-account.tpl');
            }

            return $this->display(__FILE__, 'ps16/customer-account.tpl');
        }
    }

    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        $sql = 'SELECT `value`
                FROM `' . _DB_PREFIX_ . 'caissepos_configuration`
                WHERE `name`="HIDE_ORDER" AND `id_shop` = 0';

        $HIDE_ORDER = (int) Db::getInstance()->getValue($sql);

        if (!empty($HIDE_ORDER)) {
            $aFilters = $params['search_criteria']->getFilters();

            if (empty($aFilters)) {
                $params['search_query_builder']->andWhere('o.`id_order` NOT IN (SELECT id_order FROM ' . _DB_PREFIX_ . 'caissepos_orders)');
            }
        }
    }

    public function hookactionOrderStatusUpdate($params)
    {
        $aScOrder = SoraposOrder::isSoraCaisseOrder($params['id_order']);

        if (!empty($aScOrder['id_order']) && $params['newOrderStatus']->invoice != 0) {
            if (version_compare(_PS_VERSION_, '1.7.7.0', '<')) {
                $link_order = $this->context->link->getAdminLink('AdminOrders') . '&id_order=' . $params['id_order'] . '&vieworder&scmsg=1';
            } else {
                $parameters = ['vieworder' => 1, 'id_order' => (int) $params['id_order'], 'scmsg' => 1];
                $link_order = $this->context->link->getAdminLink('AdminOrders', true, [], $parameters);
            }

            Tools::redirectAdmin($link_order);
        }
    }

    public function hookactionAdminProductsControllerStatusAfter($params)
    {
        if (isset($params['return'])) {
            return $this->hookactionProductSave($params);
        }
        return false;
    }

    public function hookactionProductSave($mProduct)
    {
        $idProduct = 0;

        $isPrestaShopObject = false;

        if (is_object($mProduct)) {
            $idProduct = (int) $mProduct->id;
        } elseif (is_array($mProduct)) {
            if (isset($mProduct['product']) && is_object($mProduct['product'])) {
                $idProduct = (int) $mProduct['product']->id;
            } elseif (isset($mProduct['id_product']) && !empty($mProduct['id_product'])) {
                $idProduct = $mProduct['id_product'];
            } elseif (!isset($mProduct['id_product']) || empty($mProduct['id_product'])) {
                $idProduct          = (int) Tools::getValue('id_product');
                $isPrestaShopObject = true;
            }
        }

        if ($idProduct > 0) {
            if (Tools::getValue('scposproductextra') || Tools::getValue('scposproductextra')) {
                $aIds = Tools::getValue('scpos_idp');
                if (!empty($aIds)) {
                    $aLang  = Language::getLanguages(true);
                    $idShop = (empty($this->context->cookie->shopContext) ? 0 : (int) $this->context->shop->id);
                    foreach ($aIds as $sId) {
                        $id = explode('-', $sId);
                        foreach ($aLang as $lang) {
                            SoraposProductExtra::save([
                                'id_product'           => (int) $id[0],
                                'id_product_attribute' => (int) $id[1],
                                'id_lang'              => $lang['id_lang'],
                                'id_shop'              => $idShop,
                                'ids'                  => pSQL($sId),
                                'comment'              => pSQL(Tools::getValue('scpos_comment' . $id[1] . '_' . $lang['id_lang'])),
                                'addinfo'              => pSQL(Tools::getValue('scpos_addinfo' . $id[1] . '_' . $lang['id_lang'])),
                                'operation_type'       => pSQL(Tools::getValue('scpos_operation_type'))
                            ]);
                        }
                    }
                }
            }
        }
        //Check if a product object is a native Product object from PrestaShop (Module Protection)
        if (is_object($mProduct) && isset($mProduct->id) && get_class($mProduct['product']) == 'Product') {
            $isPrestaShopObject = true;
        } else if (is_array($mProduct) && isset($mProduct['product']) && is_object($mProduct['product']) && isset($mProduct['product']->id) && get_class($mProduct['product']) == 'Product') {
            $isPrestaShopObject = true;
        }

        if ($idProduct > 0 && $isPrestaShopObject) {
            SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $idProduct);
        }
    }

    public function hookactionObjectProductDeleteAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->deleteProductFromIndex($aParams['object']->id);
    }

    public function hookactionObjectCombinationAddAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $aParams['object']->id_product, $aParams['object']->id);
    }

    public function hookactionObjectCombinationUpdateAfter($aParams)
    {
        if (isset($this->context->controller) &&
            isset($this->context->controller->controller_type) &&
            $this->context->controller->controller_type == 'front') {
            // On index pas les déclinaisons depuis le FRONT
            return false;
        }
        SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $aParams['object']->id_product, $aParams['object']->id);
    }

    public function hookactionObjectCombinationDeleteAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->deleteProductFromIndex($aParams['object']->id_product, $aParams['object']->id);
    }

    public function hookactionObjectImageAddAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $aParams['object']->id_product);
    }

    public function hookactionObjectImageUpdateAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $aParams['object']->id_product);
    }

    public function hookactionObjectImageDeleteAfter($aParams)
    {
        SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, $aParams['object']->id_product);
    }

    public function hookactionObjectStockMvtAddAfter($aParams)
    {
        if (isset($_POST['sccaptureVars'])) {
            $_POST['sccaptureVars'] .= $aParams['object']->id . ',';
        }
    }

    public function hookactionObjectStockMvtUpdateAfter($aParams)
    {
        $this->hookactionObjectStockMvtAddAfter($aParams);
    }

    public function hookDisplayAdminProductsExtra($aParams)
    {
        $idProduct = version_compare(_PS_VERSION_, '1.7.0.0', '<') ? (int) Tools::getValue('id_product') : (int) $aParams['id_product'];
        $aLang     = Language::getLanguages(true);

        $iProduct = new Product($idProduct);

        $aAttributeData = [];
        $sOperationType = '';
        $idShop         = (empty($this->context->cookie->shopContext) ? 0 : (int) $this->context->shop->id);

        $aAttributes = $iProduct->getAttributeCombinations((int) $this->context->language->id);
        if (!empty($aAttributes)) {
            foreach ($aAttributes as $k => $a) {
                if (!isset($aAttributeData[$a['id_product_attribute']])) {
                    $aAttributeData[$a['id_product_attribute']]                   = [];
                    $aAttributeData[$a['id_product_attribute']]['attribute_name'] = $iProduct->name[(int) $this->context->language->id] . ' ';
                }
                $aAttributeData[$a['id_product_attribute']]['id_product']           = $a['id_product'];
                $aAttributeData[$a['id_product_attribute']]['id_product_attribute'] = $a['id_product_attribute'];
                $aAttributeData[$a['id_product_attribute']]['attribute_name'] .= $a['attribute_name'] . ' ';

                foreach ($aLang as $lang) {
                    if (!isset($aAttributeData[$a['id_product_attribute']][$lang['id_lang']])) {
                        $aAttributeData[$a['id_product_attribute']][$lang['id_lang']] = ['data' => []];
                    }
                    $aRes = SoraposProductExtra::get($idProduct, $a['id_product_attribute'], (int) $lang['id_lang'], $idShop);

                    $aAttributeData[$a['id_product_attribute']][$lang['id_lang']]['data'] = $aRes;
                    $sOperationType                                                       = (isset($aRes['operation_type']) ? $aRes['operation_type'] : '');
                }
            }
        } else {

            $aAttributeData = [
                0 => [
                    'id_product'           => $idProduct,
                    'id_product_attribute' => 0,
                    'attribute_name'       => $iProduct->name[(int) $this->context->language->id]
                ]
            ];

            foreach ($aLang as $lang) {
                if (!isset($aAttributeData[0][$lang['id_lang']])) {
                    $aAttributeData[0][$lang['id_lang']] = ['data' => []];
                }
                $aAttributeData[0]['id_product']           = $idProduct;
                $aAttributeData[0]['id_product_attribute'] = 0;

                $aRes = SoraposProductExtra::get($idProduct, 0, (int) $lang['id_lang'], $idShop);

                $aAttributeData[0][$lang['id_lang']]['data'] = $aRes;
                $sOperationType                              = (isset($aRes['operation_type']) ? $aRes['operation_type'] : '');
            }

        }

        $this->context->smarty->assign(array(
            'languages'  => $aLang,
            'curid_lang' => $this->context->language->id,
            'attrList'   => $aAttributeData,
            'opetype'    => $sOperationType
        ));

        if (version_compare(_PS_VERSION_, '1.7.0.0', '>=')) {
            return $this->display(__FILE__, 'product_comments.tpl');
        }

        $this->context->smarty->assign(array(
            'pcancellink' => $this->context->link->getAdminLink('AdminProducts')
        ));

        return $this->display(__FILE__, 'views/templates/hook/ps16/product_comments.tpl');
    }

    private function getPrestaShopOrderStates()
    {
        $sCompare = '';

        if (version_compare(_PS_VERSION_, '1.6.1.1', '>')) {
            $sCompare = 'AND `pdf_invoice` = 0 AND `delivery`= 0';
        }

        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'order_state` os
                LEFT JOIN `' . _DB_PREFIX_ . 'order_state_lang` osl
                    ON (os.`id_order_state` = osl.`id_order_state` AND osl.`id_lang` = ' .
        (int) $this->context->language->id . ')
                WHERE `deleted` = 0 AND `unremovable` = 1 AND `hidden` = 1 /*AND `logable` = 0*/
                 ' . pSQL($sCompare) . ' AND `invoice` = 0 AND `send_email` = 0
                ORDER BY `name` ASC';

        return Db::getInstance()->executeS($sql);
    }

    private function checkSoraCaisseState($idPrestaState)
    {
        $sql = 'SELECT `id_caisse_order_state`
                FROM `' . _DB_PREFIX_ . _SORAPOS_DB_PREFIX_ . 'orders_state`
                WHERE `id_presta_state` = ' . (int) $idPrestaState;

        if ((int) Db::getInstance()->getValue($sql) > 0) {
            return true;
        }

        return false;
    }

    private function getCallBacksUrl()
    {
        $aCreateCallBacks = SoraposConfiguration::getMultiple('CREATE_ORDER_CALLBACK_URL');
        $aCallBacks       = array('ccb' => array(), 'ucb' => array());
        if (!empty($aCreateCallBacks)) {
            foreach ($aCreateCallBacks as $ccb) {
                if (!empty($ccb['id_store'])) {
                    $aCallBacks['ccb'][$ccb['id_store']] = $ccb['value'];
                }
            }
        }

        $aUpdateCallBacks = SoraposConfiguration::getMultiple('UPDATE_ORDER_CALLBACK_URL');
        if (!empty($aUpdateCallBacks)) {
            foreach ($aUpdateCallBacks as $ucb) {
                if (!empty($ucb['id_store'])) {
                    $aCallBacks['ucb'][$ucb['id_store']] = $ucb['value'];
                }
            }
        }

        return $aCallBacks;
    }

    private function getStockMovements()
    {
        $aMovementByType = array('inc' => array(), 'dec' => array());

        $aMovements = SoraposConfiguration::getMultiple('STOCK_MOVEMENT_INC');
        if (!empty($aMovements)) {
            foreach ($aMovements as $m) {
                if (!empty($m['id_store'])) {
                    $aMovementByType['inc'][$m['id_store']] = $m['value'];
                }
            }
        }

        $aMovementsDec = SoraposConfiguration::getMultiple('STOCK_MOVEMENT_DEC');
        if (!empty($aMovementsDec)) {
            foreach ($aMovementsDec as $m) {
                if (!empty($m['id_store'])) {
                    $aMovementByType['dec'][$m['id_store']] = $m['value'];
                }
            }
        }

        return $aMovementByType;
    }

    private function getWsUrl()
    {
        $aCreateWsUrl = SoraposConfiguration::getMultiple('SC_WEBSERVICE_URL');
        $aWsUrl       = array('cws' => array(), 'uws' => array());
        if (!empty($aCreateWsUrl)) {
            foreach ($aCreateWsUrl as $cws) {
                if (!empty($cws['id_store'])) {
                    $aWsUrl['cws'][$cws['id_store']] = $cws['value'];
                }
            }
        }

        return $aWsUrl;
    }

    private function autoUpgradeConnector()
    {
        $bddVersion = $this->getBddVersion();

        if (!empty($bddVersion)) {
            if (version_compare($this->version, $bddVersion, '>')) {
                $aFileList = $this->getDirContents(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . 'sql/upgrade/');

                if (!empty($aFileList)) {
                    foreach ($aFileList as $uri) {
                        $aSegment = explode('/', $uri);

                        if (isset($aSegment[count($aSegment) - 1])) {
                            $sFile        = $aSegment[count($aSegment) - 1];
                            $sFileVersion = str_replace(array('update', '.sql'), '', $sFile);

                            if (version_compare($sFileVersion, $this->version, '<=') &&
                                version_compare($sFileVersion, $bddVersion, '>')) {
                                if (file_exists(_PS_MODULE_DIR_ . $this->name . '/sql/upgrade/' . $sFile)) {
                                    SoraposCoreInstaller::getInstance($this)->playSQL('upgrade/' . $sFile);
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    private function getDirContents($sDir, &$aResults = array())
    {
        $files = scandir($sDir);

        foreach ($files as $file) {
            $path = realpath($sDir . DIRECTORY_SEPARATOR . $file);

            if (!is_dir($path)) {
                $aResults[] = $path;
            } elseif (is_dir($path) && !in_array($file, array('.', '..', 'htaccess'))) {
                $this->getDirContents($path, $aResults);
                $aResults[] = $path;
            }
        }

        return $aResults;
    }

    public function lang($sString)
    {
        $aData = array(
            'Sora Caisse POS %s credit'        => $this->l('Sora Caisse POS %s credit'),
            'Sora Caisse POS %s credit refund' => $this->l('Sora Caisse POS %s credit refund'),
            'Order slip on %s'                 => $this->l('Order slip on %s')
        );

        if (isset($aData[$sString])) {
            return $aData[$sString];
        } else {
            return $sString;
        }
    }

    public function syncOrderslip()
    {
        $sKey = Configuration::get('SC_COM_KEY');
        if(empty($sKey)){
            $this->context->controller->errors[] = $this->l('You must connect to Sora Caisse POS at least once before use this fonction');
            return false;
        }
        $mStoreList = SoraposApi::getInstance()->getAvailableStoreList();
        $aStores    = array_values(array_flip($mStoreList));
        $aRes       = SoraposApi::getInstance()->getAddonCommand('extapiws', 'getOrderslipData', $aStores, [], $this->context->employee->id, 0);
        if (!empty($aRes)) {
            $aInsert = [];
            foreach ($aRes as $k => $v) {
                $iSoraposOrder    = new SoraposOrder();
                $id_order_created = $iSoraposOrder->getOrderIDbyStoreDocument($v['ori_document_created'], $v['id_store'], $v['id_shop']);
                if (!empty($v['document_used'])) {
                    $id_order_used = $iSoraposOrder->getOrderIDbyStoreDocument($v['document_used'], $v['id_store'], $v['id_shop']);
                } else {
                    $id_order_used = 0;
                }
                $aInsert[] = array(
                    'id_orderslip'         => $k,
                    'id_store'             => $v['id_store'],
                    'id_shop'              => $v['id_shop'],
                    'id_currency'          => (int) Currency::getIdByIsoCode($v['currency_code']),
                    'currency_code'        => $v['currency_code'],
                    'ori_document_created' => $v['ori_document_created'],
                    'document_created'     => $v['document_created'],
                    'id_order_created'     => $id_order_created,
                    'document_used'        => $v['document_used'],
                    'id_order_used'        => $id_order_used,
                    'name'                 => $v['name'],
                    'code'                 => $v['code'],
                    'id_cart_rules'        => (int) CartRule::getIdByCode($v['code']),
                    'amount'               => abs($v['amount']),
                    'amount_used'          => abs($v['amount_used']),
                    'date_from'            => $v['date_from'],
                    'date_to'              => $v['date_to'],
                    'date_created'         => $v['date_created'],
                    'date_used'            => $v['date_used']
                );
            }
            $db = Db::getInstance();
            $db->delete('caissepos_orderslip');
            /* $result = */
            $db->insert(
                'caissepos_orderslip', $aInsert
            );
            return true;
        }
        return false;
    }
}
