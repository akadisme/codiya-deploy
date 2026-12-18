<?php
/**
 * [v510] 사이트에서 가져온 사진이면 메뉴를 바꿔도 그 한 장만 바뀌게 (아래 쪽으로 이어서 바꾸지 않음) — 화면을 새로고침하지 않아도 되게 함수 자체에서 막아요
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/sites/pdf.php';
$s = (string)@file_get_contents($f);
if (strpos($s, '[v510]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$a = "function setSecFrom(p,s){var ch=[],on=false;\n";
$b = "function setSecFrom(p,s){var ch=[],on=false;\n  if(HINT&&HINT.pages){var o0=p.sec;p.sec=s;if(s==='표지')p.menu=0;else if(o0==='표지'&&!p.main)p.menu=1;if(p.tab&&(TABS[s]||[]).indexOf(p.tab)<0)p.tab='';p.manual=1;if(!names[s])names[s]=s;return [p];} // [v510] 사이트에서 가져온 사진은 그 한 장만\n";
if (substr_count($s, $a) !== 1 || strpos($s, '[v508]') === false) { echo "❌ 고칠 자리를 못 찾았어요 → 아무것도 안 바꿈\n"; exit(1); }
copy($f, $f.'.bak510'); file_put_contents($f, str_replace($a, $b, $s));
if (strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') === false) { copy($f.'.bak510', $f); echo "❌ 문법 오류 → 원래대로\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 고침 (백업 pdf.php.bak510)\n";
echo "👉 확인 화면에서 Ctrl+F5 (새로고침) → [처음 추천대로] → 그다음 새 메뉴 만들기\n";
