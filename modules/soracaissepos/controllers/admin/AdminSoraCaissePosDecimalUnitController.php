<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class AdminSoraCaissePosDecimalUnitController
 */
class AdminSoraCaissePosDecimalUnitController extends ModuleAdminController
{
    public $STsuccess;
    public $STJsDef;

    public function __construct()
    {
        parent::__construct();

        $this->context = Context::getContext();
         /* 8.1.5 */
         if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            $moduleManagerBuilder = PrestaShop\PrestaShop\Core\Addon\Module\ModuleManagerBuilder::getInstance();
            $moduleManager        = $moduleManagerBuilder->build();
            $bEnabled             = $moduleManager->isEnabled('soracaissepos');

        } else {
            $bEnabled = Module::isEnabled('soracaissepos');
        }
        if ($bEnabled == false) {
            Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules') . '&configure=soracaissepos');
            die;
        }
        /* END 8.1.5 */

        $this->module = Module::getInstanceByName('soracaissepos');
        $this->STsuccess = 0;
        $this->STJsDef = '';

        if (version_compare(_PS_VERSION_, '1.6.0.0 ', '>')) {
            $this->bootstrap = true;
            $this->explicitSelect = true;
            $this->allow_export = false;
        }
    }

    public function setMedia($isNewTheme = false)
    {
        if (version_compare(_PS_VERSION_, '1.7.5.0 ', '>=')) {
            parent::setMedia($isNewTheme);
        } else {
            parent::setMedia();
        }

        if (version_compare(_PS_VERSION_, '1.6.0.0', '<')) {
            $this->STJsDef .= SoraposTools::addJsDef(array(
                    'token' => Tools::getAdminTokenLite('AdminSoraCaisseSoraposDecimalUnit')
            ));
        }

        $this->context->controller->addJS(array(
            _MODULE_DIR_.$this->module->name.'/views/js/decimal.js'
        ));

        $this->context->controller->addCSS(array(
            _MODULE_DIR_.$this->module->name.'/views/css/decimal.css'
        ));

        if (version_compare(_PS_VERSION_, '1.6.0.0', '<')) {
            $this->context->controller->addCSS(_MODULE_DIR_.$this->module->name.'/views/css/backoffice15.css');
        }
    }

    public function postProcess()
    {
        if (Tools::isSubmit('submitSearchDecimalUnit') || Tools::isSubmit('submitSetDecimalUnit')) {
            if (Tools::isSubmit('submitSetDecimalUnit')) {
                $this->setDecimalUnits();
            }

            $this->resetPostProductList();

            if ((int)Tools::getValue('searchbystore') == 0) {
                $this->errors[] = $this->l('You must choose store for manage products decimal units');
            } else {
                $aResults = SoraposProduct::getPsProductByKeyword(Tools::getValue('searchbykeyword'), Tools::getValue('searchbysupplier'), Tools::getValue('searchbycategory'), false);

                if (!empty($aResults)) {
                    $aProducts = array();
                    foreach ($aResults as $p) {
                        $aId = explode('-', $p);
                        $aProducts[] = $this->getProductDetail((int)$aId[0]);
                    }

                    $this->context->smarty->assign(array(
                        'aProducts' => $aProducts
                    ));
                } else {
                    $this->errors[] = $this->l('No result for this search');
                }
            }
        }

        return parent::postProcess();
    }

    public function renderList()
    {
        if (!SoraposTools::isMd5(Configuration::get('SC_COM_KEY'))) {
            $this->context->smarty->assign(array(
                'interface_link' => $this->context->link->getAdminLink('AdminSoraCaissePos'),
            ));

            $this->errors[] = $this->l('You must connect to Sora Caisse POS at least once before use Products decimal units').
                $this->context->smarty->fetch(_PS_MODULE_DIR_.'soracaissepos/views/templates/admin/noconnect.tpl');
            return false;
        }

        $aDecimalList = SoraposDecimal::getList($this->context->language->id);

        if (empty($aDecimalList)) {

            $this->context->smarty->assign(array(
                'module_link' => $this->context->link->getAdminLink('AdminModules').'&configure=soracaissepos',
            ));

            setcookie('simpleTabsCookie', 'simpleTabsCookie_4', time() + (86400 * 30), "/"); // 86400 = 1 day
            $this->errors[] = $this->l('You must specify decimal unit for use Products decimal units').
                $this->context->smarty->fetch(_PS_MODULE_DIR_.'soracaissepos/views/templates/admin/nodecimalunit.tpl');
            return false;
        }

        $mStoreList = SoraposApi::getInstance()->getAvailableStoreList();

        if (!is_array($mStoreList)) {
            $this->errors[] = $mStoreList;
            $mStoreList = '';
        } elseif (empty($mStoreList)) {
            $this->errors[] = $this->l('Unable to retrieve store list, you must connect to Sora Caisse POS before retrieve it');
        }

        $this->context->smarty->assign(array(
            'id_shop' => $this->context->shop->id,
            'success' => (int)$this->STsuccess,
            'PS_VERSION' => Tools::substr(_PS_VERSION_, 0, 3),
            'swVersion' => (version_compare(_PS_VERSION_, '1.6.0.0', '<') ? 1 : 0),
            'aCategories' => SoraposCategories::getInstance()->getCategories(['id_lang' => $this->context->language->id, 'id_shop' => (int)$this->context->shop->id]),
            'aSuppliers' => $this->getSupplierList(),
            'aStores' => $mStoreList,
            'aDecimalList' => $aDecimalList
        ));

        return $this->STJsDef.
            $this->context->smarty->fetch(_PS_MODULE_DIR_.'soracaissepos/views/templates/admin/decimalunit.tpl');
    }

    private function getSupplierList()
    {
        $iSupplier = new Supplier();

        return $iSupplier->getSuppliers();
    }

    private function getProductDetail($idProduct)
    {
        $iProduct = new Product($idProduct);

        $Preference = $iProduct->reference;

        $sSupplierName = Supplier::getNameById($iProduct->id_supplier);
        $aSupplierInfo = Supplier::getProductInformationsBySupplier($iProduct->id_supplier, $idProduct, 0);
        $Psupplier_reference = $aSupplierInfo['product_supplier_reference'];

        $aProduct = array(
            'id_product' => (int)$idProduct,
            'image' => SoraposProduct::getImageByProductId($idProduct, 0, null, $iProduct->link_rewrite[$this->context->language->id], $this->context),
            'name' => $iProduct->name[$this->context->language->id],
            'supplier_name' => (!empty($sSupplierName) ? $sSupplierName : '--'),
            'supplier_reference' => (!empty($Psupplier_reference) ? $Psupplier_reference : '--'),
            'reference' => (!empty($Preference) ? $Preference : '--'),
            'bo_link' => $this->context->link->getAdminLink('AdminProducts').'&id_product='.(int)$idProduct.'&updateproduct',
            'idDecimalType' => SoraposDecimal::getIdTypeByProductId($idProduct)
        );

        unset($iProduct);
        return $aProduct;
    }

    private function resetPostProductList()
    {
        /* unset POST vars from product list before search new results */
        if (Tools::getValue('productdecimalunit')) {
            unset($_POST['productdecimalunit']);
        }

        if (Tools::getValue('decimalunitidproduct')) {
            unset($_POST['decimalunitidproduct']);
        }
    }

    public function renderForm()
    {
        return $this->renderList();
    }

    public function renderView()
    {
        return $this->renderList();
    }

    private function setDecimalUnits()
    {

        $this->STsuccess = 0;
        $aIdProducts = Tools::getValue('decimalunitidproduct');
        $aIdDecimalUnit = Tools::getValue('productdecimalunit');
        $sw_decimalquantity = Module::getInstanceByName('sw_decimalquantity');
        $context = Context::getContext();

        for ($i = 0; $i < count($aIdProducts); $i++) {

            if (!empty($sw_decimalquantity)) {

                $iProduct = new Product((int)$aIdProducts[$i]);
                $iProduct->id_type = (int)$aIdDecimalUnit[$i];

                if (empty($aIdDecimalUnit[$i])) {
                    $iProduct->is_decimal = 0;
                } else {
                    $iProduct->is_decimal = 1;
                }

                $iProduct->update();
            } else {
                if ($aIdDecimalUnit[$i] > 0) {

                    $sql = 'REPLACE INTO `'._DB_PREFIX_.'caissepos_decimalproduct`
                    (`id_product`, `id_type`)
                    VALUES ('.(int)$aIdProducts[$i].', '.(int)$aIdDecimalUnit[$i].');';

                    Db::getInstance()->Execute($sql);
                } else {
                    Db::getInstance()->delete('caissepos_decimalproduct', '`id_product`='.(int)$aIdProducts[$i]);
                }
            }

            SoraposSearchIndexer::getInstance()->updateProductToIndex($context, (int)$aIdProducts[$i]);
        }

        $this->STsuccess = 1;
        return false;
    }

    public function ajaxProcessDeleteProductDecimalUnit()
    {
        $idProduct = Tools::getValue('idp');

        if (!empty($idProduct)) {

            $sw_decimalquantity = SoraposTools::isInstalled('sw_decimalquantity');

            if (!empty($sw_decimalquantity)) {

                $iProduct = new Product((int)$idProduct);
                $iProduct->id_type = 0;
                $iProduct->is_decimal = 0;
                $iProduct->update();
            } else {

                Db::getInstance()->delete('caissepos_decimalproduct', '`id_product`='.(int)$idProduct);
            }

            SoraposSearchIndexer::getInstance()->updateProductToIndex($this->context, (int)$idProduct);

            echo SoraposTools::jsonEncode('1');
        }

        die;
    }

    public function ajaxProcessGetDecimalUnit()
    {
        $idtype = Tools::getValue('idtype');

        if (!empty($idtype)) {

            $iSoraposDecimal = new SoraposDecimal($idtype);

            echo SoraposTools::jsonEncode($iSoraposDecimal);
            die;
        }

        echo SoraposTools::jsonEncode('0');
        die;
    }

    public function ajaxProcessDeleteDecimalUnit()
    {
        $idtype = Tools::getValue('idtype');

        if (!empty($idtype)) {

            $iSoraposDecimal = new SoraposDecimal($idtype);
            $bDelete = $iSoraposDecimal->delete();

            if ($bDelete == true) {
                echo SoraposTools::jsonEncode('1');
                die;
            }
        }

        echo SoraposTools::jsonEncode('0');
        die;
    }
}
