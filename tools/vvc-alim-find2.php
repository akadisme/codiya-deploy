<?php
// vvc 서버: 관심고객 알림톡 설정 저장 위치 · 코디야 설정 적용 상태 보기 (보기만)
$name = preg_replace('/\s+/u', '', implode('', array_slice($argv, 1)));
$q = function ($db, $sql) { return (string)shell_exec('mysql -N -B --default-character-set=utf8mb4 '.escapeshellarg($db).' -e '.escapeshellarg($sql).' 2>&1'); };
$T = '/var/www/tplcodiya';
echo "🔎 setup.skin.php 에서 알림 관련 줄\n";
foreach (file($T.'/skin/board/customer/apply/basic/setup.skin.php') ?: array() as $i => $l) if (preg_match('/알림|템플릿|수신|alim|kakao|tpl|hp/iu', $l)) echo '  '.($i + 1).': '.mb_substr(trim($l), 0, 200)."\n";
echo "\n🔎 brand.lib.php · codiya_kw.extend.php 에서 알림수신HP 둘레\n";
foreach (array('/codiya/brand.lib.php', '/extend/codiya_kw.extend.php') as $f) foreach (file($T.$f) ?: array() as $i => $l) if (preg_match('/알림수신|admin_tel|alim|as_set|bo_set|seeded/iu', $l)) echo '  '.basename($f).':'.($i + 1).': '.mb_substr(trim($l), 0, 220)."\n";
echo "\n📋 g5_board 칸 이름 (as_ · bo_ 설정)\n  ".trim($q('site_tplcodiya', "SELECT GROUP_CONCAT(COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='site_tplcodiya' AND TABLE_NAME='g5_board' AND (COLUMN_NAME LIKE 'as_%' OR COLUMN_NAME LIKE '%set%' OR COLUMN_NAME LIKE '%skin%')"))."\n";
if ($name !== '') {
  foreach (glob('/var/www/cdy*/data/premium.json') ?: array() as $pf) { $j = json_decode((string)file_get_contents($pf), true); if (preg_replace('/\s+/u', '', (string)($j['site_name'] ?? $j['info']['name'] ?? '')) === $name || strpos($pf, 'cdy2n2bo0aa174ag5orvffvf32omog') !== false) {
    echo "\n🏠 ".basename(dirname(dirname($pf)))."\n  info.tel=".($j['info']['tel'] ?? '?')." · cd.seeded=".json_encode($j['cd']['seeded'] ?? null)." · cd 키: ".implode(',', array_keys((array)($j['cd'] ?? array())))."\n  premium.json 맨 위 키: ".implode(',', array_keys((array)$j))."\n"; } }
}
$tp = json_decode((string)@file_get_contents($T.'/data/premium.json'), true);
echo "\n🧩 템플릿 premium.json info.tel=".($tp['info']['tel'] ?? '?')." · cd.seeded=".json_encode($tp['cd']['seeded'] ?? null)."\n";
