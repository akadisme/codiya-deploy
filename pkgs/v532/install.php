<?php
/** [v532] 로고 5개 더 — 신세계포인트 · H.Point · CJ ONE · 네이버페이 · 카카오페이
 *  · /target/ : 글자 → 로고 (PC · 모바일 같이)  · /lms/ : 제휴 채널 로고 칸에 5개 추가 (이미 적어 둔 내용 뒤에 붙여요) */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html';
$d = "$R/data/mklms"; if (!is_dir($d)) @mkdir($d, 0755, true);
foreach (glob(__DIR__.'/files/data/mklms/*.png') as $p) { $t = "$d/".basename($p); copy($p, $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644); }
echo "✅ 로고 그림 5개 넣음 (data/mklms)\n";
$t = "$R/extend/cd_target_logos.extend.php";
if (is_file($t)) copy($t, "$t.bak532");
copy(__DIR__.'/files/extend/cd_target_logos.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$t.bak532")) copy("$t.bak532", $t); echo "❌ 문법 오류 → 되돌림\n"; } else echo "✅ /target/ 로고 5개 더 (PC · 모바일)\n";
// /lms/ 제휴 채널 로고 목록
$cf = "$R/data/codiya_lms_page.json";
$sv = is_file($cf) ? json_decode((string)file_get_contents($cf), true) : array();
if (!is_array($sv)) $sv = array();
$cur = trim((string)($sv['pt_logos'] ?? ''));
if ($cur === '') $cur = "신한카드|lms_shinhan.png\n현대카드|lms_hyundai.png\n삼성카드|lms_samsung.png\nKB국민카드|lms_kb.png\n롯데카드|lms_lotte.png\n하나카드|lms_hana.png\nBC카드|lms_bc.png\nSK텔레콤|lms_skt.png\nKT|lms_kt.png\nLG U+|lms_lgu.png\n포인트|lms_point.png\nL.POINT|lms_lpoint.png\nOK캐쉬백|lms_okcashbag.png\nNICE평가정보|lms_nice.png\nTMAP|lms_tmap.png\n호갱노노|lms_hogang.png\n네이버부동산|lms_naverland.png\n직방|lms_zigbang.png";
$add = array('신세계포인트|lms_ssgpoint.png', 'H.Point|lms_hpoint.png', 'CJ ONE|lms_cjone.png', '네이버페이|lms_npay.png', '카카오페이|lms_kakaopay.png');
$n = 0; foreach ($add as $a) { $fn = explode('|', $a)[1]; if (strpos($cur, $fn) === false) { $cur .= "\n".$a; $n++; } }
if ($n) {
    if (is_file($cf)) copy($cf, "$cf.bak532");
    $sv['pt_logos'] = $cur;
    file_put_contents($cf, json_encode($sv, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); @chown($cf, 'www-data'); @chgrp($cf, 'www-data');
    echo "✅ /lms/ 제휴 채널 로고 칸에 $n 개 추가 (모두 ".count(array_filter(explode("\n", $cur), 'trim'))."개)\n";
} else echo "✅ /lms/ 로고는 이미 들어가 있어요\n";
