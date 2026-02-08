<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreInstaller CORE
 */
class SoraposCoreInstaller
{
    private static $instance;
    private $module = null;

    public static function getInstance($module)
    {
        if (self::$instance === null) {
            self::$instance = new self($module);
        }
        return self::$instance;
    }

    private function __construct($module)
    {
        $this->module = $module;
        // Private constructor to prevent instantiation
    }

    private function __clone()
    {
        // Private clone method to prevent cloning of the instance
    }

    private function __wakeup()
    {
        // Private wakeup method to prevent unserialization of the instance
    }
    public function install()
    {
        if (version_compare(_PS_VERSION_, '1.5.0.0', '<')) {
            return $this->abortInstall($this->module->l('PrestaShop version not supported'));
        }

        $idParent = version_compare(_PS_VERSION_, '1.7.0', '<') ? 0 : (int) Tab::getIdFromClassName('SELL');

        if (
            !$this->playSQL('install_bdd.sql') ||
            !$this->installModuleTab('AdminCaissePos', array('fr' => 'Sora Caisse POS', 'en' => 'Sora Caisse POS', 'es' => 'Sora Caisse POS'), $idParent) ||
            !$this->installModuleTab('AdminSoraCaissePos', array('fr' => 'Interface Caisse', 'en' => 'Cash Register Interface', 'es' => 'Interfaz de caja'), (int) Tab::getIdFromClassName('AdminCaissePos')) ||
            !$this->installModuleTab('AdminSoraCaissePosStoreprice', array('fr' => 'Prix Magasin', 'en' => 'Store Price', 'es' => 'Precios de la tienda'), (int) Tab::getIdFromClassName('AdminCaissePos')) ||
            !$this->installModuleTab('AdminSoraCaissePosDecimalUnit', array('fr' => 'Unités décimales', 'en' => 'Decimal units', 'es' => 'Unidades decimales'), (int) Tab::getIdFromClassName('AdminCaissePos')) ||
            !$this->installModuleTab('AdminSoraCaissePosSettings', array('fr' => 'Paramètres Connecteur', 'en' => 'Connector Settings', 'es' => 'Parámetros del conector'), (int) Tab::getIdFromClassName('AdminCaissePos')) ||
            !Configuration::updateValue('SC_COM_KEY', '') ||
            !Configuration::updateValue('SC_WEBSERVICE_COUNTRYID', '0', false, 0, 0) ||
            !Configuration::updateValue('SC_WEBSERVICE_WPRICE_RETRIEVE', '0', false, 0, 0) ||
            !Configuration::updateValue('SC_WEBSERVICE_CUSTOMER_RETRIEVE', '0', false, 0, 0) ||
            !Configuration::updateValue('SC_STOREPRICE_ALLTAX', '0', false, 0, 0) ||
            !Configuration::updateValue('SC_PSORDER_CARRIER', '-1') ||
            !Configuration::updateValue('SC_CARTRULE_CUST_GIFT', '0') ||
            !Configuration::updateValue('SC_CARTRULE_CUST_OS', '1') ||
            !Configuration::updateValue('SC_CRON_TOKEN', md5(Tools::passwdGen(128)), false, 0, 0) ||
            !$this->module->registerHook('displayBackOfficeHeader') ||
            !$this->module->registerHook('displayAdminCustomers') ||
            !$this->module->registerHook('displayHeader') ||
            !$this->module->registerHook('displayCustomerAccount') ||
            !$this->module->registerHook('actionOrderStatusUpdate') ||
            !$this->module->registerHook('actionProductSave') ||
            !$this->module->registerHook('actionObjectCombinationAddAfter') ||
            !$this->module->registerHook('actionObjectCombinationUpdateAfter') ||
            !$this->module->registerHook('actionObjectCombinationDeleteAfter') ||
            !$this->module->registerHook('actionObjectImageAddAfter') ||
            !$this->module->registerHook('actionObjectImageUpdateAfter') ||
            !$this->module->registerHook('actionObjectImageDeleteAfter') ||
            !$this->module->registerHook('actionObjectProductDeleteAfter') ||
            !$this->module->registerHook('actionAdminProductsControllerStatusAfter') ||
            !$this->module->registerHook('displayAdminProductsExtra') ||
            !$this->installStates()
        ) {
            return false;
        }

        if (version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
            if (!$this->module->registerHook('actionObjectStockMvtAddAfter') ||
                !$this->module->registerHook('actionObjectStockMvtUpdateAfter')) {
                return false;
                }
        }

        if (version_compare(_PS_VERSION_, '1.7.5.0', '>=')) {
            if (!$this->module->registerHook('actionOrderGridQueryBuilderModifier')) {
                return false;
                }
        }

        if (!$this->playSQL('install_storeprice_bdd.sql')) {
            return false;
        }

        if (!SoraposTools::isInstalled('sw_decimalquantity')) {
            if (!$this->playSQL('install_decimal.sql')) {
                return false;
            }
        }
        SoraposConfiguration::update('VERSION_UPDATED', 1, 0, 0);
        return true;
    }

