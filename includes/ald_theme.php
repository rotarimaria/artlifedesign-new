<?php
declare(strict_types=1);
function aldThemeSchema(): array {
    static $schema = null;
    if ($schema === null) $schema = json_decode(<<<'SCHEMA'
{"pages":{"home":"Pagina principală","works":"Lucrări","privacy":"Politica de confidențialitate","cookies":"Politica de cookies","terms":"Termeni și condiții"},"sections":{"home":{"hero":["Hero","#home"],"strip":["Bandă servicii",".service-strip"],"about":["Despre noi","#about"],"services":["Servicii","#services"],"projects":["Lucrări realizate","#works"],"project_cards":["Cartonașe proiecte","#homeWorksGrid .work-card"],"clients":["Clienți","#clients"],"cta":["Solicită proiect",".project-cta-section"],"social":["Rețele sociale","#social"],"contact":["Contact","#contact"],"gallery":["Detalii proiect",".gallery-modal"],"gallery_frame":["Proiect deschis – ramă și fundal",".gallery-modal .gallery-box"],"gallery_info":["Proiect deschis – descriere și butoane",".gallery-modal .gallery-details"],"gallery_photos":["Proiect deschis – fotografii și miniaturi",".gallery-modal .gallery-media-column"],"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"chat_teaser":["Notificare chat","#artlifeChatTeaser"],"chat_icon":["Iconiță chat","#ald-native-chat-skin"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]},"works":{"intro":["Introducere",".portfolio-header"],"grid":["Portofoliu și filtre",".portfolio-section"],"project_cards":["Cartonașe proiecte",".portfolio-card"],"contact":["Contact",".portfolio-contact"],"gallery":["Detalii proiect",".gallery-modal"],"gallery_frame":["Proiect deschis – ramă și fundal",".gallery-modal .gallery-box"],"gallery_info":["Proiect deschis – descriere și butoane",".gallery-modal .gallery-details"],"gallery_photos":["Proiect deschis – fotografii și miniaturi",".gallery-modal .gallery-media-column"],"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"chat_teaser":["Notificare chat","#artlifeChatTeaser"],"chat_icon":["Iconiță chat","#ald-native-chat-skin"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]},"privacy":{"heading":["Titlu și file",".ald-legal-heading, .ald-legal-tabs"],"toc":["Cuprins",".ald-legal-toc"],"content":["Conținut juridic",".ald-legal-page"],"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"capitol-1":["1. Despre această politică","#capitol-1"],"capitol-2":["2. Cine răspunde de date","#capitol-2"],"capitol-3":["3. Ce date primim","#capitol-3"],"capitol-4":["4. Cum gestionăm solicitările","#capitol-4"],"capitol-5":["5. De ce folosim datele","#capitol-5"],"capitol-6":["6. Fotografii, machete și materiale","#capitol-6"],"capitol-7":["7. Cookies și servicii externe","#capitol-7"],"capitol-8":["8. Cine poate primi datele","#capitol-8"],"capitol-9":["9. Cât timp păstrăm datele","#capitol-9"],"capitol-10":["10. Protecția datelor","#capitol-10"],"capitol-11":["11. Drepturile tale","#capitol-11"],"capitol-12":["12. Actualizarea politicii","#capitol-12"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]},"cookies":{"heading":["Titlu și file",".ald-legal-heading, .ald-legal-tabs"],"toc":["Cuprins",".ald-legal-toc"],"content":["Conținut juridic",".ald-legal-page"],"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"capitol-1":["1. Ce sunt cookie-urile","#capitol-1"],"capitol-2":["2. Categorii și servicii","#capitol-2"],"capitol-3":["3. Tehnologii și stocare","#capitol-3"],"capitol-4":["4. Alegerea și retragerea acordului","#capitol-4"],"capitol-5":["5. Gestionarea din browser","#capitol-5"],"capitol-6":["6. Servicii externe","#capitol-6"],"capitol-7":["7. Contact și actualizări","#capitol-7"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]},"terms":{"heading":["Titlu și file",".ald-legal-heading, .ald-legal-tabs"],"toc":["Cuprins",".ald-legal-toc"],"content":["Conținut juridic",".ald-legal-page"],"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"capitol-1":["1. Informații despre companie","#capitol-1"],"capitol-2":["2. Servicii prezentate","#capitol-2"],"capitol-3":["3. Solicitări și confirmarea comenzilor","#capitol-3"],"capitol-4":["4. Fișiere, măsurători și machete","#capitol-4"],"capitol-5":["5. Drepturile asupra materialelor","#capitol-5"],"capitol-6":["6. Prețuri, plată și termene","#capitol-6"],"capitol-7":["7. Aspect și conformitate","#capitol-7"],"capitol-8":["8. Modificări, anulări și reclamații","#capitol-8"],"capitol-9":["9. Utilizarea website-ului","#capitol-9"],"capitol-10":["10. Protecția datelor","#capitol-10"],"capitol-11":["11. Răspundere și soluționarea litigiilor","#capitol-11"],"capitol-12":["12. Actualizări","#capitol-12"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]},"global":{"header":["Meniu și logo",".site-navbar"],"footer":["Footer",".site-footer"],"consent":["Popup cookies",".ald-consent"],"cookie_icon":["Iconiță cookies",".ald-consent-launch"],"chat_teaser":["Notificare chat","#artlifeChatTeaser"],"chat_icon":["Iconiță chat","#ald-native-chat-skin"],"consent_switch":["Cookies – comutatoare ON/OFF",".ald-consent .ald-switch"]}},"fields":{"toc_line": ["Linie verticală", "#333333"], "toc_active_line": ["Indicator activ", "#dbc5ae"], "toc_text": ["Text normal", "#aaaaaa"], "toc_active_text": ["Text activ", "#f5f5f5"], "toc_active_bg": ["Fundal activ", "#181818"],"background":["Fundal","#17171b"],"text":["Text principal","#f5f5f5"],"muted":["Text secundar","#bdbdbd"],"heading":["Titluri","#f5f5f5"],"link":["Linkuri","#dddddd"],"card":["Fundal cartonașe / câmpuri","#111111"],"border":["Contururi","#626262"],"button":["Fundal buton principal","#d4d4d4"],"button_text":["Text buton principal","#151515"],"secondary":["Fundal buton secundar","#202020"],"secondary_text":["Text buton secundar","#eeeeee"],"hover":["Culoare text la hover","#fff0dc"],"glow":["Lumină la hover","#ffe4c4"],"hover_background":["Fundal butoane la hover","#303030"],"icon":["Culoarea iconițelor","#e7d5be"],"switch_off":["Fundal dezactivat","#333333"],"switch_on":["Fundal activat","#bcbcbc"],"switch_knob_off":["Cerc dezactivat","#bdbdbd"],"switch_knob_on":["Cerc activat","#333333"],"switch_border":["Contur comutator","#717171"],"switch_glow":["Lumină la hover","#ffe4c4"],"frame_border":["Rama cartonașului","#626262"],"frame_hover":["Rama la hover","#c5b098"]}}
SCHEMA
    , true, 512, JSON_THROW_ON_ERROR);
    return $schema;
}
function aldThemePath(): string { return __DIR__ . '/../config/ald-theme.json'; }

function aldThemeSurfaceField(string $key): bool {
    return in_array($key, ['background','card','button','secondary','hover_background','switch_off','switch_on','switch_knob_off','switch_knob_on'], true);
}
function aldThemeValue(string $key, $value): ?string {
    if (!is_string($value)) return null;
    $value=trim($value);
    if (preg_match('/^#[0-9a-fA-F]{6}$/D',$value)) return strtolower($value);
    if (!aldThemeSurfaceField($key) || strlen($value)>420) return null;
    // Only a bounded linear gradient with hex stops; no URLs, functions, or CSS declarations.
    if (!preg_match('/^linear-gradient\(\s*(\d{1,3})deg\s*,\s*(.*?)\s*\)$/Di',$value,$m)) return null;
    $angle=(int)$m[1]; if($angle>360)return null;
    $stops=explode(',',$m[2]); if(count($stops)<2||count($stops)>8)return null;
    $clean=[]; $last=-1;
    foreach($stops as $stop){
        if(!preg_match('/^\s*(#[0-9a-fA-F]{6})\s+(\d{1,3})%\s*$/D',$stop,$s))return null;
        $at=(int)$s[2]; if($at>100||$at<$last)return null;
        $last=$at; $clean[]=strtolower($s[1]).' '.$at.'%';
    }
    return 'linear-gradient('.$angle.'deg,'.implode(',',$clean).')';
}
function aldThemeFirstColor(string $value): string {
    return preg_match('/#[0-9a-fA-F]{6}/',$value,$m)?strtolower($m[0]):'#202020';
}

function aldThemeClean($raw): array {
    $schema = aldThemeSchema();
    $out = [];
    if (!is_array($raw)) return $out;
    foreach (array_merge(['global'], array_keys($schema['pages'])) as $page) {
        $scopes = array_merge(['page'], array_keys($schema['sections'][$page]??[]));
        foreach ($scopes as $scope) {
            foreach ($schema['fields'] as $key => $info) {
                $v = is_array($raw[$page] ?? null) && is_array($raw[$page][$scope] ?? null) ? ($raw[$page][$scope][$key] ?? null) : null;
                $value=aldThemeValue($key,$v); if($value!==null) $out[$page][$scope][$key]=$value;
            }
        }
    }
    return $out;
}
function aldThemeRead(): array {
    $path = aldThemePath();
    if (!is_file($path)) return [];
    $raw = @file_get_contents($path);
    return aldThemeClean(is_string($raw) ? json_decode($raw, true) : null);
}
function aldThemeSave(array $data): void {
    $path = aldThemePath();
    $dir = dirname($path);
    $tmp = tempnam($dir, '.ald-theme-');
    if ($tmp === false || dirname($tmp) !== realpath($dir)) {
        if (is_string($tmp)) @unlink($tmp);
        throw new RuntimeException('Directorul config nu permite salvarea.');
    }
    try {
        $json = json_encode(aldThemeClean($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($tmp, $json, LOCK_EX) === false) throw new RuntimeException('Nu s-a putut scrie tema.');
        if (!@rename($tmp, $path)) throw new RuntimeException('Nu s-a putut înlocui tema. Verifică permisiunile directorului config.');
    } finally { if (is_file($tmp)) @unlink($tmp); }
}

function aldThemeCss(array $data): string {
    $data=aldThemeClean($data); $schema=aldThemeSchema();
    $css="/* ALD V109: overrides only; original styles remain when unset. */\n";
    $primary='.btn-main,.nav-cta,.about-btn-primary,.gallery-order-simple,.gallery-order-btn,.portfolio-order-btn,.form-submit,.ald-consent-actions button[data-action="all"],.ald-consent-actions button[data-action="none"],button[type="submit"]';
    // Text-only card actions are deliberately not treated as filled buttons.
    $secondary='.btn-ghost,.about-btn-secondary,.filter-btn,.service-filter,.ald-consent-actions button:not([data-action="all"]):not([data-action="none"]),.ald-map-placeholder button';
    $cards='.work-card,.portfolio-card,.service-card-row,.contact-form-card,.gallery-box,.gallery-details,.gallery-thumb,.gallery-thumbs,.gallery-image-stage,.client-logo,.ald-cookie-category,.ald-map-placeholder,input:not([type="checkbox"]):not([type="radio"]),textarea,select';
    $links='a:not(.btn-main):not(.nav-cta):not(.btn-ghost):not(.about-btn):not(.logo-link):not(.footer-logo-link):not(.gallery-order-simple):not(.gallery-order-btn):not(.portfolio-order-btn)';
    // Exactly the elements that already carry ALD lighting. Text links get text-shadow, not a rectangle.
    $textHover='.site-navbar .nav-link,#homeWorksGrid .work-order-btn,.portfolio-card .portfolio-action,.site-footer a,.ald-legal-page a,.ald-legal-links a,.ald-legal-links button,.ald-consent a,.ald-legal-tabs a,.ald-legal-toc a';
    $boxHover='.btn-main,.nav-cta,.about-btn-primary,.gallery-order-simple,.form-submit,.btn-ghost,.about-btn-secondary,.filter-btn,.service-filter,.ald-consent button,.ald-map-placeholder button,.ald-legal-page button,.icon-btn,.contact-icon-link,.ald-consent-launch,#ald-native-chat-skin,.social-network,.work-card,.portfolio-card,.service-card-row,.gallery-thumb,#artlifeChatTeaser';
    $filledHover=$primary.','.$secondary.',.ald-consent-launch,#ald-native-chat-skin';
    $states=':is(:hover,:focus-visible,:active)';
    $rule=static function(string $sel,string $props)use(&$css):void{$css.=$sel.'{'.$props."}\n";};
    $background=static function(string $value):string{return 'background:'.$value.'!important;';};
    $heroOverlay=static function(string $value):string{
        if(substr($value,0,1)==='#')return 'linear-gradient(90deg,'.$value.'d9,'.$value.'38)';
        return preg_replace_callback('/(#[0-9a-f]{6})\s+(\d{1,3})%/i',static function(array $m):string{
            $alpha=(int)round(217-(min(100,(int)$m[2])/100)*161);
            return $m[1].str_pad(dechex($alpha),2,'0',STR_PAD_LEFT).' '.$m[2].'%';
        },$value)??$value;
    };
    // Emit global and page values first, then zone values in schema order, with equal specificity.
    // :where() never boosts the specificity of a section, so later overrides win deterministically.
    foreach($schema['pages'] as $page=>$name){
        $base='html body'.str_repeat(':is(#ald-theme-priority,[data-ald-page])',4).':where([data-ald-page="'.$page.'"])';
        $layers=['page'=>array_replace($data['global']['page']??[],$data[$page]['page']??[])];
        foreach($schema['sections'][$page] as $scope=>$info){$merged=array_replace($data['global'][$scope]??[],$data[$page][$scope]??[]);if($merged)$layers[$scope]=$merged;}
        foreach($layers as $scope=>$v){
            if(!$v)continue;
            $root=$scope==='page'?$base:$base.' :where('.$schema['sections'][$page][$scope][1].')';
            $target=static function(string $selector)use($root):string{
                return $root.':where('.$selector.'),'.$root.' :where('.$selector.')';
            };
            $hoverTarget=static function(string $selector,string $state)use($target):string{
                return $target(':is('.$selector.')'.$state);
            };
            if($scope==='consent_switch'){
                foreach(['switch_off'=>['','background'],'switch_on'=>[':checked','background'],'switch_border'=>['','border-color']] as $k=>$spec){
                    if(isset($v[$k]))$rule($root.$spec[0],$spec[1].':'.$v[$k].'!important;');
                }
                if(isset($v['switch_knob_off']))$rule($root.'::after','background:'.$v['switch_knob_off'].'!important;');
                if(isset($v['switch_knob_on']))$rule($root.':checked::after','background:'.$v['switch_knob_on'].'!important;');
                if(isset($v['switch_glow']))$rule($root.':not(:disabled):is(:hover,:focus-visible)','box-shadow:0 0 9px '.$v['switch_glow'].'55!important;');
                continue;
            }
            if($scope==='toc'){
                foreach(['toc_line'=>[' nav','border-left-color'],'toc_active_line'=>[' a.active','border-left-color'],'toc_text'=>[' a','color'],'toc_active_text'=>[' a.active','color'],'toc_active_bg'=>[' a.active','background']] as $k=>$spec){if(isset($v[$k]))$rule($root.$spec[0],$spec[1].':'.$v[$k].'!important;');}
            }
            if(isset($v['background'])){
                $value=$v['background'];
                // Page setting covers the page surfaces, not the separate header/footer or floating controls.
                if($scope==='page'){
                    $rule($base,$background($value));
                    $surfaces=$page==='home'?'main > section:not(.hero)':($page==='works'?'.portfolio-header,.portfolio-section,.portfolio-contact':'.ald-legal-shell');
                    $rule($base.' :where('.$surfaces.')',$background($value));
                    if($page==='home'){
                        $hero=$heroOverlay($value);
                        $rule($base.' :where(#home .hero-shade)',$background($hero));
                    }
                }elseif($scope==='hero'){
                    $hero=$heroOverlay($value);
                    $rule($root.' :where(.hero-shade)',$background($hero));
                }else{
                    // A section only changes its own surface; it cannot set body or sibling backgrounds.
                    $rule($root,$background($value));
                }
            }
            if(isset($v['text']))$rule($root.','.$target('p,li,td,th,label,legend,small,.nav-link,.section-label,.gallery-description,.ald-cookie-category,.ald-legal-date,.footer-links'),'color:'.$v['text'].'!important;');
            if(isset($v['muted']))$rule($target('p,small,.section-label,.gallery-description,.ald-legal-date,.portfolio-card-category,.work-info>small,.clients-subtitle,.ald-cookie-category p,.artlife-chat-teaser-copy span'),'color:'.$v['muted'].'!important;');
            if(isset($v['heading']))$rule($target('h1,h2,h3,h4,h5,h6,.ald-cookie-row h3,#artlifeChatTeaser strong'),'color:'.$v['heading'].'!important;');
            if(isset($v['link']))$rule($target($links),'color:'.$v['link'].'!important;');
            if(isset($v['card']))$rule($target($cards),$background($v['card']));
            if(isset($v['border']))$rule($root.','.$target($cards.','.$primary.','.$secondary.',.ald-consent,.ald-consent-launch,#ald-native-chat-skin,#artlifeChatTeaser,.ald-legal-section,.ald-legal-tabs,.site-navbar,.site-footer'),'border-color:'.$v['border'].'!important;');
            foreach(['button'=>[$primary,'background'],'button_text'=>[$primary.',.work-order-primary,.portfolio-action-primary','color'],'secondary'=>[$secondary,'background'],'secondary_text'=>[$secondary.',.work-order-secondary,.portfolio-action:not(.portfolio-action-primary)','color']] as $key=>$spec){
                if(isset($v[$key]))$rule($target($spec[0]),$spec[1].':'.$v[$key].'!important;');
            }
            if(isset($v['frame_border']))$rule($root,'border-color:'.$v['frame_border'].'!important;');
            if(isset($v['frame_hover']))$rule($root.':is(:hover,:focus-visible)','border-color:'.$v['frame_hover'].'!important;');
            if(isset($v['icon']))$rule($target('i,.bi,svg,.ald-consent-launch,#ald-native-chat-skin'),'color:'.$v['icon'].'!important;');
            if(in_array($scope,['chat_icon','cookie_icon'],true)){
                if(!isset($v['background'])&&isset($v['button']))$rule($root,$background($v['button']));
                if(!isset($v['background'])&&isset($v['secondary']))$rule($root,$background($v['secondary']));
            }
            // Hover surface only for already filled controls; never for plain menu links or card action text.
            if(isset($v['hover_background']))$rule($hoverTarget($filledHover,$states),$background($v['hover_background']));
            if(isset($v['hover'])){
                $rule($hoverTarget($textHover.',.ald-consent-launch,#ald-native-chat-skin',$states),'color:'.$v['hover'].'!important;');
                $rule($target(':is(.ald-consent-launch,#ald-native-chat-skin)'.$states.' svg'),'color:'.$v['hover'].'!important;');
            }
            if(isset($v['glow'])){
                $color=$v['glow'];
                $rule($hoverTarget($textHover,$states),'text-shadow:0 0 7px '.$color.'66!important;');
                $rule($hoverTarget($boxHover,$states),'box-shadow:0 0 12px '.$color.'44!important;');
                $rule($target('.contact-form-card :is(input,select,textarea):focus'),'box-shadow:0 0 8px '.$color.'44!important;');
                $rule($target('.logo-link:is(:hover,:focus-visible,:active) img,.footer-logo-link:is(:hover,:focus-visible,:active) img'),'filter:drop-shadow(0 0 4px '.$color.'66) drop-shadow(0 0 10px '.$color.'33)!important;');
                $rule($root.':where(.logo-link)::before,'.$root.' :where(.logo-link)::before','background:radial-gradient(circle,'.$color.'24,transparent 68%)!important;');
            }
        }
    }
    return $css;
}
