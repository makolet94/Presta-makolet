<div class="panel">
<div class="form-wrapper">
    <h2>{l s='Barcode management' mod='soracaissepos'}</h2>
    <p class="bdesc">
        {l s='Sora Caisse POS is able to natively scan static EAN13 codes (1 code = 1 product) by enabling this feature, Sora Caisse POS will be able to interpret dynamic EAN13 barcodes (1 code = 1 product + its price). So after scanning a product with a dynamic EAN13 code, the code will be broken down to identify the product and recover its price.' mod='soracaissepos'}
    </p>
    <div class="form-group">
        <label class="control-label col-lg-3">
            {l s='Activate advanced barcode reader' mod='soracaissepos'}
        </label>

        <div class="col-lg-9">
            <span class="switch prestashop-switch fixed-width-lg">
                <input name="barcodeadvreader" id="barcodeadvreader_on" value="1"
                    {if !empty($barcodeadvreader)}checked="checked" {/if} type="radio">
                <label for="barcodeadvreader_on">{l s='Yes' mod='soracaissepos'}</label>
                <input name="barcodeadvreader" id="barcodeadvreader_off" value="0"
                    {if empty($barcodeadvreader)}checked="checked" {/if} type="radio">
                <label for="barcodeadvreader_off">{l s='No' mod='soracaissepos'}</label>
                <a class="slide-button btn"></a>
            </span>
        </div>
    </div>
    <div id="barcode-bk" class="barcode-bk" {if empty($barcodeadvreader)}style="display:none;" {/if}>
        <div class="line-first">
            <img src="{$SC_MODULE_DIR|escape:'htmlall':'UTF-8'}views/img/barcode.png">
        </div>
        <div class="line-second">
            <div class="barcode-arrow left">
                <img src="{$SC_MODULE_DIR|escape:'htmlall':'UTF-8'}views/img/arrow.png">
            </div>
            <div class="barcode-arrow right">
                <img src="{$SC_MODULE_DIR|escape:'htmlall':'UTF-8'}views/img/arrow.png">
            </div>
        </div>
        <div class="line-third">
            <div class="barcode-form-bk">
                <label class="barcode-form-label">
                    {l s='EAN identifier mapped on' mod='soracaissepos'}
                </label>
                <div class="barcode-form-input">
                    <select name="barcodeproductmapping">
                        <option value="reference"
                            {if $barcodeproductmapping == 'reference'}selected="selected" {/if}>
                            {l s='Product internal reference' mod='soracaissepos'}</option>
                        <option value="supplier_reference"
                            {if $barcodeproductmapping == 'supplier_reference'}selected="selected"
                            {/if}>
                            {l s='Product supplier reference' mod='soracaissepos'}</option>
                        <option value="ean13" {if $barcodeproductmapping == 'ean13'}selected="selected"
                            {/if}>{l s='Product first seven EAN13 characters' mod='soracaissepos'}
                        </option>
                    </select>
                </div>
            </div>
            <div class="barcode-form-bk">
                {* Taux de conversion par rapport à l'EURO*}
                <label class="barcode-form-label">
                    {l s='Conversion rate against the %s (%s)' sprintf=[$currency->name, $currency->sign] mod='soracaissepos'}
                </label>
                <div class="barcode-form-input">
                    <input class="isDecimal autoselect" type="text" name="barcodepriceconvert"
                        value="{if $barcodepriceconvert <=0}1{else}{$barcodepriceconvert}{/if}" />
                </div>
                <label class="barcode-form-label">
                    {l s='Round converted price' mod='soracaissepos'}
                </label>
                <div class="barcode-form-input">
                    <select name="barcodepriceround">
                        <option value="roundup" {if $barcodepriceround == 'roundup'}selected="selected"
                            {/if}>{l s='Round up' mod='soracaissepos'}</option>
                        <option value="rounddown"
                            {if $barcodepriceround == 'rounddown'}selected="selected" {/if}>
                            {l s='Round down' mod='soracaissepos'}</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-footer">
        <button type="submit" class="btn btn-default pull-right" name="submitSoraBarcodeReader"><i
                class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
    </div>
</div>
</div>