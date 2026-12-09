<?php
declare(strict_types=1);
function aldThemeHistory(): array {
    $path=dirname(aldThemePath()).'/ald-theme-history.php';
    if(!is_file($path))return [];
    $raw=file_get_contents($path);
    $data=json_decode(substr($raw,strpos($raw,"\n")+1),true);
    return is_array($data)?$data:[];
}
function aldThemeSaveWithHistory(array $data): void {
    $dir=dirname(aldThemePath());
    $lock=fopen($dir.'/ald-theme-history.lock','c');
    if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Salvarea este indisponibilă.');
    try {
        $old=aldThemeRead();
        if($old===aldThemeClean($data))return;
        $history=aldThemeHistory();
        $history[bin2hex(random_bytes(12))]=['date'=>date('Y-m-d H:i:s'),'data'=>$old];
        $history=array_slice($history,-50,null,true);
        $tmp=tempnam($dir,'.ald-history-');
        if(!$tmp)throw new RuntimeException('Istoricul nu poate fi salvat.');
        try {
            if(file_put_contents($tmp,"<?php exit; ?>\n".json_encode($history,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))===false||!rename($tmp,$dir.'/ald-theme-history.php'))throw new RuntimeException('Istoricul nu poate fi salvat.');
            aldThemeSave($data);
        } finally {if(is_file($tmp))unlink($tmp);}
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
