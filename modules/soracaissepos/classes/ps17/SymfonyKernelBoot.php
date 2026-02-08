<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

global $kernel;

if (is_null($kernel)) {

    //if (Tools::getValue('fc') == 'module' && Tools::getValue('module') == 'soracaissepos' && Tools::getValue('controller') == 'application') {
        if (file_exists(_PS_ROOT_DIR_.'/app/AppKernel.php')) {
            require_once _PS_ROOT_DIR_.'/app/AppKernel.php';
            $env = _PS_MODE_DEV_ ? 'dev' : 'prod';
            $debug = _PS_MODE_DEV_ ? true : false;

            $kernel = new \AppKernel($env, $debug);
            $kernel->boot();
        }
   // }
}
