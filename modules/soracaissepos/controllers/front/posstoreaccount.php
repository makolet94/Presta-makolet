<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoracaisseposPosstoreaccountModuleFrontController
 */
class SoracaisseposPosstoreaccountModuleFrontController extends ModuleFrontController
{
    public $moduleInstance;
    public $moduleTplDir;

    public function __construct()
    {
        $this->auth                 = true;
        $this->display_column_left  = false;
        $this->display_column_right = false;
        parent::__construct();

        if (!Configuration::get('SC_DOCUMENT_CUST')) {
            Tools::redirect('index.php?controller=authentication' . ($this->authRedirection ? '&back=' . $this->authRedirection : ''));
        }

        $this->context        = Context::getContext();
        $this->moduleInstance = Module::getInstanceByName('soracaissepos');
    }

    public function setMedia($isNewTheme = false)
    {
        if (version_compare(_PS_VERSION_, '1.7.0', '>=')) {
            parent::setMedia($isNewTheme);
        } else {
            parent::setMedia();
        }
        $this->addJqueryPlugin(array('fancybox', 'footable', 'footable-sort'));
        $this->addCSS(_MODULE_DIR_ . 'soracaissepos/views/css/front/customer-account.css');
        $this->addJS(_MODULE_DIR_ . 'soracaissepos/views/js/customer-account.js');
    }

    public function initContent()
    {
        if (Tools::getValue('ajax')) {
            $action = Tools::getValue('action');
            if (!empty($action) && method_exists($this, 'ajaxProcess' . $action)) {
                echo json_encode($this->{'ajaxProcess' . $action}());
                die;
            }
        }

        parent::initContent();

        if (Tools::getValue('dldoc') && Tools::getValue('doc')) {

            $docKey = SoraposCustomerDocument::getDocumentKeysById(strrev(Tools::getValue('doc')), $this->context->customer->id, Tools::getValue('dldoc'), $this->context->shop->id);
            if (!empty($docKey)) {
                $mRes = SoraposCustomerDocument::getCustomerDocument($this->context->customer->id, Tools::getValue('dldoc'), $docKey);

                if (is_array($mRes)) {
                    if (isset($mRes['error']) && !empty($mRes['error'])) {
                        $this->errors[] = $mRes['error'];
                    } else {
                        $this->errors[] = $this->module->l('Error, unable retrieve document');
                    }
                } else {
                    if (Tools::getValue('view')) {
                        SoraposCustomerDocument::displayPDFfromRaw($mRes, $docKey['document_name']);
                    } else {
                        SoraposCustomerDocument::downloadPDF($mRes, $docKey['document_name']);
                    }
                }
            } else {
                $this->errors[] = $this->module->l('Document not found');

            }
        }

        $this->context->smarty->assign([
            'tpl_dir' => _PS_THEME_DIR_
        ]);

        if (version_compare(_PS_VERSION_, '1.7.0', '>=')) {
            $this->getBreadcrumbLinks();

            $this->moduleTplDir = 'module:soracaissepos/views/templates/front/';
        } else {
            $this->moduleTplDir = 'ps16/';
        }

        if (!empty($this->errors)) {
            return $this->setTemplate($this->moduleTplDir . 'alert.tpl');
        }

        $aPurchases = SoraposCustomerDocument::getDocumentPresenterByCustomerId($this->context);

        $this->context->smarty->assign([
            'PS_VERSION' => _PS_VERSION_,
            'aPurchases' => $aPurchases
        ]);

        return $this->setTemplate($this->moduleTplDir . 'posstoreaccount.tpl');
    }

    public function postProcess()
    {
        parent::postProcess();
    }

    /**
     * Get bredcrumb for PrestaShop 1.7
     */
    public function getBreadcrumbLinks()
    {
        $breadcrumb            = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = $this->addMyAccountToBreadcrumb();
        $breadcrumb['links'][] = [
            'title' => $this->module->l('My store purchases'),
            'url'   => $this->context->link->getModuleLink('soracaissepos', 'posstoreaccount')
        ];

        return $breadcrumb;
    }

    public function ajaxProcessIsSoraCaissePosDocument()
    {
        $sDoc = Tools::getValue('data');

        if (!empty($sDoc)) {
            $aDoc = json_decode($sDoc, true);
            if (!empty($aDoc)) {
                if (isset($aDoc['pmnt']) && !empty($aDoc['pmnt'])) {

                    $aDoc['pmnt'] = explode(',', $aDoc['pmnt']);

                    $sql = 'SELECT d.document_name AS id
                    FROM (';
                    $unions = [];
                    foreach ($aDoc['pmnt'] as $docId) {
                        $unions[] = "SELECT '$docId' AS document_name";
                    }
                    $sql .= implode(' UNION ALL ', $unions);
                    $sql .= ') AS v
                    LEFT JOIN `'._DB_PREFIX_.'caissepos_customer_document` d ON v.document_name = d.document_name';

                    $aRes = Db::getInstance()->executeS($sql);

                    if (!empty($aRes)) {
                        return $aRes;
                    }

                    return '';
                }
            }
        }
    }
}
