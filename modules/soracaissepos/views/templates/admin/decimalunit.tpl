{*
* SORA CAISSE POS
*
*  @author    Sora Websoft SARL <support@sora-websoft.com>
*  @copyright 2012-2018 Sora Websoft SARL
*  @license   Copyright (c) SARL Sora Websoft
*}
<div class="bootstrap">
    <div class="{if empty($swVersion)}alert alert-info{else}info{/if}">
        {l s='You can define measuring unit. For decimals products: If you have Sora Websoft Decimal module for PrestaShop, your stock will be manage in decimal otherwise your stock will not be manage' mod='soracaissepos'}
    </div>
</div>

{if $success > 0}
    <div class="bootstrap">
        <div class="{if empty($swVersion)}alert alert-success{else}conf{/if}" style="display:block;">
            {l s='Decimals units successfully updated' mod='soracaissepos'}
        </div>
    </div>
{/if}

<form class="defaultForm form-horizontal soracaisseposstoreprice" action="" method="post">
    <div class="panel">
        <div class="panel-heading">
            {l s='Products decimals units' mod='soracaissepos'}
        </div>

        <div class="form-group">
            <label class="control-label col-lg-2">
                {l s='Store' mod='soracaissepos'}
            </label>

            <div class="col-lg-4">
                <select name="searchbystore">

                    <option value="0" {if (isset($smarty.post.searchbystore) && $smarty.post.searchbystore == 0) || !isset($smarty.post.searchbystore)}selected=selected"{/if}>{l s='Choose store' mod='soracaissepos'}</option>
                    {if !empty($aStores)}
                        {foreach from=$aStores key=id_store item=store}
                            <option value="{$id_store|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbystore) && $smarty.post.searchbystore == $id_store}selected=selected"{/if}>{$store|escape:'htmlall':'UTF-8'}</option>
                        {/foreach}
                    {/if}
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-2">
                {l s='Search by keyword' mod='soracaissepos'}
            </label>

            <div class="col-lg-4">
                <input type="text" name="searchbykeyword" value="{if isset($smarty.post.searchbykeyword)}{$smarty.post.searchbykeyword|escape:'htmlall':'UTF-8'}{/if}" autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-2">
                {l s='Category' mod='soracaissepos'}
            </label>

            <div class="col-lg-4">
                <select name="searchbycategory">

                    <option value="0" {if (isset($smarty.post.searchbycategory) && $smarty.post.searchbycategory == 0) || !isset($smarty.post.searchbycategory)}selected=selected"{/if}>{l s='All categories' mod='soracaissepos'}</option>

                    {foreach from=$aCategories item=c}

                        {assign var=strrep value=(($c.sub * 2) - 2)}
                        {if $strrep < 0}
                            {assign var=strrep value=0}
                        {/if}

                        <option value="{$c.id_category|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbycategory) && $smarty.post.searchbycategory == $c.id_category}selected=selected"{/if}>{'&nbsp;'|str_repeat:$strrep}{$c.name}</option>
                    {/foreach}
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-2">
                {l s='Supplier' mod='soracaissepos'}
            </label>

            <div class="col-lg-4">
                <select name="searchbysupplier">

                    <option value="0" {if (isset($smarty.post.searchbysupplier) && $smarty.post.searchbysupplier == 0) || !isset($smarty.post.searchbysupplier)}selected=selected"{/if}>{l s='All suppliers' mod='soracaissepos'}</option>

                    {foreach from=$aSuppliers item=s}
                        <option value="{$s.id_supplier|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbysupplier) && $smarty.post.searchbysupplier == $s.id_supplier}selected=selected"{/if}>{$s.name|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
            </div>
        </div>

        <div class="panel-footer">
            <button type="submit" class="btn btn-default pull-right" name="submitSearchDecimalUnit"><i class="icon-search"></i> {l s='Search' mod='soracaissepos'}</button>
        </div>
    </div>
</form>

<form class="defaultForm form-horizontal" action="" method="post">
    <input type="hidden" value="{if isset($smarty.post.searchbystore)}{$smarty.post.searchbystore|escape:'htmlall':'UTF-8'}{/if}" name="searchbystore"/>
    <input type="hidden" value="{if isset($smarty.post.searchbykeyword)}{$smarty.post.searchbykeyword|escape:'htmlall':'UTF-8'}{/if}" name="searchbykeyword"/>
    <input type="hidden" value="{if isset($smarty.post.searchbycategory)}{$smarty.post.searchbycategory|escape:'htmlall':'UTF-8'}{/if}" name="searchbycategory"/>
    <input type="hidden" value="{if isset($smarty.post.searchbysupplier)}{$smarty.post.searchbysupplier|escape:'htmlall':'UTF-8'}{/if}" name="searchbysupplier"/>

    {if isset($aProducts) && !empty($aProducts)}

        <div class="panel">
            <div class="panel-heading">
                {l s='Products list' mod='soracaissepos'}
            </div>

            <table class="table table-striped" id="storepriceproductlist">
                <thead>
                    <tr>
                        <th></th>
                        <th>{l s='ID' mod='soracaissepos'}</th>
                        <th>{l s='Image' mod='soracaissepos'}</th>
                        <th>{l s='Product name' mod='soracaissepos'}</th>
                        <th>{l s='Supplier' mod='soracaissepos'}</th>
                        <th>{l s='Supplier ref.' mod='soracaissepos'}</th>
                        <th>{l s='Reference' mod='soracaissepos'}</th>
                        <th>
                            {l s='Product decimal unit' mod='soracaissepos'}
                            <br>
                            <select id="productdecimalunit">
                                <option value="0">{l s='No decimal' mod='soracaissepos'}</option>
                                {foreach from=$aDecimalList item='d'}
                                    <option value="{$d.id_type|escape:'htmlall':'UTF-8'}">{$d.type|escape:'htmlall':'UTF-8'}</option>
                                {/foreach}
                            </select>

                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$aProducts item='p' name='productlist'}

                        {assign var=index value=$smarty.foreach.productlist.iteration - 1}

                        <tr>
                            <td class="storepriceaction">
                                <a title="{l s='Go to the product sheet:' mod='soracaissepos'} {$p.name|escape:'htmlall':'UTF-8'}" href="{$p.bo_link|escape:'htmlall':'UTF-8'}" target="_blank">
                                    {if $PS_VERSION < 1.6}
                                        <img alt="{l s='Edit' mod='soracaissepos'}" src="../img/admin/edit.gif">
                                    {else}
                                        <i class="icon-file-powerpoint-o"></i>
                                    {/if}
                                </a>
                            </td>
                            <td>{$p.id_product|escape:'htmlall':'UTF-8'}</td>
                            <td><img class="storepriceimg" src="{$p.image|escape:'htmlall':'UTF-8'}"></td>
                            <td>{$p.name|escape:'htmlall':'UTF-8'}</td>
                            <td>{$p.supplier_name|escape:'htmlall':'UTF-8'}</td>
                            <td>{$p.supplier_reference|escape:'htmlall':'UTF-8'}</td>
                            <td>{$p.reference|escape:'htmlall':'UTF-8'}</td>
                            <td>
                                <select class="productdecimalunit" name="productdecimalunit[]">
                                    <option value="0" {if (isset($smarty.post.productdecimalunit[$index]) && $smarty.post.productdecimalunit[$index] == 0) || (isset($p.idDecimalType) && $p.idDecimalType == 0)}selected=selected"{/if}>{l s='No decimal' mod='soracaissepos'}</option>
                                    {foreach from=$aDecimalList item='d'}
                                        <option value="{$d.id_type|escape:'htmlall':'UTF-8'}" {if (isset($smarty.post.productdecimalunit[$index]) && $smarty.post.productdecimalunit[$index] == $d.id_type) || (isset($p.idDecimalType) && $p.idDecimalType == $d.id_type)}selected=selected"{/if}>{$d.type|escape:'htmlall':'UTF-8'}</option>
                                    {/foreach}
                                </select>
                                <input type="hidden" name="decimalunitidproduct[]" value="{$p.id_product|escape:'htmlall':'UTF-8'}">
                            </td>
                            <td><button type="button" class="deleteproduct btn btn-default" data-idp="{$p.id_product|escape:'htmlall':'UTF-8'}">
                                    <i class="icon-times"></i>
                                </button></td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
            <input type="hidden"  value="1" name="submitSetDecimalUnit"/>
            <div class="panel-footer">
                <button type="submit" class="btn btn-default pull-right" name="submitDecimalUnit"><i class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
            </div>
        </div>
    {/if}
</form>
