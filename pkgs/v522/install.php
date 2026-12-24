<?php
/** [v522] 코디야 앱 자동 올리기 — GitHub 에 새 앱이 빌드되면 5분 안에 [앱 받기] 파일 · 최신 버전(app.json)이 저절로 바뀌어요 (파일질라 · 앱 관리 손 안 대도 돼요) */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
copy(__DIR__.'/codiya-app-sync', '/usr/local/bin/codiya-app-sync'); chmod('/usr/local/bin/codiya-app-sync', 0755);
file_put_contents('/etc/cron.d/codiya-app-sync', "# 코디야 앱 자동 올리기 (5분마다)\n*/5 * * * * root /usr/local/bin/codiya-app-sync >/dev/null 2>&1\n"); chmod('/etc/cron.d/codiya-app-sync', 0644);
echo "✅ 5분마다 새 앱 확인하게 켰어요\n";
passthru('script -qc /usr/local/bin/codiya-app-sync /dev/null 2>/dev/null || /usr/local/bin/codiya-app-sync');
echo "\n🔎 지금 [앱 받기] 정보: ".@file_get_contents('/var/www/api/public/app.json')."\n";
echo "👉 앱 관리(codiya.kr/my/app_admin.php) '최신 버전' 칸에 숫자를 적어 두셨다면 지우고 저장해 주세요 (비워야 자동으로 따라가요)\n";
