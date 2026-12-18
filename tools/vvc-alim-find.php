<?php
// vvc 서버: 관심고객 '알림톡 알림설정'이 어디에 저장되는지 · 어느 홈피에 값이 들어 있는지 찾기 (보기만 · 아무것도 안 바꿈)
$q = function ($db, $sql) { return (string)shell_exec('mysql -N -B --default-character-set=utf8mb4 '.escapeshellarg($db).' -e '.escapeshellarg($sql).' 2>&1'); };
echo "📁 템플릿 폴더: "; foreach (glob('/var/www/*tpl*', GLOB_ONLYDIR) ?: array() as $d) echo basename($d).' '; echo "\n";
$T = is_dir('/var/www/tplcodiya') ? '/var/www/tplcodiya' : '';
echo "\n🔎 '알림수신HP' 화면 파일 · 저장하는 칸 이름\n";
$files = array_filter(explode("\n", trim((string)shell_exec("grep -rl --include=*.php '알림수신HP' ".escapeshellarg($T ?: '/var/www/manager/tpl-codiya/www')." 2>/dev/null | head -5"))));
foreach ($files as $f) { echo "  · ".str_replace($T, '', $f)."\n"; echo "    ".trim((string)shell_exec("grep -o 'name=[\"\\x27][a-z0-9_\\[\\]]*' ".escapeshellarg($f)." | sort -u | tr '\\n' ' ' | cut -c1-600"))."\n"; }
echo "\n🗄 템플릿 DB(site_tplcodiya) 표 중 알림 관련\n";
echo "  ".str_replace("\n", ' ', trim($q('site_tplcodiya', "SELECT GROUP_CONCAT(TABLE_NAME) FROM information_schema.TABLES WHERE TABLE_SCHEMA='site_tplcodiya' AND (TABLE_NAME LIKE '%alim%' OR TABLE_NAME LIKE '%kakao%' OR TABLE_NAME LIKE '%noti%' OR TABLE_NAME LIKE '%sms%' OR TABLE_NAME LIKE '%apms_data%' OR TABLE_NAME LIKE '%config%')")))."\n";
echo "\n📋 템플릿 DB 관심고객 게시판 · 값이 있는 칸\n";
foreach (array_filter(explode("\n", trim($q('site_tplcodiya', "SELECT bo_table FROM g5_board WHERE bo_table LIKE 'customer%'")))) as $b) {
  $row = $q('site_tplcodiya', "SELECT * FROM g5_board WHERE bo_table='$b'\\G");
  $keep = array(); foreach (explode("\n", $row) as $l) if (preg_match('/^\s*(bo_\d+(_subj)?|[a-z_]*(alim|kakao|tpl|hp|sms|noti)[a-z_]*)\s*:\s*(.+)$/i', $l, $m) && trim($m[4]) !== '' && trim($m[4]) !== 'NULL') $keep[] = trim($m[1]).'='.mb_substr(trim($m[4]), 0, 40);
  echo "  [$b] ".($keep ? implode(' | ', $keep) : '(값 있는 칸 없음)')."\n";
}
echo "\n🔍 다른 홈피 중 관심고객 알림 칸에 값이 있는 곳 (최근 만든 순 20곳)\n";
$dbs = array_filter(explode("\n", trim($q('mysql', "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE 'site_%'"))));
$c = 0;
foreach ($dbs as $db) {
  $row = $q($db, "SELECT * FROM g5_board WHERE bo_table='customer'\\G"); $keep = array();
  foreach (explode("\n", $row) as $l) if (preg_match('/^\s*([a-z_]*(alim|kakao|tpl)[a-z_]*|bo_[1-9]0?)\s*:\s*(.+)$/i', $l, $m) && trim($m[3]) !== '' && trim($m[3]) !== 'NULL' && trim($m[3]) !== '0') $keep[] = trim($m[1]).'='.mb_substr(trim($m[3]), 0, 25);
  if ($keep) { echo "  · $db : ".implode(' | ', array_slice($keep, 0, 6))."\n"; if (++$c >= 20) break; }
}
if (!$c) echo "  (없음)\n";
