<?php
/* Smarty version 4.3.4, created on 2026-02-08 06:53:05
  from '/var/www/html/1gogwshi5gkvlqyk/themes/default/template/content.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '4.3.4',
  'unifunc' => 'content_698832d1e20747_99183896',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '5b4039aba70616ba9381558307cf14dc2d40fcea' => 
    array (
      0 => '/var/www/html/1gogwshi5gkvlqyk/themes/default/template/content.tpl',
      1 => 1757000431,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_698832d1e20747_99183896 (Smarty_Internal_Template $_smarty_tpl) {
?><div id="ajax_confirmation" class="alert alert-success hide"></div>
<div id="ajaxBox" style="display:none"></div>
<div id="content-message-box"></div>

<?php if ((isset($_smarty_tpl->tpl_vars['content']->value))) {?>
	<?php echo $_smarty_tpl->tpl_vars['content']->value;?>

<?php }
}
}
