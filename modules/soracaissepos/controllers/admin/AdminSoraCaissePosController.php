<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class AdminSoraCaissePosController
 */
class AdminSoraCaissePosController extends ModuleAdminController
{
    protected $clientURL;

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

        $this->lite_display = true;
        $this->bootstrap = false;
        $this->explicitSelect = true;
        $this->allow_export = false;
        $this->lang = true;
       

        $sUrl = SoraposConfiguration::get('SC_WEBSERVICE_URL');

        if (!empty($sUrl)) {
            $this->clientURL = $sUrl;
        } else {
            $this->clientURL = $this->context->shop->domain.$this->context->shop->physical_uri;
        }
    }

    public function renderList()
    {
        parent::initHeader();

        $sUrlAPI = SoraposApi::getInstance()->getPORTALUrl();
        $sEmployee = $this->context->employee->email;
        $sKey = Configuration::get('SC_COM_KEY');

        if (!empty($sKey) && !empty($sEmployee)) {
            $ws = new SoraposRestServer2();
            $ws->start('bf6f3147ffbccf8d6ee10ac83f816794');

            $sUrlAPI .= '&logco='.urlencode($ws->encryptWS($sKey.'|'.$this->context->employee->email.
                        '|'.date('Y-m-d').'|'.Tools::substr($this->clientURL, 0, -1)));
        }
        Tools::redirectAdmin($sUrlAPI);
        die;
    }

    public function renderView()
    {
        return $this->renderList();
    }

    public function renderForm()
    {
        return $this->renderList();
    }
}
