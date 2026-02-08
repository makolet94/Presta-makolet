<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class AdminSoraCaissePosSettingsController
 */
class AdminSoraCaissePosSettingsController extends ModuleAdminController
{

    public function __construct()
    {
        parent::__construct();
        Tools::redirectAdmin(Context::getContext()->link->getAdminLink('AdminModules').'&configure=soracaissepos');
    }
}
