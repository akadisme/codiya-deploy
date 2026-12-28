<?php
/** [v531] codiya.kr/target/ 링크 미리보기 그림(큰 글자) — 그림 1장 + extend 파일 1개 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html';
$d = "$R/data/mklms"; if (!is_dir($d)) @mkdir($d, 0755, true);
copy(__DIR__.'/files/data/mklms/og_target.jpg', "$d/og_target.jpg"); @chown("$d/og_target.jpg", 'www-data'); @chgrp("$d/og_target.jpg", 'www-data'); chmod("$d/og_target.jpg", 0644);
$t = "$R/extend/cd_target_og.extend.php";
copy(__DIR__.'/files/extend/cd_target_og.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { unlink($t); echo "❌ 문법 오류 → 안 넣음\n"; exit(1); }
echo "✅ /target/ 미리보기 그림 바꿈\n";
$h = @shell_exec("curl -s -m 10 https://codiya.kr/target/ | grep -o 'og:image\" content=\"[^\"]*'");
echo $h ? "✅ 확인: ".trim($h)."\n" : "ℹ️ 페이지에서 확인은 못 했어요 (브라우저로 확인해 주세요)\n";
echo "👉 카카오톡은 예전 그림을 기억해요 → developers.kakao.com/tool/clear/og 에 https://codiya.kr/target/ 넣고 [초기화]\n";
