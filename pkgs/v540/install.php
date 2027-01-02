<?php
/** [v540] 견적서 · 문서 표: 항목 칸 넓게 · 숫자 칸은 숫자만큼 (보이는 모양만 · 저장된 문서는 그대로) — extend 파일 1개 */
echo "🖥 ".gethostname()."\n";
$t = '/var/www/html/extend/cd_doc_grid_fit.extend.php';
copy(__DIR__.'/files/extend/cd_doc_grid_fit.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { unlink($t); echo "❌ 문법 오류 → 안 넣음\n"; exit(1); }
echo "✅ 견적서 표 칸 너비 고침 (저장된 문서 내용은 그대로)\n";
