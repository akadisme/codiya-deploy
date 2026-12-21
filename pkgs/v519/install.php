<?php
/** [v519] 로그인 · 회원가입 화면 비밀번호 보이기 버튼 (새 파일 하나만 넣어요 · 다른 파일은 안 건드려요) */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$t = '/var/www/html/extend/cd_pwshow.extend.php';
copy(__DIR__.'/cd_pwshow.extend.php', $t);
if (strpos((string)shell_exec('php -l '.escapeshellarg($t).' 2>&1'), 'No syntax errors') === false) { unlink($t); echo "❌ 문법 오류 → 뺌\n"; exit(1); }
@chown($t, 'www-data'); @chgrp($t, 'www-data'); @chmod($t, 0644);
echo "✅ 넣었어요 → codiya.kr/bbs/login.php 새로고침하면 비밀번호 칸 오른쪽에 👁\n";
