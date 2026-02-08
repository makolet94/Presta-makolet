<div class="panel">
    <div class="form-wrapper">
        <h2>{l s='Store Price' mod='soracaissepos'}</h2>
        <p class="bdesc">
            {l s='Paremeters for Store Price management' mod='soracaissepos'}
        </p>
        <div class="form-group">
            <label class="control-label col-lg-3">
                {l s='Use all tax rules (active & inactive)' mod='soracaissepos'}
            </label>

            <div class="col-lg-9">
                <span class="switch prestashop-switch fixed-width-lg">
                    <input name="usealltax" id="usealltax_on" value="1" {if !empty($usealltax)}checked="checked" {/if}
                        type="radio">
                    <label for="usealltax_on">{l s='Yes' mod='soracaissepos'}</label>
                    <input name="usealltax" id="usealltax_off" value="0" {if empty($usealltax)}checked="checked" {/if}
                        type="radio">
                    <label for="usealltax_off">{l s='No' mod='soracaissepos'}</label>
                    <a class="slide-button btn"></a>
                </span>
            </div>
        </div>

        <div class="panel-footer">
            <button type="submit" class="btn btn-default pull-right" name="submitSoraStorePrice"><i
                    class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
        </div>
    </div>

</div>