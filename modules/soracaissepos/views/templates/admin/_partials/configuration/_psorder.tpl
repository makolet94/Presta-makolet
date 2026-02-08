<div class="panel">
<div class="form-wrapper">
    <h2>{l s='Sora Caisse POS stock management' mod='soracaissepos'}</h2>
    <div class="form-group">
        <label class="control-label col-lg-3">
            {l s='Disable Stock management' mod='soracaissepos'}
        </label>

        <div class="col-lg-9">
            <span class="switch prestashop-switch fixed-width-lg">
                <input name="disable_stock" id="disable_stock_on" value="1"
                    {if !empty($disable_stock)}checked="checked" {/if} type="radio">
                <label for="disable_stock_on">{l s='Yes' mod='soracaissepos'}</label>
                <input name="disable_stock" id="disable_stock_off" value="0"
                    {if empty($disable_stock)}checked="checked" {/if} type="radio">
                <label for="disable_stock_off">{l s='No' mod='soracaissepos'}</label>
                <a class="slide-button btn"></a>
            </span>
        </div>
    </div>

    <div class="form-group">
        <label class="control-label col-lg-3">
            {l s='Disable PrestaShop order on Sora Caisse POS transaction' mod='soracaissepos'}
        </label>

        <div class="col-lg-9">
            <span class="switch prestashop-switch fixed-width-lg">
                <input name="disable_order" id="disable_order_on" class="sw-di-o" value="1"
                    {if !empty($disable_order)}checked="checked" {/if} type="radio">
                <label for="disable_order_on">{l s='Yes' mod='soracaissepos'}</label>
                <input name="disable_order" id="disable_order_off" class="sw-di-o" value="0"
                    {if empty($disable_order)}checked="checked" {/if} type="radio">
                <label for="disable_order_off">{l s='No' mod='soracaissepos'}</label>
                <a class="slide-button btn"></a>
            </span>
        </div>
    </div>
    <div class="form-group" id="autohidesporder" {if !empty($disable_order)}style="display:none;{/if}">
        <label class="control-label col-lg-3">
            {l s='Hide Sora Caisse POS orders in PrestaShop orders list' mod='soracaissepos'}
        </label>

        <div class="col-lg-9">
            <span class="switch prestashop-switch fixed-width-lg">
                <input name="hide_order" id="hide_order_on" value="1"
                    {if !empty($hide_order)}checked="checked" {/if} type="radio">
                <label for="hide_order_on">{l s='Yes' mod='soracaissepos'}</label>
                <input name="hide_order" id="hide_order_off" value="0"
                    {if empty($hide_order)}checked="checked" {/if} type="radio">
                <label for="hide_order_off">{l s='No' mod='soracaissepos'}</label>
                <a class="slide-button btn"></a>
            </span>
        </div>
        <div class="clearfix"></div>
        <div class="bootstrap">
            <div class="alert alert-info">
                {l s='Sora Caisse POS orders will be hidden except when searching in the list of PrestaShop orders' mod='soracaissepos'}
            </div>
        </div>
    </div>

