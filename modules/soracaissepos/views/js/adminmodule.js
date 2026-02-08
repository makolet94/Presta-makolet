/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2024 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */

var SwSimpleTabs;
var sc_lang_yes_index;
var sc_lang_no_index;
var sc_lang_confirm_delete;
var sc_lang_confirm_delete_decimal_unit;
var sc_lang_confirm_delete_decimal_unit2;
var sc_lang_indexing;
var sc_url;
var sc_decimal_unit_link;
var sc_lang_indexed;
var sc_lang_error;
var sc_lang_errors;
var sc_lang_indexed_products;
var sc_lang_must_choose_shop;
var sc_packet = 500;
var sc_index_errors = 0;
/*const Toast = Swal.mixin({
  toast: true,
  position: "top-end",
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
  didOpen: (toast) => {
    toast.onmouseenter = Swal.stopTimer;
    toast.onmouseleave = Swal.resumeTimer;
  }
});*/
$(document).ready(function () {
  SwSimpleTabs.init("SCConf", "", 4);
  SoraCaissePOS.getIndexerStatus();

  $("#usermanual-toggle").click(function () {
    $("#usermanual-frame").slideToggle();
  });
  $(".sw-di-o").click(function () {
    v = $(this).val();

    if (parseInt(v) == 0) {
      $("#autohidesporder").slideDown();
    } else {
      $("#hide_order_off").trigger("click");
      $("#autohidesporder").slideUp();
    }
  });
  $(".editdecimalunit").click(function () {
    var $this = $(this);

    $.ajax({
      type: "POST",
      url: sc_decimal_unit_link,
      dataType: "json",
      data: {
        action: "getDecimalUnit",
        ajax: true,
        idtype: $this.data("decimaltype"),
      },
      success: function (jsonData) {
        if (jsonData !== null) {
          var obj = jQuery.parseJSON(JSON.stringify(jsonData));
          if (obj != "") {
            $("#id_decimaltype").val(obj.id_type);

            $.each(obj.type, function (key, value) {
              $("#decimaltype_" + key).val(value);
            });
          }
        }
      },
    });
  });
  $(".deletedecimalunit").click(function () {
    var $this = $(this);
    $("#id_decimaltype").val("");
    $("input[id^='decimaltype_']").val("");

    $.confirm({
      icon: "icon-exclamation-triangle",
      boxWidth: "30%",
      useBootstrap: false,
      type: "red",
      typeAnimated: true,
      theme: "light",
      title: sc_lang_confirm_delete,
      content: sc_lang_confirm_delete_decimal_unit + '<br><br /><span style="color:red">' + sc_lang_confirm_delete_decimal_unit2 + "</span>",
      buttons: {
        confirm: {
          text: sc_lang_yes_index,
          btnClass: "btn-red",
          action: function () {
            $.ajax({
              type: "POST",
              url: sc_decimal_unit_link,
              dataType: "json",
              data: {
                action: "deleteDecimalUnit",
                ajax: true,
                idtype: $this.data("decimaltype"),
              },
              success: function (jsonData) {
                if (jsonData !== null) {
                  var obj = jQuery.parseJSON(JSON.stringify(jsonData));
                  if (obj == 1) {
                    window.location = sc_url + "&configure=soracaissepos&conf=1";
                  } else {
                    window.location = sc_url + "&configure=soracaissepos&fail=1";
                  }
                }
              },
            });
          },
        },
        cancel: {
          text: sc_lang_no_index,
          btnClass: "btn-dark",
        },
      },
    });
  });
  $("#barcodeadvreader_off").click(function () {
    if ($("#barcode-bk").is(":visible")) {
      $("#barcode-bk").slideUp();
    }
  });
  $("#barcodeadvreader_on").click(function () {
    if ($("#barcode-bk").is(":hidden")) {
      $("#barcode-bk").slideDown();
    }
  });
  $(".js_scindexproduct").click(function () {
    $this = $(this);
    retrieve = $this.data("update");

    var aShopList = [];
    $(".js_shop_index_on:checked").each(function () {
      let $this = $(this);
      aShopList.push($this.val());
    });

    if (aShopList.length == 0) {
      Swal.fire({
        text: sc_lang_must_choose_shop,
        icon: "error",
        iconColor: "var(--sc-error-color)",
        confirmButtonColor: "var(--sc-error-color)",
        confirmButtonText: "OK",
      });
      /*Toast.fire({
        text: sc_lang_must_choose_shop,
        icon: 'error',
      });*/
      return false;
    }

    SoraCaissePOS.initIndexer(aShopList, retrieve).then(
      function () {
        SoraCaissePOS.indexProducts(aShopList, 0, sc_packet, retrieve);
      },
      function (sError) {
        SoraCaissePOS.displayIndexForm();
        Swal.fire({
          text: sError,
          icon: "error",
          iconColor: "var(--sc-error-color)",
          confirmButtonColor: "var(--sc-error-color)",
          confirmButtonText: "OK",
        });
      }
    );
  });
});

