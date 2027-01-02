<?php
/** [v539] 스토어용 '코디야 전화팝업' 앱(CodiyaPopup)에서 열면 로그인 · 콜백문자 · 전화팝업 화면만 보이게 — extend 파일 1개 (지금 앱 · PC 는 그대로) */
echo "🖥 ".gethostname()."\n";
$t = '/var/www/html/extend/ab_codiya_popup_app.extend.php';
copy(__DIR__.'/files/extend/ab_codiya_popup_app.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { unlink($t); echo "❌ 문법 오류 → 안 넣음\n"; exit(1); }
echo "✅ 스토어용 앱 화면 정리 준비 (지금 코디야 앱 · PC 화면은 안 바뀌어요)\n";