    protected function abortInstall($error)
    {
        if (version_compare(_PS_VERSION_, '1.5.9.9 ', '<=')) {
            echo '<div class="error">' . strip_tags($error) . '</div>';
        } else {
            Context::getContext()->controller->errors[] = $error;
        }
        
        return false;
    }

    public function playSQL($sSqlFile)
    {
        if (!file_exists(_PS_MODULE_DIR_ . $this->module->name . '/sql/' . $sSqlFile)) {
            return $this->abortInstall(sprintf($this->module->l('File %s doesn\'t exist'), $sSqlFile));
        }

        if (!$sql = Tools::file_get_contents(_PS_MODULE_DIR_ . $this->module->name . '/sql/' . $sSqlFile)) {
            return $this->abortInstall(sprintf($this->module->l('File %s is empty'), $sSqlFile));
        }

        $sCsql = str_replace(array('PREFIX_', 'SCVERSION', 'MYSQL_ENGINE'), array(_DB_PREFIX_, $this->module->version, _MYSQL_ENGINE_), $sql);

        $sql = preg_split("/;\s*[\r\n]+/", $sCsql);

        foreach ($sql as $query) {
            if (!Db::getInstance()->Execute(trim($query))) {
                return $this->abortInstall($this->module->l('An error occurred while executing this SQL request : ') . trim($query));
            }
        }

        return true;
    }

    private function installModuleTab($sTabClass, $aTabName, $idTabParent = 0, $active = true)
    {
        $tab       = new Tab();
        $tab->name = [];

        foreach (Language::getLanguages(false) as $lang) {
            if (isset($aTabName[$lang['iso_code']])) {
                $sTabName = $aTabName[$lang['iso_code']];
            } else {
                $sTabName = $aTabName['en'];
            }

            $tab->name[(int) $lang['id_lang']] = $sTabName;
        }

        $tab->class_name = $sTabClass;
        $tab->module     = $this->module->name;
        $tab->id_parent  = $idTabParent;
        $tab->active     = $active;

        if (!$tab->save()) {
            return $this->abortInstall($this->module->l('Unable to create tab : ') . $sTabName);
        }

        return true;
    }

