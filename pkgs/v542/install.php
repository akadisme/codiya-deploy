<?php
/** [v542] 코디야 설정에 [🔄 업데이트 넣기] 버튼 — 터미널 없이 버튼으로 sudo codiya-update
 *  · my/update_run.php (최고관리자만) · /etc/sudoers.d/codiya-web-update (www-data → codiya-update 인자 없이만)
 *  · 코디야 설정(my/admin.php) 도구 목록에 버튼 1줄 · 백업 .bak542 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };
$t = '/var/www/html/my/update_run.php';
copy(__DIR__.'/files/my/update_run.php', $t);
if (!$lint($t)) { unlink($t); echo "❌ 문법 오류 → 멈춤\n"; exit(1); }
@chown($t, 'www-data'); @chgrp($t, 'www-data'); @chmod($t, 0644);
echo "✅ 업데이트 넣기 화면 → codiya.kr/my/update_run.php\n";
// 서버 허락: www-data 가 codiya-update 를 '인자 없이'만 실행
$web = trim((string)shell_exec("ps -eo user,comm | grep -E 'apache2|php-fpm|nginx' | grep -v root | awk '{print \$1}' | sort | uniq -c | sort -rn | head -1 | awk '{print \$2}'")) ?: 'www-data';
$su = '/etc/sudoers.d/codiya-web-update';
$line = "# [v542] 코디야 설정 [업데이트 넣기] 버튼\n$web ALL=(root) NOPASSWD: /usr/local/bin/codiya-update \"\"\n";
file_put_contents("$su.tmp", $line); chmod("$su.tmp", 0440);
exec('visudo -cf '.escapeshellarg("$su.tmp").' 2>&1', $vo, $vrc);
if ($vrc === 0) { rename("$su.tmp", $su); echo "✅ 버튼 실행 허락 ($web → codiya-update)\n"; }
else { @unlink("$su.tmp"); echo "❌ 버튼 실행 허락을 못 만들었어요: ".implode(' ', $vo)."\n"; }
$a = '/var/www/html/my/admin.php'; $s = (string)@file_get_contents($a);
if (strpos($s, 'my/update_run.php') === false) {
    $k = "        array('my/app_admin.php', '📱 앱 관리', '앱 버전 · 푸시 키 · 테스트 알림'),\n";
    if (substr_count($s, $k) === 1) {
        copy($a, "$a.bak542");
        file_put_contents($a, str_replace($k, "        array('my/update_run.php', '🔄 업데이트 넣기', '터미널 없이 버튼으로 sudo codiya-update · 휴대폰에서도'), // [v542]\n".$k, $s));
        if (!$lint($a)) { copy("$a.bak542", $a); echo "⚠️ 코디야 설정 버튼은 못 넣었어요 (주소로 바로 들어가 주세요)\n"; }
        else echo "✅ 코디야 설정에 [🔄 업데이트 넣기] 버튼 넣음\n";
    } else echo "ℹ️ 코디야 설정 버튼 자리를 못 찾아 건너뜀 (codiya.kr/my/update_run.php 로 들어가 주세요)\n";
}
