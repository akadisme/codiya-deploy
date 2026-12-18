<?php
// vvc 서버: 카톡 링크 미리보기 주소(og:url) 비교 + 템플릿과 예전 홈피의 파일 차이 (보기만)
$sites = array_slice($argv, 1);
foreach ($sites as $d) {
  $host = basename($d); $dir = is_dir($d) ? $d : '/var/www/'.$host;
  $sv = (string)@file_get_contents($dir.'/data/__site__.php'); preg_match("/(https?:\/\/[^'\"\s]+)/", $sv, $m); $url = $m[1] ?? '';
  echo "🏠 ".basename($dir)."  ".($url ?: '(주소 모름)')."\n";
  if ($url) { $h = (string)shell_exec('curl -sL -m 15 -A "kakaotalk-scrap/1.0" '.escapeshellarg($url).' 2>/dev/null');
    if (preg_match_all('/<meta[^>]+(og:url|og:title|og:site_name)[^>]*>/i', $h, $mm)) foreach ($mm[0] as $x) echo "   ".mb_substr(trim($x), 0, 200)."\n"; else echo "   (og 태그 못 찾음 · ".strlen($h)."B)\n";
    if (preg_match('/<link[^>]+canonical[^>]*>/i', $h, $c)) echo "   ".mb_substr($c[0], 0, 200)."\n"; }
}
// 파일 차이: 템플릿 vs 예전 홈피 (extend · codiya · theme 의 php)
if (count($sites) >= 2) {
  $A = '/var/www/'.basename($sites[0]); $B = '/var/www/'.basename($sites[1]);
  echo "\n🧩 파일 차이 (".basename($A)." ↔ ".basename($B).")\n";
  $out = (string)shell_exec('cd '.escapeshellarg($A).' && find extend codiya lib -maxdepth 2 -name "*.php" 2>/dev/null');
  foreach (array_filter(explode("\n", trim($out))) as $f) {
    $a = @md5_file("$A/$f"); $b = @md5_file("$B/$f");
    if ($a !== $b) echo "   · $f ".($b === false ? '(예전 홈피엔 없음)' : '(다름)')."  og:url 관련: ".(preg_match('/og:url|idn_to_utf8|punycode|xn--/i', (string)@file_get_contents("$B/$f")) ? '있음' : '-')."\n";
  }
  foreach (array('/var/www/manager/tpl-codiya/www', '/var/www/tplcodiya') as $T) { $hit = trim((string)shell_exec('grep -rl --include=*.php -e "og:url" '.escapeshellarg($T.'/extend').' '.escapeshellarg($T.'/codiya').' 2>/dev/null | head -5')); echo "   $T og:url 쓰는 파일: ".($hit ?: '-')."\n"; }
}
