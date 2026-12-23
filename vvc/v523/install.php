<?php
/** [v523] v522 이어서 — 게시판 스킨 설정(as_set · as_mobile_set)에 남은 '담당 세무사에서' 안내문 고치기 (mysql 명령으로 연결) */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$OLD = array('작성이 완료되면 담당 세무사에서 전화가 갑니다. 전화 동의 여부를 표시해주시기 바랍니다.', '작성이 완료되면 담당 세무사에서 전화가 갑니다.');
$NEW = '작성이 완료되면 담당 분양상담사가 전화를 드립니다.';
$fix = function ($s) use ($OLD, $NEW) { foreach ($OLD as $o) $s = str_replace($o, $NEW, $s); return $s; };
$deep = function ($v) use (&$deep, $fix) { if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = $deep($x); return $v; } return is_string($v) ? $fix($v) : $v; };
$q = function ($db, $sql) { return (string)shell_exec('mysql -N -B --default-character-set=utf8mb4 '.escapeshellarg($db).' -e '.escapeshellarg($sql).' 2>&1'); };
$n = 0; $look = 0;
foreach (array_merge(glob('/var/www/cdy*', GLOB_ONLYDIR) ?: array(), array('/var/www/tplcodiya')) as $d) {
  $c = (string)@file_get_contents("$d/data/dbconfig.php");
  if (!preg_match("/G5_MYSQL_DB'\s*,\s*'([^']+)'/", $c, $m)) continue; $db = $m[1]; $look++;
  $out = $q($db, "SELECT bo_table, HEX(as_set), HEX(as_mobile_set) FROM g5_board WHERE as_set LIKE '%담당 세무사에서%' OR as_mobile_set LIKE '%담당 세무사에서%'");
  foreach (array_filter(explode("\n", trim($out))) as $ln) {
    $p = explode("\t", $ln); if (count($p) < 3 || !preg_match('/^[a-z0-9_]+$/i', $p[0])) { echo "⚠️ ".basename($d).": ".mb_substr($ln, 0, 120)."\n"; continue; }
    $set = array();
    foreach (array('as_set' => $p[1], 'as_mobile_set' => $p[2]) as $col => $hx) {
      $v = $hx === '' || $hx === 'NULL' ? '' : (string)hex2bin($hx); if (strpos($v, '담당 세무사에서') === false) continue;
      $u = @unserialize($v); $nv = $u !== false ? serialize($deep($u)) : $fix($v);
      $set[] = "`$col`=UNHEX('".bin2hex($nv)."')";
    }
    if ($set) { $r = $q($db, "UPDATE g5_board SET ".implode(',', $set)." WHERE bo_table='".$p[0]."'"); if (trim($r) !== '') echo "⚠️ ".basename($d).": $r\n"; else { $n++; echo "✅ ".basename($d)." · ".$p[0]."\n"; } }
  }
}
echo "✅ 끝 — 홈피 ".$look."곳 · 게시판 설정 ".$n."개 고침\n";
