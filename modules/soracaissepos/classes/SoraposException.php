<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposException
 */
class SoraposException extends Exception
{

    public function Message()
    {
        $ScModule = Module::getInstanceByName('soracaissepos');

        $sDate = date('Y-m-d H:i:s');

        $sMessage = '<style>
            #scException{font-family: Verdana; font-size: 14px}
            #scException h2{color: #F20000}
            #scException p{padding-left: 20px}
            #scException a{font-size: 12px; color: #000000}
            #scException p.message{color:#F20000;font-weight:bold;}
            #scException h4{color:#F20000;font-weight:bold;margin-bottom:0;}
        </style>';

        $sMessage .= '<div id="scException">';
        $sMessage .= '<h2>[SORA CAISSE Connector Exception]</h2>';
        $sMessage .= '<h4>['.$sDate.']</h4>';
        $sMessage .= '<h4>['.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'].']';
        $sMessage .= '<p class="message">'.$this->message.'</p>';
        $sMessage .= '<br /><a href="https://www.sora-caisse.com/" target="_blank" title="';
        $sMessage .= $ScModule->l('Contact Sora Caisse Team', Tools::strtolower(__CLASS__)).'">';
        $sMessage .= $ScModule->l('Click here for contact Sora Caisse Team', Tools::strtolower(__CLASS__)).'</a>';
        $sMessage .= '</div>';

        $this->log($this->message, '[CRITICAL] SORA CAISSE Exception', $sDate);

        return $sMessage;
    }

    public function jsonMessage()
    {
        $this->log($this->message, '[CRITICAL] SORA CAISSE Exception from json', date('Y-m-d H:i:s'));

        return false;
    }

    public function log($sMessage, $sType, $sDate = null)
    {
        if ($sDate == null) {
            $sDate = date('Y-m-d H:i:s');
        }

        $sHeader = $sType.' - ['.$sDate.'] - ['.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'].'] - ';

        $file = @fopen(_PS_MODULE_DIR_."soracaissepos/secure/log/exception_".date('Y-m-d').".txt", "a+");
        @fwrite($file, $sHeader.$sMessage."|\n\n");
        @fclose($file);
    }
}
