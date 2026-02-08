<?php

class AdminOrdersController extends AdminOrdersControllerCore
{

    public function __construct()
    {
        if (!Tools::getValue('submitFilterorder')) {
            if (SoraposTools::isInstalled('soracaissepos')) {

                $sql = 'SELECT `value`
                    FROM `' . _DB_PREFIX_ . 'caissepos_configuration`
                    WHERE `name`="HIDE_ORDER" AND `id_shop` = 0';

                $HIDE_ORDER = (int) Db::getInstance()->getValue($sql);

                if (!empty($HIDE_ORDER)) {

                    $sql = 'SELECT `id_order` FROM ' . _DB_PREFIX_ . 'caissepos_orders';

                    $aRes = Db::getInstance()->executeS($sql);

                    if (!empty($aRes)) {
                        $aData = array();
                        foreach ($aRes as $scIdO) {
                            $aData[] = $scIdO['id_order'];
                        }

                        $this->_where = ' AND a.id_order NOT IN (' . implode(',', $aData) . ')';
                    }
                }
            }
        }

        parent::__construct();
    }
}
