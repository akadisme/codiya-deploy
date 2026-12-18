<?php
// vvc 서버: 코디야 홈피 하나를 기준 템플릿(tpl.codiya.kr)과 비교해서 보여 줘요 (아무것도 안 바꿈 · 비밀번호는 안 보여 줌)
// 사용: curl -fsSL https://raw.githubusercontent.com/akadisme/codiya-deploy/main/tools/vvc-site-check.php | sudo php -- 보령엘리체헤리티지
$name = trim($argv[1] ?? ''); if ($name === '') { echo "홈피 이름을 넣어 주세요\n"; exit(1); }
$name = preg_replace('/\s+/u', '', implode('', array_slice($argv, 1))); // 띄어쓰기가 들어가도 괜찮게
function puny($s) { // 한글 주소 → xn-- 글자 (intl 없어도)
  $cp = array(); foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) as $ch) $cp[] = mb_ord($ch, 'UTF-8');
  $out = ''; foreach ($cp as $c) if ($c < 128) $out .= chr($c); $b = $h = strlen($out); if ($b) $out .= '-';
  $n = 128; $delta = 0; $bias = 72; $adapt = function ($d, $np, $first) { $d = $first ? intdiv($d, 700) : intdiv($d, 2); $d += intdiv($d, $np); $k = 0; while ($d > 455) { $d = intdiv($d, 35); $k += 36; } return $k + intdiv(36 * $d, $d + 38); };
  $dig = function ($d) { return chr($d < 26 ? $d + 97 : $d + 22); };
  while ($h < count($cp)) { $m = PHP_INT_MAX; foreach ($cp as $c) if ($c >= $n && $c < $m) $m = $c; $delta += ($m - $n) * ($h + 1); $n = $m;
    foreach ($cp as $c) { if ($c < $n) $delta++; if ($c == $n) { $q = $delta; for ($k = 36; ; $k += 36) { $t = $k <= $bias ? 1 : ($k >= $bias + 26 ? 26 : $k - $bias); if ($q < $t) break; $out .= $dig($t + ($q - $t) % (36 - $t)); $q = intdiv($q - $t, 36 - $t); } $out .= $dig($q); $bias = $adapt($delta, $h + 1, $h == $b); $delta = 0; $h++; } }
    $delta++; $n++; }
  return $out;
}
$id = strtolower(puny($name));
$dir = '';
foreach (array('/var/www/cdy'.$id, '/var/www/'.$id) as $d) if (is_dir($d)) { $dir = $d; break; }
if (!$dir) { $g = glob('/var/www/*'.$id.'*', GLOB_ONLYDIR); $dir = $g ? $g[0] : ''; }
if (!$dir) foreach (glob('/var/www/*/data/premium.json') ?: array() as $f) { $j = json_decode((string)@file_get_contents($f), true); if (is_array($j) && preg_replace('/\s+/u', '', (string)($j['site_name'] ?? '')) === $name) { $dir = dirname(dirname($f)); break; } }
echo "   (주소 글자: xn--$id)\n";
echo "🏠 $name → ".($dir ?: '❌ 폴더 못 찾음')."\n"; if (!$dir) exit(1);
$dbc = (string)@file_get_contents($dir.'/data/dbconfig.php');
preg_match("/G5_MYSQL_DB'\s*,\s*'([^']+)'/", $dbc, $m); $db = $m[1] ?? '';
echo "   DB: $db · 상태: ".trim((string)@file_get_contents($dir.'/__state__.php'))." · 만든 때: ".date('Y-m-d H:i', filemtime($dir))."\n";
$q = function ($db, $sql) { $o = shell_exec('mysql -N -B --default-character-set=utf8mb4 '.escapeshellarg($db).' -e '.escapeshellarg($sql).' 2>&1'); return (string)$o; };
// 대표번호
$pj = json_decode((string)@file_get_contents($dir.'/data/premium.json'), true);
echo "\n📞 대표번호 (data/premium.json tel): ".(is_array($pj) ? ($pj['tel'] ?? '(없음)') : '❌ 파일 없음')."\n";
$kw = (string)@file_get_contents($dir.'/codiya/kw.lib.php');
echo "   kw.lib.php v501 고침: ".(strpos($kw, "if (!empty(\$s['tel'])) \$c['info']['tel'] =") !== false ? '✅' : '❌ 예전 것')."\n";
$sj = glob('/var/www/manager/data/seo/*.json'); $hit = '';
foreach ($sj as $f) { $t = (string)@file_get_contents($f); if (strpos($t, $name) !== false || strpos($t, $id) !== false) { $hit = $f; break; } }
if ($hit) { $s = json_decode((string)file_get_contents($hit), true); echo "   코디야가 보낸 설정: ".basename($hit)." · tel=".($s['tel'] ?? '(없음)')." · 받은 때 ".date('Y-m-d H:i', filemtime($hit))."\n"; }
else echo "   코디야가 보낸 설정(data/seo): ❌ 못 찾음\n";
// 템플릿 저장본
$snap = '/var/www/manager/tpl-codiya/www.sql';
echo "\n🧩 템플릿 저장본: ".(is_file($snap) ? date('Y-m-d H:i', filemtime($snap)) : '❌ 없음')."\n";
// 관심고객 게시판 설정 비교
$cols = $q('site_tplcodiya', "SELECT GROUP_CONCAT(COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='site_tplcodiya' AND TABLE_NAME='g5_board'");
$cols = array_filter(explode(',', trim($cols)));
$skip = '/^(bo_count_write|bo_count_comment|bo_notice|bo_subject|bo_table)$/';
$bt = $q('site_tplcodiya', "SELECT bo_table FROM g5_board WHERE bo_table='customer' OR bo_subject LIKE '%관심%' OR bo_subject LIKE '%방문%' OR bo_subject LIKE '%예약%'");
foreach (array_unique(array_filter(explode("\n", trim($bt)))) as $b) {
  echo "\n📋 게시판 [$b] — 템플릿(지금) vs 이 홈피\n"; $nd = 0;
  foreach ($cols as $c) {
    if (preg_match($skip, $c)) continue;
    $sql = "SELECT REPLACE(REPLACE(IFNULL(`$c`,''),'\\n',' '),'\\t',' ') FROM g5_board WHERE bo_table='".addslashes($b)."'";
    $a = rtrim($q('site_tplcodiya', $sql), "\n"); $z = rtrim($q($db, $sql), "\n");
    if ($a !== $z) { $nd++; echo "  · $c\n      템플릿: ".mb_substr($a, 0, 90)."\n      이 홈피: ".mb_substr($z, 0, 90)."\n"; }
  }
  if (!$nd) echo "  (다른 곳 없음)\n";
  $a1 = rtrim($q('site_tplcodiya', "SELECT bo_1 FROM g5_board WHERE bo_table='".addslashes($b)."'"), "\n");
  if ($a1 !== '' && is_file($snap)) echo "  템플릿 저장본에 지금 설정이 들어있나: ".(strpos((string)file_get_contents($snap), mb_substr($a1, 0, 30)) !== false ? '✅ 있음' : '❌ 없음 (저장 전 값)')."\n";
}
// 설정을 따로 파일로 두는 경우
foreach (glob($dir.'/data/*customer*') ?: array() as $f) echo "\n📁 ".basename($f)." (".filesize($f)."B)\n";
