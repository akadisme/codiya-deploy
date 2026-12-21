<?php
/** [v518] [이미지 저장] 을 앱에서도 예전처럼 크롬으로 저장 (v517 의 '앱이 직접 저장'만 빼요 · 로고·도장 버튼 줄 고침은 그대로) */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/cdapi/img_save.js'; $s = (string)@file_get_contents($f);
$n = preg_replace('#            if \(isApp && isAndroid && w\.CodiyaSave[^\n]*\[v517\][^\n]*\n.*?\n            \}\n#s', '', $s, 1, $c);
if (!$c) { echo (strpos($s, '[v517]') === false ? "✅ 이미 예전 방식이에요\n" : "❌ 고칠 자리를 못 찾았어요 → 안 바꿈\n"); exit(strpos($s, '[v517]') === false ? 0 : 1); }
copy($f, "$f.bak518"); file_put_contents($f, $n); @chown($f, 'www-data'); @chgrp($f, 'www-data');
echo "✅ 앱에서도 크롬으로 저장하게 되돌렸어요 (백업 img_save.js.bak518)\n";
