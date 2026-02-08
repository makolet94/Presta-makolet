<div class="panel">
    <div class="form-wrapper">
    <h2>{l s='Decimal quantity units' mod='soracaissepos'}</h2>
        <div class="bootstrap">
            <div class="{if empty($swVersion)}alert alert-info{else}info{/if}">
                {l s='You can define measuring unit. For decimals products: If you have Sora Websoft Decimal module for PrestaShop, your stock will be manage in decimal otherwise your stock will not be manage' mod='soracaissepos'}
            </div>
        </div>
    </div>
</div>
{$decimalForm}
{if !empty($decimalList)}
    <div class="panel">
        <div class="form-wrapper">
            <table class="table table-striped" id="decimallisttable">
                <thead>
                    <tr>
                        <th class="idt">{l s='ID type' mod='soracaissepos'}</th>
                        <th class="ty">{l s='Unit' mod='soracaissepos'}</th>
                        <th class="idt"></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$decimalList item=dl}
                        <tr>
                            <td>{$dl.id_type}</td>
                            <td>{$dl.type}</td>
                            <td>
                                <span class="editdecimalunit" data-decimaltype="{$dl.id_type}"><i
                                        class="icon-pencil"></i></span>
                                <span class="deletedecimalunit" data-decimaltype="{$dl.id_type}"><i
                                        class="icon-times"></i></span>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </div>
{/if}