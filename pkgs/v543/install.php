<?php
/** [v543] 코디야 설정 [🔄 업데이트 넣기] 화면에 [🔄 리드톡 업데이트] 버튼 추가 — 화면 파일 바꾸기 + 실행 허락에 leadtok-update 추가 (인자 없이만) · 백업 .bak543 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$t = '/var/www/html/my/update_run.php';
if (is_file($t)) copy($t, "$t.bak543");
copy(__DIR__.'/files/my/update_run.php', $t);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$t.bak543")) copy("$t.bak543", $t); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
@chown($t, 'www-data'); @chgrp($t, 'www-data'); @chmod($t, 0644);
echo "✅ 업데이트 넣기 화면: 코디야 · 리드톡 버튼\n";
$web = trim((string)shell_exec("ps -eo user,comm | grep -E 'apache2|php-fpm|nginx' | grep -v root | awk '{print \$1}' | sort | uniq -c | sort -rn | head -1 | awk '{print \$2}'")) ?: 'www-data';
$su = '/etc/sudoers.d/codiya-web-update';
$line = "# [v542 · v543] 코디야 설정 [업데이트 넣기] 버튼 (코디야 · 리드톡 업데이트만 · 인자 없이)\n$web ALL=(root) NOPASSWD: /usr/local/bin/codiya-update \"\", /usr/local/bin/leadtok-update \"\"\n";
file_put_contents("$su.tmp", $line); chmod("$su.tmp", 0440);
exec('visudo -cf '.escapeshellarg("$su.tmp").' 2>&1', $vo, $vrc);
if ($vrc === 0) { rename("$su.tmp", $su); echo "✅ 버튼 실행 허락 ($web → codiya-update · leadtok-update)\n"; }
else { @unlink("$su.tmp"); echo "❌ 버튼 실행 허락을 못 만들었어요: ".implode(' ', $vo)."\n"; }
echo is_file('/usr/local/bin/leadtok-update') ? "✅ 리드톡 업데이트 명령 있음\n" : "ℹ️ 리드톡 업데이트 명령이 아직 없어요 (리드톡 설치 명령을 한 번 넣으면 생겨요)\n";