var SoraCaissePOS = {
  displayIndexForm: function () {
    $(".js_scindex-form").show();
    $(".js_scindex-process").hide();
    $(".js_sc-index-running").html("");
  },
  displayIndexProcess: function () {
    $(".js_scindex-form").hide();
    $(".js_scindex-process").show();
  },
  getIndexerStatus: function () {
    var dfd = $.Deferred();
    $.ajax({
      type: "GET",
      url: sc_url,
      dataType: "json",
      data: {
        action: "getSoraCaisseIndexerStatus",
        configure: "soracaissepos",
        ajax: true,
      },
      beforeSend: function () {
        $(".js_scposindexer-card-placeholder").html('<img class="scpos-loader" src=' + sc_loader + ">");
      },
      success: function (jsonData) {
        var obj = JSON.parse(JSON.stringify(jsonData));
        if (obj != "") {
          if (obj.type == "error") {
            dfd.reject(obj.message);
          } else {
            html = "";

            $.each(obj.message, function (key, value) {
              if (value.alreadyIndexed == 0) {
                displayIcon = `<div class="scpos-icon-rounded error"><i class="icon icon-times"></i></div>`;
              } else if (value.alreadyIndexed < value.nbProducts) {
                displayIcon = `<div class="scpos-icon-rounded warning"><i class="icon icon-exclamation"></i></div>`;
              } else {
                displayIcon = `<div class="scpos-icon-rounded success"><i class="icon icon-check"></i></div>`;
              }

              html += `<div class="col-xs-12 col-sm-4 col-lg-4">
                        <div class="scpos-card scposindexer-card">
                          <div class="col-xs-8">
                            <div class="small-txt">${value.shopname}</div>
                            <div class="title">${sc_lang_indexed_products}</div>
                            <div class="big-txt">${value.alreadyIndexed}/${value.nbProducts}</div>
                          </div>
                          <div class="col-xs-4 d-flex justify-content-end align-items-center">
                            ${displayIcon}
                          </div>
                        </div>
                      </div>`;
            });

            $(".js_scposindexer-card-placeholder").html(html);
            dfd.resolve();
          }
        }
      },
      error: function (e) {
        if (e.responseText != "") {
          error = JSON.parse(e.responseText);
          if (error.length > 0) {
            dfd.reject(error);
          }
        }
      },
    });

    return dfd.promise();
  },
  initIndexer: function (aShopList, retrieve) {
    var dfd = $.Deferred();

    if ($("#only_default_lang").is(":checked")) {
      var only_default_lang = 1;
    } else {
      var only_default_lang = 0;
    }

    var psimageindex = $("#psimageindex").val();

    var psrootcategoryindex = "";
    $("#scindexer")
      .find(".psrootcategoryindex")
      .each(function () {
        psrootcategoryindex += $(this).val() + "|";
      });

    $.ajax({
      type: "POST",
      url: sc_url,
      dataType: "json",
      data: {
        action: "setSoraCaisseIndex",
        configure: "soracaissepos",
        ajax: true,
        mode: "count",
        only_default_lang: only_default_lang,
        psimageindex: psimageindex,
        psrootcategoryindex: psrootcategoryindex,
        retrieve: retrieve,
        shoplist: aShopList,
      },
      beforeSend: function () {
        sc_index_errors = 0;
        SoraCaissePOS.displayIndexProcess();
      },
      success: function (jsonData) {
        var obj = JSON.parse(JSON.stringify(jsonData));
        if (obj != "") {
          if (obj.type == "error") {
            dfd.reject(obj.message);
          } else {
            html = '<div id="indexing-shops" class="indexing_shops">';

            $.each(obj.message, function (key, value) {
              if (retrieve == 1) {
                var alreadyIndexed = value.alreadyIndexed;
                var percentage = Math.round(value.nbProducts ? (value.alreadyIndexed / value.nbProducts) * 100 : 0, 1);
                if (percentage > 100) {
                  percentage = 100;
                }
              } else {
                var percentage = 0;
                var alreadyIndexed = 0;
              }

              html += `
                <div id="indexing-shop${value.shopid}" class="indexing_shop d-flex" data-shopid="${value.shopid}">
                  <div class="sctitle w100 font-weight-bold">${sc_lang_indexing} ${value.shopname}</div>
                  <div class="scindex-running w100">
                    <div class="scprogressbar scindexprogressbar">
                      <div class="progresscontent" style="width:${percentage}%"></div>
                      <div class="progresstxt">
                        <span class="scindex-curpercent">${percentage}%</span>
                        <small>&nbsp;${sc_lang_indexed}:&nbsp;(<span class="scindex-curproduct">${alreadyIndexed}</span> / <span class="scindex-totalproduct">${value.nbProducts}</span>)&nbsp;<span class="scindex-errproduct"><span class="scindex-errtxt"></span>&nbsp;<span class="scindex-errnbr"></span></span></small>
                      </div>
                    </div>
                  </div>
                </div>`;
            });

            html += "</div>";

            $(".js_sc-index-running").html(html);
            dfd.resolve();
          }
        }
      },
      error: function (e) {
        if (e.responseText != "") {
          error = JSON.parse(e.responseText);
          if (error.length > 0) {
            dfd.reject(error);
          }
        }
      },
    });

    return dfd.promise();
  },
  indexProducts: function (aShopList, offset, limit, retrieve) {
    var dfd = $.Deferred();

    // En mode mise à jour de l'indexation, on conserve l'offset à 0 parce que la requète SQL va vérifier si le produit est déjà indexé
    if (retrieve == 1) {
      offset = 0;
    }

    $.ajax({
      type: "GET",
      url: sc_url,
      dataType: "json",
      data: {
        action: "setSoraCaisseIndex",
        configure: "soracaissepos",
        ajax: true,
        mode: "index",
        id_shop: aShopList[0],
        offset: offset,
        limit: limit,
        retrieve: retrieve,
        errors: sc_index_errors
      },
      success: function (jsonData) {
        var obj = JSON.parse(JSON.stringify(jsonData));

        if (obj != "") {
          if (obj.type == "error") {
            Swal.fire({
              text: obj.message,
              icon: "error",
              iconColor: "var(--sc-error-color)",
              confirmButtonColor: "var(--sc-error-color)",
              confirmButtonText: "OK",
            });
            dfd.resolve();
          } else {
            let bK = $("#indexing-shop" + aShopList[0]);

            totalError = (bK.find(".scindex-errnbr").text() != "" ? parseInt(bK.find(".scindex-errnbr").text()) : 0) + obj.error;
            totalIndex = parseInt(bK.find(".scindex-curproduct").text()) + obj.indexed;
            totalProduct = parseInt(bK.find(".scindex-totalproduct").text());
            totalProductIndex = totalIndex + totalError;

            if (totalProductIndex >= totalProduct) {
              totalIndex = totalProduct;
              obj.state = "finish";
            }

            bK.find(".scindex-curproduct").text(totalIndex);

            let percentage = Math.round(totalProduct ? (totalProductIndex / totalProduct) * 100 : 0, 1);
            if (percentage > 100) {
              percentage = 100;
            }

            bK.find(".scindex-curpercent").text(percentage + "%");
            bK.find(".progresscontent").css("width", percentage + "%");

            if (obj.error > 0) {
              sc_index_errors += obj.error;
              bK.find(".scindex-errnbr").text(totalError);

              if (totalError == 1) {
                bK.find(".scindex-errtxt").text("- " + sc_lang_error + " :");
              } else {
                bK.find(".scindex-errtxt").text("- " + sc_lang_errors + " :");
              }
            }

            if (obj.state == "next") {
              SoraCaissePOS.indexProducts(aShopList, offset + sc_packet, limit, retrieve).done(function () {
                dfd.resolve();
              });
            } else if (obj.state == "finish") {
              aShopList.shift();

              if (aShopList.length > 0) {
                SoraCaissePOS.indexProducts(aShopList, 0, limit, retrieve).done(function () {
                  dfd.resolve();
                });
              } else {
                dfd.resolve();
                let checked = $(".js_shop_index_on:not(.js_uncheckable):checked");
                if (checked.length > 0) {
                  checked.each(function () {
                    let $this = $(this);
                    $this.prop("checked", false);
                    parent = $this.closest(".prestashop-switch").find(".js_shop_index_off").prop("checked", true);
                  });
                }

                if (sc_index_errors > 0) {
                  Swal.fire({
                    title: obj.title,
                    html: nl2br(obj.message)+(obj.logurl != '' ? `&nbsp;<a href="${obj.logurl}"><i class="icon icon-download" aria-hidden="true"></i></a>` : ''),
                    icon: "warning",
                    iconColor : "var(--sc-warning-color)",
                    confirmButtonColor: "var(--sc-warning-color)",    
                    confirmButtonText: "OK",
                  }).then((result) => {
                    if (result) {
                      SoraCaissePOS.getIndexerStatus();
                      SoraCaissePOS.displayIndexForm();
                    }
                  });
                } else {
                  Swal.fire({
                    title: obj.title,
                    icon: "success",
                    iconColor : "var(--sc-success-color)",
                    confirmButtonColor: "var(--sc-success-color)",    
                    confirmButtonText: "OK",
                  }).then((result) => {
                    if (result) {
                      SoraCaissePOS.getIndexerStatus();
                      SoraCaissePOS.displayIndexForm();
                    }
                  });
                }
              }
            }
          }
        }
      },
      error: function (e) {
        if (e.responseText != "") {
          try {
            error = JSON.parse(e.responseText);
            if (error != "") {
              dfd.reject(error);
            }
          } catch (err) {
            //dfd.reject(e);
            // if catch thie error the return is html response
            if (err == `SyntaxError: Unexpected token '<', "<!DOCTYPE "... is not valid JSON`) {
              SoraCaissePOS.log(e.responseText, "swal");
            }
          }
        }
      },
    });

    return dfd.promise();
  },
  log: function (content, action) {
    var dfd = $.Deferred();

    $.ajax({
      type: "POST", // do not pass in GET format
      url: sc_url,
      dataType: "json",
      data: {
        action: "addLog",
        configure: "soracaissepos",
        ajax: true,
        ltype: "indexer",
        file: "indexer-error",
        type: "html",
        content: content,
      },
      success: function (jsonData) {
        var obj = JSON.parse(JSON.stringify(jsonData));
        if (obj != "") {
          if (action == "swal") {
            Swal.fire({
              html: '<iframe src="' + obj.message + '" style="width:100%;height:450px"></iframe>',
              icon: obj.type,
              iconColor: "var(--sc-error-color)",
              confirmButtonColor: "var(--sc-error-color)",
              confirmButtonText: "OK",
              width: "80%",
            });
          }
          dfd.resolve();
        }
      },
      error: function (e) {
        if (e.responseText != "") {
          error = JSON.parse(e.responseText);
          if (error != "") {
            dfd.reject(error);
          }
        }
      },
    });

    return dfd.promise();
  },
};

function nl2br(str) {
  return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1<br>$2');
}