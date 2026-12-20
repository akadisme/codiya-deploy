<?php
/**
 * [v514] 소재제작(sites/adm/sozai.php) 제목 칸(예: 메타 1:1 이미지)을 본문 칸과 구분되게 — 연한 초록 배경 · 굵은 글씨
 *  · 본문(큰 글상자) 바로 위에 있는 한 줄 칸을 제목 칸으로 알아봐서 색을 넣어요 (새로 만든 페이지도 자동)
 *  · 고치는 곳: sites/adm/sozai.php 맨 아래에 스타일 한 덩어리 · 백업 .bak514
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/sites/adm/sozai.php';
$s = (string)@file_get_contents($f); if ($s === '') { echo "❌ sozai.php 가 없어요\n"; exit(1); }
if (strpos($s, '[v514]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$lint = function ($x) { return strpos((string)shell_exec('php -l '.escapeshellarg($x).' 2>&1'), 'No syntax errors') !== false; };
$mark = "<?php include_once(dirname(__DIR__).'/tail.php');";
if (substr_count($s, $mark) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 → sozai.php 안 바꿈\n"; exit(1); }
$add = <<<'HTML'
<!-- [v514] 제목 칸 구분 -->
<style>
.szt-title{background:#EAF7F3!important;border:1.5px solid #9FD9CC!important;font-weight:700!important;color:#0B5E54!important;border-radius:10px!important}
.szt-title:focus{background:#fff!important;border-color:#0AA394!important;outline:2px solid #CFEFE8!important}
.szt-title::placeholder{color:#7FB8AE;font-weight:500}
</style>
<script>
(function(){
  function mark(){
    var all=[].slice.call(document.querySelectorAll('input[type=text],input:not([type]),textarea'));
    all.forEach(function(el,i){
      if(el.tagName!=='TEXTAREA'||i===0)return;
      var p=all[i-1];
      if(!p||p.classList.contains('szt-title'))return;
      var big=el.offsetHeight||0, small=p.offsetHeight||0;
      var oneLine=p.tagName==='INPUT'||(p.tagName==='TEXTAREA'&&small>0&&small<70&&big>small*1.5);
      if(oneLine&&!p.closest('form[role=search],.search,#fsearch'))p.classList.add('szt-title');
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mark);else mark();
  var t;new MutationObserver(function(){clearTimeout(t);t=setTimeout(mark,150);}).observe(document.body,{childList:true,subtree:true});
})();
</script>

HTML;
$n = str_replace($mark, $add.$mark, $s);
copy($f, $f.'.bak514'); file_put_contents($f, $n);
if (!$lint($f)) { copy($f.'.bak514', $f); echo "❌ 문법 오류 → 원래대로\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 소재제작 제목 칸에 색을 넣었어요 (백업 sozai.php.bak514)\n👉 codiya.kr/sites/adm/sozai.php 새로고침 (Ctrl+F5)\n";