    private function installStates()
    {
        $sql = 'SELECT `id_presta_state`
                FROM `' . _DB_PREFIX_ . _SORAPOS_DB_PREFIX_ . 'orders_state`';

        /* Si la table n'est pas vide c'est que les états existent déjà, donc on passe à la suite */
        if ((int) Db::getInstance()->getValue($sql) > 0) {
            return true;
        }

        $aStatesList = array(
            'receipt'             => array(
                'delivery'          => false,
                'color'             => '#00d029',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => true,
                'id_sora_state'     => 1,
                'id_sora_recall'    => 0,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 1,
                'lang'              => array(
                    'en' => 'Store - Sale',
                    'es' => 'Tienda - Venta',
                    'fr' => 'Magasin - Vente'
                ),
                'coment'            => 'Vente magasin'
            ),
            'pending_invoice'     => array(
                'delivery'          => false,
                'color'             => '#0065cc',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => false,
                'id_sora_state'     => array(3, 3),
                'id_sora_recall'    => array(0, 3),
                'id_sora_transform' => array(0, 0),
                'id_sora_paid'      => array(0, 0),
                'lang'              => array(
                    'en' => 'Store - Pending invoice',
                    'es' => 'Tienda - Facturación en curso',
                    'fr' => 'Magasin - Facture en cours'
                ),
                'coment'            => array('Facturation en cours', 'Facturation en cours')
            ),
            'invoice_closed'      => array(
                'delivery'          => false,
                'color'             => '#00d029',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => true,
                'id_sora_state'     => array(3, 3),
                'id_sora_recall'    => array(3, 0),
                'id_sora_transform' => array(0, 0),
                'id_sora_paid'      => array(1, 1),
                'lang'              => array(
                    'en' => 'Store - Invoice completed',
                    'es' => 'Tienda - Factura completada',
                    'fr' => 'Magasin - Facture terminée'
                ),
                'coment'            => array('Facture terminée', 'Facture terminée')
            ),
            'receipt_with_refund' => array(
                'delivery'          => false,
                'color'             => '#8F0621',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => true,
                'id_sora_state'     => 1,
                'id_sora_recall'    => 1,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 1,
                'lang'              => array(
                    'en' => 'Store - Receipt associated with product returns',
                    'es' => 'Tienda - Tiquet asociado a las devoluciones de productos',
                    'fr' => 'Magasin - Ticket associé à des retours produits'
                ),
                'coment'            => 'Ticket associé à des retours produits'
            ),
            'invoice_with_refund' => array(
                'delivery'          => false,
                'color'             => '#8F0621',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => true,
                'id_sora_state'     => 3,
                'id_sora_recall'    => 10,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 1,
                'lang'              => array(
                    'en' => 'Store - Invoice associated with product returns',
                    'es' => 'Tienda - Factura asociada a las devoluciones de productos',
                    'fr' => 'Magasin - Facture associée à des retours produits'
                ),
                'coment'            => 'Facture associée à des retours produits'
            ),
            'cc_closed'           => array(
                'delivery'          => false,
                'color'             => '#00ab7e',
                'shipped'           => true,
                'exchange'          => 0,
                'paid'              => true,
                'id_sora_state'     => 3,
                'id_sora_recall'    => 0,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 2,
                'lang'              => array(
                    'en' => 'Store - Click and Collect completed',
                    'es' => 'Tienda - Click and Collect completada',
                    'fr' => 'Magasin - Click and Collect terminée'
                ),
                'coment'            => 'Click and Collect terminée'
            ),
            'cc_canceled'         => array(
                'delivery'          => false,
                'color'             => '#d30023',
                'shipped'           => false,
                'exchange'          => 0,
                'paid'              => false,
                'id_sora_state'     => 3,
                'id_sora_recall'    => 0,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 3,
                'lang'              => array(
                    'en' => 'Store - Click and Collect canceled',
                    'es' => 'Tienda - Click and Collect cancelada',
                    'fr' => 'Magasin - Click and Collect annulée'
                ),
                'coment'            => 'Click and Collect annulée'
            )
        );

        return $this->createStates($aStatesList);
    }

