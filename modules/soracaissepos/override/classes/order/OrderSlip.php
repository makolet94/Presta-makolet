
<?php

class OrderSlip extends OrderSlipCore
{
    public static function getProductSlipResume($id_order_detail)
    {
        if (version_compare(_PS_VERSION_, '1.7.0.0 ', '<')) {
            if (strtolower(Tools::getValue('controller')) == 'adminorders') {
                $result = Db::getInstance(_PS_USE_SQL_SLAVE_)->getRow('
                        SELECT SUM(rd.product_quantity) product_quantity,
                        SUM(od.unit_price_tax_excl * rd.product_quantity) amount_tax_excl,
                        SUM(od.unit_price_tax_incl * rd.product_quantity) amount_tax_incl
                        FROM ' . _DB_PREFIX_ . 'order_return_detail rd
                        INNER JOIN  ' . _DB_PREFIX_ . 'order_detail od ON od.id_order_detail = rd.id_order_detail
                        INNER JOIN ' . _DB_PREFIX_ . 'caissepos_orders cpos ON cpos.id_order = od.id_order
                        WHERE rd.id_order_detail = ' . (int) $id_order_detail
                );

                if (!empty($result)) {
                    return $result;
                }
            }
        }
        
        return parent::getProductSlipResume($id_order_detail);
    }
}