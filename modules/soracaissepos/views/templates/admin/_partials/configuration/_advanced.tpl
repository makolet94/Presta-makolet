<div class="panel">
    <div class="form-wrapper">
        <h2>{l s='Advanced settings' mod='soracaissepos'}</h2>
        <p class="bdesc">
            {l s='These parameters are advanced parameters, which are used for communication with the Sora Caisse POS API. Do not change anything if you do not know what you are doing' mod='soracaissepos'}
            {*Ces paramètres sont des paramètres avancés, qui servent à la communication avec l'API Sora Caisse POS. Ne modifiez rien si vous ne savez pas ce que vous faites*}
        </p>
        <p class="bdesc">
            {l s='Server IP:' mod='soracaissepos'} {$server_ip|escape:'htmlall':'UTF-8'}
        </p>

        {if is_string($aStores)}
            <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}">
                {$aStores}
            </div>
        {else}

            {assign var='bcws' value='0'}

            {if isset($aStoresWsUrl)}
                {if !empty($aStoresWsUrl.cws)}
                    {assign var='bcws' value='1'}
                {/if}
            {/if}

            {foreach from=$aStores key=id_store item=store}
                <input name="ws_id_store[]" type="hidden" value="{$id_store|escape:'htmlall':'UTF-8'}">

                <div class="form-group">
                    <label class="control-label col-lg-4">
                        {$store|escape:'htmlall':'UTF-8'} :
                        {l s='Front office URL for Webservices communication, keep empty for use context' mod='soracaissepos'}
                    </label>
                    <div class="col-lg-4">
                        <input name="fo_url[]" type="text"
                            value="{if !empty($bcws) && isset($aStoresWsUrl.cws[$id_store])}{$aStoresWsUrl.cws[$id_store]|escape:'htmlall':'UTF-8'}{/if}">
                        <div class="help-block scpos-help-block-danger">
                            {l s='URL without protocol and must finish by slash ex:' mod='soracaissepos'}&nbsp;www.sora-caisse.com/
                        </div>
                    </div>
                </div>
            {/foreach}
        {/if}

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Default Country for retrieve PrestaShop Products Prices' mod='soracaissepos'}
            </label>

            <div class="col-lg-8">

                <select class="form-control fixed-width-xxl" name="pricecountry">
                    <option value="0" {if empty($sel_country)}selected="selected" {/if}>
                        {l s='Keep default parameter' mod='soracaissepos'}</option>
                    {foreach from=$aCountries item=country}
                        <option value="{$country.id_country|escape:'htmlall':'UTF-8'}"
                            {if $sel_country == $country.id_country}selected="selected" {/if}>
                            {$country.name|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>

            </div>
        </div>

        {if $adv_stock_management > 0}
            <div class="form-group">
                <label class="control-label col-lg-4">
                    {l s='Default Wholesale Prices retrieve' mod='soracaissepos'}
                </label>
                <div class="col-lg-8">
                    <select class="form-control fixed-width-xxl" name="wholesalepriceretrieve">
                        <option value="0" {if $sel_wholesalepriceretrieve == 0}selected="selected" {/if}>
                            {l s='get wholesale price from Product Sheet' mod='soracaissepos'}</option>
                        <option value="1" {if $sel_wholesalepriceretrieve == 1}selected="selected" {/if}>
                            {l s='get wholesale price from Warehouse (Advanced Stock Management)' mod='soracaissepos'}
                        </option>
                    </select>
                </div>
            </div>
        {/if}

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Default Wholesale Prices retrieve' mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <select class="form-control fixed-width-xxl" name="wholesalepricemode">
                    <option value="0" {if $sel_wholesalepricemode == 0}selected="selected" {/if}>
                        {l s='Combination -> Product -> Supplier' mod='soracaissepos'}</option>
                    <option value="1" {if $sel_wholesalepricemode == 1}selected="selected" {/if}>
                        {l s='Supplier -> Combination -> Product' mod='soracaissepos'}</option>
                </select>
            </div>
        </div>


        {if $multi_shop_management > 0}
            <div class="form-group">
                <label class="control-label col-lg-4">
                    {l s='Retrieving customers' mod='soracaissepos'}
                </label>
                <div class="col-lg-8">
                    <select class="form-control fixed-width-xxl" name="customerretrieve">
                        <option value="0" {if $sel_customerretrieve == 0}selected="selected" {/if}>
                            {l s='All customers from all shops' mod='soracaissepos'}</option>
                        <option value="1" {if $sel_customerretrieve == 1}selected="selected" {/if}>
                            {l s='Retrieve customers for shop assocated to store' mod='soracaissepos'}</option>
                        <option value="2" {if $sel_customerretrieve == 2}selected="selected" {/if}>
                            {l s='Use PrestaShop shop rules for retrieve customers' mod='soracaissepos'}
                        </option>
                    </select>
                </div>
            </div>
        {/if}

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Categories max depth to display in SCPOS Catalogue [/1] (lower value improve performance and doesn\'t impact products search or index)' tags=['<br>'] mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <select class="form-control fixed-width-xxl" name="maxdepthcategory">
                    {for $i=2 to 6 step 1 max=6}
                        <option value="{$i}" {if $sel_maxdepthcategory == $i}selected="selected" {/if}>
                            {$i}&nbsp;{l s='levels' mod='soracaissepos'}</option>
                    {/for}
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Reset Sora Caisse POS E-com key' mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <button type="submit" class="btn btn-default" name="submitResetEcomKey"><i class="icon-eraser"></i>
                    {l s='Reset E-com key' mod='soracaissepos'}</button>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Resync your Sora Caisse POS orderslip' mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <button type="submit" class="btn btn-default" name="submitSyncOrderslip"><i class="icon-cog"></i>
                    {l s='Resync Orderslip' mod='soracaissepos'}</button>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Clear connector cache' mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <button type="submit" class="btn btn-default" name="submitClearCache"><i class="icon-trash"></i>
                    {l s='Clear cache' mod='soracaissepos'}</button>
            </div>
        </div>

        <div class="panel-footer">
            <button type="submit" class="btn btn-default pull-right" name="submitSoraWs"><i
                    class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
        </div>
    </div>

</div>