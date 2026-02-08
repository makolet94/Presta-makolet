{*
* SORA CAISSE POS
*
*  @author    Sora Websoft SARL <support@sora-websoft.com>
*  @copyright 2012-2020 Sora Websoft SARL
*  @license   Copyright (c) SARL Sora Websoft
*}
<a href="#" class="menuitem hambmenu close">
    <span class="opened">{l s='Menu' mod='soracaissepos'}</span>
    <span class="closed">{l s='Close' mod='soracaissepos'}</span>
</a>
<div class="menuitem panel-links close">
    <ul>
        <li><a href="index.php">{l s='Return to backoffice' mod='soracaissepos'}</a></li>
        <li><a href="{$currentURL|escape:'htmlall':'UTF-8'}&logout">{l s='Disconnect from PrestaShop' mod='soracaissepos'}</a></li>
    </ul>
</div>
<iframe src="{$sUrlAPI|escape:'htmlall':'UTF-8'}" height="100%" width="100%" frameborder="0" scrolling="yes" marginheight="0" marginwidth="0" style="margin:0;padding:0;"></iframe>
