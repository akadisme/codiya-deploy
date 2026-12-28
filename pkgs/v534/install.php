<?php
/** [v534] 토스 로고 — /target/ 글자 → 로고 (PC · 모바일) · /lms/ 제휴 채널 로고 칸 맨 뒤에 추가 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html';
$d = "$R/data/mklms"; if (!is_dir($d)) @mkdir($d, 0755, true);
copy(__DIR__.'/files/data/mklms/lms_toss.png', "$d/lms_toss.png"); @chown("$d/lms_toss.png", 'www-data'); @chgrp("$d/lms_toss.png", 'www-data'); chmod("$d/lms_toss.png", 0644);
$t = "$R/extend/cd_target_logos.extend.php";
if (is_file($t)) copy($t, "$t.bak534");
copy(__DIR__.'/files/extend/cd_target_logos.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$t.bak534")) copy("$t.bak534", $t); echo "❌ 문법 오류 → 되돌림\n"; } else echo "✅ /target/ 토스 로고\n";
$cf = "$R/data/codiya_lms_page.json";
$sv = is_file($cf) ? json_decode((string)file_get_contents($cf), true) : array(); if (!is_array($sv)) $sv = array();
$cur = trim((string)($sv['pt_logos'] ?? ''));
if ($cur === '') { echo "⚠️ /lms/ 로고 목록이 아직 없어요 → sudo codiya-update v532 먼저\n"; exit(0); }
if (strpos($cur, 'lms_toss.png') === false) {
    copy($cf, "$cf.bak534");
    $sv['pt_logos'] = $cur."\n토스|lms_toss.png";
    file_put_contents($cf, json_encode($sv, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); @chown($cf, 'www-data'); @chgrp($cf, 'www-data');
    echo "✅ /lms/ 제휴 채널 로고 칸에 토스 추가\n";
} else echo "✅ /lms/ 토스 로고는 이미 있어요\n";
