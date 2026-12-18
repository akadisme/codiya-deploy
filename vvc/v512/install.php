<?php
/**
 * [v512] vvc 서버
 *  1) 새 홈피에 예전 대표번호 파일이 복사되지 않게: 템플릿(tplcodiya · 템플릿 저장본)의 codiya/kw.lib.php 도 v501 처럼 고치기
 *     (v501 뒤에 만든 홈피 중 예전 파일인 곳도 파일만 고쳐요 · 이미 넣은 번호 · 직접 고친 번호는 안 건드려요)
 *  2) 알림수신HP 자동 채우기가 왜 건너뛰었는지 보기만 (아무것도 안 바꿈)
 *  백업: .bak512
 */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };
$A = "if (!empty(\$s['tel']) && \$c['info']['tel'] === '') \$c['info']['tel'] =";
$B = "if (!empty(\$s['tel'])) \$c['info']['tel'] ="; // [v501] 코디야에서 넣은 대표번호가 항상 먼저
$list = array_merge(array('/var/www/tplcodiya/codiya/kw.lib.php', '/var/www/manager/tpl-codiya/www/codiya/kw.lib.php'), glob('/var/www/cdy*/codiya/kw.lib.php') ?: array());
$n = 0; $tpl = 0;
foreach ($list as $f) {
  if (!is_file($f)) continue; $s = file_get_contents($f);
  if (strpos($s, $A) === false) continue;
  copy($f, "$f.bak512"); file_put_contents($f, str_replace($A, $B, $s));
  if (!$lint($f)) { copy("$f.bak512", $f); echo "❌ $f 문법 오류 → 되돌림\n"; continue; }
  @chown($f, 'www-data'); @chgrp($f, 'www-data');
  $n++; if (strpos($f, 'tpl') !== false) { $tpl++; echo "✅ 템플릿 고침: $f\n"; }
}
echo "✅ kw.lib.php ".$n."곳 고침 (템플릿 ".$tpl."곳) — 다음 홈피부터 코디야에서 넣은 대표번호가 바로 들어가요\n";

echo "\n🔎 알림수신HP 자동 채우기 점검 (보기만)\n";
$bl = @file('/var/www/tplcodiya/codiya/brand.lib.php') ?: array(); $on = false; $k = 0;
foreach ($bl as $i => $l) { if (strpos($l, 'function cdb_fill_alim_hp') !== false) $on = true; if ($on) { echo '  '.($i + 1).': '.rtrim(mb_substr($l, 0, 200))."\n"; if (++$k > 40 || ($k > 2 && preg_match('/^\}/', $l))) break; } }
$mask = function ($v) { $d = preg_replace('/[^0-9]/', '', (string)$v); return $d === '' ? '(비어 있음)' : '***'.substr($d, -4); };
foreach (array('/var/www/tplcodiya', '/var/www/manager/tpl-codiya/www', '/var/www/cdy2n2bo0aa174ag5orvffvf32omog') as $d) {
  $si = (string)@file_get_contents($d.'/data/__site__.php'); preg_match("/admin_tel['\"]?\s*(=>|:|,)\s*['\"]([^'\"]*)/", $si, $m);
  $fl = $d.'/data/codiya/alimhp.done';
  echo "  · ".basename($d)." : __site__.php ".($si === '' ? '없음' : 'admin_tel='.(isset($m[2]) ? $mask($m[2]) : '칸 없음'))." · alimhp.done ".(is_file($fl) ? '있음('.$mask(file_get_contents($fl)).')' : '없음')."\n";
}
