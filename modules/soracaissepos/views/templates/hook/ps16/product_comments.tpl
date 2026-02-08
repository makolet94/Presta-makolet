<div class="panel">
    <h3>{l s='Product extra infos' mod='soracaissepos'}</h3>
    {if !empty($attrList)}
        <input type="hidden" name="scposproductextra" value="1">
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
        {foreach from=$attrList item=attr}
            <h4 style="margin: 30px 5px 0;">{$attr.attribute_name}</h4>
            <input type="hidden" name="scpos_idp[]" value="{$attr.id_product}-{$attr.id_product_attribute}">

            <div class="row">
                <div class="col-lg-6">
                    <div class="col-lg-12">
                        <label class="control-label">
                            {l s='Comment' mod='soracaissepos'}
                        </label>
                    </div>
                    <div class="col-lg-12">
                        {foreach from=$languages item=language name=aLang}
                            {if $languages|count > 1}
                                <div class="translatable-field row lang-{$language.id_lang}" {if $curid_lang != $language.id_lang}
                                    style="display:none" {/if}>
                                    <div class="col-lg-9">
                                    {/if}
                                    <input type="text" class="form-control"
                                        id="scpos_comment{$attr.id_product_attribute}_{$language.id_lang}"
                                        name="scpos_comment{$attr.id_product_attribute}_{$language.id_lang}"
                                        value="{if !empty($attr[$language.id_lang]['data']['comment'])}{$attr[$language.id_lang]['data']['comment']}{/if}"
                                        maxlength="128">


                                    {if $languages|count > 1}
                                    </div>
                                    <div class="col-lg-2">
                                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                                            {$language.iso_code}
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu">
                                            {foreach from=$languages item=language}
                                                <li><a
                                                        href="javascript:tabs_manager.allow_hide_other_languages = false;hideOtherLanguage({$language.id_lang});">{$language.name}</a>
                                                </li>
                                            {/foreach}
                                        </ul>
                                    </div>
                                </div>
                            {/if}
                        {/foreach}
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="col-lg-12">
                        <label class="control-label">
                            {l s='Additionnal Information' mod='soracaissepos'}
                        </label>
                    </div>
                    <div class="col-lg-12">
                        {foreach from=$languages item=language name=aLang}
                            {if $languages|count > 1}
                                <div class="translatable-field row lang-{$language.id_lang}" {if $curid_lang != $language.id_lang}
                                    style="display:none" {/if}>
                                    <div class="col-lg-9">
                                    {/if}

                                    <input type="text" class="form-control"
                                        id="scpos_addinfo{$attr.id_product_attribute}_{$language.id_lang}"
                                        name="scpos_addinfo{$attr.id_product_attribute}_{$language.id_lang}"
                                        value="{if !empty($attr[$language.id_lang]['data']['addinfo'])}{$attr[$language.id_lang]['data']['addinfo']}{/if}"
                                        maxlength="128">

                                    {if $languages|count > 1}
                                    </div>
                                    <div class="col-lg-2">
                                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                                            {$language.iso_code}
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu">
                                            {foreach from=$languages item=language}
                                                <li><a
                                                        href="javascript:tabs_manager.allow_hide_other_languages = false;hideOtherLanguage({$language.id_lang});">{$language.name}</a>
                                                </li>
                                            {/foreach}
                                        </ul>
                                    </div>
                                </div>
                            {/if}


                        {/foreach}
                    </div>
                </div>
            </div>
        {/foreach}
    {/if}

    <div class="panel-footer">
        <a href="{$pcancellink}" class="btn btn-default"><i class="process-icon-cancel"></i>
            {l s='Cancel' mod='soracaissepos'}</a>
        <button id="product_form_submit_btn" type="submit" name="submitAddproduct" class="btn btn-default pull-right"><i
                class="process-icon-save"></i> {l s='Save' mod='soracaissepos'}</button>
        <button id="product_form_submit_btn" type="submit" name="submitAddproductAndStay"
            class="btn btn-default pull-right"><i class="process-icon-save"></i>
            {l s='Save and stay' mod='soracaissepos'}</button>
    </div>
</div>