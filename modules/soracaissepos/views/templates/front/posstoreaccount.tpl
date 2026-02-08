{extends file="file:{$tpl_dir}templates/page.tpl"}
{block name='page_title'}
    <h1 class="page-heading bottom-indent">{l s='Store purchases history' mod='soracaissepos'}</h1>
{/block}
{block name='page_content'}
    <section id="content" class="page-content">
        <aside id="notifications">
            <div class="container">
            </div>
        </aside>
        <h6>{l s='Here are the store purchases you\'ve placed since your account was created.' mod='soracaissepos'}</h6>
        {if !empty($aPurchases)}
            <table class="table table-striped table-bordered table-labeled hidden-sm-down">
                <thead class="thead-default">
                    <tr>
                        <th>{l s='Document' mod='soracaissepos'}<br>{l s='Store' mod='soracaissepos'}</th>
                        <th>{l s='Date' mod='soracaissepos'}</th>
                        <th class="text-sm-right">{l s='Total price' mod='soracaissepos'}</th>
                        <th class="text-sm-center">{l s='Document' mod='soracaissepos'}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$aPurchases item=purchase name=myLoop}
                        <tr>
                            <th scope="row">
                                {$purchase.document_name}<br>
                                <small>{$purchase.store_name}</small>
                            </th>
                            <td>
                                {dateFormat date=$purchase.document_date full=1}
                            </td>
                            <td class="text-sm-right">
                                    {SoraposTools::displayPrice($purchase.total_receipt_tax_incl)}
                            </td>
                            <td class="text-sm-center order-actions">
                                <a href="{$purchase.dllink|escape:'html':'UTF-8'}"
                                    title="{l s='Download document' mod='soracaissepos'}">
                                    <i class="icon-file-text-o"></i>&nbsp;{l s='Download in PDF' mod='soracaissepos'}
                                </a>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <a href="javascript:void(0)" class="scdocfancy"
                                    data-href="{$purchase.dllink|escape:'html':'UTF-8'}&view=1&content_only=1"
                                    title="{$purchase.document_name}">
                                    <i class="icon-eye"></i>&nbsp;{l s='View document' mod='soracaissepos'}
                                </a>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <p class="alert alert-warning">{l s='You have not placed any store purchase.' mod='soracaissepos'}</p>
        {/if}

    </section>
{/block}

{block name='page_footer'}
    {block name='my_account_links'}
        {include file='customer/_partials/my-account-links.tpl'}
    {/block}
{/block}