</div>
{if ($adv_stock_management == 1 && !empty($aAdvStockInc) && !empty($aAdvStockDec) || $adv_stock_management == 2 || $adv_stock_management == 3) && empty($disable_stock)}

    <div class="form-wrapper">
        <h2>{l s='Stock movement' mod='soracaissepos'}</h2>
        {if is_string($aStores)}
            <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}">
                {$aStores}
            </div>
        {else}
            {foreach from=$aStores key=id_store item=store}
                <input name="psmovement_id_store[]" type="hidden" value="{$id_store|escape:'htmlall':'UTF-8'}">
                <div class="form-group">
                    <label class="control-label col-lg-3">
                        {l s='Selling movement for:' mod='soracaissepos'} {$store|escape:'htmlall':'UTF-8'}
                    </label>

                    <div class="col-lg-9">
                        <select class="form-control fixed-width-xxl" name="psmovementsell[]">
                            <option
                                {if isset($aStockMovements.dec[$id_store]) && $aStockMovements.dec[$id_store] == 0}selected="selected"
                                {/if} value="0">
                                {if $adv_stock_management == 3}
                                    {l s='Default Advanced Stock order movement' mod='soracaissepos'}
                                {else}
                                    {l s='Default PrestaShop order movement' mod='soracaissepos'}
                                {/if}
                            </option>
                            {foreach from=$aAdvStockDec item=si}
                                <option
                                    {if isset($aStockMovements.dec[$id_store]) && $aStockMovements.dec[$id_store] == $si.id_stock_mvt_reason}selected="selected"
                                    {/if} value="{$si.id_stock_mvt_reason|escape:'htmlall':'UTF-8'}">
                                    {$si.name|escape:'htmlall':'UTF-8'}</option>
                            {/foreach}
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="control-label col-lg-3">
                        {l s='Return movement for:' mod='soracaissepos'} {$store|escape:'htmlall':'UTF-8'}
                    </label>

                    <div class="col-lg-9">
                        <select class="form-control fixed-width-xxl" name="psmovementreturn[]">
                            <option
                                {if isset($aStockMovements.inc[$id_store]) && $aStockMovements.inc[$id_store] == 0}selected="selected"
                                {/if} value="0">
                                {if $adv_stock_management == 3}
                                    {l s='Default Advanced Stock order return movement' mod='soracaissepos'}
                                {else}
                                    {l s='Default PrestaShop order return movement' mod='soracaissepos'}
                                {/if}
                            </option>
                            {foreach from=$aAdvStockInc item=si}
                                <option
                                    {if isset($aStockMovements.inc[$id_store]) && $aStockMovements.inc[$id_store] == $si.id_stock_mvt_reason}selected="selected"
                                    {/if} value="{$si.id_stock_mvt_reason|escape:'htmlall':'UTF-8'}">
                                    {$si.name|escape:'htmlall':'UTF-8'}</option>
                            {/foreach}
                        </select>
                    </div>
                </div>
            {/foreach}
        {/if}
    </div>
{/if}

