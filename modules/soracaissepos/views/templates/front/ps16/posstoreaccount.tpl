{capture name=path}<a
        href="{$link->getPageLink('my-account', true)|escape:'html':'UTF-8'}">{l s='My account' mod='soracaissepos'}</a><span
        class="navigation-pipe">{$navigationPipe}</span><span
    class="navigation_page">{l s='My store purchases' mod='soracaissepos'}</span>{/capture}

{include file="$tpl_dir./errors.tpl"}
{if isset($errors) && $errors && isset($smarty.get.content_only) && $smarty.get.content_only == 1}
    {* nothing *}
{else}
    <h1 class="page-heading bottom-indent">{l s='Store purchases history' mod='soracaissepos'}</h1>
    <p class="info-title">
        {l s='Here are the store purchases you\'ve placed since your account was created.' mod='soracaissepos'}</p>

    <div class="block-center" id="block-history">
        {if !empty($aPurchases)}
            <table id="purchase-list" class="table table-bordered footab">
                <thead>
                    <tr>
                        <th class="first_item">{l s='Store' mod='soracaissepos'}</th>
                        <th class="item">{l s='Document name' mod='soracaissepos'}</th>
                        <th class="item">{l s='Date' mod='soracaissepos'}</th>
                        <th data-hide="phone" class="item">{l s='Total price' mod='soracaissepos'}</th>
                        <th data-sort-ignore="true" data-hide="phone,tablet" class="item">{l s='Document' mod='soracaissepos'}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$aPurchases item=purchase name=myLoop}
                        <tr
                            class="{if $smarty.foreach.myLoop.first}first_item{elseif $smarty.foreach.myLoop.last}last_item{else}item{/if} {if $smarty.foreach.myLoop.index % 2}alternate_item{/if}">
                            <td class="bold">
                                {$purchase.store_name}
                            </td>
                            <td class="bold">
                                {$purchase.document_name}
                            </td>
                            <td data-value="{$purchase.document_date|regex_replace:"/[\-\:\ ]/":""}"
                                class="purchase_history_date bold">
                                {dateFormat date=$purchase.document_date full=1}
                            </td>
                            <td class="purchase_history_price" data-value="{$purchase.total_receipt_tax_incl}">
                                <span class="price">
                                    {displayPrice price=$purchase.total_receipt_tax_incl currency=$purchase.id_currency no_utf8=false convert=false}
                                </span>
                            </td>
                            <td class="purchase_history_action">
                                <a class="btn btn-primary" href="{$purchase.dllink|escape:'html':'UTF-8'}"
                                    title="{l s='Download document' mod='soracaissepos'}">
                                    <i class="icon-file-text-o"></i>&nbsp;{l s='Download in PDF' mod='soracaissepos'}
                                </a>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <span class="btn btn-success scdocfancy"
                                    data-href="{$purchase.dllink|escape:'html':'UTF-8'}&view=1&content_only=1"
                                    title="{$purchase.document_name}">
                                    <i class="icon-eye"></i>&nbsp;{l s='View document' mod='soracaissepos'}
                                </span>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <p class="alert alert-warning">{l s='You have not placed any store purchase.' mod='soracaissepos'}</p>
        {/if}
    </div>
    <ul class="footer_links clearfix">
        <li>
            <a class="btn btn-default button button-small"
                href="{$link->getPageLink('my-account', true)|escape:'html':'UTF-8'}">
                <span>
                    <i class="icon-chevron-left"></i> {l s='Back to Your Account' mod='soracaissepos'}
                </span>
            </a>
        </li>
    </ul>
{/if}