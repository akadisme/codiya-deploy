<?php
/** [v530] 분양타겟문자(/target/) 채널 이름 → LMS 페이지 로고 그림 (extend 파일 1개 · 페이지 파일은 그대로) */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html';
$n = count(glob("$R/data/mklms/lms_*.png") ?: array());
echo $n ? "✅ 로고 그림 $n 개 있음 (data/mklms)\n" : "⚠️ 로고 그림이 없어요 → sudo codiya-update v521 먼저\n";
$tp = "$R/target/index.php";
if (!is_file($tp)) echo "⚠️ target/index.php 가 없어요\n";
elseif (!preg_match('/_common\.php|common\.php/', (string)file_get_contents($tp))) echo "⚠️ target 페이지가 그누보드 공통 파일을 안 불러요 → 로고가 안 바뀔 수 있어요 (결과 보내 주세요)\n";
$t = "$R/extend/cd_target_logos.extend.php";
copy(__DIR__.'/files/extend/cd_target_logos.extend.php', $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); chmod($t, 0644);
exec('php -l '.escapeshellarg($t).' 2>&1', $o, $rc);
if ($rc) { unlink($t); echo "❌ 문법 오류 → 안 넣음\n"; exit(1); }
echo "✅ codiya.kr/target/ 채널 이름을 로고로 바꿔 보여요 (새로고침)\n";
