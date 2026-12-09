<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ald_theme.php';
requireAdmin();
$schema=aldThemeSchema();
$allPages=['global'=>'Setări comune']+$schema['pages'];
$page=(string)($_GET['page']??'global');
if(!isset($allPages[$page])) $page='global';
$scopes=['page'=>['Întreaga pagină (fundal comun)','']]+($schema['sections'][$page]??[]);
$scope=(string)($_GET['scope']??'page');
if(!isset($scopes[$scope])) $scope='page';
$groups=['Fundaluri'=>['background','card','border'],'Texte'=>['heading','text','muted','link'],'Butoane'=>['button','button_text','secondary','secondary_text'],'Efecte'=>['hover','glow','hover_background'],'Iconițe'=>['icon']];
if($scope==='toc')$groups=['Cuprins'=>['background','toc_line','toc_active_line','toc_text','toc_active_text','toc_active_bg','hover','glow']];
elseif($scope==='consent_switch')$groups=['Dezactivat'=>['switch_off','switch_knob_off'],'Activat'=>['switch_on','switch_knob_on'],'Contur și lumină'=>['switch_border','switch_glow']];
elseif($scope==='consent')$groups=['Fereastra'=>['background','border'],'Texte și linkuri'=>['heading','text','muted','link'],'Butoane de acțiune'=>['button','button_text','secondary','secondary_text'],'Iconițe și efecte'=>['icon','hover','glow','hover_background']];
elseif(in_array($scope,['chat_icon','cookie_icon'],true))$groups=['Cerc'=>['background','border'],'Simbol'=>['icon'],'Hover'=>['hover','glow','hover_background']];
elseif($scope==='project_cards')$groups=['Cartonaș'=>['background','frame_border','frame_hover'],'Texte'=>['heading','text','muted','link'],'Acțiuni'=>['button_text','secondary_text','hover','glow']];
elseif($scope==='gallery_frame')$groups=['Fereastră'=>['background','frame_border']];
elseif($scope==='gallery_info')$groups=['Descriere'=>['background','border','heading','text','muted','link'],'Buton ofertă'=>['button','button_text','hover_background','hover','glow']];
elseif($scope==='gallery_photos')$groups=['Galerie'=>['background','card','border','icon','glow']];
elseif($scope==='gallery')$groups=['Fundal exterior'=>['background'],'Texte'=>['heading','text','muted','link'],'Butoane'=>['button','button_text','secondary','secondary_text'],'Efecte'=>['hover','glow','hover_background'],'Iconițe'=>['icon'],'Contururi'=>['card','border']];
$editable=array_merge(...array_values($groups));
$data=aldThemeRead(); $error='';
require_once __DIR__.'/../includes/ald_theme_history.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrf(is_string($_POST['csrf']??null)?$_POST['csrf']:null)){http_response_code(403);exit('Sesiune expirată. Reîncarcă pagina.');}
    try{
        $action=$_POST['action']??'save';
        if($action==='restore') { $versions=aldThemeHistory(); $id=(string)($_POST['revision']??''); if(!isset($versions[$id])) throw new RuntimeException('Versiune indisponibilă.'); $data=$versions[$id]['data']; }
        elseif($action==='reset_all') $data=[];
        elseif($action==='reset') unset($data[$page][$scope]);
        elseif($action==='save'||$action==='preview'){
            $data[$page][$scope]=$data[$page][$scope]??[];
            foreach($editable as $key){
                $info=$schema['fields'][$key];
                unset($data[$page][$scope][$key]);
                if(!isset($_POST['enabled'][$key])) continue;
                $v=$_POST['colors'][$key]??null;
                $value=aldThemeValue($key,$v);
                if($value===null) throw new RuntimeException('Culoare sau gradient invalid pentru '.$info[0].'.');
                $data[$page][$scope][$key]=$value;
            }
        } else throw new RuntimeException('Acțiune necunoscută.');
        if($action==='preview'){header('Content-Type: text/css; charset=UTF-8');header('Cache-Control: no-store');echo aldThemeCss(aldThemeClean($data));exit;}
        aldThemeSaveWithHistory($data);
        if(aldThemeRead()!==aldThemeClean($data)) throw new RuntimeException('Setările nu au fost confirmate. Verifică directorul config.');
        header('Location: design.php?page='.rawurlencode($page).'&scope='.rawurlencode($scope).'&saved=1');exit;
    } catch(Throwable $e){if(($action??'')==='preview'){http_response_code(400);exit('Previzualizare invalidă');}$error=$e->getMessage();$data=aldThemeRead();}
}
function th($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$current=$data[$page][$scope]??[];
$preview=['global'=>'index.html','home'=>'index.html','works'=>'lucrari.html','privacy'=>'politica-confidentialitate.html','cookies'=>'politica-cookies.html','terms'=>'termeni-si-conditii.html'][$page];

?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Editor vizual | ALD Admin</title>
<?php require __DIR__.'/_admin_styles.php'; ?>
<style>
body{padding-top:0!important}.editor{max-width:1700px;margin:auto;padding:24px}.editor *{box-sizing:border-box}.editor h1{font-size:30px;margin:8px 0}.ed-top,.ed-tools,.ed-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.ed-top{justify-content:space-between}.ed-tools{margin:20px 0}.ed-tools label{display:grid;gap:6px;color:#bdbdbd;font-size:13px;flex:1;min-width:200px}.editor select,.editor input[type=text]{background:#202020;color:#eee;border:1px solid #555;border-radius:8px;padding:10px;font:inherit;min-width:0}.ed-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:18px;align-items:start}.ed-panel,.ed-stage{background:#151515;border:1px solid #383838;border-radius:12px;padding:16px;min-width:0}.ed-stage{padding:12px}.ed-stagebar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px}.ed-stagebar button,.ed-group{background:#202020;color:#ddd;border:1px solid #444;border-radius:7px;padding:9px;cursor:pointer;font:inherit}.ed-stagebar button[aria-pressed=true],.ed-group[aria-expanded=true]{border-color:#c5b098;color:#fff0dc}.ed-viewport{overflow:auto;background:#252525;display:flex;justify-content:center}.ed-viewport iframe{display:block;width:100%;height:620px;border:0;background:#111;flex-shrink:0}.ed-panel h2{font-size:18px;margin:0 0 8px}.ed-panel p,.ed-hint{font-size:13px;color:#bdbdbd;line-height:1.5}.ed-group{width:100%;text-align:left;margin-top:7px;display:flex;justify-content:space-between}.ed-group:after{content:"+"}.ed-group[aria-expanded=true]:after{content:"−"}.ed-fields{padding:8px 0}.ed-field{padding:11px 0;border-bottom:1px solid #333}.ed-field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}.ed-field small{display:block;color:#aaa;font-size:11px;margin-top:6px}.ed-field .toggle{display:flex;gap:6px;align-items:center;font-weight:400;margin-top:8px}.ed-field input[type=checkbox]{accent-color:#d4d4d4}.ed-color{display:flex;gap:7px;align-items:center}.ed-color input[type=color]{width:42px;height:38px;border:1px solid #666;background:#222;border-radius:6px;padding:2px;cursor:pointer}.ed-color input[type=text]{width:100%;flex:1}.ed-field button{border:1px solid #555;background:#202020;color:#ddd;border-radius:6px;padding:8px;cursor:pointer}.ed-actions{margin-top:15px}.ed-actions .btn{font-size:13px}.ed-status{font-size:12px;color:#e7d5be;min-height:20px}.ed-field:focus-within{border-color:#c5b098}.ed-msg{padding:10px;border:1px solid #666;border-radius:8px}.ed-read{font-size:12px;color:#ddd;overflow-wrap:anywhere}.ed-advanced{margin-top:20px;border-top:1px solid #333;padding-top:10px}.ed-advanced summary{cursor:pointer;color:#bbb;font-size:13px}.ed-panel [hidden]{display:none!important}@media(max-width:900px){.ed-layout{grid-template-columns:1fr}.ed-viewport iframe{height:480px}.editor{padding:12px}}
.ed-current-zone{border-left:3px solid #d4c1ac;padding:9px;background:#222;color:#eee!important}.ed-swatch{height:22px;border:1px solid #555;border-radius:6px;margin:8px 0}.ed-material select{width:100%;font-size:12px}.ed-material label{margin-top:8px}.ed-gradient{padding:8px 0}.ed-gradient input[type=number]{width:62px;background:#202020;color:#eee;border:1px solid #666;border-radius:5px;padding:5px}.ed-stop{display:flex;align-items:center;gap:6px;margin:5px 0}.ed-stop input[type=color]{width:38px;height:30px;padding:2px;background:#222;border:1px solid #555;border-radius:4px}.ed-presets,.ed-library{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:8px 0}.ed-library select{flex:1;min-width:0;font-size:11px;padding:7px}.ed-presets button,.ed-library button{font-size:11px;padding:7px}.ed-field input[type=text]{font-size:12px}.ed-field[data-invalid=true] input[data-hex]{border-color:#de8080}.ed-field .ed-material [hidden]{display:none!important}

.ed-gradient-bar{height:42px;margin:12px 9px 22px;position:relative;border:1px solid #777;border-radius:5px;cursor:crosshair;touch-action:none}
.ed-gradient-handle{position:absolute;top:100%;width:18px;height:23px;transform:translateX(-50%);border:2px solid #ddd;border-radius:3px;cursor:ew-resize;padding:0;touch-action:none;box-shadow:0 1px 4px #0008}
.ed-gradient-handle:focus-visible,.ed-gradient-handle[aria-pressed=true]{outline:2px solid #e7d5be;outline-offset:2px}
.ed-gradient input[type=range]{width:100%;accent-color:#c7c7c7}
.ed-tools{display:none}.ed-page-tabs,.ed-zone-tabs{display:flex;flex-wrap:wrap;gap:7px;margin:12px 0}.ed-page-tabs a,.ed-zone-tabs a{border:1px solid #444;border-radius:7px;padding:9px 12px;color:#ddd;text-decoration:none;font-size:13px}.ed-zone-tabs a{font-size:12px;padding:7px 10px}.ed-page-tabs a[aria-current],.ed-zone-tabs a[aria-current]{background:#dedede;color:#161616}.ed-zone-tabs{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;padding-bottom:12px;border-bottom:1px solid #333}.ed-zone-group{min-width:0;background:#151515;border:1px solid #333;border-radius:9px;padding:10px}.ed-zone-group>strong{display:block;font-size:12px;color:#bbb;margin-bottom:8px}.ed-zone-group>div{display:flex;flex-wrap:wrap;gap:5px}.ed-stop{display:none}.ed-stop.ed-selected{display:flex}

body{margin:0!important;overflow:hidden}.editor{max-width:none;width:100%;height:100dvh;margin:0;padding:10px;display:grid;grid-template-columns:205px minmax(0,1fr);grid-template-rows:auto minmax(0,1fr);gap:10px}.ed-top{grid-column:1/-1}.ed-top h1{font-size:20px;margin:2px 0}.ed-top .ed-hint{display:none}.ed-top>div{display:flex;align-items:center;gap:14px}.ed-tree{overflow:auto;min-height:0;background:#151515;padding:8px;border-radius:8px}.ed-page-tabs,.ed-zone-tabs{display:flex;flex-direction:column;margin:0 0 12px;gap:4px}.ed-page-tabs a,.ed-zone-tabs a{padding:6px 8px;font-size:12px}.ed-zone-group{padding:7px;border:0}.ed-zone-group summary{cursor:pointer;font-size:12px;color:#bbb}.ed-zone-group>div{display:flex;flex-direction:column;margin-top:6px}.ed-layout{grid-template-columns:minmax(0,1fr) 290px;min-height:0;gap:8px;align-items:stretch}.ed-stage{display:flex;flex-direction:column;min-height:0;padding:6px}.ed-viewport{flex:1;min-height:0}.ed-viewport iframe{height:100%;min-height:0}.ed-panel{overflow:auto;padding:10px}.ed-stagebar{margin-bottom:5px}.ed-stagebar button{font-size:11px;padding:6px}.ed-stagebar button:disabled{opacity:.4}.ed-field{padding:7px 0}.ed-swatch{height:12px;margin:5px 0}.ed-material summary,.ed-library-wrap summary{font-size:12px;color:#bbb;cursor:pointer;padding:5px 0}.ed-field .toggle{margin-top:4px}.ed-stage>.ed-hint{display:none}.ed-status{min-height:16px}.ed-msg{position:fixed;top:8px;left:50%;z-index:20;background:#222;margin:0}.ed-history-tools{display:flex;gap:4px;flex-wrap:wrap}#ed-history-box{padding:8px;background:#202020;max-height:200px;overflow:auto}#ed-history-list{width:100%}.editor.ed-full{grid-template-columns:minmax(0,1fr)}.ed-full .ed-tree,.ed-full .ed-panel{display:none}.ed-full .ed-layout{grid-template-columns:minmax(0,1fr)}@media(max-width:900px){.editor{grid-template-columns:145px minmax(0,1fr)}.ed-layout{grid-template-columns:minmax(0,1fr) 230px}}@media(max-width:650px){body{overflow:auto}.editor{height:auto;display:block}.ed-tree{max-height:180px}.ed-layout{display:flex;flex-direction:column}.ed-stage{height:70dvh}.ed-panel{overflow:visible}}
</style></head><body><main class="editor">
<div class="ed-top"><div><a href="index.php">← Panou administrativ</a><h1>Editor vizual</h1><div class="ed-hint">Alege pagina și zona.</div></div><a class="btn btn-ghost" href="../<?=th($preview)?>" target="_blank" rel="noopener">Vezi pagina publică ↗</a></div>
<?php if($error):?><p class="ed-msg" role="alert"><?=th($error)?></p><?php elseif(isset($_GET['saved'])):?><p class="ed-msg" role="status">Salvat.</p><?php endif;?>
<form method="get" id="ed-nav" class="ed-tools">
<label>1. Pagina<select name="page" id="ed-page"><?php foreach($allPages as $key=>$name):?><option value="<?=th($key)?>" <?=$page===$key?'selected':''?>><?=th($name)?></option><?php endforeach;?></select></label>
<label>2. Secțiunea<select name="scope" id="scope"><?php foreach($scopes as $key=>$info):?><option value="<?=th($key)?>" <?=$scope===$key?'selected':''?>><?=th($info[0])?><?=isset($data[$page][$key])?' • personalizat':''?></option><?php endforeach;?></select></label><noscript><button type="submit">Deschide</button></noscript></form>
<aside class="ed-tree"><nav class="ed-page-tabs" aria-label="Pagini"><?php foreach($allPages as $key=>$name):?><a data-ed-nav href="?page=<?=th($key)?>&amp;scope=page" <?=$key===$page?'aria-current="page"':''?>><?=th($key==='global'?'General și comune':$name)?></a><?php endforeach;?></nav>
<?php
$zoneGroups=['Pagină și conținut'=>[],'Portofoliu și proiecte'=>[],'Meniu și footer'=>[],'Cookies și chat'=>[]];
foreach($scopes as $key=>$info){
 $group=in_array($key,['projects','grid','project_cards','gallery','gallery_frame','gallery_info','gallery_photos'],true)?'Portofoliu și proiecte':(in_array($key,['header','footer'],true)?'Meniu și footer':(in_array($key,['consent','consent_switch','cookie_icon','chat_teaser','chat_icon'],true)?'Cookies și chat':'Pagină și conținut'));
 $zoneGroups[$group][$key]=$info;
}
?>
<nav class="ed-zone-tabs" aria-label="Secțiuni"><?php foreach($zoneGroups as $label=>$zones):if(!$zones)continue;?>
<details class="ed-zone-group" <?=isset($zones[$scope])?'open':''?>><summary><?=th($label)?></summary><div><?php foreach($zones as $key=>$info):?><a data-ed-nav href="?page=<?=th($page)?>&amp;scope=<?=th($key)?>" <?=$key===$scope?'aria-current="page"':''?>><?=th($info[0])?><?=isset($data[$page][$key])?' •':''?></a><?php endforeach;?></div></details>
<?php endforeach;?></nav>
</aside><div class="ed-layout"><section class="ed-stage"><div class="ed-stagebar"><div class="ed-history-tools"><button type="button" id="ed-undo" title="Ctrl+Z">↶ Anulează</button> <button type="button" id="ed-redo" title="Ctrl+Shift+Z">↷ Refa</button> <button type="button" id="ed-history">Istoric</button> <button type="button" id="ed-full">Ecran complet</button> <button type="submit" form="theme-form" name="action" value="save">Salvează</button></div><?php if($scope==='consent_switch'):?><button type="button" id="ed-switch-preview" aria-pressed="false">Stare dezactivată</button><?php endif;?><div><button type="button" data-size="100%" aria-pressed="true">Desktop</button> <button type="button" data-size="768px" aria-pressed="false">Tabletă</button> <button type="button" data-size="390px" aria-pressed="false">Mobil</button></div></div>
<div id="ed-history-box" hidden><select id="ed-history-list" size="5" aria-label="Istoric modificări"></select><details><summary>Versiuni salvate</summary><?php foreach(array_reverse(aldThemeHistory(),true) as $id=>$version):?><form method="post"><input type="hidden" name="csrf" value="<?=th(csrfToken())?>"><input type="hidden" name="revision" value="<?=th($id)?>"><button name="action" value="restore" onclick="return confirm('Restaurezi această versiune?')"><?=th($version['date'])?></button></form><?php endforeach;?></details></div><div class="ed-viewport"><iframe id="ed-frame" title="Previzualizare website" src="../<?=th($preview)?>?ald_editor=1&amp;ald_scope=<?=th($scope)?>" sandbox="allow-same-origin allow-scripts"></iframe></div><p class="ed-hint">Selectează un element.</p><div id="ed-status" class="ed-status" role="status"></div></section>
<aside class="ed-panel"><h2>Personalizare</h2><p class="ed-current-zone"><?=th($allPages[$page])?> / <?=th($scopes[$scope][0])?></p><?php if($scope==='consent'):?><p><a href="?page=<?=th($page)?>&amp;scope=consent_switch" data-ed-nav>Comutatoare ON/OFF →</a></p><?php endif;?>
<?php if($page==='global'&&$scope!=='page'):?><p class="ed-hint">Toate paginile. Excepțiile se setează separat.</p><?php endif;?>
<p id="ed-read"  class="ed-read">Alege o setare.</p>
<form method="post" id="theme-form" action="design.php?page=<?=th($page)?>&amp;scope=<?=th($scope)?>"><input type="hidden" name="csrf" value="<?=th(csrfToken())?>">
<?php $hints=[];
$firstGroup=true;foreach($groups as $group=>$keys):?><button class="ed-group" type="button" aria-expanded="<?=$firstGroup?'true':'false'?>"><?=th($group)?></button><div class="ed-fields" <?=$firstGroup?'':'hidden'?>><?php $firstGroup=false;?>
<?php foreach($keys as $key): $info=$schema['fields'][$key]; $inherited=$data[$page]['page'][$key]??$data['global']['page'][$key]??null;if($scope!=='page'&&$page!=='global')$inherited=$data['global'][$scope][$key]??$inherited;if($scope==='page')$inherited=$page==='global'?null:($data['global']['page'][$key]??null);$color=$current[$key]??$inherited??$info[1];?>
<div class="ed-field" data-field="<?=th($key)?>"><label for="hex-<?=th($key)?>"><?=th($info[0])?></label><div class="ed-color"><input type="color" value="<?=th(aldThemeFirstColor($color))?>" data-picker="<?=th($key)?>" aria-label="<?=th($info[0])?>"><input id="hex-<?=th($key)?>" type="text" name="colors[<?=th($key)?>]" value="<?=th($color)?>" maxlength="<?=aldThemeSurfaceField($key)?420:7?>" data-hex="<?=th($key)?>" data-inherited="<?=th($inherited??$info[1])?>"><button type="button" data-reset="<?=th($key)?>" title="Revino la stilul moștenit">↶</button></div>
<div class="ed-swatch" data-swatch="<?=th($key)?>" style="background:<?=th($color)?>"></div>
<?php if(aldThemeSurfaceField($key)):?>
<details class="ed-material"><summary>Aspect și gradient</summary>
<label for="mode-<?=th($key)?>">Aspect</label>
<select id="mode-<?=th($key)?>" data-mode="<?=th($key)?>">
<option value="solid">Culoare simplă</option>
<option value="gradient">Gradient personalizat</option>
<option value="metal">Metal periat – nuanța aleasă</option>
</select>
<div data-gradient="<?=th($key)?>" class="ed-gradient" hidden>
<label>Direcție <input type="number" min="0" max="360" step="1" data-angle="<?=th($key)?>" value="112">°</label><input type="range" min="0" max="360" step="1" data-angle-range="<?=th($key)?>" aria-label="Direcția gradientului">
<div class="ed-gradient-bar" data-track="<?=th($key)?>" aria-label="Puncte de culoare"></div><div data-stops="<?=th($key)?>"></div>
<button type="button" data-add-stop="<?=th($key)?>">+ Adaugă o culoare</button>
</div>
<div class="ed-presets"><button type="button" data-metal="<?=th($key)?>">Argint original</button><button type="button" data-copy-current="<?=th($key)?>">Preia stilul selectat</button></div>
</details>
<?php endif;?>
<details class="ed-library-wrap"><summary>Presetări</summary><div class="ed-library"><select data-library="<?=th($key)?>" aria-label="Culori și efecte salvate"><option value="">Culori și efecte salvate</option></select><button type="button" data-save-preset="<?=th($key)?>" title="Salvează în colecția locală">Salvează presetarea</button><button type="button" data-delete-preset="<?=th($key)?>" title="Șterge presetarea selectată">Șterge</button></div></details>
<label class="toggle"><input type="checkbox" name="enabled[<?=th($key)?>]" data-enable="<?=th($key)?>" <?=isset($current[$key])?'checked':''?>> Personalizat</label><small><?=isset($current[$key])?'Personalizat.':($inherited?'Moștenit.':'Stil original.')?></small></div>
<?php endforeach;?></div><?php endforeach;?>
<div class="ed-actions"><button class="btn" type="submit" name="action" value="save">Salvează</button><button class="btn btn-ghost" type="button" id="ed-cancel">Anulează</button></div><details class="ed-advanced"><summary>Resetare design</summary><div class="ed-actions"><button class="btn btn-ghost" type="submit" name="action" value="reset" formnovalidate onclick="return confirm('Resetezi culorile acestei secțiuni?')">Resetează secțiunea</button><button class="btn btn-ghost" type="submit" name="action" value="reset_all" formnovalidate onclick="return confirm('Elimini toate personalizările?')">Resetează întregul website</button></div></details></form></aside></div></main>
<script>
const ED_PAGE=<?=json_encode($page)?>, ED_SCOPE_KEY=<?=json_encode($scope)?>;
const ED_ZONES=<?=json_encode(($page==='global'&&$scope==='page'?$schema['sections']['home']:$schema['sections'][$page]??[]),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const ED_SCOPE=<?=json_encode($scopes[$scope][1],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
</script><script src="design-editor.js?v=112"></script></body></html>
