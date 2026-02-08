<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposDecimal
 */
class SoraposDecimal
{

    public $id_type;
    public $type = array();
    protected $context;

    public function __construct($id_type = null, $id_lang = null)
    {
        if ($id_type !== null) {

            $sql = 'SELECT *
                    FROM `'._DB_PREFIX_.'decimal_type`
                    WHERE `id_type`='.(int)$id_type.
                    (!empty($id_lang) ? ' AND `id_lang`='.(int)$id_lang : '');

            if ($aRes = Db::getInstance()->ExecuteS($sql)) {

                $this->id_type = $id_type;

                foreach ($aRes as $t) {
                    $this->type[$t['id_lang']] = $t['type'];
                }
            }
        }
    }

    public function add()
    {
        return $this->updateSQL(true);
    }

    public function update()
    {
        return $this->updateSQL(false);
    }

    public function delete()
    {
        if (empty($this->id_type)) {
            return false;
        }

        Db::getInstance()->update('caissepos_index', array(
            'id_decimalunit' => 0
                ), 'id_decimalunit='.(int)$this->id_type);

        $sql = 'SHOW COLUMNS FROM `'._DB_PREFIX_.'product` LIKE "is_decimal"';
        $aRow = Db::getInstance()->executeS($sql);

        $sql = 'SHOW COLUMNS FROM `'._DB_PREFIX_.'product` LIKE "id_type"';
        $aRow2 = Db::getInstance()->executeS($sql);

        if (!empty($aRow[0]) && !empty($aRow2[0])) {
            Db::getInstance()->update('product', array(
                'is_decimal' => 0,
                'id_type' => 0,
                    ), 'id_type='.(int)$this->id_type);
        }

        Db::getInstance()->delete('caissepos_decimalproduct', '`id_type`='.(int)$this->id_type);

        return Db::getInstance()->delete('decimal_type', '`id_type`='.(int)$this->id_type);
    }

    public static function getList($id_lang = null)
    {
        if (is_null($id_lang)) {
            $id_lang = (int)Configuration::get('PS_LANG_DEFAULT');
        }

        $sql = 'SELECT `id_type`, `id_lang`, `type`
                FROM `'._DB_PREFIX_.'decimal_type`
                WHERE  `id_lang`='.(int)$id_lang.'
                ORDER BY `id_type` ASC';

        return Db::getInstance()->executeS($sql);
    }

    private function updateSQL($bType)
    {

        if ($bType === true) {

            $newIdType = $this->getNewIdType();

            if (empty($newIdType)) {
                return false;
            }
        } else {

            if (empty($this->id_type)) {
                return false;
            }
        }

        $languages = Language::getLanguages(false);

        foreach ($languages as $lang) {

            if (!empty($this->type[$lang['id_lang']])) {
                $sTextLang = $this->type[$lang['id_lang']];
            } else {
                $sTextLang = $this->type[$this->context->language->id];
            }

            if (empty($sTextLang)) {

                return false;
            }

            if ($bType === true) {
                $bReturn = Db::getInstance()->insert('decimal_type', array(
                    'id_type' => (int)$newIdType,
                    'id_lang' => (int)$lang['id_lang'],
                    'type' => pSQL($this->type[$lang['id_lang']]),
                ));
            } else {
                $bReturn = Db::getInstance()->update('decimal_type', array(
                    'type' => pSQL($this->type[$lang['id_lang']]),
                        ), '`id_type`='.(int)$this->id_type.' AND `id_lang`='.(int)$lang['id_lang']);
            }

            if ($bReturn === false) {
                return $bReturn;
            }
        }

        return true;
    }

    private function getNewIdType()
    {
        $sql = Db::getInstance()->getValue('SELECT DISTINCT (max(`id_type`)+1) FROM `'._DB_PREFIX_.'decimal_type`');

        if (!is_null($sql)) {
            return $sql;
        }

        return 1;
    }

    public static function getIdTypeByProductId($id_product)
    {
        if (SoraposTools::isInstalled('sw_decimalquantity')) {

            $sTable = 'product';
            $sWhere = ' AND is_decimal = 1';
        } else {

            $sTable = 'caissepos_decimalproduct';
            $sWhere = '';
        }

        $sql = 'SELECT `id_type`
                FROM `'._DB_PREFIX_.$sTable.'`
                WHERE  `id_product`='.(int)$id_product.$sWhere;

        return (int)Db::getInstance()->getValue($sql);
    }
}
