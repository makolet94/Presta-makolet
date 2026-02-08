/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2018 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */

var sc_lang_statuses_info;
$(document).ready(function() {
  $('#order_state_form').prepend('<div class="alert alert-info">' + sc_lang_statuses_info + '</div>');
  $('#tpl').remove();

  $('input[type="checkbox"]').click(function() {
    return false;
  });
});