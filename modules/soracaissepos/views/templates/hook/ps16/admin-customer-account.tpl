<div class="col-lg-12">
    <div class="panel">
        <div class="panel-heading">
            <i class="scico-pcalc"></i> {l s='Sora Caisse POS documents' mod='soracaissepos'} <span class="badge">{count($aPurchases)}</span>
        </div>
        <table class="table">
            <thead>
                <tr>
                <tr>
                    <th class="first_item">{l s='Store' mod='soracaissepos'}</th>
                    <th class="item">{l s='Document name' mod='soracaissepos'}</th>
                    <th class="item">{l s='Date' mod='soracaissepos'}</th>
                    <th class="item">{l s='Total price' mod='soracaissepos'}</th>
                    <th class="item">{l s='Document' mod='soracaissepos'}</th>
                </tr>
                </tr>
            </thead>
            <tbody>
                {foreach from=$aPurchases item=purchase name=myLoop}
                    <tr>
                        <td class="bold">
                            {$purchase.store_name}
                        </td>
                        <td class="bold">
                            {$purchase.document_name}
                        </td>
                        <td class="purchase_history_date bold">
                            {dateFormat date=$purchase.document_date full=1}
                        </td>
                        <td class="purchase_history_price">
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
                                  data-href="{$purchase.dllink|escape:'html':'UTF-8'}&view=1"
                                  title="{$purchase.document_name}">
                                <i class="icon-eye"></i>&nbsp;{l s='View document' mod='soracaissepos'}
                            </span>
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
</div>