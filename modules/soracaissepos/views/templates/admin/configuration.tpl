{*
* SORA CAISSE POS
*
*  @author    Sora Websoft SARL <support@sora-websoft.com>
*  @copyright 2012-2024 Sora Websoft SARL
*  @license   Copyright (c) SARL Sora Websoft
*}
<form id="soracaissepos-config" class="defaultForm form-horizontal" action="" method="post">
    {if !empty($mismatchVersion)}
        <div class="panel">
            <div class="bootstrap scnotindex">
                <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}">
                    {l s='Your Sora Caisse POS database is not up to date, click on "Upgrade Sora Caisse POS Database" button for update this' mod='soracaissepos'}
                </div>
            </div>
            <div class="panel-footer">
                <button type="submit" class="btn btn-default pull-right" name="submitUpdateDatabase"><i
                        class="process-icon-save"></i> {l s='Upgrade Sora Caisse POS Database' mod='soracaissepos'}</button>
            </div>
        </div>
    {else}

        {if isset($smarty.get.fail)}
            {if $smarty.get.fail == 1}
                <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}">
                    {l s='Error while deleting decimal unit' mod='soracaissepos'}
                </div>
            {/if}
        {/if}

        {if $_SC_POS_DEV_ == 1}
            <div class="bootstrap">
                <div class="{if empty($swVersion)}alert alert-warning{else}conf{/if}">
                    {l s='Your Sora Caisse POS connector is in maintenance mode' mod='soracaissepos'}
                </div>
            </div>
        {/if}
        <div class="SCConfTabs TabsVertical">

            <ul class="SCConfTabsNavigation">
                <li><a href="#">{l s='Documentation / Support' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='PrestaShop Products Indexing' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='PrestaShop Orders and Stocks' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='PrestaShop Cart Rules' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='PrestaShop Customers' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='Store Price' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='Barcode management' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='Decimal quantity units' mod='soracaissepos'}</a></li>
                <li><a href="#">{l s='Advanced settings' mod='soracaissepos'}</a></li>
                {hook h='displayScPosTab' content=0}
                {if $_SC_POS_DEV_ == 1}
                    <li><a href="#">{l s='Developer mode' mod='soracaissepos'}</a></li>
                {/if}
            </ul>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_prerequisites.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_indexer.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_psorder.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_cartrules.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_customers.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_storeprice.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_barcode.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_decimal.tpl"}
            </div>
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_advanced.tpl"}
            </div>
            {hook h='displayScPosTab' content=1}
            <div class="SCConfTabsContent">
                {include file="./_partials/configuration/_devmode.tpl"}
            </div>
        </div>
    {/if}
</form>
<div class="swfooter" style="{if $swVersion == 1}margin-top:20px;{/if}">
    <div class="swlogo">
        <img src="{$footerimg|escape:'htmlall':'UTF-8'}" />
    </div>
    {$footerlinefirst|escape:'htmlall':'UTF-8'}
    <br />
    {$footerlinesecond|escape:'htmlall':'UTF-8'}
    <br />
    {$footerlinethird|escape:'htmlall':'UTF-8'}
</div>