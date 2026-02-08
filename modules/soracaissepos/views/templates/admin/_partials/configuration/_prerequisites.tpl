<div class="panel">
    <div class="form-wrapper">
        <h2>{l s='Prerequisites' mod='soracaissepos'}</h2>
        <div class="boostrap">
            <div class="alert alert-info" role="alert">
                {l s='The prerequisites below allow Sora Caisse POS to operate optimally, in case of non-compliance, please contact your webmaster' mod='soracaissepos'}
            </div>
        </div>
        <table class="grid-table table prerequisites-table">
            <thead>
                <tr>
                    <th width="66%">{l s='Requirement' mod='soracaissepos'}</th>
                    <th width="34%">{l s='Status' mod='soracaissepos'}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div>{l s='PrestaShop version' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='PrestaShop 1.6 to 8' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.prestashop_version_min == 'ok' && $SCPOS_REQUIRED.prestashop_version_max == 'ok'}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                {if $smarty.const._PS_VERSION_ < 1.6}
                    <tr>
                        <td colspan="2">
                            <div class="boostrap">
                                <div class="alert alert-danger" role="alert" style="font-size:14px;">
                                    {l s='From version 3.1.8 of Sora Caisse POS connector, PrestaShop 1.5 will no longer be supported.' mod='soracaissepos'}<br>
                                    {l s='If you would like support for the migration of your PrestaShop 1.5 to a more recent version, you can contact our agency Sora Websoft.' mod='soracaissepos'}<br>
                                    <a class="btn btn-primary pull-right" style="margin-top:10px"
                                        href="https://www.sora-websoft.com/contactez-nous" target="_blank">
                                        {l s='Contact us' mod='soracaissepos'}</a>
                                    <div class="clearfix"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                {/if}
                <tr>
                    <td>
                        <div>{l s='PHP' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='5.6 or later' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.php_version == 'ok'}
                            <span class="scpos-color-success font-weight-bold">{$SCPOS_REQUIRED.php_version_value}</span>
                        {elseif $SCPOS_REQUIRED.php_version == 'nok'}
                            <span class="scpos-color-danger font-weight-bold">{$SCPOS_REQUIRED.php_version_value}
                                Yabadabadou!!!</span>
                        {else}
                            <span class="scpos-color-danger font-weight-bold">{$SCPOS_REQUIRED.php_version_value}</span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP extension allow_url_fopen' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='must be active' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.allow_url_fopen}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP extension OpenSSL' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='must be active' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.openssl}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP extension Zip' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='must be active' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.zip}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP extension cURL' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='must be active' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.curl}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP extension magic_quotes_gpc' mod='soracaissepos'}</div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{l s='must be disable' mod='soracaissepos'}</small>
                    </td>
                    <td>
                        {if !$SCPOS_REQUIRED.magic_quotes_gpc}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {else}
                            <span class="scpos-required-icon scpos-color-danger"><i class="icon icon-times"></i></span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP Memory Limit' mod='soracaissepos'}</div>
                        <small class="scpos-highlighter scpos-highlighter-info">{l s='recommanded:' mod='soracaissepos'}
                            512M</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.memory_limit}
                            <span class="scpos-color-success font-weight-bold">{$SCPOS_REQUIRED.memory_limit_value}</span>
                        {else}
                            <span class="scpos-color-danger font-weight-bold">{$SCPOS_REQUIRED.memory_limit_value}</span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>{l s='PHP Max execution time' mod='soracaissepos'}</div>
                        <small class="scpos-highlighter scpos-highlighter-info">{l s='recommanded:' mod='soracaissepos'}
                            300</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.max_execution_time}
                            <span
                                class="scpos-color-success font-weight-bold">{$SCPOS_REQUIRED.max_execution_time_value}</span>
                        {else}
                            <span
                                class="scpos-color-danger font-weight-bold">{$SCPOS_REQUIRED.max_execution_time_value}</span>
                        {/if}
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>
                            {l s='connector patch version' mod='soracaissepos'}
                        </div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{$SCPOS_REQUIRED.connector_patch_version}</small>
                    </td>
                    <td>
                        <button type="submit" name="checkForNewPatch" class="btn btn-default"><i class="icon icon-cloud-download" aria-hidden="true"></i> {l s='Check for new patch version' mod='soracaissepos'}</button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div>
                            {l s='secure folder and their childs must be writable' mod='soracaissepos'}
                        </div>
                        <small
                            class="scpos-highlighter scpos-highlighter-info">{$SCPOS_REQUIRED.iswritable_secure_path}</small>
                    </td>
                    <td>
                        {if $SCPOS_REQUIRED.iswritable_secure === true}
                            <span class="scpos-required-icon scpos-color-success"><i class="icon icon-check"></i></span>
                        {elseif $SCPOS_REQUIRED.iswritable_secure !== false}
                            <span
                                class="scpos-color-danger font-weight-bold">{l s='The following folder must be writable:' mod='soracaissepos'}
                                {$SCPOS_REQUIRED.iswritable_secure}</span>
                        {else}
                            <span
                                class="scpos-color-danger font-weight-bold">{l s='Error : the folder secure or his child are missing' mod='soracaissepos'}</span>
                        {/if}
                    </td>
                </tr>
            </tbody>
        </table>

        <h2>{l s='Sora Caisse POS user manual' mod='soracaissepos'}</h2>
        {if !empty($SCPOS_NOTICE)}
            <p class="bdesc">
                <span id="usermanual-toggle">{l s='Click here for view user manual' mod='soracaissepos'}</span>
            </p>
            <iframe id="usermanual-frame" src="{$SCPOS_NOTICE}" width="100%" height="1000" style="display:none;">
            </iframe>
        {/if}
    </div>
</div>