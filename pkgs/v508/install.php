<?php
/**
 * [v508] 🌐 사이트 주소로 채우기 — 분양 홈피 주소를 넣으면 메뉴 이름 · 사진을 그대로 가져와 확인 화면(체크박스)으로
 *  · 새 파일: sites/pdf_url.lib.php
 *  · 고치는 곳: sites/pdf.php (주소 칸 · 가져오기) · sites/site-form.php (홈피 만들 때 주소 칸) · sites/function.php (홈피 지울 때 기록도 지우기)
 *  · 다른 기능은 안 건드려요 · 백업 .bak508 · 문법 오류면 모두 원래대로
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$R = '/var/www/html/sites';
$E = array(
 // [파일, 찾을 글, 바꿀 글, 꼭 있어야 함]
 array('pdf.php', "    if (\$act === 'chunk') {\n",
   "    if (\$act === 'url') { include_once(__DIR__.'/pdf_url.lib.php'); pdfurl_run(\$site, \$sid, \$tmp_dir); } // [v508] 🌐 사이트 주소로 채우기\n    if (\$act === 'chunk') {\n", 1),
 array('pdf.php', "            pdf_cache_clear(\$sid); // [v220] 예전 PDF 그림 지우기\n",
   "            pdf_cache_clear(\$sid); // [v220] 예전 PDF 그림 지우기\n            @unlink(G5_DATA_PATH.'/cd_farm_pdf/hint_'.\$sid.'.json'); // [v508] 사이트 주소로 채운 기록 지우기\n", 1),
 array('pdf.php', "    \$st = (string)(\$j['job']['status'] ?? '');\n",
   "    \$st = (string)(\$j['job']['status'] ?? '');\n    if (\$st === 'ready' && is_file(G5_DATA_PATH.'/cd_farm_pdf/hint_'.\$sid.'.json')) { include_once(__DIR__.'/pdf_url.lib.php'); if (pdfurl_uncrop(\$sid, \$job)) { \$j['job']['status'] = 'working'; \$j['job']['step'] = '사이트 사진은 자르지 않게 맞추는 중'; \$j['job']['progress'] = 60; \$st = 'working'; } } // [v508]\n", 1),
 array('pdf.php', "    <div id=\"pdErr\" class=\"hp-warn\" style=\"display:none;margin-bottom:12px\"></div>\n",
   "    <div style=\"margin:0 0 14px;padding:14px 16px;border:2px dashed #9FD8D1;border-radius:12px;background:#F4FBFA\"><!-- [v508] -->\n"
  ."        <b style=\"font-size:16px\">🌐 또는 사이트 주소로 채우기</b> <span class=\"hp-sub\">분양 홈피 주소를 넣으면 <b>메뉴 이름 · 사진</b>을 그대로 가져와요 (글자는 안 가져와요) · 아래 메뉴는 탭으로 · 사진마다 넣을지 체크해요</span>\n"
  ."        <div class=\"hp-dom\" style=\"margin-top:8px\"><input class=\"hp-in\" id=\"pdUrl\" inputmode=\"url\" placeholder=\"예) http://www.사이트.com/contents/sub01_01.php\"><button type=\"button\" class=\"cd-btn cd-btn-main\" id=\"pdUrlGo\" style=\"height:40px\">🌐 가져오기</button></div>\n"
  ."    </div>\n"
  ."    <div id=\"pdErr\" class=\"hp-warn\" style=\"display:none;margin-bottom:12px\"></div>\n", 1),
 array('pdf.php', "var \$=function(i){return document.getElementById(i);};\n",
   "var \$=function(i){return document.getElementById(i);};\nvar HINT=<?php include_once(__DIR__.'/pdf_url.lib.php'); echo pdfurl_hint_js(\$sid, \$job); ?>, QURL=<?php echo json_encode((string)(\$_GET['url'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>; // [v508] 사이트 주소로 채우기\n", 1),
 array('pdf.php', "function upload(f){\n", "function upload(f){HINT=null; // [v508]\n", 1),
 array('pdf.php', "/* ----- 상태 ----- */\n",
   "/* ----- [v508] 🌐 사이트 주소로 채우기 ----- */\n"
  ."function urlGo(u){u=String(u||'').trim();if(!u){\$('pdUrl').focus();return;}\n"
  ." \$('pdErr').style.display='none';show('pdWork');\$('pdWorkBar').style.width='5%';\$('pdWorkTxt').textContent='🌐 사이트에서 메뉴 · 사진을 읽는 중… (1~3분 · 창을 닫지 말고 기다려 주세요)';\n"
  ." var fd=new FormData();fd.append('act','url');fd.append('url',u);\n"
  ." post(fd).then(function(j){\n"
  ."  if(!j.ok){show('pdUp');var e=\$('pdErr');e.textContent='⚠️ '+(j.msg||'가져오지 못했어요.');e.style.display='';return;}\n"
  ."  HINT=j.hint;rec=null;sel=null;\$('pdWorkTxt').textContent='사진 '+j.n+'장을 가져왔어요 ('+(j.secs||[]).join(' · ')+') → 페이지로 나누는 중…';polling=setTimeout(poll,3000);\n"
  ." }).catch(function(){show('pdUp');var e=\$('pdErr');e.textContent='⚠️ 연결이 끊겼어요. 다시 눌러 주세요.';e.style.display='';});}\n"
  ."\$('pdUrlGo').addEventListener('click',function(){urlGo(\$('pdUrl').value);});\n"
  ."\$('pdUrl').addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();urlGo(this.value);}});\n\n"
  ."/* ----- 상태 ----- */\n", 1),
 array('pdf.php', "if(!j.job){show('pdUp');return;}",
   "if(!j.job){show('pdUp');if(QURL){var q0=QURL;QURL='';\$('pdUrl').value=q0;urlGo(q0);}return;}", 1),
 array('pdf.php', "rec=JSON.parse(JSON.stringify(data.pages));",
   "rec=JSON.parse(JSON.stringify(data.pages));if(HINT&&HINT.pages){rec.forEach(function(p){var h=HINT.pages[p.n]||HINT.pages[String(p.n)];if(h){p.sec=h.sec;p.tab=h.tab||'';p.menu=h.menu?1:0;p.main=h.main?1:0;p.kind='';p.why=h.from||'';}});data.info={};} /* [v508] 사이트 메뉴 · 탭 그대로 */", 1),
 array('pdf.php', "  TABS={};sel.forEach(",
   "  if(HINT&&HINT.pages){names={};secList().forEach(function(s){names[s]=s;});} // [v508] 메뉴 이름은 사이트 그대로\n  TABS={};sel.forEach(", 1),
 array('site-form.php', "    <h3 class=\"hp-h3\" style=\"margin-top:20px\">🎬 유튜브 영상",
   "    <h3 class=\"hp-h3\" style=\"margin-top:20px\">🌐 사이트 주소로 채우기 <span class=\"hp-sub\" style=\"font-weight:400\">(선택 · PDF 대신 · 분양 홈피 주소를 넣으면 메뉴 이름 · 사진을 그대로 가져와요)</span></h3><!-- [v508] -->\n"
  ."    <div><input class=\"hp-in\" id=\"hpUrl\" inputmode=\"url\" placeholder=\"예) http://www.사이트.com/contents/sub01_01.php\"></div>\n"
  ."    <h3 class=\"hp-h3\" style=\"margin-top:20px\">🎬 유튜브 영상", 1),
 array('site-form.php', " if(!pf){setTimeout(",
   " var hu=((document.getElementById('hpUrl')||{}).value||'').trim(); // [v508] 사이트 주소로 채우기: 홈피 만들고 → 가져오기 화면으로\n"
  ." if(!pf&&hu){ev.preventDefault();var fm=this,fd0=new FormData(fm);fd0.append('ajax','1');b.disabled=true;b.textContent='홈피 만드는 중…';\n"
  ."  fetch('site-form.php',{method:'POST',body:fd0,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){\n"
  ."   if(!j.ok||!j.id){alert(j.msg||'만들지 못했어요.');b.disabled=false;b.textContent='🏗 홈피 만들기';return;}\n"
  ."   location.href='pdf.php?id='+j.id+'&url='+encodeURIComponent(hu);\n"
  ."  }).catch(function(){alert('연결이 끊겼어요. 목록에서 홈피가 만들어졌는지 확인해 주세요.');b.disabled=false;b.textContent='🏗 홈피 만들기';});return;}\n"
  ." if(!pf){setTimeout(", 1),
 array('function.php', "    foreach (array('.pdf', '.part') as \$x) @unlink(G5_DATA_PATH.'/cd_farm_pdf/'.(int)\$site['id'].\$x);\n",
   "    foreach (array('.pdf', '.part') as \$x) @unlink(G5_DATA_PATH.'/cd_farm_pdf/'.(int)\$site['id'].\$x);\n    @unlink(G5_DATA_PATH.'/cd_farm_pdf/hint_'.(int)\$site['id'].'.json'); // [v508]\n", 0),
);
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };

