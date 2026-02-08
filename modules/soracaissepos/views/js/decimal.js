/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2018 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */



var token;

$(document).ready(function() {

  $(document).on('change', '#productdecimalunit', function() {

    $('.productdecimalunit').val($(this).val());
  });

  $(document).on('click', '.deleteproduct', function() {

    var $this = $(this);
    var btnContent = $this.html();

    $.ajax({
      type: 'GET',
      url: 'index.php',
      dataType: 'json',
      data: {
        controller: 'AdminSoraCaissePosDecimalUnit',
        ajax: true,
        action: 'deleteProductDecimalUnit',
        token: token,
        idp: parseInt($this.data('idp'))
      },
      beforeSend: function() {
        $this.html('<i class="icon-spinner icon-pulse"></i>');
      },
      success: function(jsonData)
      {
        if (jsonData !== null) {

          var obj = jQuery.parseJSON(JSON.stringify(jsonData));

          if (obj == 1) {
            $this.closest('tr').find('.productdecimalunit').val(0);
          }
        }
      },
      complete: function() {
        $this.html(btnContent);
      }
    });
  });
});