    private function createStates($aStatesList)
    {
        if (empty($aStatesList) || !is_array($aStatesList)) {
            return false;
        }

        $context = Context::getContext();

        foreach ($aStatesList as $s) {
            $iState               = new OrderState();
            $iState->template     = '';
            $iState->send_email   = false;
            $iState->module_name  = $this->module->name;
            $iState->invoice      = false;
            $iState->unremovable  = true;
            $iState->logable      = false;
            $iState->hidden       = true;
            $iState->deleted      = false;
            $iState->pdf_invoice  = false;
            $iState->pdf_delivery = false;

            foreach (Language::getLanguages(false) as $lang) {
                $iState->name[(int) $lang['id_lang']] = (isset($s['lang'][$lang['iso_code']]) ? $s['lang'][$lang['iso_code']] : $s['lang']['en']);
            }

            $iState->delivery = $s['delivery'];
            $iState->color    = $s['color'];
            $iState->paid     = $s['paid'];
            $iState->shipped  = $s['shipped'];

            if (!$iState->save()) {
                return $this->abortInstall($this->l('Unable to create state : ') .
                    $iState->name[(int) $context->language->id]);
            }

            if (!isset($iState->id) || empty($iState->id)) {
                $iState->id = Db::getInstance()->Insert_ID();
            }

            if (is_writable(_PS_ORDER_STATE_IMG_DIR_)) {
                copy(_PS_MODULE_DIR_ . $this->module->name . '/views/img/logo-state.gif', _PS_ORDER_STATE_IMG_DIR_ . $iState->id . '.gif');
            }

            if (!is_array($s['id_sora_state'])) {
                Db::getInstance()->insert(_SORAPOS_DB_PREFIX_ . 'orders_state', array(
                    'id_presta_state'   => (int) $iState->id,
                    'id_sora_state'     => (int) $s['id_sora_state'],
                    'id_sora_recall'    => (int) $s['id_sora_recall'],
                    'id_sora_transform' => (int) $s['id_sora_transform'],
                    'exchange'          => (int) $s['exchange'],
                    'paid'              => (int) $s['id_sora_paid'],
                    'state'             => pSQL($s['coment'])
                ));
            } else {
                for ($i = 0; $i < count($s['id_sora_state']); $i++) {
                    Db::getInstance()->insert(_SORAPOS_DB_PREFIX_ . 'orders_state', array(
                        'id_presta_state'   => (int) $iState->id,
                        'id_sora_state'     => (int) $s['id_sora_state'][$i],
                        'id_sora_recall'    => (int) $s['id_sora_recall'][$i],
                        'id_sora_transform' => (int) $s['id_sora_transform'][$i],
                        'exchange'          => (int) $s['exchange'],
                        'paid'              => (int) $s['id_sora_paid'][$i],
                        'state'             => pSQL($s['coment'][$i])
                    ));
                }
            }
        }
        return true;
    }

    public function uninstall()
    {
        if (!Configuration::deleteByName('SC_COM_KEY') ||
            !Configuration::deleteByName('SC_CRON_TOKEN') ||
            !Configuration::deleteByName('SC_WEBSERVICE_COUNTRYID') ||
            !Configuration::deleteByName('SC_WEBSERVICE_WPRICE_RETRIEVE') ||
            !Configuration::deleteByName('SC_WEBSERVICE_CUSTOMER_RETRIEVE') ||
            !Configuration::deleteByName('SC_STOREPRICE_ALLTAX') ||
            !Configuration::deleteByName('SC_PSORDER_CARRIER') ||
            !$this->uninstallModuleTab('AdminCaissePos') ||
            !$this->uninstallModuleTab('AdminSoraCaissePos') ||
            !$this->uninstallModuleTab('AdminSoraCaissePosStoreprice') ||
            !$this->uninstallModuleTab('AdminSoraCaisseSoraposDecimalUnit') ||
            !$this->uninstallModuleTab('AdminSoraCaissePosSettings')) {
            return false;
        }

        return true;
    }

    private function uninstallModuleTab($tabClass)
    {
        $idTab = Tab::getIdFromClassName($tabClass);
        if ($idTab != 0) {
            $tab = new Tab($idTab);
            $tab->delete();
            return true;
        }

        return false;
    }
}