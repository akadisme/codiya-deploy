<?php
// 사이트 주소로 채우기 — 시험용: 메뉴 · 사진이 잘 잡히는지 보기만 해요 (서버에 아무것도 안 바꿈)
// 사용: curl -fsSL https://raw.githubusercontent.com/akadisme/codiya-deploy/main/tools/site-probe.php | php -- '주소'
$start = $argv[1] ?? ''; if (!$start) { echo "주소를 넣어 주세요\n"; exit(1); }
function get($u) {
  $c = curl_init($u);
  curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36'));
  $h = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $fin = curl_getinfo($c, CURLINFO_EFFECTIVE_URL); curl_close($c);
  if (!$h) return array('', $code, $fin);
  if (!preg_match('/charset=["\']?utf-?8/i', substr($h, 0, 3000)) && preg_match('/charset=["\']?(euc-kr|ks_c_5601-1987|cp949)/i', substr($h, 0, 3000))) $h = @iconv('CP949', 'UTF-8//IGNORE', $h);
  return array($h, $code, $fin);
}
function absu($base, $r) {
  $r = trim(html_entity_decode($r)); if ($r === '' || preg_match('/^(javascript:|#|mailto:|tel:|data:)/i', $r)) return '';
  if (preg_match('#^https?://#i', $r)) return $r; $p = parse_url($base);
  $root = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
  if (substr($r, 0, 2) === '//') return $p['scheme'].':'.$r; if ($r[0] === '/') return $root.$r;
  $dir = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/'); $u = $dir.$r;
  while (preg_match('#/(?!\.\.)[^/]+/\.\./#', $u)) $u = preg_replace('#/(?!\.\.)[^/]+/\.\./#', '/', $u, 1);
  return $root.str_replace('/./', '/', $u);
}
function dom($h) { $d = new DOMDocument(); libxml_use_internal_errors(true); $d->loadHTML('<?xml encoding="utf-8"?>'.$h); return $d; }
function imgs($h, $base) {
  $out = array(); $d = dom($h);
  foreach ($d->getElementsByTagName('img') as $i) foreach (array('src', 'data-src', 'data-original', 'data-lazy') as $a) { $u = absu($base, $i->getAttribute($a)); if ($u) { $out[] = $u; break; } }
  if (preg_match_all('/url\(\s*["\']?([^"\')]+\.(?:jpe?g|png|webp|gif))/i', $h, $m)) foreach ($m[1] as $u) { $u = absu($base, $u); if ($u) $out[] = $u; }
  return array_values(array_unique($out));
}
list($h, $code, $fin) = get($start);
echo "🌐 $fin (HTTP $code, ".strlen($h)." 글자)\n"; if (!$h) { echo "❌ 못 읽었어요\n"; exit(1); }
$host = parse_url($fin, PHP_URL_HOST); $d = dom($h); $xp = new DOMXPath($d);
// 메뉴: 같은 사이트로 가는 링크 (글자 있는 것)
$menu = array();
foreach ($xp->query('//a[@href]') as $a) {
  $u = absu($fin, $a->getAttribute('href')); if (!$u || parse_url($u, PHP_URL_HOST) !== $host) continue;
  if (preg_match('/\.(jpe?g|png|pdf|zip)$/i', $u)) continue;
  $t = trim(preg_replace('/\s+/', ' ', $a->textContent)); if ($t === '') { $im = $a->getElementsByTagName('img')->item(0); if ($im) $t = '[그림]'.$im->getAttribute('alt'); }
  $u = preg_replace('/#.*$/', '', $u); if (!isset($menu[$u])) $menu[$u] = array(); if ($t !== '' && !in_array($t, $menu[$u])) $menu[$u][] = $t;
  // 위 메뉴(부모) 이름
}
echo "\n📋 사이트 안 링크 ".count($menu)."개\n";
$n = 0;
foreach ($menu as $u => $ts) {
  if (++$n > 40) { echo "  …\n"; break; }
  list($ph) = get($u); $ims = $ph ? imgs($ph, $u) : array();
  $names = array_map(function ($x) { return basename(parse_url($x, PHP_URL_PATH)); }, $ims);
  echo "  · ".implode(' / ', array_slice($ts, 0, 2))."  ← ".parse_url($u, PHP_URL_PATH).(parse_url($u, PHP_URL_QUERY) ? '?'.parse_url($u, PHP_URL_QUERY) : '')."  사진 ".count($ims)."개: ".implode(', ', array_slice($names, 0, 6))."\n";
}
// 메뉴 묶음(ul>li>ul) 모양
echo "\n🧭 메뉴 묶음 모양\n";
foreach ($xp->query('//ul[li/ul or li/div/ul]') as $k => $ul) {
  if ($k > 1) break;
  foreach ($xp->query('./li', $ul) as $li) {
    $top = $xp->query('./a', $li)->item(0); $tt = $top ? trim(preg_replace('/\s+/', ' ', $top->textContent)) : '';
    $subs = array(); foreach ($xp->query('.//ul/li/a', $li) as $s) $subs[] = trim(preg_replace('/\s+/', ' ', $s->textContent));
    echo "  ▸ $tt : ".implode(' · ', $subs)."\n";
  }
  echo "  ---\n";
}
$tx = trim(preg_replace('/\s+/', ' ', $xp->query('//body')->item(0)->textContent ?? ''));
echo "\n📝 이 페이지 글자 앞부분: ".mb_substr($tx, 0, 300)."\n";