{if empty($disable_order)}

    <div class="form-wrapper">
        {* Statuts des commandes Prestashop en fonction des statuts Sora Caisse *}
        <h2>{l s='PrestaShop statuses by Sora Caisse statuses' mod='soracaissepos'}</h2>
        <p class="bdesc">
            {* Bien que la modification de ces paramètres ne soit pas recommandé, vous pouvez modifier les status de commandes PrestaShop en fonction des Status Sora Caisse *}
            {l s='Although changing these settings IS NOT RECOMMANDED, you can change the statuses of PrestaShop orders according to Sora Caisse statuses.' mod='soracaissepos'}
            <br />
            {*Sinon si vous souhaitez modifier le nom d'un status ou sa couleur, cliquez ici. *}
            {l s='Otherwise if you want to change the name of a PrestaShop status or its color' mod='soracaissepos'}
            <a href="{$statuses_link|escape:'htmlall':'UTF-8'}"
                target="_blank">{l s='click here' mod='soracaissepos'}</a>.
        </p>
        {foreach from=$aSoraCaisseOrderStates item=sc}

            <div class="form-group">
                <label class="control-label col-lg-3">
                    {$sc.state|escape:'htmlall':'UTF-8'}
                </label>

                <div class="col-lg-9">
                    <div class="input-group">
                        <input type="hidden" name="scorderstate[]"
                            value="{$sc.id_caisse_order_state|escape:'htmlall':'UTF-8'}">
                        {assign var=selcolor value=''}
                        <select class="form-control fixed-width-xxl" name="psorderstate[]">
                            {foreach from=$aPrestaShopOrderStates item=ps}
                                <option value="{$ps.id_order_state|escape:'htmlall':'UTF-8'}"
                                    {if $ps.id_order_state == $sc.id_presta_state}selected="selected" {/if}
                                    style="color:{$ps.color|escape:'htmlall':'UTF-8'}">
                                    {$ps.name|escape:'htmlall':'UTF-8'}</option>
                                {if $ps.id_order_state == $sc.id_presta_state}
                                    {assign var=selcolor value=$ps.color}
                                {/if}
                            {/foreach}
                        </select>
                    </div>
                </div>
            </div>
        {/foreach}
    </div>

    <hr>

    <div class="form-wrapper">
        <h2>{l s='PrestaShop orders settings' mod='soracaissepos'}</h2>
        <div class="form-group">
            <label class="control-label col-lg-3">
                {l s='Default carrier for PrestaShop orders' mod='soracaissepos'}
            </label>

            <div class="col-lg-9">
                <select class="form-control fixed-width-xxl" name="psordercarrier">
                    <option value="-1" {if empty($sel_carrier)}selected="selected" {/if}>
                        {l s='None' mod='soracaissepos'}</option>
                    {foreach from=$aPrestaShopOrderCarrier item=ca}
                        <option value="{$ca.id_carrier|escape:'htmlall':'UTF-8'}"
                            {if $ca.id_carrier == $sel_carrier}selected="selected" {/if}>
                            {$ca.name|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-3">
                {l s='Generate delivery note for selling actions' mod='soracaissepos'}
            </label>

            <div class="col-lg-9">
                <span class="switch prestashop-switch fixed-width-lg">
                    <input name="bl_orders" id="bl_orders_on" value="1"
                        {if !empty($bl_orders)}checked="checked" {/if} type="radio">
                    <label for="bl_orders_on">{l s='Yes' mod='soracaissepos'}</label>
                    <input name="bl_orders" id="bl_orders_off" value="0"
                        {if empty($bl_orders)}checked="checked" {/if} type="radio">
                    <label for="bl_orders_off">{l s='No' mod='soracaissepos'}</label>
                    <a class="slide-button btn"></a>
                </span>
            </div>
        </div>
    </div>

    <hr>
    <div class="form-wrapper">
        <h2>{l s='PrestaShop after orders callbacks' mod='soracaissepos'}</h2>

        <p class="bdesc">
            {l s='Play URL after create and/or update PrestaShop order from Sora Caisse POS' mod='soracaissepos'}
        </p>

        {if is_string($aStores)}
            <div class="{if empty($swVersion)}alert alert-danger{else}error{/if}">
                {$aStores}
            </div>
        {else}
            {assign var='bccb' value='0'}
            {assign var='bucb' value='0'}

            {if isset($aStoresCallbacks)}
                {if !empty($aStoresCallbacks.ccb)}
                    {assign var='bccb' value='1'}
                {/if}

                {if !empty($aStoresCallbacks.ucb)}
                    {assign var='bucb' value='1'}
                {/if}
            {/if}

            {foreach from=$aStores key=id_store item=store}

                <input name="create_update_order_id_store[]" type="hidden"
                    value="{$id_store|escape:'htmlall':'UTF-8'}">

                <div class="form-group">
                    <label class="control-label col-lg-3">
                        {l s='URL to play on create order from store:' mod='soracaissepos'}
                        {$store|escape:'htmlall':'UTF-8'}
                    </label>
                    <div class="col-lg-9">
                        <input name="create_order_url[]" type="text"
                            value="{if !empty($bccb) && isset($aStoresCallbacks.ccb[$id_store])}{$aStoresCallbacks.ccb[$id_store]|escape:'htmlall':'UTF-8'}{/if}">
                        <div class="help-block scpos-help-block-danger">
                            {l s='Keywords:' mod='soracaissepos'} {literal}{id_order}, {id_shop}, {id_employee},
                                {admintoken={/literal}{l s='controller_name' mod='soracaissepos'}{literal}}{/literal}
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-lg-3">
                            {l s='URL to play on update order from store:' mod='soracaissepos'}
                            {$store|escape:'htmlall':'UTF-8'}
                        </label>
                        <div class="col-lg-9">
                            <input name="update_order_url[]" type="text"
                                value="{if !empty($bucb) && isset($aStoresCallbacks.ucb[$id_store])}{$aStoresCallbacks.ucb[$id_store]|escape:'htmlall':'UTF-8'}{/if}">
                            <div class="help-block scpos-help-block-danger">
                                {l s='Keywords:' mod='soracaissepos'} {literal}{id_order}, {id_shop}, {id_employee},
                                    {admintoken={/literal}{l s='controller_name' mod='soracaissepos'}{literal}}{/literal}
                                </div>
                            </div>
                        </div>
                    {/foreach}
                {/if}
                <h3>{l s='Available Hook:' mod='soracaissepos'}</h3>
                <p class="bdesc">
                    {l s='You can connect third party modules on hook for executre orders post action' mod='soracaissepos'}
                </p>
                Hook::exec('actionSoraCaissePOSCreateOrder', array(<br>
                &nbsp;&nbsp;&nbsp;&nbsp;'iOrder' => $iOrder, (Order Object)<br>
                &nbsp;&nbsp;&nbsp;&nbsp;'id_shop' => $idShop, (id shop (PrestaShop))<br>
                &nbsp;&nbsp;&nbsp;&nbsp;'id_store' => $idStore, (id store (Sora Caisse))<br>
                &nbsp;&nbsp;&nbsp;&nbsp;'idEmp' => $idEmp, (id employee)<br>
                ), null, false, true, false, $idShop);
            </div>
        {/if}
        <div class="panel-footer">
            <button type="submit" class="btn btn-default pull-right" name="submitSoraStockStates"><i
                    class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
        </div>
    </div>