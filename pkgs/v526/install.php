<?php
/** [v526] 동영상 제작 틀 잡기 — my/video.php 새 화면으로 바꾸기 (백업 .bak526) · AI 키 넣는 명령(sudo codiya-ai-key) 준비 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html'; $f = "$R/my/video.php"; $n = __DIR__.'/files/my/video.php';
if (!is_file($n)) { echo "❌ 새 파일 없음\n"; exit(1); }
if (is_file($f)) copy($f, "$f.bak526");
copy($n, $f); @chown($f, 'www-data'); @chgrp($f, 'www-data'); chmod($f, 0644);
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$f.bak526")) copy("$f.bak526", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 동영상 제작 화면 새로 바꿈 → codiya.kr/my/video.php\n";
copy(__DIR__.'/codiya-ai-key', '/usr/local/bin/codiya-ai-key'); chmod('/usr/local/bin/codiya-ai-key', 0755);
echo is_file("$R/data/codiya_ai.json") ? "✅ AI 키 이미 있어요\n" : "👉 AI 글쓰기를 쓰려면 터미널에 sudo codiya-ai-key 를 넣고 Anthropic API 키를 붙여 넣어 주세요 (화면에 안 보여요)\n";
