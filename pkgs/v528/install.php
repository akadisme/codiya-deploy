<?php
/** [v528] 회원 화면 간단하게 (숨기기만) — 왼쪽 메뉴: 사이트 제작 · 래퍼럴 신청 · 파워링크 자동세팅도 관리자만 · 대시보드 · 버튼 · 링크에서도 숨김 · 백업 .bak528 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html/extend';
$lint = function ($f) { exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc); return $rc === 0; };
$fix = function ($f, $pairs, $name) use ($lint) {
    $s = (string)@file_get_contents($f);
    if ($s === '') { echo "⚠️ $name 파일 없음 → 건너뜀\n"; return; }
    $n = $s; $miss = array();
    foreach ($pairs as $a => $b) { if (strpos($n, $b) !== false) continue; if (strpos($n, $a) === false) { $miss[] = $a; continue; } $n = str_replace($a, $b, $n); }
    if ($miss) { echo "❌ $name: 고칠 자리를 못 찾음 → 안 바꿈\n"; return; }
    if ($n === $s) { echo "✅ $name: 이미 돼 있어요\n"; return; }
    copy($f, "$f.bak528"); file_put_contents($f, $n);
    if (!$lint($f)) { copy("$f.bak528", $f); echo "❌ $name 문법 오류 → 되돌림\n"; return; }
    echo "✅ $name\n";
};
$fix("$R/aa_codiya_menu.extend.php", array(
    "\$hide = array('/my/contacts.php', '/my/story.php', '/my/send.php', '/my/team.php', '/my/pcpopup.php', '/my/app_setting.php', '/my/doc.php');"
      => "\$hide = array('/my/contacts.php', '/my/story.php', '/my/send.php', '/my/team.php', '/my/pcpopup.php', '/my/app_setting.php', '/my/doc.php', '/sites/', '/my/referral.php'); // [v528] 사이트 제작 · 래퍼럴 신청도 관리자만",
    "if (\$m === '기능추가') \$menu[\$i] = '요금 · 추천';" => "if (\$m === '기능추가') \$menu[\$i] = '요금'; // [v528]",
), '왼쪽 메뉴: 사이트 제작 · 래퍼럴 신청 관리자만');
$fix("$R/a9_codiya_pl_menu.extend.php", array(
    "    if (!is_string(\$html) || strpos(\$html, '<nav class=\"cd-nav\">') === false) return \$html;\n"
      => "    if (!is_string(\$html) || strpos(\$html, '<nav class=\"cd-nav\">') === false) return \$html;\n    global \$is_admin; if (\$is_admin !== 'super') return \$html; // [v528] 파워링크 자동세팅은 관리자만\n",
), '왼쪽 메뉴: 파워링크 자동세팅 관리자만');
$t = "$R/ab_codiya_member_hide.extend.php";
copy(__DIR__.'/files/extend/ab_codiya_member_hide.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
if (!$lint($t)) { unlink($t); echo "❌ 회원 숨기기 파일 문법 오류 → 안 넣음\n"; } else echo "✅ 대시보드 · 버튼 · 링크에서도 관리자 기능 숨김 (회원 대시보드엔 5가지 바로가기)\n";
echo "👉 회원 계정으로 보면: 네이버 자동입찰 · 부정클릭방지 · 황금키워드발굴 · 대행사용 보고서 · 요금제만 보여요 (관리자는 전부 그대로)\n";
