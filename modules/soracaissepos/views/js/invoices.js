/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2019 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */
var sc_states_list;
var sc_version_15;
$(document).ready(function() {

  if (sc_version_15 == true) {

    aStates = sc_states_list.split(',');

    $.each(aStates, function(i, state) {

      $('body').find('#id_order_state_' + state).remove();
      $('body').find('*[for="id_order_state_' + state + '"]').remove();

    });

    $('body').replace(/(<br\s*\/?>){3,}/gi, '<br>');
  } else {


  }
});
