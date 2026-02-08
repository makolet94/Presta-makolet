<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoracaisseposCronModuleFrontController
 */
class SoracaisseposCronModuleFrontController extends ModuleFrontController
{

    public $context;
    public $token;
    public $scposmodule;

    public function __construct()
    {
        $this->auth = false;
        parent::__construct();

        $this->context     = Context::getContext();
        $this->scposmodule = Module::getInstanceByName('soracaissepos');
        $this->token       = Configuration::getGlobalValue('SC_CRON_TOKEN');
    }

    public function initContent()
    {
        if ($this->token == Tools::getValue('token')) {
            if (Tools::getValue('method')) {
                $method = Tools::getValue('method');
                if (method_exists($this, $method)) {
                    $this->{$method}();
                }
            }
        }
        Tools::redirect('404');
        exit;
    }

    protected function indexProducts()
    {

        $idShop   = (int) Tools::getValue('id_shop');
        $shoplist = Tools::getValue('shoplist');

        if (empty($idShop)) {
            // On index toutes les boutiques
            if (empty($shoplist)) {
                $aShopList = SoraposCoreLicence::getShopListByEcomKeys();

                if (empty($aShopList)) {
                    SoraPosTools::returnAjax(['type' => 'error', 'message' => $this->l('No shop found')]);
                }

                $idShop = $aShopList[0]['shopid'];
                array_shift($aShopList);

                if (!empty($aShopList)) {
                    foreach ($aShopList as $s) {
                        $aS[] = $s['shopid'];
                    }

                    $shoplist = implode(',', $aS);
                }
            }
        }

        $sLimitEnd = (int) Tools::getValue('limit');

        if (empty($sLimitEnd)) {
            SoraPosTools::returnAjax(['type' => 'error', 'message' => $this->l('Required parameter is missing')]);
        }

        $sLimitStart = (int) Tools::getValue('offset');
        $bRetrieve   = (bool) Tools::getValue('retrieve');
        $bOnlyDefaultLang = (bool) Configuration::get('SC_DEFAULT_SHOP_LANG');

        $bClear = false;
        if ($bRetrieve == false && $sLimitStart == 0) {
            $bClear = true;
        }

        $idProduct          = (int) Tools::getValue('id_product');
        $idProductAttribute = (int) Tools::getValue('id_product_attribute');

        if ($idProduct == 0) {
            $idProduct = null;
        }
        if ($idProductAttribute == 0) {
            $idProductAttribute = null;
        }

        $aResult = SoraposSearchIndexer::getInstance()->setProductsToIndex($idShop, $bClear, $bRetrieve, $sLimitStart, $sLimitEnd, $bOnlyDefaultLang, true, $idProduct, $idProductAttribute);

        if ($aResult['state'] == 'next') {
            $aP = [
                'method'   => 'indexProducts',
                'offset'   => ($sLimitStart + $sLimitEnd),
                'limit'    => $sLimitEnd,
                'token'    => $this->token,
                'retrieve' => (int) $bRetrieve,
                'id_shop'  => $idShop
            ];

            if (!empty($idProduct)) {
                $aP['id_product'] = $idProduct;
            }
            if ($idProductAttribute == 0) {
                $aP['id_product_attribute'] = $idProductAttribute;
            }
            if ($idProductAttribute == 0) {
                $aP['shoplist'] = $shoplist;
            }

            $redirectURL = $this->context->link->getModuleLink('soracaissepos', 'cron', $aP);

            Tools::redirect($redirectURL);
        } elseif ($aResult['state'] == 'finish') {
            if (!empty($shoplist)) {

                $aShopList = explode(',', $shoplist);
                $idShop    = $aShopList[0];
                array_shift($aShopList);

                if (!empty($aShopList)) {
                    $shoplist = implode(',', $aShopList);
                } else {
                    $shoplist = '';
                }

                $aP = [
                    'method'   => 'indexProducts',
                    'offset'   => 0,
                    'limit'    => $sLimitEnd,
                    'token'    => $this->token,
                    'retrieve' => (int) $bRetrieve,
                    'id_shop'  => $idShop
                ];

                if (!empty($shoplist)) {
                    $aP['shoplist'] = $shoplist;
                }

                $redirectURL = $this->context->link->getModuleLink('soracaissepos', 'cron', $aP);

                Tools::redirect($redirectURL);
            } else {
                SoraPosTools::returnAjax(['type' => 'success', 'message' => $this->l('Indexation finished')]);
            }
        }
    }
}
