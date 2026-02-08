$(document).ready(function () {
  var sData = "";
  $("#content table tbody tr").each(function () {

    var pmntName = $(this).find("td").eq(2).text();
    $(this).addClass(pmntName);
    sData += `${pmntName},`;

    /* GESTION MOBILE */
    var orderRef = $(this).find("> th").text();
    $(".orders .order").each(function () {
      if ($(this).find('h3').text() == orderRef) {
        $(this).addClass(pmntName);
        return true;
      }
    });
    /* END GESTION MOBILE */
  });

  sData = sData.slice(0, -1);
  sData = `"pmnt": "${sData}"`;

  if (sData != "") {
    sData = "{" + sData + "}";
  }
  $.ajax({
    url: "index.php",
    method: "POST",
    dataType: "json",
    data: {
      ajax: 1,
      action: "IsSoraCaissePosDocument",
      fc: "module",
      module: "soracaissepos",
      controller: "posstoreaccount",
      data: sData,
    },
    beforeSend: function () {
        $("#content > h6").append('<div class="scposloader"><img src="'+baseurl+'/modules/soracaissepos/views/img/loading.gif"></div>');
    },
    success: function (jsonData) {
      if (jsonData !== null) {
        var obj = JSON.parse(JSON.stringify(jsonData));
        if (obj != "") {
          $.each(obj, function (key, value) {
            if (value.id != null) {
              $("." + value.id).remove();
            }
          });
        }
      }
    },
    complete: function () {
      $("#content > table").show();
      $(".scposloader").remove();
    },
  });
});
