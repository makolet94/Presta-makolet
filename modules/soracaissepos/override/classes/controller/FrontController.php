<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class Override FrontController
 */
class FrontController extends FrontControllerCore
{

    protected function displayMaintenancePage()
    {
        if ($this->maintenance == true || !(int) Configuration::get('PS_SHOP_ENABLE')) {
            $this->maintenance = true;

            $allowed_ips = array_map('trim', explode(',', Configuration::get('PS_MAINTENANCE_IP')));

            if (version_compare(_PS_VERSION_, '8.0.0', '>')) {
                $inarray = \Symfony\Component\HttpFoundation\IpUtils::checkIp(Tools::getRemoteAddr(), $allowed_ips);
            } else {
                $inarray = in_array(Tools::getRemoteAddr(), $allowed_ips);
            }

            if (!$inarray) {

                if (Tools::getValue('fc') == 'module' &&
                    Tools::getValue('module') == 'soracaissepos' &&
                    ((Tools::getValue('controller') == 'application' && Tools::getValue('ws')) ||
                        Tools::getValue('controller') == 'cron'
                    )) {
                    return '';
                } else {
                    parent::displayMaintenancePage();
                }
            }
        }
    }
}
