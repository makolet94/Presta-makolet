<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCustomerDocument
 */

class SoraposCustomerDocument
{
    public static function refreshData($idCustomer, $aParams = [])
    {
        $context = Context::getContext();

        $document_customer_cache = SoraposCoreCache::get('document_customer');
        if (!is_array($document_customer_cache)) {
            $document_customer_cache = [];
        }
 
        if (!empty($document_customer_cache) && isset($document_customer_cache[$context->shop->id])) {
            if (in_array($idCustomer, $document_customer_cache[$context->shop->id])) {
                return true;
            }
        }

        $mStoreList = SoraPosApi::getInstance()->getAvailableStoreList();
        $aStores    = array_values(array_flip($mStoreList));

        if (empty($aStores)) {
            return false;
        }
        $aParams['id_customer'] = (int) $idCustomer;

        $aRes = SoraposApi::getInstance()->getAddonCommand('extapiws', 'getAllDocumentsForCustomer', $aStores, $aParams, $aParams['id_employee']);
        if (!empty($aRes)) {
            foreach ($aRes as $r) {
                if (!empty($r['document_ws_key'])) {
                    $r['id_customer'] = $aParams['id_customer'];
                    self::save($r, Db::INSERT_IGNORE);
                }
            }
        }
       
        if (!isset($document_customer_cache[$context->shop->id])) {
            $document_customer_cache[$context->shop->id] = [];
        }
        $document_customer_cache[$context->shop->id][] = $idCustomer;
        SoraposCoreCache::save('document_customer', $document_customer_cache);
        return true;
    }

    public static function save($aParams, $mode = Db::REPLACE)
    {
        Db::getInstance()->insert('caissepos_customer_document', [
            'id_document'            => (int) $aParams['id_document'],
            'id_customer'            => (int) $aParams['id_customer'],
            'id_shop'                => (int) $aParams['id_shop'],
            'id_store'               => (int) $aParams['id_store'],
            'id_currency'            => (int) $aParams['id_currency'],
            'id_employee'            => (int) $aParams['id_employee'],
            'id_document_group'      => (int) $aParams['id_document_group'],
            'document_id_type'       => (int) $aParams['id_type'],
            'document_name'          => pSQL($aParams['document_name']),
            'total_receipt_tax_incl' => $aParams['total_receipt_tax_incl'],
            'ecomkey'                => Configuration::get('SC_COM_KEY'),
            'document_ws_key'        => pSQL($aParams['document_ws_key']),
            'store_name'             => pSQL($aParams['store_name']),
            'document_date'          => pSQL($aParams['document_date'])
        ],false, true, $mode);
    }

    public static function getDocumentByCustomerId($id_customer, $id_shop)
    {
        $sql = 'SELECT *
                FROM `' . _DB_PREFIX_ . 'caissepos_customer_document`
                WHERE `id_customer` = ' . (int) $id_customer .
        ' AND `id_shop` = ' . (int) $id_shop .
            ' ORDER BY `document_date` DESC';

        return Db::getInstance()->executeS($sql);
    }

    public static function getCustomerDocument($id_customer, $idStore, $aParams)
    {
        $aParams['idcustomer'] = (int) $id_customer;

        $mRes = SoraposApi::getInstance()->getAddonCommand('extapiws', 'getRawDocument', array($idStore), $aParams, $aParams['id_employee']);

        if (is_array($mRes)) {
            return $mRes;
        }

        $mRes = base64_decode($mRes);

        if (stripos($mRes, 'TCPDF ERROR') !== false) {
            echo $mRes;
            die;
        }
        return $mRes;
    }

    public static function getDocumentKeysById($id_document, $id_customer, $id_store, $id_shop)
    {
        $sql = 'SELECT `document_name`, `ecomkey`, `document_ws_key`, `id_employee`, `id_shop`, `id_store`
                FROM `' . _DB_PREFIX_ . 'caissepos_customer_document`
                WHERE `id_document` = ' . (int) $id_document .
        ' AND `id_customer` = ' . (int) $id_customer .
        ' AND `id_store` = ' . (int) $id_store .
        ' AND `id_shop` = ' . (int) $id_shop;

        return Db::getInstance()->getRow($sql);
    }

    public static function getDocumentPresenterByCustomerId($context, $isAdmin = false, $idCustomer = null, $idShop = null)
    {
        if (empty($context)) {
            $context = Context::getContext();
        }

        if (empty($idCustomer)) {
            $idCustomer = $context->customer->id;
        }
        if (empty($idShop)) {
            $idShop = $context->shop->id;
        }

        $aPurchases = SoraposCustomerDocument::getDocumentByCustomerId($idCustomer, $idShop);

        if (!empty($aPurchases)) {

            if ($isAdmin == true) {
                $sAdminLink = $context->link->getAdminLink('AdminCustomers') . '&id_customer=' . $idCustomer;
            }

            foreach ($aPurchases as &$p) {

                $p['id_document'] = strrev($p['id_document']);

                if ($isAdmin == true) {
                    $sLink = $sAdminLink . '&dldoc=' . $p['id_store'] . '&doc=' . $p['id_document'];
                } else {
                    $sLink = $context->link->getModuleLink('soracaissepos', 'posstoreaccount', ['dldoc' => $p['id_store'], 'doc' => $p['id_document']]);
                }

                $p['dllink'] = $sLink;
            }
        }

        return $aPurchases;
    }

    public static function downloadPDF($raw, $f_name)
    {
        $file = _PS_MODULE_DIR_ . 'soracaissepos/secure/' . uniqid() . '_' . time() . '.pdf';

        file_put_contents($file, $raw);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: attachment; filename=' . basename($f_name . '.pdf'));

        readfile($file);
        die;
    }

    public static function displayPDFfromRaw($sRaw, $f_name)
    {
        header('Content-type: application/pdf');
        header('Content-Disposition: inline; filename=' . $f_name . '.pdf');
        echo $sRaw;
        die;
    }
}
