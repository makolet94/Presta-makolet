<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposMail
 */
class SoraposMail
{

    public static function sendMail($aEmail, $sTplName, $idShop, $idLang, $aTplVars = array(), $aFileAttachment = array(), $sMailSender = '', $sModuleMailDir = null)
    {
        $iLanguage = new Language($idLang);

        if (empty($iLanguage->iso_code)) {

            return false;
        }

        if (empty($sModuleMailDir)) {
            $sModuleMailDir = _PS_MODULE_DIR_.'soracaissepos/mails/';
        }

        $sMailDir = false;
        if (file_exists($sModuleMailDir.$iLanguage->iso_code.'/'.$sTplName.'.txt') &&
            file_exists($sModuleMailDir.$iLanguage->iso_code.'/'.$sTplName.'.html')) {

            $sMailDir = $sModuleMailDir;
        } elseif (file_exists($sModuleMailDir.'en/'.$sTplName.'.txt') &&
            file_exists($sModuleMailDir.'en/'.$sTplName.'.html')) {

            $sMailDir = $sModuleMailDir;
        }

        if (!empty($sMailDir)) {

            $aConfig = Configuration::getMultiple(array('PS_SHOP_NAME', 'PS_SHOP_EMAIL'), null, null, $idShop);

            if (empty($sMailSender)) {
                $sMailSender = $aConfig['PS_SHOP_EMAIL'];
            }

            $aTplVars['{shop_name}'] = $aConfig['PS_SHOP_NAME'];
            $aTplVars['{date}'] = date('Y-m-d H:i:s');

            if (!is_array($aEmail)) {

                return false;
            }

            $fileAttachment = null;

            if (!empty($aFileAttachment)) {

                $fileAttachment = array();

                foreach ($aFileAttachment as $a) {

                    if (!empty($a['filecontent'])) {

                        $fileAttachment[] = array(
                                'content' => $a['filecontent'],
                                'name' => $a['name'],
                                'mime' => self::getMimeType($a['filename']),
                        );
                    }
                }
            }

            $bMailhookModule = false;
            if (SoraposTools::isInstalled('mailhook')) {
                if (method_exists(new Mail(), 'sendMailWithoutHook')) {
                    $bMailhookModule = true;
                }
            }

            foreach ($aEmail as $m) {

                if (Validate::isEmail($m['email'])) {

                    $aTplVars['{email}'] = $m['email'];

                    if ($bMailhookModule == true) {
                        Mail::sendMailWithoutHook($idLang, $sTplName, $m['subject'], $aTplVars, trim($m['email']), null, $sMailSender, $aConfig['PS_SHOP_NAME'], $fileAttachment, null, $sMailDir, null, $idShop);
                    } else {
                        /* PrestaShop Native Mail Sender */
                        Mail::Send($idLang, $sTplName, $m['subject'], $aTplVars, trim($m['email']), null, $sMailSender, $aConfig['PS_SHOP_NAME'], $fileAttachment, null, $sMailDir, null, $idShop);
                    }
                }
            }

            return true;
        }

        return false;
    }

    public static function getMimeType($filename)
    {
        $mime_types = array(
                'txt' => 'text/plain',
                'htm' => 'text/html',
                'html' => 'text/html',
                'php' => 'text/html',
                'css' => 'text/css',
                'js' => 'application/javascript',
                'json' => 'application/json',
                'xml' => 'application/xml',
                'swf' => 'application/x-shockwave-flash',
                'flv' => 'video/x-flv',
                // images
                'png' => 'image/png',
                'jpe' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'jpg' => 'image/jpeg',
                'gif' => 'image/gif',
                'bmp' => 'image/bmp',
                'ico' => 'image/vnd.microsoft.icon',
                'tiff' => 'image/tiff',
                'tif' => 'image/tiff',
                'svg' => 'image/svg+xml',
                'svgz' => 'image/svg+xml',
                // archives
                'zip' => 'application/zip',
                'rar' => 'application/x-rar-compressed',
                'exe' => 'application/x-msdownload',
                'msi' => 'application/x-msdownload',
                'cab' => 'application/vnd.ms-cab-compressed',
                // audio/video
                'mp3' => 'audio/mpeg',
                'qt' => 'video/quicktime',
                'mov' => 'video/quicktime',
                // adobe
                'pdf' => 'application/pdf',
                'psd' => 'image/vnd.adobe.photoshop',
                'ai' => 'application/postscript',
                'eps' => 'application/postscript',
                'ps' => 'application/postscript',
                // ms office
                'doc' => 'application/msword',
                'rtf' => 'application/rtf',
                'xls' => 'application/vnd.ms-excel',
                'ppt' => 'application/vnd.ms-powerpoint',
                'docx' => 'application/msword',
                'xlsx' => 'application/vnd.ms-excel',
                'pptx' => 'application/vnd.ms-powerpoint',
                // open office
                'odt' => 'application/vnd.oasis.opendocument.text',
                'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        );

        $extExploded = explode('.', $filename);
        $ext = Tools::strtolower(array_pop($extExploded));

        if (array_key_exists($ext, $mime_types)) {

            return $mime_types[$ext];
        } else {

            return 'application/octet-stream';
        }
    }
}
