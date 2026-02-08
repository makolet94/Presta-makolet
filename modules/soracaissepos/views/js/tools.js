/**
 * SORA CAISSE POS
 *
 *  @author    Sora Websoft SARL <support@sora-websoft.com>
 *  @copyright 2012-2022 Sora Websoft SARL
 *  @license   Copyright (c) SARL Sora Websoft
 */

$(document).ready(function() {
    $(document).on('keyup input propertychange', '.isDecimal', function(e) {
        var $this = $(this);
        isNumeric($this, $this.val(), 'decimal');
    });

    $(document).on('click', '.autoselect', function(e) {
        $(this).select();
    });
});


function calculateFinalPrice(obj)
{
    parent = obj.closest('tr');

    price = parseFloat(parent.find('.storepricetaxincl').val());
    reduction = parseFloat(parent.find('.storepricereduction').val());
    reductiontype = parent.find('.storepricereductiontype').val();

    if (reductiontype == 'percentage') {
        price = price - (price * (reduction / 100));
    } else {
        price = price - reduction;
    }

    if (isNaN(price)) {
        price = 0;
    }

    parent.find('.storepricefinalprice').html(STformatCurrency(price.toFixed(2)));
}

function STformatNumber(value, numberOfDecimal, thousenSeparator, virgule)
{
    var val_string = value + '';
    var tmp = val_string.split('.');
    var abs_val_string = (tmp.length === 2) ? tmp[0] : val_string;
    var deci_string = ('0.' + (tmp.length === 2 ? tmp[1] : 0)).substr(2);
    var nb = abs_val_string.length;

    for (var i = 1; i < 4; i++) {
        if (value >= Math.pow(10, (3 * i))) {
            abs_val_string = abs_val_string.substring(0, nb - (3 * i)) + thousenSeparator + abs_val_string.substring(nb - (3 * i));
        }
    }

    if (parseInt(numberOfDecimal) === 0) {
        return abs_val_string;
    }

    return abs_val_string + virgule + (deci_string > 0 ? deci_string : '00');
}

function STformatCurrency(price)
{
    var blank = '';
    price = parseFloat(price).toFixed(2);
    if (STcurrencyBlank > 0) {
        blank = ' ';
    }
    if (STcurrencyFormat == 1) {
        return STcurrencySign + blank + STformatNumber(price, 2, ',', '.');
    }
    if (STcurrencyFormat == 2) {
        return (STformatNumber(price, 2, ' ', ',') + blank + STcurrencySign);
    }
    if (STcurrencyFormat == 3) {
        return (STcurrencySign + blank + STformatNumber(price, 2, '.', ','));
    }
    if (STcurrencyFormat == 4) {
        return (STformatNumber(price, 2, ',', '.') + blank + STcurrencySign);
    }
    if (STcurrencyFormat == 5) {
        return (STcurrencySign + blank + STformatNumber(price, 2, '\'', '.'));
    }

    return price;
}

function isNumeric(obj, value, type)
{
    value = value.replace(' ', '');

    var CleanValue = value;

    if (isNaN(value)) {

        if (type == 'decimal' || type == 'decimalWnegative') {

            /*EMPECHE DE PASSER UN NOMBRE MAL FORMé (1.2.1 devient 1.21, 1..21 devient 1.21)*/
            aValue = value.split('');
            bPointFinded = false;
            value = '';

            $(aValue).each(function(i, letter) {
                if (letter == '.') {
                    if (bPointFinded === false) {
                        value += letter;
                        bPointFinded = true;
                    }
                } else {
                    value += letter;
                }
            });
            /*FIN EMPECHE DE PASSER UN NOMBRE MAL FORMé*/
        }

        if (type == 'intWnegative' || type == 'decimalWnegative') {

            /*EMPECHE DE PASSER UN NOMBRE MAL FORMé (--1.21 devient -1.21, -1-21 devient -121)*/
            aValue = value.split('');
            value = '';

            $(aValue).each(function(i, letter) {
                if (letter == '-') {
                    if (i === 0) {
                        value += letter;
                    }
                } else {
                    value += letter;
                }
            });
            /*FIN EMPECHE DE PASSER UN NOMBRE MAL FORMé*/
        }

        if (type == 'int') {
            CleanValue = value.replace(new RegExp("[^(0-9)]", "g"), "");

        } else if (type == 'decimal') {

            CleanValue = value.replace(new RegExp("[^(0-9).]", "g"), "");

            if (CleanValue.toString().substr(0, 1) == '-') {
                CleanValue = php_str_replace('-', '', CleanValue);
            }
        } else if (type == 'intWnegative') {
            CleanValue = value.replace(new RegExp("[^(0-9)-]", "g"), "");

        } else if (type == 'decimalWnegative') {
            CleanValue = value.replace(new RegExp("[^(0-9).-]", "g"), "");
        }
    } else {

        if (type == 'int' && parseInt(value) !== 0) {
            CleanValue = parseInt(value);
        }
    }

    if (type == 'intWnegative' || type == 'decimalWnegative') {
        if (isNaN(CleanValue) && CleanValue != '-') {
            CleanValue = '';
        }
    } else if (isNaN(CleanValue)) {
        CleanValue = '';
    }

    if (CleanValue.toString().substr(0, 2) == '-0') {
        CleanValue = php_str_replace('-', '', CleanValue);
    }

    obj.val(CleanValue);
}
