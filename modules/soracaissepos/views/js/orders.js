/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2024 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */
var sc_lang_state_info;
$(document).ready(function() {
    $('body.adminorders').find('.span.label.label-inactive').remove();
    $('body.adminorders').find('#documents_table').find('a.btn').remove();
    $('body.adminorders').find('#formAddPaymentPanel').find('.form-horizontal').remove();
    $('body.adminorders').find('#formAddPayment').find('.current-edit').remove();
    $('body.adminorders').find('#add_product').remove();
    $('body.adminorders').find('#add_voucher').remove();
    $('body.adminorders').find('#orderProducts').find('.btn-group').remove();
    $('body.adminorders').find('#shipping').find('.label-success').remove();
    $('body.adminorders').find('#shipping').find('.label-inactive').remove();
    $('body.adminorders').find('#addressShipping').find('.btn').remove();
    $('body.adminorders').find('select[name="id_address"]').remove();
    $('body.adminorders').find('#addressInvoice').find('.btn').remove();
    $('body.adminorders').find('#desc-order-standard_refund').remove();

    if ($('#status').html() != undefined) {
       $('#status').prepend('<div class="alert alert-info">' + sc_lang_state_info + '</div>');
    } else {
      $('#historyTabContent .card-body').prepend('<div class="alert alert-info">' + sc_lang_state_info + '</div>');
    }
});