<?php
require __DIR__.'/config.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$ARQ = __DIR__.'/dados.json';
function sair_com($codigo){ http_response_code($codigo); echo '{"erro":true}'; exit; }
$acao = $_GET['acao'] ?? '';
$admin = !empty($_SESSION['admin']);
if ($acao === 'dados') {
  $f = fopen($ARQ,'r'); flock($f,LOCK_SH); $d = json_decode(stream_get_contents($f),true); fclose($f);
  $d['admin'] = $admin; echo json_encode($d); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sair_com(405);
$corpo = file_get_contents('php://input');
if ($acao === 'entrar') {
  $j = json_decode($corpo,true);
  if ($SENHA !== 'TROQUE-ESTA-SENHA' && strlen($SENHA) >= 8 && hash_equals($SENHA,(string)($j['senha'] ?? ''))) {
    session_regenerate_id(true); $_SESSION['admin'] = true; echo '{}'; exit;
  }
  sleep(2); sair_com(401);
}
if (!$admin) sair_com(401);
if ($acao === 'sair') { session_destroy(); echo '{}'; exit; }
if ($acao === 'upload') {
  $info = @getimagesizefromstring($corpo);
  if (strlen($corpo) > 5000000 || !$info || $info[2] !== IMAGETYPE_JPEG) sair_com(400);
  $nome = bin2hex(random_bytes(16)).'.jpg';
  if (file_put_contents(__DIR__.'/uploads/'.$nome,$corpo) === false) sair_com(500);
  echo json_encode(['id'=>$nome]); exit;
}
if ($acao === 'gravar') {
  $j = json_decode($corpo,true);
  $col = $j['col'] ?? ''; $id = $j['id'] ?? ''; $modo = $j['modo'] ?? '';
  if (!in_array($col,['itens','loja'],true) || !preg_match('/^[\w-]{1,60}$/',$id)) sair_com(400);
  $f = fopen($ARQ,'r+'); if (!$f) sair_com(500);
  flock($f,LOCK_EX); $d = json_decode(stream_get_contents($f),true);
  if (!is_array($d)) sair_com(500);
  if ($modo === 'delete') unset($d[$col][$id]);
  elseif ($modo === 'set' && is_array($j['data'] ?? null)) $d[$col][$id] = $j['data'];
  elseif ($modo === 'update' && isset($d[$col][$id]) && is_array($j['data'] ?? null)) $d[$col][$id] = array_merge($d[$col][$id],$j['data']);
  else sair_com(400);
  $txt = json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
  ftruncate($f,0); rewind($f); fwrite($f,$txt); fclose($f);
  echo '{}'; exit;
}
sair_com(404);