// 1) 고칠 자리 먼저 모두 확인 (하나라도 없으면 아무것도 안 바꿈)
$src = array(); $new = array();
foreach ($E as $e) {
  $f = $R.'/'.$e[0];
  if (!isset($src[$f])) { if (!is_file($f)) { echo "❌ 파일이 없어요: $f\n"; exit(1); } $src[$f] = file_get_contents($f); $new[$f] = $src[$f]; }
  if (strpos($src[$f], '[v508]') !== false) continue; // 이미 들어간 파일
  $c = substr_count($new[$f], $e[1]);
  if ($c !== 1) {
    if (!$e[3]) { echo "ℹ️ {$e[0]}: 고칠 자리가 없어 건너뜀 (괜찮아요)\n"; continue; }
    echo "❌ {$e[0]} 에서 고칠 자리를 못 찾았어요 ($c곳) → 아무것도 안 바꿈\n   ".mb_substr(str_replace("\n", ' ', $e[1]), 0, 70)."\n"; exit(1);
  }
  $new[$f] = str_replace($e[1], $e[2], $new[$f]);
}
// 2) 새 파일
$lib = __DIR__.'/files/sites/pdf_url.lib.php'; $libT = $R.'/pdf_url.lib.php';
if (is_file($libT)) copy($libT, $libT.'.bak508');
copy($lib, $libT);
if (!$lint($libT)) { echo "❌ pdf_url.lib.php 문법 오류 → 멈춤\n"; if (is_file($libT.'.bak508')) copy($libT.'.bak508', $libT); else unlink($libT); exit(1); }
// 3) 고친 파일 쓰기
$wrote = array();
foreach ($new as $f => $s) {
  if ($s === $src[$f]) continue;
  copy($f, $f.'.bak508'); file_put_contents($f, $s); $wrote[] = $f;
  if (!$lint($f)) {
    echo "❌ ".basename($f)." 문법 오류 → 모두 원래대로\n";
    foreach ($wrote as $w) copy($w.'.bak508', $w);
    exit(1);
  }
}
foreach (array_merge($wrote, array($libT)) as $f) { @chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644); }
foreach ($wrote as $f) echo "✅ ".basename($f)." 고침 (백업 .bak508)\n";
echo "✅ pdf_url.lib.php 넣음\n";
echo "👉 홈피 목록 › [📄 PDF로 채우기] 화면 위쪽 '🌐 또는 사이트 주소로 채우기' 에 주소를 넣고 [🌐 가져오기]\n";
echo "   (홈피 만들기 화면에도 '🌐 사이트 주소로 채우기' 칸이 생겼어요)\n";
