<div class="panel" id="scindexer">
<div class="form-wrapper">
    <h2>{l s='Indexer Sora Caisse POS' mod='soracaissepos'}</h2>
    {if is_string($aStores)}
        <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}" style="text-align:left;">
            {$aStores}
        </div>
    {elseif !empty($sShop)}
        <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}" style="text-align:left;">
            {$sShop}
        </div>
    {elseif empty($aShopList)}
        <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}" style="text-align:left;">
            {l s='Unable to find shop list from licence, Please log to Sora Caisse POS before use this functionality.' mod='soracaissepos'}
        </div>
    {else}
        <div class="row scposindexer-card-placeholder js_scindex-form js_scposindexer-card-placeholder">
        </div>
        <div class="bootstrap">
            <div class="js_scindex-form {if empty($swVersion)}alert alert-info{else}info{/if}">
                {l s='Click on "%s" or "%s" to start indexing. This may take anywhere from a few seconds to several hours.' mod='soracaissepos' sprintf=[{l s='Index all products' mod='soracaissepos'},
                {l s='Update index' mod='soracaissepos'}]}<br /><b>{l s='Please do not leave this page before the end of the indexing process' mod='soracaissepos'}</b>
            </div>
            <div class="js_scindex-process {if empty($swVersion)}alert alert-info{else}info{/if}">
                {l s='Indexing in progress. This may take anywhere from a few seconds to several hours.' mod='soracaissepos'}<br /><b>{l s='Please do not leave this page before the end of the indexing process' mod='soracaissepos'}</b>
            </div>
        </div>

        <div class="scindex-desc js_scindex-form">
            <p>{l s='Click "Index all products" for set up indexing of your catalog the first time and all products created / edited / deleted from your PrestaShop product sheets will be automatically managed in the Sora Caisse index, which means that you will need to re-execute indexing only In case of a problem or if you change the settings below.' mod='soracaissepos'}
            </p>
            <br>
            <p>{l s='Index products only for Shop default lang (products are retrieve in default lang on Sora Caisse interfaces)' mod='soracaissepos'}&nbsp;&nbsp;<input
                    name="only_default_lang" id="only_default_lang" type="checkbox" checked="checked"
                    value="1"><br>
            </p>
            <div class="form-group d-flex align-items-center">
                {foreach from=$aShopsCategories key=idshop item=sc}
                    <label class="control-label col-lg-4 font-weight-bold">
                        {l s='Root Category for shop %s' sprintf=[$sc.name] mod='soracaissepos'}
                    </label>

                    <select class="form-control fixed-width-xxl psrootcategoryindex"
                        name="psrootcategoryindex[]">
                        <option value="" {if empty($sc.selected)}selected="selected" {/if}>
                            {l s='Keep PrestaShop native root (index all products of my catalog)' mod='soracaissepos'}
                        </option>
                        {foreach from=$sc.cats item=c}
                            <option value="{$idshop}-{$c.id_category|intval}"
                                {if $c.id_category == $sc.selected}selected="selected" {/if}>
                                {str_repeat('&nbsp;', $c.sub)}{html_entity_decode($c.name)|escape:'htmlall':'UTF-8'}
                            </option>
                        {/foreach}
                    </select>
                {/foreach}
            </div>

            {if !empty($ImageList)}
                <div class="form-group d-flex align-items-center">
                    <label class="control-label col-lg-4 font-weight-bold">
                        {l s='Default image format for product image URL' mod='soracaissepos'}
                    </label>
                    <select id="psimageindex" class="form-control fixed-width-xxl" name="psimageindex">
                        {foreach from=$ImageList item=img}
                            <option value="{$img.value|escape:'htmlall':'UTF-8'}"
                                {if $img.value == $ImageType}selected="selected" {/if}>
                                {$img.value|escape:'htmlall':'UTF-8'} -
                                {$img.width|escape:'htmlall':'UTF-8'}x{$img.height|escape:'htmlall':'UTF-8'}
                            </option>
                        {/foreach}
                    </select>
                </div>
            {else}
                <input type="hidden" id="psimageindex" value="">
                <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}" style="text-align:left;">
                    {l s='Unable to retrieve PrestaShop images list, please create new image products format in PrestaShop image manager with size : 150x150px minimum and 800x800px maximum' mod='soracaissepos'}}
                </div>
            {/if}
            {if count($aShopList) > 1}
                <div class="row">
                    <div class="col-lg-12">
                        <label class="control-label col-lg-4 font-weight-bold">
                            {l s='Shops associated to Sora Caisse POS stores to index' mod='soracaissepos'}
                        </label>
                    </div>
                    <div class="col-lg-12">
                        {foreach from=$aShopList item=shop}
                            <div class="row d-flex">
                                <label class="control-label col-xs-7 col-lg-4">
                                    {$shop.shopname|escape:'htmlall':'UTF-8'}
                                </label>
                                <div class="col-xs-5 col-lg-8">
                                    <span class="switch prestashop-switch fixed-width-lg">
                                        <input name="shop_index_{$shop.shopid|intval}"
                                            id="shop_index_{$shop.shopid|intval}_on" class="js_shop_index_on"
                                            value="{$shop.shopid|intval}"
                                            {if !empty($disable_stock)}checked="checked" {/if} type="radio">
                                        <label
                                            for="shop_index_{$shop.shopid|intval}_on">{l s='Yes' mod='soracaissepos'}</label>
                                        <input name="shop_index_{$shop.shopid|intval}"
                                            id="shop_index_{$shop.shopid|intval}_off" class="js_shop_index_off"
                                            value="0" {if empty($disable_stock)}checked="checked" {/if}
                                            type="radio">
                                        <label
                                            for="shop_index_{$shop.shopid|intval}_off">{l s='No' mod='soracaissepos'}</label>
                                        <a class="slide-button btn"></a>
                                    </span>

                                </div>
                            </div>
                        {/foreach}
                    </div>
                </div>
            {else}
                <input class="js_shop_index_on js_uncheckable d-none" value="{$aShopList[0]['shopid']|intval}"
                    checked="checked" type="radio">
            {/if}
        </div>

        <div class="clearfix"></div>

        <div class="bottombtns js_scindex-form d-flex justify-content-center">

            <button type="button" value="1" class="btn btn-primary js_scindexproduct" data-update="0">
                {l s='Index all products' mod='soracaissepos'}
            </button>

            <button type="button" value="1" class="btn btn-default js_scindexproduct" data-update="1">

                <div class="d-flex w100 flex-direction-column">
                    <span class="uppercase">{l s='Update index' mod='soracaissepos'}</span>
                    <small>{l s='Index missing products or resume indexing' mod='soracaissepos'}</small>
                </div>
            </button>
        </div>

        <div class="clearfix"></div>

        <div class="js_scindex-process js_sc-index-running"></div>
    {/if}
    <div class="js_scindex-form">
        <hr />
        <h2>{l s='Cron Task' mod='soracaissepos'}</h2>
        {l s='To automate the indexing of your catalog for [1]all shops[/1], you must add the following cron task:' mod='soracaissepos' tags=['<span class="scpos-highlighter scpos-highlighter-danger">']}
        <br>
        <br>
        <span
            class="scpos-highlighter scpos-highlighter-danger">{l s='We recommend that you schedule these tasks outside of your site s busy hours and Sora Caisse POS usage hours.' mod='soracaissepos'}</span>
        <br>
        <br>
        {l s='Task for rebuild all products index' mod='soracaissepos'}
        <pre class="scpos-cron-link">{$aIndexerCronURL.global.rebuild|escape:'htmlall':'UTF-8'}</pre>
        <br>
        {l s='Task for update products index' mod='soracaissepos'}
        <pre class="scpos-cron-link">{$aIndexerCronURL.global.update|escape:'htmlall':'UTF-8'}</pre>
        <br>
        <h4 class="font-weight-bold">{l s='OR' mod='soracaissepos'}</h4>
        <br>
        {l s='To automate the indexing of your catalog [1]by shop[/1], you must add the following cron task' mod='soracaissepos' tags=['<span class="scpos-highlighter scpos-highlighter-danger">']}
        <br>
        <br>
        <span
            class="scpos-highlighter scpos-highlighter-danger">{l s='We recommend that you schedule these tasks outside of your site s busy hours and Sora Caisse POS usage hours.' mod='soracaissepos'}</span>
        <br>
        <br>
        {foreach from=$aIndexerCronURL.shop key=key item=group}
            {foreach from=$group item=link}
                {if $key == 'rebuild'}
                    {l s='Task for rebuild all products index for shop %s' sprintf=[$link.shopname]}
                {elseif $key == 'update'}
                    {l s='Task for update products index for shop %s' sprintf=[$link.shopname]}
                {/if}

                <pre class="scpos-cron-link">{$link.url|escape:'htmlall':'UTF-8'}</pre>
                <br>
            {/foreach}
        {/foreach}
    </div>
</div>
</div>