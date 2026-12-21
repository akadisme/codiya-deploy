<?php
/**
 * [v520] 🎬 영상 만들기 (최고관리자)
 *  · 새 파일: my/video.php · /usr/local/bin/codiya-video-link (영상 서버 연결 명령)
 *  · 코디야 설정(my/admin.php) 도구 목록에 [🎬 영상 만들기] 버튼 추가 · 다른 파일은 안 건드려요 · 백업 .bak520
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };
$t = '/var/www/html/my/video.php';
if (is_file($t)) copy($t, "$t.bak520");
copy(__DIR__.'/files/my/video.php', $t);
if (!$lint($t)) { echo "❌ video.php 문법 오류 → 멈춤\n"; exit(1); }
@chown($t, 'www-data'); @chgrp($t, 'www-data'); @chmod($t, 0644);
copy(__DIR__.'/codiya-video-link', '/usr/local/bin/codiya-video-link'); chmod('/usr/local/bin/codiya-video-link', 0755);
echo "✅ 영상 만들기 화면 넣음 → codiya.kr/my/video.php\n";
$a = '/var/www/html/my/admin.php'; $s = (string)@file_get_contents($a);
if (strpos($s, 'my/video.php') === false) {
  $k = "        array('my/app_admin.php', '📱 앱 관리', '앱 버전 · 푸시 키 · 테스트 알림'),\n";
  if (substr_count($s, $k) === 1) {
    copy($a, "$a.bak520");
    file_put_contents($a, str_replace($k, $k."        array('my/video.php', '🎬 영상 만들기', '영상 올리면 가로 영상 + 쇼츠 + 썸네일 + 유튜브 글 · 자막 · AI 성우'), // [v520]\n", $s));
    if (!$lint($a)) { copy("$a.bak520", $a); echo "⚠️ 코디야 설정 버튼은 못 넣었어요 (주소로 바로 들어가 주세요)\n"; }
    else echo "✅ 코디야 설정에 [🎬 영상 만들기] 버튼 넣음\n";
  } else echo "ℹ️ 코디야 설정 버튼 자리를 못 찾아 건너뜀 (주소로 바로 들어가 주세요)\n";
}
echo (is_file('/var/www/html/data/codiya_video.json') ? "✅ 영상 서버 연결돼 있어요\n" : "ℹ️ 영상 서버는 아직 연결 전이에요 (영상 서버 설치 끝에 나오는 한 줄을 넣으면 연결돼요)\n");
