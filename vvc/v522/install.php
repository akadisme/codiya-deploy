<?php
/**
 * [v522] 관심고객(방문예약) 화면 '정보의 활용' 안내문 고치기 — 코디야 홈피 전체(/var/www/cdy*) + 템플릿(tplcodiya)
 *  "작성이 완료되면 담당 세무사에서 전화가 갑니다. 전화 동의 여부를 표시해주시기 바랍니다."
 *   → "작성이 완료되면 담당 분양상담사가 전화를 드립니다."
 *  · 스킨 파일(php) + 게시판 스킨 설정(as_set · as_mobile_set) 둘 다 · vvc 홈피는 안 건드려요 · 파일 백업 .bak522
 */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$OLD = array('작성이 완료되면 담당 세무사에서 전화가 갑니다. 전화 동의 여부를 표시해주시기 바랍니다.', '작성이 완료되면 담당 세무사에서 전화가 갑니다.');
$NEW = '작성이 완료되면 담당 분양상담사가 전화를 드립니다.';
$fix = function ($s) use ($OLD, $NEW) { foreach ($OLD as $o) $s = str_replace($o, $NEW, $s); return $s; };
$deep = function ($v) use (&$deep, $fix) { if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = $deep($x); return $v; } return is_string($v) ? $fix($v) : $v; };
$dirs = array_merge(glob('/var/www/cdy*', GLOB_ONLYDIR) ?: array(), array('/var/www/tplcodiya'));
$nf = 0; $nd = 0; $sites = 0;
foreach ($dirs as $d) {
  if (!is_file("$d/data/dbconfig.php")) continue; $sites++; $hit = 0;
  // 1) 스킨 파일
  $out = (string)shell_exec('grep -rl --include=*.php '.escapeshellarg('담당 세무사에서').' '.escapeshellarg("$d/skin").' '.escapeshellarg("$d/thema").' 2>/dev/null');
  foreach (array_filter(explode("\n", trim($out))) as $f) {
    if (strpos($f, '.bak') !== false) continue;
    $s = file_get_contents($f); $n = $fix($s); if ($n === $s) continue;
    copy($f, "$f.bak522"); file_put_contents($f, $n);
    if (strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') === false) { copy("$f.bak522", $f); echo "❌ 문법 오류 → 되돌림: $f\n"; continue; }
    @chown($f, 'www-data'); @chgrp($f, 'www-data'); $nf++; $hit++;
  }
  // 2) 게시판 스킨 설정 (DB)
  $c = (string)file_get_contents("$d/data/dbconfig.php");
  if (!preg_match("/G5_MYSQL_DB'\s*,\s*'([^']+)'/", $c, $m)) continue;
  $db = @new mysqli('localhost', 'root', '', $m[1]); if ($db->connect_errno) { echo "⚠️ DB 연결 안 됨: ".basename($d)."\n"; continue; }
  $db->set_charset('utf8mb4');
  $r = $db->query("SELECT bo_table, as_set, as_mobile_set FROM g5_board WHERE as_set LIKE '%담당 세무사에서%' OR as_mobile_set LIKE '%담당 세무사에서%'");
  while ($r && ($row = $r->fetch_assoc())) {
    $set = array();
    foreach (array('as_set', 'as_mobile_set') as $col) {
      $v = (string)$row[$col]; if (strpos($v, '담당 세무사에서') === false) continue;
      $u = @unserialize($v);
      $nv = ($u !== false || $v === 'b:0;') ? serialize($deep($u)) : $fix($v); // 아미나 설정은 serialize 모양 → 글자 수까지 맞춰서
      $set[] = "`$col`='".$db->real_escape_string($nv)."'";
    }
    if ($set) { $db->query("UPDATE g5_board SET ".implode(',', $set)." WHERE bo_table='".$db->real_escape_string($row['bo_table'])."'"); $nd++; $hit++; }
  }
  $db->close();
  if ($hit) echo "✅ ".basename($d)." 고침\n";
}
echo "✅ 끝 — 홈피 ".$sites."곳 살펴봄 · 파일 ".$nf."개 · 게시판 설정 ".$nd."개 고침\n";
echo "👉 다음에 만드는 홈피에도 들어가게 코디야 홈피 관리(codiya.kr/sites/adm)에서 [💾 템플릿 저장]을 한 번 눌러 주세요\n";
