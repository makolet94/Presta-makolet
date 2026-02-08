{*
* SORA CAISSE POS
*
*  @author    Sora Websoft SARL <support@sora-websoft.com>
*  @copyright 2012-2022 Sora Websoft SARL
*  @license   Copyright (c) SARL Sora Websoft
*}
<div class="STPriceTabs">
    <ul class="STPriceTabsNavigation">
        <li><a href="#">{l s='Store Price management' mod='soracaissepos'}</a></li>
        <li><a href="#">{l s='Import' mod='soracaissepos'}</a></li>
    </ul>
    <div class="STPriceTabsContent">
        {if $success > 0}
            <div class="bootstrap">
                <div class="{if empty($swVersion)}alert alert-success{else}conf{/if}" style="display:block;">
                    {l s='Store prices successfully updated' mod='soracaissepos'}
                </div>
            </div>
        {/if}

        <form class="defaultForm form-horizontal soracaisseposstoreprice" action="{$sc_storeprice_link}" method="post">
            <div class="flexstretch">

                <div class="panel {if count($aStores) > 1}fpanell{/if}">
                    <div class="panel-heading">
                        {l s='Store Price' mod='soracaissepos'}
                    </div>

                    <div class="form-group">
                        <label class="control-label col-lg-3">
                            {l s='Store' mod='soracaissepos'}
                        </label>

                        <div class="col-lg-6">
                            <select id="searchbystore" name="searchbystore">

                                <option value="0" {if (isset($smarty.post.searchbystore) && $smarty.post.searchbystore == 0) || !isset($smarty.post.searchbystore)}selected=selected"{/if}>{l s='Choose store' mod='soracaissepos'}</option>
                                {if !empty($aStores)}
                                    {*assign var=sstorelist value=''}
                                    {foreach from=$aStores key=id_st item=st}
                                    {assign var=sstorelist value=$sstorelist|cat:$id_st|cat:'|'}
                                    {/foreach*}

                                    {foreach from=$aStores key=id_store item=store name=stlist}

                                        {if $smarty.foreach.stlist.iteration == 1}
                                            <option value="{$id_store * -1}" {if isset($smarty.post.searchbystore) && $smarty.post.searchbystore == ($id_store * -1)}selected=selected"{/if}>{l s='All stores' mod='soracaissepos'}</option>
                                        {/if}
                                        <option value="{$id_store|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbystore) && $smarty.post.searchbystore == $id_store}selected=selected"{/if}>{$store|escape:'htmlall':'UTF-8'}</option>
                                    {/foreach}
                                {/if}
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-lg-3">
                            {l s='Search by keyword' mod='soracaissepos'}
                        </label>

                        <div class="col-lg-6">
                            <input type="text" name="searchbykeyword" value="{if isset($smarty.post.searchbykeyword)}{$smarty.post.searchbykeyword|escape:'htmlall':'UTF-8'}{/if}" autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-lg-3">
                            {l s='Category' mod='soracaissepos'}
                        </label>

                        <div class="col-lg-6">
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
                        <label class="control-label col-lg-3">
                            {l s='Supplier' mod='soracaissepos'}
                        </label>

                        <div class="col-lg-6">
                            <select name="searchbysupplier">

                                <option value="0" {if (isset($smarty.post.searchbysupplier) && $smarty.post.searchbysupplier == 0) || !isset($smarty.post.searchbysupplier)}selected=selected"{/if}>{l s='All suppliers' mod='soracaissepos'}</option>

                                {foreach from=$aSuppliers item=s}
                                    <option value="{$s.id_supplier|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbysupplier) && $smarty.post.searchbysupplier == $s.id_supplier}selected=selected"{/if}>{$s.name|escape:'htmlall':'UTF-8'}</option>
                                {/foreach}
                            </select>
                        </div>
                    </div>

                    <div class="panel-footer">
                        <button type="submit" class="btn btn-default pull-right" name="submitSearchStorePrice"><i class="icon-search"></i> {l s='Search' mod='soracaissepos'}</button>
                    </div>
                </div>

                {if count($aStores) > 1}
                    <div class="panel fpanelr">
                        <div class="panel-heading">
                            {l s='Store price duplication' mod='soracaissepos'}
                        </div>

                        <div class="form-group">
                            <label class="col-lg-12">
                                {l s='From store' mod='soracaissepos'}
                            </label>
                        </div>

                        <div class="form-group">
                            <div class="col-lg-12">
                                <select id="fromstore" name="fromstore">

                                    <option value="0" {if (isset($smarty.post.fromstore) && $smarty.post.fromstore == 0) || !isset($smarty.post.fromstore)}selected=selected"{/if}>{l s='Choose store' mod='soracaissepos'}</option>
                                    {if !empty($aStores)}
                                        {foreach from=$aStores key=id_store item=store name=stlist}
                                            <option value="{$id_store|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.fromstore) && $smarty.post.fromstore == $id_store}selected=selected"{/if}>{$store|escape:'htmlall':'UTF-8'}</option>
                                        {/foreach}
                                    {/if}
                                </select>
                            </div>
                        </div>


                        <div class="form-group">
                            <label class="col-lg-12">
                                {l s='To store' mod='soracaissepos'}
                            </label>
                        </div>

                        <div class="form-group">
                            <div class="col-lg-12">
                                <select id="tostore" name="tostore">

                                    <option value="0" {if (isset($smarty.post.tostore) && $smarty.post.tostore == 0) || !isset($smarty.post.tostore)}selected=selected"{/if}>{l s='Choose store' mod='soracaissepos'}</option>
                                    {if !empty($aStores)}
                                        {foreach from=$aStores key=id_store item=store name=stlist}
                                            <option value="{$id_store|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.tostore) && $smarty.post.tostore == $id_store}selected=selected"{/if}>{$store|escape:'htmlall':'UTF-8'}</option>
                                        {/foreach}
                                    {/if}
                                </select>
                            </div>
                        </div>

                        <div class="panel-footer">
                            <button type="submit" class="btn btn-default pull-right" id="submitDuplicateStorePrice" name="submitDuplicateStorePrice"><i class="icon-copy"></i> {l s='Duplcate all Prices' mod='soracaissepos'}</button>
                        </div>
                    </div>
                {/if}
            </div>
        </form>

        <form class="defaultForm form-horizontal" action="{$sc_storeprice_link}" method="post">
            <input type="hidden" value="{if isset($smarty.post.searchbystore)}{$smarty.post.searchbystore|escape:'htmlall':'UTF-8'}{/if}" name="searchbystore"/>
            <input type="hidden" value="{if isset($smarty.post.searchbykeyword)}{$smarty.post.searchbykeyword|escape:'htmlall':'UTF-8'}{/if}" name="searchbykeyword"/>
            <input type="hidden" value="{if isset($smarty.post.searchbycategory)}{$smarty.post.searchbycategory|escape:'htmlall':'UTF-8'}{/if}" name="searchbycategory"/>
            <input type="hidden" value="{if isset($smarty.post.searchbysupplier)}{$smarty.post.searchbysupplier|escape:'htmlall':'UTF-8'}{/if}" name="searchbysupplier"/>

            {if isset($aProducts) && !empty($aProducts)}

                <div class="panel">
                    <div class="panel-heading">
                        {l s='Products list' mod='soracaissepos'}
                    </div>
                    <button type="button" id="storepricewithoutredutcion" class="btn btn-default pull-right"><i class="icon-arrows-h"></i> {l s='Apply ecommerce prices without reduction to current store' mod='soracaissepos'}</button>

                    <button type="button" id="storepricecopy" class="btn btn-default pull-right"><i class="icon-files-o"></i> {l s='Copy ecommerce prices and reduction to current store' mod='soracaissepos'}</button>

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
                                <th>{l s='Wholesale price' mod='soracaissepos'}</th>
                                <th>{l s='Ecommerce base price tax incl' mod='soracaissepos'}</th>
                                <th>{l s='Ecommerce reduction' mod='soracaissepos'}</th>
                                <th style="border-right:1px dotted black;">{l s='Ecommerce price tax incl' mod='soracaissepos'}</th>
                                <th>
                                    {l s='Store tax rule' mod='soracaissepos'}
                                    <br>
                                    <select id="storetaxrulegroup">
                                        {foreach from=$aTaxes item=t}
                                            <option value="{$t.id_tax_rules_group|escape:'htmlall':'UTF-8'}">{$t.name|escape:'htmlall':'UTF-8'}</option>
                                        {/foreach}
                                    </select>

                                </th>
                                <th class="storepricetaxincl-col">{l s='Store price tax incl' mod='soracaissepos'}</th>
                                <th class="storepricereduction-col">{l s='Store reduction' mod='soracaissepos'}</th>
                                <th>{l s='Store FINAL price tax incl' mod='soracaissepos'}</th>
                                <th>
                                    <button type="button" title="{l s='Delete all store prices for this results' mod='soracaissepos'}" class="deleteallproduct btn btn-default" data-ids="{$id_shop|escape:'htmlall':'UTF-8'}"
                                            data-idst="{if isset($smarty.post.searchbystore)}{$smarty.post.searchbystore|escape:'htmlall':'UTF-8'}{/if}">
                                        <i class="icon-times"></i>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach from=$aProducts item='p' name='productlist'}

                                {assign var=index value=$smarty.foreach.productlist.iteration - 1}

                                <tr class="product-{$p.id_product|escape:'htmlall':'UTF-8'}-{$p.id_product_attribute|escape:'htmlall':'UTF-8'}">
                                    <td class="storepriceaction">
                                        <a title="{l s='Go to the product sheet:' mod='soracaissepos'} {$p.name|escape:'htmlall':'UTF-8'}" href="{$p.bo_link|escape:'htmlall':'UTF-8'}" target="_blank">
                                            {if $PS_VERSION < 1.6}
                                                <img alt="Editer" src="../img/admin/edit.gif">
                                            {else}
                                                <i class="icon-file-powerpoint-o"></i>
                                            {/if}
                                        </a>
                                    </td>
                                    <td>{$p.id_product|escape:'htmlall':'UTF-8'}-{$p.id_product_attribute|escape:'htmlall':'UTF-8'}</td>
                                    <td><img class="storepriceimg" src="{$p.image|escape:'htmlall':'UTF-8'}"></td>
                                    <td>{$p.name|escape:'htmlall':'UTF-8'}</td>
                                    <td>{$p.supplier_name|escape:'htmlall':'UTF-8'}</td>
                                    <td>{$p.supplier_reference|escape:'htmlall':'UTF-8'}</td>
                                    <td>{$p.reference|escape:'htmlall':'UTF-8'}</td>
                                    <td>{$p.wholesale_price|escape:'htmlall':'UTF-8'}</td>
                                    <td><span class="storepriceshopwithoutreduction">{$p.price_wnr|escape:'htmlall':'UTF-8'}</span></td>
                                    <td>
                                        <span class="storepriceshopreduction">{if !empty($p.reduction)}{$p.reduction|escape:'htmlall':'UTF-8'}{else}--{/if}</span>
                                        <input type="hidden" class="storepriceshopreductionamount" value="{$p.reduction_amount|escape:'htmlall':'UTF-8'}">
                                        <input type="hidden" class="storepriceshopreductiontype" value="{$p.reduction_type|escape:'htmlall':'UTF-8'}">
                                    </td>
                                    <td style="border-right:1px dotted black;"><span class="storepriceshopwithreduction">{$p.price_wr|escape:'htmlall':'UTF-8'}</span></td>
                                    <td>
                                        <select class="storetaxrulegroup" name="storetaxrulegroup[]">
                                            {foreach from=$aTaxes item='t' name='taxlist'}
                                                <option value="{$t.id_tax_rules_group|escape:'htmlall':'UTF-8'}" {if (isset($smarty.post.storetaxrulegroup[$index]) && $smarty.post.storetaxrulegroup[$index] == $t.id_tax_rules_group) || (isset($p.storeprices['id_tax_rules_group']) && $p.storeprices['id_tax_rules_group'] == $t.id_tax_rules_group)}selected=selected"{/if}>{$t.name|escape:'htmlall':'UTF-8'}</option>
                                            {/foreach}
                                        </select>
                                    </td>
                                    <td><input type="text" class="storepricetaxincl storepricekeyup isDecimal" name="storepricetaxincl[]" value="{if isset($smarty.post.storepricetaxincl[$index])}{$smarty.post.storepricetaxincl[$index]|escape:'htmlall':'UTF-8'}{elseif isset($p.storeprices['price_wtwnr'])}{$p.storeprices['price_wtwnr']|escape:'htmlall':'UTF-8'}{else}0.00{/if}"></td>
                                    <td>
                                        <input type="text" class="storepricereduction storepricekeyup isDecimal" name="storepricereduction[]" value="{if isset($smarty.post.storepricereduction[$index])}{$smarty.post.storepricereduction[$index]|escape:'htmlall':'UTF-8'}{elseif isset($p.storeprices['specific'])}{$p.storeprices['specific']|escape:'htmlall':'UTF-8'}{else}0.00{/if}">
                                        <input type="hidden" name="storepriceidproduct[]" value="{$p.id_product|escape:'htmlall':'UTF-8'}">
                                        <input type="hidden" name="storepriceidproductattribute[]" value="{$p.id_product_attribute|escape:'htmlall':'UTF-8'}">
                                        <input type="hidden" class="storepriceshoptaxrulegroup" name="shoptaxrulegroup[]" value="{$p.id_tax_rules_group|escape:'htmlall':'UTF-8'}">
                                        <input type="hidden" name="shopfinalprice[]" value="{$p.price_wr|escape:'htmlall':'UTF-8'}">

                                        <select name="storepricereductiontype[]" class="storepricereductiontype storepricechange fixed-width-xs">
                                            <option value="amount" {if (isset($smarty.post.storepricereductiontype[$index]) && $smarty.post.storepricereductiontype[$index] == 'amount') || (isset($p.storeprices['specific_type']) && $p.storeprices['specific_type'] == 'amount')}selected=selected"{/if}>{$currency_sign|escape:'htmlall':'UTF-8'}</option>
                                            <option value="percentage" {if (isset($smarty.post.storepricereductiontype[$index]) && $smarty.post.storepricereductiontype[$index] == 'percentage') || (isset($p.storeprices['specific_type']) && $p.storeprices['specific_type'] == 'percentage')}selected=selected"{/if}>%</option>
                                        </select>
                                    </td>
                                    <td class="storepricefinalprice">{if isset($p.storeprices['price_wtwr'])}{SoraposTools::displayPrice($p.storeprices['price_wtwr'])|escape:'htmlall':'UTF-8'}{else}{SoraposTools::displayPrice(0.00)|escape:'htmlall':'UTF-8'}{/if}</td>
                                    <td>
                                        <button type="button" class="deleteproduct btn btn-default" data-idp="{$p.id_product|escape:'htmlall':'UTF-8'}" data-ida="{$p.id_product_attribute|escape:'htmlall':'UTF-8'}"
                                                data-ids="{$id_shop|escape:'htmlall':'UTF-8'}" data-idst="{if isset($smarty.post.searchbystore)}{$smarty.post.searchbystore|escape:'htmlall':'UTF-8'}{/if}">
                                            <i class="icon-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                    <input type="hidden"  value="1" name="submitSetStorePrice"/>
                    <div class="panel-footer">
                        <button type="submit" class="btn btn-default pull-right submitcontrol" id="submitStorePrice" name="submitStorePrice"><i class="process-icon-save"></i>

                            {if (isset($smarty.post.searchbystore) && $smarty.post.searchbystore < 0)}
                                {l s='Save For All Stores' mod='soracaissepos'}
                            {else}
                                {l s='Save' mod='soracaissepos'}
                            {/if}
                        </button>
                    </div>
                </div>
            {/if}
        </form>
    </div>

    <div class="STPriceTabsContent">
        <form action="{$sc_storeprice_link}" method="post" enctype="multipart/form-data" class="form-horizontal">
            <div class="panel">
                {if isset($smarty.get.goimport) && $smarty.get.goimport == 1}
                    <div id="importloader-bk">
                        <div class="bootstrap">
                            <div class="alert alert-info info">
                                {l s='Import in progress. This may take anywhere from a few seconds to several hours and your page will be refresh several times.' mod='soracaissepos'}<br /><b>{l s='Please do not leave this page before the end of the import process' mod='ceosdatamanager'}</b>
                            </div>
                        </div>
                        <div class="loading-bk">
                            <img src="{$img_loading_import|escape:'htmlall':'UTF-8'}" />
                            <span>
                                {l s='Import in progress, please wait...' mod='soracaissepos'}
                            </span>
                        </div>
                    </div>
                {else}
                    <div class="form-wrapper">

                        <div class="row">
                            <div class="col-lg-12 storeprice-dl-example">
                                <a href="{$sc_storeprice_link|cat:$examplefile_link}"><i class="icon icon-file-excel-o"></i>{l s='Click here for download example file for import your store prices datas' mod='soracaissepos'}</a>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="control-label col-lg-3">
                                <span title="" data-toggle="tooltip" class="label-tooltip" data-original-title="{l s='Authorized extensions : %s' sprintf=['.csv, .xls, .xlsx'] mod='soracaissepos'}" data-html="true">
                                    {l s='Import store prices from file' mod='soracaissepos'}
                                </span>
                            </label>

                            <div class="col-lg-9">
                                <div class="form-group">
                                    <div class="col-sm-6">
                                        <input id="ST_IMPORT" type="file" name="ST_IMPORT_FILE" class="hide">
                                        <div class="dummyfile input-group">
                                            <span class="input-group-addon"><i class="icon-file"></i></span>
                                            <input id="ST_IMPORT-name" type="text" name="filename" readonly="">
                                            <span class="input-group-btn">
                                                <button id="ST_IMPORT-selectbutton" type="button" name="submitAddAttachments" class="btn btn-default">
                                                    <i class="icon-folder-open"></i> {l s='Add file' mod='soracaissepos'}
                                                </button>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-9 col-lg-offset-3">
                                <div class="help-block" style="color:red">
                                    {l s='Authorized extensions : %s' sprintf=['.csv, .xls, .xlsx'] mod='soracaissepos'}
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="control-label col-lg-3">
                                {l s='Store for import data' mod='soracaissepos'}
                            </label>

                            <div class="col-lg-4">
                                <select name="storeimport">
                                    <option value="0" {if (isset($smarty.post.searchbystore) && $smarty.post.searchbystore == 0) || !isset($smarty.post.searchbystore)}selected=selected"{/if}>{l s='Choose store' mod='soracaissepos'}</option>
                                    {if !empty($aStores)}
                                        {foreach from=$aStores key=id_store item=store name=stlist}
                                            {if $smarty.foreach.stlist.iteration == 1}
                                                <option value="{$id_store * -1}" {if isset($smarty.post.searchbystore) && $smarty.post.searchbystore == ($id_store * -1)}selected=selected"{/if}>{l s='All stores' mod='soracaissepos'}</option>
                                            {/if}
                                            <option value="{$id_store|escape:'htmlall':'UTF-8'}" {if isset($smarty.post.searchbystore) && $smarty.post.searchbystore == $id_store}selected=selected"{/if}>{$store|escape:'htmlall':'UTF-8'}</option>
                                        {/foreach}
                                    {/if}
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-lg-3">
                                {l s='Delete all data for selected store(s) before import your datas' mod='soracaissepos'}
                            </label>

                            <div class="col-lg-9">
                                <span class="switch prestashop-switch fixed-width-lg">
                                    <input name="delete_all_data" id="delete_all_data_on" value="1"  type="radio">
                                    <label for="delete_all_data_on">{l s='Yes' mod='soracaissepos'}</label>
                                    <input name="delete_all_data" id="delete_all_data_off" value="0" checked="checked" type="radio">
                                    <label for="delete_all_data_off">{l s='No' mod='soracaissepos'}</label>
                                    <a class="slide-button btn"></a>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="panel-footer">
                        <button type="submit" class="btn btn-default pull-right" name="submitImportStorePrices"><i class="icon icon-cloud-upload"></i> {l s='Start import' mod='soracaissepos'}</button>
                    </div>
                {/if}
            </div>
        </form>
    </div>
</div>