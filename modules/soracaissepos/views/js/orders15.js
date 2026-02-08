/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2018 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */
var sc_lang_state_info;
$(document).ready(function() {
    $('body').find('#refundForm').remove();
    $('body').find('tr.payment_information').closest('table').find('.current-edit').remove();
    //$('body').find('tr.payment_information').closest('table').find('.open_payment_information').remove();
    $('body').find('tr.payment_information').closest('table').find('tr').find('th:last-child').remove();
    $('body').find('tr.payment_information').closest('table').find('tr').find('th:last-child').html('');
    $('body').find('tr.payment_information').closest('table').find('tr').find('td:last-child').remove();
    $('body').find('tr.payment_information').closest('table').find('tr').find('td:last-child').html('');
    $('body').find('tr.payment_information').remove();
    $('body').find('#documents_table').find('tr[id^="invoice_"]').remove();
    $('body').find('select[name="id_address"]').closest('fieldset').find('a').remove();
    $('body').find('select[name="id_address"]').closest('p').remove();
    $('body').find('#voucher_form').closest('table').remove();
    $('body').find('#desc-order-partial_refund').remove();
    $('body').find('#desc-order-modules-list').remove();
    $('body').find('img[src$="charged_ok.gif"]').closest('a').remove();
    $('.history-status').closest('div').prepend('<div class="hint" style="display:block;margin-bottom:15px;">' + sc_lang_state_info + '</div>');
    $('#documents_table').find('a[href^="index.php?controller=AdminOrders&viewOrder&submitGenerateInvoice"]').remove();
});
