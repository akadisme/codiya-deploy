<?php
/** [v524] 왼쪽 메뉴(고객센터 · 관리자 메뉴)의 [앱 관리] 아래에 [🎬 동영상 제작] 넣기 · 최고관리자만 보여요 · 다른 메뉴는 안 건드려요 · 백업 .bak524 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html';
if (!is_file("$R/my/video.php")) echo "⚠️ my/video.php 가 아직 없어요 (v520 먼저 들어가야 해요 → sudo codiya-update v520)\n";
$f = "$R/theme/codiya/head.php"; $s = (string)@file_get_contents($f);
if ($s === '') { echo "❌ head.php 못 읽음\n"; exit(1); }
if (strpos($s, 'my/video.php') !== false) { echo "✅ 이미 왼쪽 메뉴에 있어요\n"; exit(0); }
if (!preg_match('~^([ \t]*)<a href="<\?php echo G5_URL \?>/my/app_admin\.php">[^\n]*\n~m', $s, $m)) { echo "❌ [앱 관리] 메뉴 줄을 못 찾음 → 안 바꿈\n"; exit(1); }
$add = $m[1].'<a href="<?php echo G5_URL ?>/my/video.php"><i class="fa fa-film"></i> 동영상 제작</a>'."\n";
copy($f, "$f.bak524");
file_put_contents($f, str_replace($m[0], $m[0].$add, $s));
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { copy("$f.bak524", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 왼쪽 메뉴 [고객센터 · 관리자 메뉴] → [앱 관리] 아래에 [🎬 동영상 제작] 넣음\n";
