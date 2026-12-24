<?php
/** [v527] 동영상 제작: AI 키 없이 현장명 연관검색어(네이버 자동완성 + 연관검색어)로 키워드형 제목 · 설명 · 태그 · 썸네일 글자 · 큰 글자 추천 만들기 (백업 .bak527)
 *  · 안 쓰게 된 AI 키 명령(codiya-ai-key)과 저장된 AI 키 파일은 지워요 */
echo "🖥 ".gethostname()."\n";
$R = '/var/www/html'; $f = "$R/my/video.php"; $n = __DIR__.'/files/my/video.php';
if (is_file($f)) copy($f, "$f.bak527");
copy($n, $f); @chown($f, 'www-data'); @chgrp($f, 'www-data'); chmod($f, 0644);
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { if (is_file("$f.bak527")) copy("$f.bak527", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 동영상 제작: [🔎 현장명 연관검색어 찾기]로 바꿈 → codiya.kr/my/video.php\n";
echo is_file("$R/sites/function.php") ? "✅ 연관검색어 기능 연결 (홈피 만들 때 쓰는 키워드 찾기)\n" : "⚠️ sites/function.php 가 없어요 → 키워드 찾기가 안 될 수 있어요\n";
if (is_file('/usr/local/bin/codiya-ai-key')) { unlink('/usr/local/bin/codiya-ai-key'); echo "🧹 AI 키 명령(codiya-ai-key) 지움\n"; }
if (is_file("$R/data/codiya_ai.json")) { unlink("$R/data/codiya_ai.json"); echo "🧹 저장됐던 AI 키 파일 지움\n"; }
