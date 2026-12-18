<?php
/**
 * [v511] 사이트 주소로 채우기 확인 화면
 *  · 사진의 메뉴 칸 목록에 사이트에서 가져온 메뉴(사업안내 · 단지안내 …)가 항상 보이게 (새 메뉴를 만들어도)
 *  · 위쪽 메뉴 목록 아래에 작은 상태 표시 (v511 · 사이트 가져오기 켜짐/꺼짐 · 쪽 수 · 메뉴 수) — 문제 찾기용
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/sites/pdf.php';
$s = (string)@file_get_contents($f);
if (strpos($s, '[v511]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$E = array(
  array("  var optSecs=['표지'].concat(secList());\n",
        "  var optSecs=['표지'].concat(secList());\n  if(HINT&&HINT.pages){Object.keys(HINT.pages).forEach(function(k){var hs=HINT.pages[k].sec;if(hs&&hs!=='표지'&&optSecs.indexOf(hs)<0)optSecs.push(hs);});extra.forEach(function(x){if(optSecs.indexOf(x)<0)optSecs.push(x);});} // [v511] 가져온 메뉴는 늘 목록에\n"),
  array("  box.style.opacity=land?.35:1;",
        "  var dg=document.createElement('div');dg.className='hp-sub';dg.style.cssText='font-size:11.5px;color:#9AA7AE;margin-top:6px';dg.textContent='🔧 v511 · 사이트 가져오기 '+((HINT&&HINT.pages)?'켜짐':'꺼짐')+' · '+sel.length+'쪽 · 메뉴 '+secs.length+'개';box.appendChild(dg); // [v511] 상태 표시\n  box.style.opacity=land?.35:1;"),
);
$n = $s;
foreach ($E as $e) { if (substr_count($n, $e[0]) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 → 아무것도 안 바꿈\n   ".mb_substr(trim($e[0]), 0, 60)."\n"; exit(1); } $n = str_replace($e[0], $e[1], $n); }
copy($f, $f.'.bak511'); file_put_contents($f, $n);
if (strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') === false) { copy($f.'.bak511', $f); echo "❌ 문법 오류 → 원래대로\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 고침 (백업 pdf.php.bak511) → 확인 화면 탭을 닫고 목록에서 다시 열어 주세요\n";
