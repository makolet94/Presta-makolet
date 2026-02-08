/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2022 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */
var swal;
var SwSimpleTabs;
var STcurrencyFormat;
var STcurrencySign;
var STcurrencyBlank;
var sc_storeprice_link;
var sc_lang_warning_storeprices;
var sc_lang_duplicate_allstoreprices;
var sc_lang_overwrite_storeprices;
var sc_lang_yes_storeprices;
var sc_lang_no_storeprices;
var sc_lang_overwriteallstore_storeprices;
var sc_lang_delete_allstoreprices;
var delpacket = 50;
var token;
var import_packet = 10;
var ief = "";
var idStore = 0;
$(document).ready(function() {

    SwSimpleTabs.init('STPrice', '', 4);

    iStorePrice = new ScPOS_StorePrice();

    var GET = iStorePrice.getURLParameters();

    if (parseInt(GET.dlreport) === 1 && GET.rfn !== undefined) {
        setTimeout(function() {
            window.location = sc_storeprice_link + "&dlreport=2&rfn=" + GET.rfn;
        }, 1500);
    }

    if (parseInt(GET.goimport) === 1 && GET.ext !== undefined) {
        // $(".ceosdatamanagerbk a").trigger("click");

        idStore = GET.s;

        iStorePrice.prepareImport(GET.ext, 0, import_packet).then(
                function() {
                },
                function(sError) {
                    alert(sError);
                }
        );
    }


    $('#ST_IMPORT-selectbutton').click(function(e) {
        $('#ST_IMPORT').trigger('click');
    });

    $('#ST_IMPORT-name').click(function(e) {
        $('#ST_IMPORT').trigger('click');
    });

    $('#ST_IMPORT-name').on('dragenter', function(e) {
        e.stopPropagation();
        e.preventDefault();
    });

    $('#ST_IMPORT-name').on('dragover', function(e) {
        e.stopPropagation();
        e.preventDefault();
    });

    $('#ST_IMPORT-name').on('drop', function(e) {
        e.preventDefault();
        var files = e.originalEvent.dataTransfer.files;
        $('#ST_IMPORT')[0].files = files;
        $(this).val(files[0].name);
    });

    $('#ST_IMPORT').change(function(e) {
        if ($(this)[0].files !== undefined)
        {
            var files = $(this)[0].files;
            var name = '';

            $.each(files, function(index, value) {
                name += value.name + ', ';
            });

            $('#ST_IMPORT-name').val(name.slice(0, -2));
        } else // Internet Explorer 9 Compatibility
        {
            var name = $(this).val().split(/[\\/]/);
            $('#ST_IMPORT-name').val(name[name.length - 1]);
        }
    });

    $(document).on('click', '.STPriceTabsNavigation li', function() {
        $('.bootstrap .alert').remove();
    });

    $(document).on('change', '#storetaxrulegroup', function() {
        $('.storetaxrulegroup').val($(this).val());
    });

    $(document).on('click', '#submitDuplicateStorePrice', function() {

        var $this = $(this);

        if (!$this.hasClass('duplicateok')) {
            $.confirm({
                icon: 'icon-exclamation-triangle',
                boxWidth: '30%',
                useBootstrap: false,
                type: 'orange',
                typeAnimated: true,
                theme: 'light',
                title: sc_lang_warning_storeprices,
                content: sc_lang_duplicate_allstoreprices,
                buttons: {
                    confirm: {
                        text: sc_lang_yes_storeprices,
                        btnClass: 'btn-orange',
                        action: function() {
                            $this.addClass('duplicateok');
                            $this.trigger('click');
                        }
                    },
                    cancel: {
                        text: sc_lang_no_storeprices,
                        btnClass: 'btn-dark'
                    }
                }
            });
            return false;
        }
    });

    $(document).on('click', '#submitStorePrice', function() {

        var $this = $(this);

        if (parseInt($('#searchbystore').val()) < 0 && $this.hasClass('submitcontrol')) {

            $.confirm({
                icon: 'icon-exclamation-triangle',
                boxWidth: '30%',
                useBootstrap: false,
                type: 'blue',
                typeAnimated: true,
                theme: 'light',
                title: sc_lang_warning_storeprices,
                content: sc_lang_overwriteallstore_storeprices,
                buttons: {
                    confirm: {
                        text: sc_lang_yes_storeprices,
                        btnClass: 'btn-blue',
                        action: function() {
                            $this.removeClass('submitcontrol').trigger('click');
                        }
                    },
                    cancel: {
                        text: sc_lang_no_storeprices,
                        btnClass: 'btn-dark'
                    }
                }
            });
            return false;
        }
    });

    $(document).on('click', '#storepricewithoutredutcion', function() {

        $.confirm({
            icon: 'icon-exclamation-triangle',
            boxWidth: '30%',
            useBootstrap: false,
            type: 'blue',
            typeAnimated: true,
            theme: 'light',
            title: sc_lang_warning_storeprices,
            content: sc_lang_overwrite_storeprices,
            buttons: {
                confirm: {
                    text: sc_lang_yes_storeprices,
                    btnClass: 'btn-blue',
                    action: function() {
                        $('#storepriceproductlist tr').each(function(i) {

                            if (i > 0) {
                                var $this = $(this);
                                amount = $this.find('.storepriceshopwithoutreduction').html();

                                $this.find('.storepricetaxincl').val(amount);

                                $this.find('.storepricefinalprice').html(STformatCurrency(amount));
                            }
                        });

                        $('.storepricereduction').val('0.00');
                        $('.storepricereductiontype').val('amount');
                    }
                },
                cancel: {
                    text: sc_lang_no_storeprices,
                    btnClass: 'btn-dark'
                }
            }
        });
    });

    $(document).on('click', '#storepricecopy', function() {

        $.confirm({
            icon: 'icon-exclamation-triangle',
            boxWidth: '30%',
            useBootstrap: false,
            type: 'blue',
            typeAnimated: true,
            theme: 'light',
            title: sc_lang_warning_storeprices,
            content: sc_lang_overwrite_storeprices,
            buttons: {
                confirm: {
                    text: sc_lang_yes_storeprices,
                    btnClass: 'btn-blue',
                    action: function() {
                        $('#storepriceproductlist tr').each(function(i) {

                            if (i > 0) {
                                var $this = $(this);
                                amount = $this.find('.storepriceshopwithoutreduction').html();
                                amountWr = $this.find('.storepriceshopwithreduction').html();
                                reduction = $this.find('.storepriceshopreductionamount').val();
                                reductiontype = $this.find('.storepriceshopreductiontype').val();
                                taxrulesgroup = $this.find('.storepriceshoptaxrulegroup').val();

                                if (reduction == '--') {
                                    reduction = '0.00';
                                }

                                if (reductiontype == '') {
                                    reductiontype = 'amount';
                                }

                                $this.find('.storetaxrulegroup').val(taxrulesgroup);
                                $this.find('.storepricetaxincl').val(amount);
                                $this.find('.storepricereduction').val(reduction);
                                $this.find('.storepricereductiontype').val(reductiontype);
                                $this.find('.storepricefinalprice').html(STformatCurrency(amountWr));
                            }
                        });
                    }
                },
                cancel: {
                    text: sc_lang_no_storeprices,
                    btnClass: 'btn-dark'
                }
            }
        });
    });

    $(document).on('keyup', '.storepricekeyup', function() {
        calculateFinalPrice($(this));
    });

    $(document).on('change', '.storepricechange', function() {
        calculateFinalPrice($(this));
    });



    function deleteStorePriceProducts(aPList, offset, limit, delpacket, maxResult, idst, ids)
    {
        var dfd = $.Deferred();

        limit += delpacket;

        aPListParam = aPList.slice(offset, limit);
        console.log('offset: ' + offset + '  ---  limit: ' + limit + '  ---   delpacket: ' + delpacket);

        if (aPListParam.length === 0) {
            dfd.resolve();
        } else {
            sPList = '';
            $.each(aPListParam, function(i, v) {
                sPList += v + '|';
            });

            $.ajax({
                type: 'POST',
                url: 'index.php',
                dataType: 'json',
                data: {
                    controller: 'AdminSoraCaissePosStoreprice',
                    configure: 'soracaissepos',
                    ajax: true,
                    action: 'deleteAllProductStorePricesForResults',
                    token: token,
                    plist: sPList,
                    idst: parseInt(idst),
                    ids: parseInt(ids)
                },
                beforeSend: function() {
                    $.each(aPListParam, function(i, aP) {
                        $('tr.product-' + aP).find('.deleteproduct').html('<i class="icon-spinner icon-pulse"></i>');
                        $('tr.product-' + aP).find('.deleteproduct').prop('disabled', true);
                    });
                },
                success: function(jsonData)
                {
                    if (jsonData !== null) {

                        var obj = jQuery.parseJSON(JSON.stringify(jsonData));

                        if (obj == 0) {
                            /*
                             * Error
                             */
                            dfd.reject();
                        } else {
                            $.each(obj, function() {
                                aP = $(this);
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.storetaxrulegroup').val(0);
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.storepricetaxincl').val('0.00');
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.storepricereductiontype').val('amount');
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.storepricereduction').val('0.00');
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.storepricefinalprice').html(STformatCurrency('0'));
                                $('tr.product-' + aP[0] + '-' + aP[1]).find('.deleteproduct').html('<i class="icon-times"></i>');
                            });

                            deleteStorePriceProducts(aPList, offset + delpacket, limit, delpacket, maxResult, idst, ids).done(function() {
                                dfd.resolve();
                            });
                        }
                    }
                },
                error: function() {
                    $('.deleteproduct').html('<i class="icon-times"></i>');
                }
            });
        }

        return dfd.promise();
    }

    $(document).on('click', '.deleteallproduct', function() {

        var $this = $(this);

        $.confirm({
            icon: 'icon-exclamation-triangle',
            boxWidth: '30%',
            useBootstrap: false,
            type: 'orange',
            typeAnimated: true,
            theme: 'light',
            title: sc_lang_warning_storeprices,
            content: sc_lang_delete_allstoreprices,
            buttons: {
                confirm: {
                    text: sc_lang_yes_storeprices,
                    btnClass: 'btn-orange',
                    action: function() {

                        $this.html('<i class="icon-spinner icon-pulse"></i>');
                        $this.prop('disabled', true);
                        var aPList = [];

                        $('#storepriceproductlist tr').each(function(k, v) {
                            delBtn = $(this).find('.deleteproduct');

                            if (delBtn !== undefined) {
                                if (delBtn.length > 0) {
                                    aPList.push(parseInt(delBtn.data('idp')) + '-' + parseInt(delBtn.data('ida')));
                                }
                            }
                        });

                        maxResult = aPList.length;

                        deleteStorePriceProducts(aPList, 0, 0, delpacket, maxResult, $this.data('idst'), $this.data('ids')).then(function()
                        {
                            $this.html('<i class="icon-times"></i>');
                            $this.prop('disabled', false);
                        }, function(sError)
                        {
                            $('.deleteproduct').html('<i class="icon-times"></i>');
                            $('.deleteproduct').prop('disabled', false);
                            alert(sError);
                        });
                    }
                },
                cancel: {
                    text: sc_lang_no_storeprices,
                    btnClass: 'btn-dark'
                }
            }
        });


    });

    $(document).on('click', '.deleteproduct', function() {

        var $this = $(this);
        var btnContent = $this.html();

        $.ajax({
            type: 'GET',
            url: 'index.php',
            dataType: 'json',
            data: {
                controller: 'AdminSoraCaissePosStoreprice',
                configure: 'soracaissepos',
                ajax: true,
                action: 'deleteProductStorePrice',
                token: token,
                idp: parseInt($this.data('idp')),
                ida: parseInt($this.data('ida')),
                idst: parseInt($this.data('idst')),
                ids: parseInt($this.data('ids'))
            },
            beforeSend: function() {
                $this.html('<i class="icon-spinner icon-pulse"></i>');
            },
            success: function(jsonData)
            {
                if (jsonData !== null) {

                    var obj = jQuery.parseJSON(JSON.stringify(jsonData));

                    if (obj == 1) {
                        $this.closest('tr').find('.storetaxrulegroup').val(0);
                        $this.closest('tr').find('.storepricetaxincl').val('0.00');
                        $this.closest('tr').find('.storepricereductiontype').val('amount');
                        $this.closest('tr').find('.storepricereduction').val('0.00');
                        $this.closest('tr').find('.storepricefinalprice').html(STformatCurrency('0'));
                    }

                }
            },
            complete: function() {
                $this.html(btnContent);
            }
        });
    });
});

