<div class="m-b-1 m-t-1">
    <h2>{l s='Product extra infos' mod='soracaissepos'}</h2>
    <div class="mb-3 soracaissepos bootstrap">
        <div class="panel" id="fieldset_0">
            <div class="form-wrapper">
                <div class="row">
                    <div class="col-md-6">
                        <label class="control-label">
                            {l s='Operation type' mod='soracaissepos'}
                        </label>
                        <select name="scpos_operation_type" class="form-control">
                            <option value="" {if $opetype == ''}selected="selected" {/if}>
                                {l s='Choose an option' mod='soracaissepos'}</option>
                            <option value="product" {if $opetype == 'product'}selected="selected" {/if}>
                                {l s='Livraison de biens' mod='soracaissepos'}</option>
                            <option value="service" {if $opetype == 'service'}selected="selected" {/if}>
                                {l s='Prestation de services' mod='soracaissepos'}</option>
                            <option value="mixed" {if $opetype == 'mixed'}selected="selected" {/if}>
                                {l s='Opération mixte' mod='soracaissepos'}</option>
                        </select>
                    </div>
                </div>
                {if !empty($attrList)}
                    <input type="hidden" name="scposproductextra" value="1">
                    {foreach from=$attrList item=attr}
                        <h4 style="margin:25px 0 0 0">{$attr.attribute_name}</h4>
                        <input type="hidden" name="scpos_idp[]" value="{$attr.id_product}-{$attr.id_product_attribute}">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="translations tabbable">
                                    <div class="translationsFields tab-content bordered">
                                        {foreach from=$languages item=language name=aLang}
                                            <div
                                                class="translation-field translation-label-{$language.iso_code} {if $curid_lang == {$language.id_lang}}show active{/if}">
                                                <label class="control-label">
                                                    {l s='Comment' mod='soracaissepos'} ({$language.iso_code})
                                                </label>

                                                <input type="text" class="form-control"
                                                    name="scpos_comment{$attr.id_product_attribute}_{$language.id_lang}"
                                                    value="{if !empty($attr[$language.id_lang]['data']['comment'])}{$attr[$language.id_lang]['data']['comment']}{/if}"
                                                    maxlength="128">
                                            </div>
                                        {/foreach}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="translations tabbable">
                                    <div class="translationsFields tab-content bordered">
                                        {foreach from=$languages item=language name=aLang}
                                            <div
                                                class="translation-field translation-label-{$language.iso_code} {if $curid_lang == {$language.id_lang}}show active{/if}">
                                                <label class="control-label">
                                                    {l s='Additionnal Information' mod='soracaissepos'} ({$language.iso_code})
                                                </label>
                                                <input type="text" class="form-control"
                                                    name="scpos_addinfo{$attr.id_product_attribute}_{$language.id_lang}"
                                                    value="{if !empty($attr[$language.id_lang]['data']['addinfo'])}{$attr[$language.id_lang]['data']['addinfo']}{/if}"
                                                    maxlength="128">
                                            </div>
                                        {/foreach}
                                    </div>
                                </div>
                            </div>
                        </div>
                    {/foreach}
                {/if}
            </div>
        </div>
        <div class="clearfix">
        </div>
    </div>
</div>