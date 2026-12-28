<?php
/** [v536] codiya.kr/target/ 상담 신청 버튼 그라데이션 없이 밝은 노랑 한 색으로 — extend 파일 1개 · 페이지 파일은 그대로 */
echo "🖥 ".gethostname()."\n";
$t = '/var/www/html/extend/cd_target_cta.extend.php';
copy(__DIR__.'/files/extend/cd_target_cta.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { unlink($t); echo "❌ 문법 오류 → 안 넣음\n"; exit(1); }
echo "✅ /target/ 상담 신청 버튼 그라데이션 없이 밝은 노랑 한 색으로 바꿈 (새로고침해서 확인)\n";
