<?php
/** [v529] 회원 요금제 화면에서도 관리자 기능 숨기기 — [기능추가] 탭 · 이관 파트너 표의 전화팝업 · 콜백 · 무료문자 · 카톡 · 통화요약 · 팀원 줄 (백업 .bak529) */
echo "🖥 ".gethostname()."\n";
$t = '/var/www/html/extend/ab_codiya_member_hide.extend.php';
if (is_file($t)) copy($t, "$t.bak529");
copy(__DIR__.'/files/extend/ab_codiya_member_hide.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$t.bak529")) copy("$t.bak529", $t); else unlink($t); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 회원 요금제 화면: [기능추가] 탭 숨김 · 처음엔 [자동입찰] 탭 · 이관 파트너 표에서 관리자 기능 줄 숨김\n";