/*
 * myClass
 */
var ScPOS_StorePrice = function(options) {

    /*
     * Variables accessible
     * in the class
     */
    var vars = {
        myVar: 'original Value'
    };

    /*
     * Can access this.method
     * inside other methods using
     * root.method()
     */
    var root = this;

    /*
     * Constructor
     */
    this.construct = function(options) {
        $.extend(vars, options);
    };

    /*
     * Public method
     */
    this.getURLParameters = function() {
        var prmstr = window.location.search.substr(1);
        return prmstr !== null && prmstr !== "" ? transformToAssocArray(prmstr) : {};
    };

    var transformToAssocArray = function(prmstr) {
        var params = {};
        var prmarr = prmstr.split("&");
        for (var i = 0; i < prmarr.length; i++) {
            var tmparr = prmarr[i].split("=");
            params[tmparr[0]] = tmparr[1];
        }
        return params;
    };

    var getTimeStamp = function() {
        var d = new Date();
        return d.getTime();
    };

    this.prepareImport = function(ext, offset, limit) {
        var dfd = $.Deferred();

        $.ajax({
            type: "GET",
            url: sc_storeprice_link,
            dataType: "json",
            data: {
                t: getTimeStamp(),
                action: "prepareImport",
                ajax: true
            },
            success: function(jsonData) {
                if (jsonData !== null) {
                    var obj = jQuery.parseJSON(JSON.stringify(jsonData));

                    ief = obj.importerrorfilename;
                    scposinstalled = parseInt(obj.soracaisseposisinstalled);

                    root.executeImport(
                            ext,
                            offset,
                            limit
                            ).done(function() {
                        dfd.resolve();
                    });

                }
            },
            error: function(e) {
                if (
                        parseInt(e.status) !== 200 &&
                        parseInt(e.status) !== 301 &&
                        parseInt(e.status) !== 302 &&
                        parseInt(e.status) !== 303 &&
                        parseInt(e.status) !== 304
                        ) {
                    if (e.responseText !== "") {
                        error = $.parseJSON(e.responseText);
                        if (error.length > 0) {
                            dfd.reject(error);
                        }
                    }
                }
            }
        });

        return dfd.resolve();
    };

    this.executeImport = function(ext, offset, limit) {
        var dfd = $.Deferred();

        $.ajax({
            type: "GET",
            url: sc_storeprice_link,
            dataType: "json",
            data: {
                t: getTimeStamp(),
                action: "executeImport",
                ajax: true,
                ext: ext,
                offset: offset,
                limit: limit,
                ief: ief,
                id_store: idStore
            },
            success: function(jsonData) {
                if (jsonData !== null) {
                    var obj = jQuery.parseJSON(JSON.stringify(jsonData));
                    if (obj.success !== undefined) {
                        if (obj.success === 1) {
                            root.executeImport(
                                    ext,
                                    offset + import_packet,
                                    import_packet
                                    ).done(function() {
                                dfd.resolve();
                            });
                        } else {
                            dfd.resolve();
                            swal({
                                text: obj.success,
                                type: "success",
                                confirmButtonColor: "#a5dc86",
                                confirmButtonText: "OK",
                            }).then((result) => {
                                if (result) {
                                    window.location = sc_storeprice_link + (obj.wError == 1 ? "&dlreport=1&rfn=" + ief : '');
                                }
                            });
                        }
                    } else {
                        dfd.resolve();
                        swal({
                            text: obj.error,
                            type: "error",
                            confirmButtonColor: "#e82981",
                            confirmButtonText: "OK"
                        });
                    }
                }
            },
            error: function(e) {
                if (
                        parseInt(e.status) !== 200 &&
                        parseInt(e.status) !== 301 &&
                        parseInt(e.status) !== 302 &&
                        parseInt(e.status) !== 303 &&
                        parseInt(e.status) !== 304
                        ) {
                    if (e.responseText !== "") {
                        error = $.parseJSON(e.responseText);
                        if (error.length > 0) {
                            dfd.reject(error);
                        }
                    }
                }
            }
        });

        return dfd.resolve();
    };

    /*
     * Pass options when class instantiated
     */
    this.construct(options);

};


/*
 * USAGE
 */

/*
 * Set variable myVar to new value
 */
// ---> var newMyClass = new myClass({ myVar : 'new Value' });

/*
 * Call myMethod inside myClass
 */
// ---> newMyClass.myPublicMethod();
//}
