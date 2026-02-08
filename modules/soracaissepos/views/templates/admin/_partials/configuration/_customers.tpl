<div class="panel">
    <div class="form-wrapper">
        <h2>{l s='Customers Parameters' mod='soracaissepos'}</h2>

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='List customer documents in PrestaShop Backoffice customeer information' mod='soracaissepos'}
            </label>

            <div class="col-lg-8">
                <span class="switch prestashop-switch fixed-width-lg">
                    <input name="admin_document_customer_access" id="admin_document_customer_access_on" value="1"
                        {if !empty($admin_document_customer_access)}checked="checked" {/if} type="radio">
                    <label for="admin_document_customer_access_on">{l s='Yes' mod='soracaissepos'}</label>
                    <input name="admin_document_customer_access" id="admin_document_customer_access_off" value="0"
                        {if empty($admin_document_customer_access)}checked="checked" {/if} type="radio">
                    <label for="admin_document_customer_access_off">{l s='No' mod='soracaissepos'}</label>
                    <a class="slide-button btn"></a>
                </span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Allow your customers to access Sora Caisse POS documents from their customer account on your site' mod='soracaissepos'}
            </label>

            <div class="col-lg-8">
                <span class="switch prestashop-switch fixed-width-lg">
                    <input name="document_customer_access" id="document_customer_access_on" value="1"
                        {if !empty($document_customer_access)}checked="checked" {/if} type="radio">
                    <label for="document_customer_access_on">{l s='Yes' mod='soracaissepos'}</label>
                    <input name="document_customer_access" id="document_customer_access_off" value="0"
                        {if empty($document_customer_access)}checked="checked" {/if} type="radio">
                    <label for="document_customer_access_off">{l s='No' mod='soracaissepos'}</label>
                    <a class="slide-button btn"></a>
                </span>
            </div>
        </div>

        <div class="form-group">
            <label class="control-label col-lg-4">
                {l s='Reassociate default customer and address' mod='soracaissepos'}
            </label>
            <div class="col-lg-8">
                <button type="submit" class="btn btn-default" name="submitAssociateCustomer"><i class="icon-link"></i>
                {l s='synchronize' mod='soracaissepos'}</button>
            </div>
        </div>
    </div>

    <div class="panel-footer">
        <button type="submit" class="btn btn-default pull-right" name="submitSoraCustomers"><i
                class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
    </div>
</div>