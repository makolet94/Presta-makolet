<?php
/* Smarty version 4.3.4, created on 2025-10-19 19:20:05
  from '/home/u517586585/domains/makolet.fr/public_html/themes/classic/templates/_partials/helpers.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '4.3.4',
  'unifunc' => 'content_68f539e5479ee7_15519333',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '07da975679f4cf38ca9a3dbd5125a4c2f645e3d0' => 
    array (
      0 => '/home/u517586585/domains/makolet.fr/public_html/themes/classic/templates/_partials/helpers.tpl',
      1 => 1738226099,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68f539e5479ee7_15519333 (Smarty_Internal_Template $_smarty_tpl) {
$_smarty_tpl->smarty->ext->_tplFunction->registerTplFunctions($_smarty_tpl, array (
  'renderLogo' => 
  array (
    'compiled_filepath' => '/home/u517586585/domains/makolet.fr/public_html/var/cache/prod/smarty/compile/classiclayouts_layout_full_width_tpl/07/da/97/07da975679f4cf38ca9a3dbd5125a4c2f645e3d0_2.file.helpers.tpl.php',
    'uid' => '07da975679f4cf38ca9a3dbd5125a4c2f645e3d0',
    'call_name' => 'smarty_template_function_renderLogo_89731236668f539e5477ad1_95152075',
  ),
));
?> 

<?php }
/* smarty_template_function_renderLogo_89731236668f539e5477ad1_95152075 */
if (!function_exists('smarty_template_function_renderLogo_89731236668f539e5477ad1_95152075')) {
function smarty_template_function_renderLogo_89731236668f539e5477ad1_95152075(Smarty_Internal_Template $_smarty_tpl,$params) {
foreach ($params as $key => $value) {
$_smarty_tpl->tpl_vars[$key] = new Smarty_Variable($value, $_smarty_tpl->isRenderingCache);
}
?>

  <a href="<?php echo htmlspecialchars((string) $_smarty_tpl->tpl_vars['urls']->value['pages']['index'], ENT_QUOTES, 'UTF-8');?>
">
    <img
      class="logo img-fluid"
      src="<?php echo htmlspecialchars((string) $_smarty_tpl->tpl_vars['shop']->value['logo_details']['src'], ENT_QUOTES, 'UTF-8');?>
"
      alt="<?php echo htmlspecialchars((string) $_smarty_tpl->tpl_vars['shop']->value['name'], ENT_QUOTES, 'UTF-8');?>
"
      width="<?php echo htmlspecialchars((string) $_smarty_tpl->tpl_vars['shop']->value['logo_details']['width'], ENT_QUOTES, 'UTF-8');?>
"
      height="<?php echo htmlspecialchars((string) $_smarty_tpl->tpl_vars['shop']->value['logo_details']['height'], ENT_QUOTES, 'UTF-8');?>
">
  </a>
<?php
}}
/*/ smarty_template_function_renderLogo_89731236668f539e5477ad1_95152075 */
}
