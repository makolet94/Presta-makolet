{extends file="file:{$tpl_dir}templates/page.tpl"}
{block name='breadcrumb' }
{/block}
{block name='content'}
    {block name='page_header_container'}
        {block name='page_title'}
        {/block}
    {/block}
    {block name='page_content_container'}
        {block name='page_content_top'}{/block}
        {block name='page_content'}
        {/block}
    {/block}
    {block name='page_footer_container'}
        {block name='page_footer'}
        {/block}
    {/block}
{/block}