<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */
/**
 * Class AdminSoraCaissePosStorepriceController
 */

/**
 * TODO
 * En mode tous les magasins, vérifier que le prix de chaque produit est dans tous les magasins et qu'il soit le mm
 * + Mettre un message en mode tous les magasins qui dit 'Seul les prix et la tax et la remise de chaque produit communs à tous les magsisns apparaissent dans la liste ci dessous'
 * dans le delete il faudra checker en mode tous les magasins que le prix et la tax et la remise sont communs avant de remove
 */
class AdminSoraCaissePosStorepriceController extends ModuleAdminController
{

    private $mStoreList;
    private $maxAuthorizedMB = 10;
    private $MB              = 1048576;
    private $authorizedExt   = array('csv' => 'excel', 'xls' => 'excel', 'xlsx' => 'excel');
    public $STsuccess;
    public $STJsDef;
    public $bOnlyActiveTax;
    public $errorImportFileName;

    public function __construct()
    {
        parent::__construct();
        
        $this->context   = Context::getContext();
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

        $this->module    = Module::getInstanceByName('soracaissepos');
      
        $this->STsuccess = 0;
        $this->STJsDef   = '';

        /* For PS 1.5 */
        if (!isset($this->context->link)) {
            $this->context->link = new Link();
        }

        if (version_compare(_PS_VERSION_, '1.6.0.0 ', '>')) {
            $this->bootstrap      = true;
            $this->explicitSelect = true;
            $this->allow_export   = false;
        }

        if ((int) Configuration::get('SC_STOREPRICE_ALLTAX', null, 0, 0) == 1) {
            $this->bOnlyActiveTax = false;
        } else {
            $this->bOnlyActiveTax = true;
        }

        $this->mStoreList = SoraposApi::getInstance()->getAvailableStoreList();

        if (!is_array($this->mStoreList)) {
            if (!empty($this->mStoreList)) {
                $this->errors[]   = $this->mStoreList;
                $this->mStoreList = '';
            } else {
                $this->context->smarty->assign(array(
                    'interface_link' => $this->context->link->getAdminLink('AdminSoraCaissePos')
                ));

                $this->errors[] = $this->l('Unable to retrieve store list, you must connect to Sora Caisse POS before retrieve it') .
                $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'soracaissepos/views/templates/admin/noconnect.tpl');
            }
        }
    }

    public function setMedia($isNewTheme = false)
    {
        if (version_compare(_PS_VERSION_, '1.7.5.0 ', '>=')) {
            parent::setMedia($isNewTheme);
        } else {
            parent::setMedia();
        }

        $this->STJsDef = SoraposTools::addJsDef(array(
            'STcurrencyFormat'                      => $this->context->currency->format,
            'STcurrencySign'                        => $this->context->currency->sign,
            'STcurrencyBlank'                       => $this->context->currency->blank,
            'sc_lang_yes_storeprices'               => addslashes($this->l('Yes')),
            'sc_lang_no_storeprices'                => addslashes($this->l('No')),
            'sc_lang_warning_storeprices'           => addslashes($this->l('Warning')),
            'sc_lang_overwrite_storeprices'         => addslashes($this->l('This action will overwrite all store prices of the listed products. Do you want to continue ?')),
            'sc_lang_overwriteallstore_storeprices' => addslashes($this->l('You are in all stores mode. This action will save the prices for all stores and will overwrite the prices already saved for each store. Do you want to continue ?')),
            'sc_lang_duplicate_allstoreprices'      => addslashes($this->l('This action will duplicate all datas from store and overwrite all datas for selected to store. Do you want to continue ?')),
            'sc_lang_delete_allstoreprices'         => addslashes($this->l('This action will delete all datas for your products list. Do you want to continue ?')),
            'sc_storeprice_link'                    => $this->context->link->getAdminLink('AdminSoraCaissePosStoreprice')
        ));

        if (version_compare(_PS_VERSION_, '1.6.0.0', '<')) {
            $this->STJsDef .= SoraposTools::addJsDef(array(
                'token' => Tools::getAdminTokenLite('AdminSoraCaissePosStoreprice')
            ));
        }

        $this->addJS(array(
            _MODULE_DIR_ . $this->module->name . '/views/js/lib/swsimpletabs.js',
            _MODULE_DIR_ . $this->module->name . '/views/js/lib/sweetalert2.min.js',
            _MODULE_DIR_ . $this->module->name . '/views/js/jquery.confirm.js',
            _MODULE_DIR_ . $this->module->name . '/views/js/tools.js',
            _MODULE_DIR_ . $this->module->name . '/views/js/storeprice.js'
        ));

        $this->addCSS(array(
            _MODULE_DIR_ . $this->module->name . '/views/css/storeprice.css',
            _MODULE_DIR_ . $this->module->name . '/views/css/lib/sweetalert2.min.css',
            _MODULE_DIR_ . $this->module->name . '/views/css/lib/swsimpletabs.css',
            _MODULE_DIR_ . $this->module->name . '/views/css/jquery.confirm.css'
        ));

        if (version_compare(_PS_VERSION_, '1.6.0.0', '<')) {
            $this->context->controller->addCSS(_MODULE_DIR_ . $this->module->name . '/views/css/backoffice15.css');
        }
    }

    public function ajaxProcessprepareImport()
    {
        echo SoraposTools::jsonEncode([
            'importerrorfilename' => 'storeprice-import-error-' . time()
        ]);
        die;
    }

    public function ajaxProcessexecuteImport()
    {
        $ext            = Tools::getValue('ext');
        $offset         = (int) Tools::getValue('offset');
        $limit          = (int) Tools::getValue('limit');
        $sErrorFileName = Tools::getValue('ief');
        $idStore        = (int) Tools::getValue('id_store');

        if (empty($ext)) {
            echo SoraposTools::jsonEncode(['error' => $this->l('unable retrieve import file extension')]);
            die;
        }

        if (empty($sErrorFileName)) {
            echo SoraposTools::jsonEncode(['error' => $this->l('unable retrieve import error file')]);
            die;
        }

        if (empty($limit)) {
            echo SoraposTools::jsonEncode(['error' => $this->l('import limit group is not valid')]);
            die;
        }

        $aFileContent = SoraposCoreFileManager::readFile('secure', 'storepriceimport-todo', $ext);

        if (isset($aFileContent['error'])) {
            echo SoraposTools::jsonEncode($aFileContent);
            die;
        }

        if (stripos(SoraposTools::jsonEncode($aFileContent), 'DO NOT RE-IMPORT DATA FROM THIS FILE') !== false) {
            echo SoraposTools::jsonEncode(['error' => $this->l('You cannot use report file for data import')]);
            die;
        }

        $slinesTitle = implode(';', $aFileContent[0]);

        $offset++;
        $aContentToTreat = array_slice($aFileContent, $offset, $limit);

        if (empty($aContentToTreat)) {

            $sPath = _PS_MODULE_DIR_ . $this->module->name . '/secure/log/' . $sErrorFileName . '.csv';

            $bWithError = 0;
            $sSuccess   = $this->l('Import completed successfully');
            if (file_exists($sPath)) {
                $bWithError = 1;
                $sSuccess .= '<br>' . $this->l('By clicking OK error report will be downloaded');
            }
            echo SoraposTools::jsonEncode(['success' => $sSuccess, 'wError' => $bWithError]);
            die;
        }

        $this->executeFileImport($idStore, $aContentToTreat, $slinesTitle, $sErrorFileName);

        echo SoraposTools::jsonEncode(['success' => 1]);
        die;
    }

    private function executeFileImport($idStore, $aContentToTreat, $lineTitles, $sErrorFileName)
    {
        $this->errorImportFileName = $sErrorFileName;
        $idDefaultCurrency         = (int) Configuration::get('PS_CURRENCY_DEFAULT');

        $aReductionTypes = ['amount', 'percentage'];
        $aIgnoreList     = [];

        $idShop = (int) $this->context->shop->id;
        if ($idStore < 0) {
            $aIdStore = array_keys($this->mStoreList);
        } else {
            $aIdStore = [$idStore];
        }

        foreach ($aContentToTreat as $line) {
            $idProduct          = $line[0];
            $idProductAttribute = $line[1];
            // $line[2]; <-- product name not use
            $idTaxRulesGroup    = $line[3];
            $priceTaxIncl       = $line[4];
            $storeReduction     = $line[5];
            $storeReductionType = $line[6];

            if (empty($idProduct)) {
                ppldi(implode(';', $line) . ';' . $this->l('Product ID is not valid, you must choose : %s'), _PS_MODULE_DIR_ . $this->module->name . '/secure/log', 'ppp', $this->errorImportFileName, true, 12, $lineTitles);
                continue;
            }

            if (empty($priceTaxIncl) || (bool) Validate::isPrice($priceTaxIncl) === false) {
                ppldi(implode(';', $line) . ';' . $this->l('Invalid price tax incl'), _PS_MODULE_DIR_ . $this->module->name . '/secure/log', 'ppp', $this->errorImportFileName, true, 12, $lineTitles);
                continue;
            }

            if (!empty($storeReduction) && (bool) Validate::isPrice($storeReduction) === false) {
                ppldi(implode(';', $line) . ';' . $this->l('Invalid reduction'), _PS_MODULE_DIR_ . $this->module->name . '/secure/log', 'ppp', $this->errorImportFileName, true, 12, $lineTitles);
                continue;
            }

            if ($storeReduction > 0 && !in_array($storeReductionType, $aReductionTypes)) {
                ppldi(implode(';', $line) . ';' . sprintf($this->l('Reduction type is not valid, you must choose : %s'), implode(' ' . $this->l('or') . ' ', $aReductionTypes)), _PS_MODULE_DIR_ . $this->module->name . '/secure/log', 'ppp', $this->errorImportFileName, true, 12, $lineTitles);
                continue;
            }

            foreach ($aIdStore as $id_store) {
                if (in_array($idProduct . '-' . $idProductAttribute, $aIgnoreList)) {
                    break;
                }
                if ($priceTaxIncl > 0) {
                    $aTaxCollection = SoraposProduct::getTaxesCollection((int) $idTaxRulesGroup, $this->bOnlyActiveTax);

                    if (empty($aTaxCollection)) {
                        ppldi(implode(';', $line) . ';' . $this->l('invalid tax rule'), _PS_MODULE_DIR_ . $this->module->name . '/secure/log', 'ppp', $this->errorImportFileName, true, 12, $lineTitles);
                        if (!in_array($idProduct . '-' . $idProductAttribute, $aIgnoreList)) {
                            $aIgnoreList[] = $idProduct . '-' . $idProductAttribute;
                        }
                        continue;
                    }

                    $priceTaxExcl = SoraposProduct::calculatePrice($priceTaxIncl, $aTaxCollection, 'excl');
                    $specific     = (float) ($storeReductionType == "percentage" && $storeReduction > 0 ? $storeReduction / 100 : $storeReduction);

                    $sql = 'REPLACE INTO `' . _DB_PREFIX_ . 'caissepos_store_price`
                            (`id_store`, `id_shop`,`id_product`,`id_product_attribute`,`id_currency`,`id_tax_rules_group`,`tax_collection`,`price`,`specific`,`specific_type`)
                            VALUES (' . (int) $id_store . ', ' . (int) $idShop . ',' . (int) $idProduct . ', ' . (int) $idProductAttribute . ', ' . (int) $idDefaultCurrency . ','
                    . '' . (int) $idTaxRulesGroup . ', "' . pSQL(serialize(current($aTaxCollection))) . '",
                        ' . (float) $priceTaxExcl . ', ' . Tools::ps_round($specific, 6) . ', "' . pSQL($storeReductionType) . '");';

                    Db::getInstance()->Execute($sql);
                }
            }
        }
    }

    public function postProcess()
    {
        
        if (Tools::getValue('storepriceexfile')) {
            SoraposCoreFileManager::getDownloadProcess('secure/resources', Tools::getValue('storepriceexfile'), 'csv');
        }

        if (Tools::isSubmit('submitImportStorePrices')) {

            if (!Tools::getValue('storeimport')) {
                $this->errors[] = $this->l('You must choose store before import data');
                return false;
            }

            $idStore = (int) Tools::getValue('storeimport');

            if (isset($_FILES['ST_IMPORT_FILE']['tmp_name']) && !empty($_FILES['ST_IMPORT_FILE']['tmp_name']) &&
                isset($_FILES['ST_IMPORT_FILE']['name']) && !empty($_FILES['ST_IMPORT_FILE']['name']) &&
                isset($_FILES['ST_IMPORT_FILE']['size']) && !empty($_FILES['ST_IMPORT_FILE']['size'])) {

                if (($_FILES['ST_IMPORT_FILE']['size'] / $this->MB) > $this->maxAuthorizedMB) {
                    $this->errors[] = sprintf(
                        $this->l('File too big, the maximum size allowed is %s MB'), $this->maxAuthorizedMB
                    );
                    return false;
                } else {
                    $ext = Tools::strtolower(pathinfo($_FILES['ST_IMPORT_FILE']['name'], PATHINFO_EXTENSION));

                    if (array_key_exists($ext, $this->authorizedExt)) {

                        $this->deleteTodoFiles();

                        $sFileUri = _PS_MODULE_DIR_ . $this->module->name . '/secure/storepriceimport-todo.' . $ext;

                        if (!move_uploaded_file($_FILES['ST_IMPORT_FILE']['tmp_name'], $sFileUri)) {
                            $this->errors[] = $this->l('Upload fail');
                            return false;
                        } else {
                            if (Tools::getValue('delete_all_data')) {
                                $sWhere = '';
                                if ((int) $idStore > 0) {
                                    $sWhere = 'id_store = ' . $idStore;
                                }
                                Db::getInstance()->delete('caissepos_store_price', $sWhere);
                            }

                            Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminSoraCaissePosStoreprice') . '&goimport=1&ext=' . $ext . '&s=' . $idStore);
                            exit;
                        }
                    } else {
                        $this->errors[] = $this->l('Unauthorized file extension');
                        return false;
                    }
                }
            } else {
                $this->errors[] = $this->l('You must select file before Start import');
                return false;
            }
        }

        if (Tools::isSubmit('submitDuplicateStorePrice')) {

            if (!Tools::getValue('fromstore')) {
                $this->errors[] = $this->l('You must choose from store for duplicate all prices');
                return false;
            }

            if (!Tools::getValue('tostore')) {
                $this->errors[] = $this->l('You must choose to store for duplicate all prices');
                return false;
            }

            if ((int) Tools::getValue('fromstore') == (int) Tools::getValue('tostore')) {
                $this->errors[] = $this->l('From store and To store must be different');
                return false;
            }

            $bDuplicate = $this->duplicateStoreData(Tools::getValue('fromstore'), Tools::getValue('tostore'));

            if ($bDuplicate == true) {
                Tools::redirectAdmin($this->context->link->getAdminLink('AdminSoraCaissePosStoreprice') . '&conf=4');
                return false;
            }
        } elseif (Tools::isSubmit('submitSearchStorePrice') || Tools::isSubmit('submitStorePrice')) {
            if (Tools::isSubmit('submitStorePrice')) {
                $this->setStorePrice();
            }

            $this->resetPostProductList();

            if (!Tools::getValue('searchbystore')) {
                $this->errors[] = $this->l('You must choose store for manage store prices');
                return false;
            } else {
                $aResults = SoraposProduct::getPsProductByKeyword(Tools::getValue('searchbykeyword'), Tools::getValue('searchbysupplier'), Tools::getValue('searchbycategory'));

                if (!empty($aResults)) {
                    $aProducts = array();
                    foreach ($aResults as $p) {
                        $aId         = explode('-', $p);
                        $aProducts[] = $this->getProductDetail((int) $aId[0], (int) $aId[1]);
                    }

                    $this->context->smarty->assign(array(
                        'aProducts' => $aProducts
                    ));
                } else {
                    $this->errors[] = $this->l('No result for this search');
                    return false;
                }
            }
        }

        return parent::postProcess();
    }

    private function deleteTodoFiles()
    {
        foreach ($this->authorizedExt as $k => $v) {
            if (file_exists(_PS_MODULE_DIR_ . $this->module->name . '/secure/storepriceimport-todo.' . $k)) {
                unlink(_PS_MODULE_DIR_ . $this->module->name . '/secure/storepriceimport-todo.' . $k);
            }
        }
    }

    public function renderList()
    {
        if (!empty($this->errors)) {
            return false;
        }

        if (!SoraposTools::isMd5(Configuration::get('SC_COM_KEY'))) {
            $this->context->smarty->assign(array(
                'interface_link' => $this->context->link->getAdminLink('AdminSoraCaissePos')
            ));

            $this->errors[] = $this->l('You must connect to Sora Caisse POS at least once before use Store Price') .
            $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'soracaissepos/views/templates/admin/noconnect.tpl');
            return false;
        }

        if ((int) Tools::getValue('dlreport') == 2 && Tools::getValue('rfn')) {
            SoraposCoreFileManager::getDownloadProcess('log', Tools::getValue('rfn'), 'csv');
        }

        if (file_exists(_PS_MODULE_DIR_ . $this->module->name . '/secure/resources/storeprice-example-' . $this->context->language->iso_code . '.csv')) {
            $sExampleFileURI = '&storepriceexfile=storeprice-example-' . $this->context->language->iso_code;
        } else {
            $sExampleFileURI = '&storepriceexfile=storeprice-example-en';
        }

        $this->context->smarty->assign(array(
            'sc_storeprice_link' => $this->context->link->getAdminLink('AdminSoraCaissePosStoreprice'),
            'id_shop'            => $this->context->shop->id,
            'success'            => (int) $this->STsuccess,
            'PS_VERSION'         => Tools::substr(_PS_VERSION_, 0, 3),
            'swVersion'          => (version_compare(_PS_VERSION_, '1.6.0.0', '<') ? 1 : 0),
            'aCategories'        => SoraposCategories::getInstance()->getCategories(array(
                'id_shop' => $this->context->shop->id,
                'id_lang' => $this->context->language->id
            )),
            'aSuppliers'         => $this->getSupplierList(),
            'aStores'            => $this->mStoreList,
            'aTaxes'             => SoraposProduct::getTaxesCollection(null, $this->bOnlyActiveTax),
            'currency_sign'      => $this->context->currency->sign,
            'img_loading_import' => _MODULE_DIR_ . $this->module->name . '/views/img/loading.gif',
            'examplefile_link'   => $sExampleFileURI
        ));

        return $this->STJsDef .
        $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'soracaissepos/views/templates/admin/storeprice.tpl');
    }

    private function getSupplierList()
    {
        $iSupplier = new Supplier();

        return $iSupplier->getSuppliers();
    }

    private function getProductDetail($idProduct, $idProductAttribute)
    {
        $iCombination         = $sAttributeName         = '';
        $aEcotaxTaxCollection = array();

        $iProduct      = new Product($idProduct);
        $aConfigEcotax = Configuration::getMultiple(array('PS_USE_ECOTAX', 'PS_ECOTAX_TAX_RULES_GROUP_ID'));

        if ($aConfigEcotax['PS_USE_ECOTAX'] == 1 && $aConfigEcotax['PS_ECOTAX_TAX_RULES_GROUP_ID'] > 0) {
            $aEcotaxTaxCollection = SoraposProduct::getTaxesCollection($aConfigEcotax['PS_ECOTAX_TAX_RULES_GROUP_ID'], $this->bOnlyActiveTax);
        }

        if ($idProductAttribute > 0) {
            $aAttributeName = $iProduct->getAttributeCombinationsById($idProductAttribute, $this->context->language->id);

            foreach ($aAttributeName as $n) {
                $sAttributeName .= $n['attribute_name'] . ' ';
            }

            $sAttributeName = rtrim($sAttributeName);
            $sAttributeName = ' ' . $sAttributeName;

            $iCombination = new Combination($idProductAttribute);

            $wholesale  = $iCombination->wholesale_price;
            $ean13      = $iCombination->ean13;
            $Creference = $iCombination->reference;
            $Preference = $iProduct->reference;
        } else {
            $wholesale  = $iProduct->wholesale_price;
            $ean13      = $iProduct->ean13;
            $Preference = $iProduct->reference;
        }

        $sSupplierName       = Supplier::getNameById($iProduct->id_supplier);
        $aSupplierInfo       = Supplier::getProductInformationsBySupplier($iProduct->id_supplier, $idProduct, $idProductAttribute);
        $Psupplier_reference = $aSupplierInfo['product_supplier_reference'];

        $ecotaxHT  = ($idProductAttribute > 0 && !empty($iCombination->ecotax) ? $iCombination->ecotax : $iProduct->ecotax);
        $ecotaxTTC = (!empty($aEcotaxTaxCollection) ? SoraposProduct::calculatePrice($ecotaxHT, $aEcotaxTaxCollection) : $ecotaxHT);

        $SpecificPrice = array();

        $priceWr  = sprintf('%.2f', Product::getPriceStatic($idProduct, true, $idProductAttribute, 2, null, false, true, 1, false, null, null, null, $SpecificPrice));
        $priceWnr = sprintf('%.2f', Product::getPriceStatic($idProduct, true, $idProductAttribute, 2, null, false, false, 1, false, null, null, null, $SpecificPrice));

        $reduction       = '--';
        $reductionAmount = 0;
        $reductionType   = '';
        if (isset($SpecificPrice['reduction']) && isset($SpecificPrice['reduction_type'])) {
            $reductionType = $SpecificPrice['reduction_type'];

            if ($SpecificPrice['reduction_type'] == 'percentage') {
                $reductionAmount = $SpecificPrice['reduction'] * 100;
                $reduction       = sprintf('%.2f', ($reductionAmount), 2) . ' %';
            } else {
                $reductionAmount = $SpecificPrice['reduction'];
                $reduction       = SoraposTools::displayPrice($reductionAmount);
            }
        }

        $searchbystore = (int) Tools::getValue('searchbystore');

        if ($searchbystore < 0) {
            $searchbystore = abs($searchbystore);
        }

        $aProduct = array(
            'id_product'           => (int) $idProduct,
            'id_product_attribute' => (int) $idProductAttribute,
            'id_tax_rules_group'   => (int) $iProduct->id_tax_rules_group,
            'image'                => SoraposProduct::getImageByProductId($idProduct, $idProductAttribute, null, $iProduct->link_rewrite[$this->context->language->id], $this->context),
            'name'                 => $iProduct->name[$this->context->language->id] . $sAttributeName,
            'supplier_name'        => (!empty($sSupplierName) ? $sSupplierName : '--'),
            'supplier_reference'   => (!empty($Psupplier_reference) ? $Psupplier_reference : '--'),
            'reference'            => ($idProductAttribute > 0 && !empty($Creference) ? $Creference : (!empty($Preference) ? $Preference : '--')),
            'wholesale_price'      => sprintf('%.2f', $wholesale),
            'price_wr'             => $priceWr,
            'price_wnr'            => $priceWnr,
            'reduction'            => $reduction,
            'reduction_amount'     => sprintf('%.2f', $reductionAmount, 2),
            'reduction_type'       => $reductionType,
            'ecotax'               => $ecotaxTTC,
            'ean13'                => $ean13,
            'bo_link'              => $this->context->link->getAdminLink('AdminProducts') . '&id_product=' . (int) $idProduct . '&updateproduct',
            'storeprices'          => SoraposProduct::getStorePrice($idProduct, $idProductAttribute, $searchbystore, (int) $this->context->shop->id)
        );

        unset($iProduct);
        unset($iCombination);
        return $aProduct;
    }

    private function duplicateStoreData($storeForm, $storeTo)
    {
        $db = Db::getInstance();

        $sql = 'SELECT COUNT(`id_store`)
                FROM `' . _DB_PREFIX_ . 'caissepos_store_price`
                WHERE `id_store` = ' . (int) $storeForm;

        $totalInStore = (int) $db->getValue($sql);

        if (empty($totalInStore)) {
            $this->errors[] = $this->l('Unable to duplicate datas. Datas does not exists in from store');
            return false;
        }

        $db->delete('caissepos_store_price', 'id_store = ' . (int) $storeTo);

        $sql = 'INSERT INTO `' . _DB_PREFIX_ . 'caissepos_store_price`
                (`id_store`, `id_shop`, `id_product`, `id_product_attribute`, `id_currency`, `id_tax_rules_group`, `tax_collection`, `price`, `specific`, `specific_type`)
                SELECT ' . (int) $storeTo . ' AS `id_store`, `id_shop`,`id_product`,`id_product_attribute`,`id_currency`,`id_tax_rules_group`,`tax_collection`,
                `price`,`specific`,`specific_type` FROM `' . _DB_PREFIX_ . 'caissepos_store_price` WHERE `id_store` = ' . (int) $storeForm;

        $db->Execute($sql);

        return true;
    }

    private function resetPostProductList()
    {
        /* unset POST vars from product list before search new results */
        if (Tools::getValue('storetaxrulegroup')) {
            unset($_POST['storetaxrulegroup']);
        }

        if (Tools::getValue('storepricetaxincl')) {
            unset($_POST['storepricetaxincl']);
        }

        if (Tools::getValue('storepricereduction')) {
            unset($_POST['storepricereduction']);
        }

        if (Tools::getValue('storepricereductiontype')) {
            unset($_POST['storepricereductiontype']);
        }

        if (Tools::getValue('storepriceidproduct')) {
            unset($_POST['storepriceidproduct']);
        }

        if (Tools::getValue('storepriceidproductattribute')) {
            unset($_POST['storepriceidproductattribute']);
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

    private function setStorePrice()
    {

        $this->STsuccess = 0;
        $idStore         = (int) Tools::getValue('searchbystore');

        if ($idStore < 0) {
            $aIdStore = array_keys($this->mStoreList);
        } else {
            $aIdStore = [$idStore];
        }

        $idShop               = (int) $this->context->shop->id;
        $aIdProducts          = Tools::getValue('storepriceidproduct');
        $aIdProductAttributes = Tools::getValue('storepriceidproductattribute');
        $aIdTaxRulesGroups    = Tools::getValue('storetaxrulegroup');
        $aPriceTaxIncl        = Tools::getValue('storepricetaxincl');
        $aReduction           = Tools::getValue('storepricereduction');
        $aReductionType       = Tools::getValue('storepricereductiontype');

        foreach ($aIdStore as $id_store) {
            for ($i = 0; $i < count($aIdProducts); $i++) {
                if ($aPriceTaxIncl[$i] > 0 || !empty($aIdTaxRulesGroups[$i])) {
                    $aTaxCollection = SoraposProduct::getTaxesCollection((int) $aIdTaxRulesGroups[$i], $this->bOnlyActiveTax);

                    $priceTaxExcl = SoraposProduct::calculatePrice($aPriceTaxIncl[$i], $aTaxCollection, 'excl');

                    $specific = (float) ($aReductionType[$i] == "percentage" && $aReduction[$i] > 0 ? $aReduction[$i] / 100 : $aReduction[$i]);

                    $sql = 'REPLACE INTO `' . _DB_PREFIX_ . 'caissepos_store_price`
                    (`id_store`, `id_shop`,`id_product`,`id_product_attribute`,`id_currency`,`id_tax_rules_group`,`tax_collection`,`price`,`specific`,`specific_type`)
                    VALUES (' . (int) $id_store . ', ' . (int) $idShop . ',' . (int) $aIdProducts[$i] . ', ' . (int) $aIdProductAttributes[$i] . ', ' . (int) $this->context->currency->id . ','
                    . '' . (int) $aIdTaxRulesGroups[$i] . ', "' . pSQL(serialize(current($aTaxCollection))) . '",
                        ' . (float) $priceTaxExcl . ', ' . Tools::ps_round($specific, 6) . ', "' . pSQL($aReductionType[$i]) . '");';

                    Db::getInstance()->Execute($sql);
                }
            }
        }

        $this->STsuccess = 1;
        return false;
    }

    public function ajaxProcessDeleteAllProductStorePricesForResults()
    {
        if (Tools::getValue('plist') && Tools::getValue('idst') && Tools::getValue('ids')) {
            $aProduct = explode('|', trim(Tools::getValue('plist'), '|'));

            if (!empty($aProduct)) {

                $idStore       = (int) Tools::getValue('idst');
                $aJsonProducts = [];

                foreach ($aProduct as $p) {
                    $aP = explode('-', $p);
                    $this->deleteStorePriceProduct($idStore, Tools::getValue('ids'), $aP[0], $aP[1]);
                    $aJsonProducts[] = $aP;
                }

                echo SoraposTools::jsonEncode($aJsonProducts);
                die;
            }

            echo SoraposTools::jsonEncode('0');
            die;
        }
    }

    public function ajaxProcessDeleteProductStorePrice()
    {
        if (Tools::getValue('idp') && Tools::getValue('idst') && Tools::getValue('ids')) {
            $idStore = (int) Tools::getValue('idst');
            $this->deleteStorePriceProduct($idStore, Tools::getValue('ids'), Tools::getValue('idp'), Tools::getValue('ida'));
            echo SoraposTools::jsonEncode('1');
        }
        die;
    }

    private function deleteStorePriceProduct($idStore, $id_shop, $id_product, $id_product_attribute)
    {
        if ($idStore < 0) {
            $aIdStore = array_keys($this->mStoreList);
        } else {
            $aIdStore = [$idStore];
        }

        foreach ($aIdStore as $id_store) {

            $sWhere = 'id_product = ' . (int) $id_product .
            ' AND id_product_attribute = ' . (int) $id_product_attribute .
            ' AND id_store = ' . (int) $id_store .
            ' AND id_shop = ' . (int) $id_shop;
            Db::getInstance()->delete('caissepos_store_price', $sWhere);
        }
    }
}
