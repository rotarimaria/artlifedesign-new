<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
header('Content-Type: application/json; charset=utf-8');
$data=json_decode((string)file_get_contents('php://input'),true)?:[];
if(!verifyCsrf($data['csrf']??null)||!is_array($data['ids']??null)){http_response_code(400);echo '{"ok":false}';exit;}
$pdo->beginTransaction();
try{$stmt=$pdo->prepare('UPDATE projects SET sort_order=? WHERE id=?');$order=10;foreach($data['ids'] as $id){$stmt->execute([$order,(int)$id]);$order+=10;}$pdo->commit();echo '{"ok":true}';}catch(Throwable $e){$pdo->rollBack();http_response_code(500);echo '{"ok":false}';}
