<?php
/**
 * [v517] 견적서 · 계약서 (코디야 서버)
 *  1) cdapi/img_save.js: 코디야 앱 v1.2.25 이상이면 [이미지 저장] 을 앱이 바로 갤러리에 저장 (크롬으로 나가지 않고 화면 그대로)
 *     예전 앱은 지금처럼 휴대폰 브라우저로 저장
 *  2) my/lib/codiya.docopt.php: [로고 사용][도장 사용][↺ 위치 처음으로] 줄이 문서 제목 위를 덮던 것 → 문서 위쪽에 한 줄로 (겹치지 않게)
 *  백업 .bak517
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };
// 1) img_save.js
$f = '/var/www/html/cdapi/img_save.js'; $s = (string)@file_get_contents($f);
if (strpos($s, '[v517]') !== false) echo "✅ img_save.js 이미 들어가 있어요\n";
else {
  $a = "            if (isApp && isAndroid) {\n";
  $b = "            if (isApp && isAndroid && w.CodiyaSave && w.CodiyaSave.postMessage) { // [v517] 앱 v1.2.25+: 앱이 바로 갤러리에 저장 (화면 그대로)\n"
     . "                w.CodiyaSave.postMessage(JSON.stringify({ url: j.dl, name: name }));\n"
     . "                return 'mobile';\n"
     . "            }\n"
     . $a;
  if (substr_count($s, $a) !== 1) { echo "❌ img_save.js 고칠 자리를 못 찾았어요 → 안 바꿈\n"; exit(1); }
  copy($f, "$f.bak517"); file_put_contents($f, str_replace($a, $b, $s));
  @chown($f, 'www-data'); @chgrp($f, 'www-data');
  echo "✅ img_save.js 고침\n";
}
// 2) 로고 · 도장 버튼 줄
$f = '/var/www/html/my/lib/codiya.docopt.php'; $s = (string)@file_get_contents($f);
if (strpos($s, '[v517]') !== false) { echo "✅ docopt 이미 들어가 있어요\n"; }
else {
  $p = strpos($s, 'data-opt="reset"');
  $pre = $p === false ? '' : substr($s, 0, $p);
  if (!preg_match_all('/<div class=\\\\?["\']([a-zA-Z0-9_-]+)/', $pre, $m) || !$m[1]) { echo "❌ 버튼 줄 이름을 못 찾았어요 → 안 바꿈\n"; exit(1); }
  $cls = end($m[1]);
  $a = "을 눌러요</span></div>'";
  if (substr_count($s, $a) !== 1) { echo "❌ docopt 고칠 자리를 못 찾았어요 → 안 바꿈\n"; exit(1); }
  $css = '<style>/* [v517] 버튼 줄이 문서 제목을 덮지 않게 */ .'.$cls.'{position:static!important;transform:none!important;display:flex!important;flex-wrap:wrap;align-items:center;gap:6px 8px;margin:0 0 14px!important;padding:0!important;left:auto!important;top:auto!important;right:auto!important;width:auto!important;background:none!important;border:0!important}'
       . ' .'.$cls.'>span{display:block;width:100%;font-size:12.5px;color:#7A8A93;text-decoration:none!important;line-height:1.5;margin:2px 0 0}</style>';
  copy($f, "$f.bak517"); file_put_contents($f, str_replace($a, "을 눌러요</span></div>".$css."'", $s));
  if (!$lint($f)) { copy("$f.bak517", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
  @chown($f, 'www-data'); @chgrp($f, 'www-data');
  echo "✅ 로고 · 도장 버튼 줄 고침 (.$cls)\n";
}
echo "👉 견적서 화면을 새로고침하면 버튼 줄이 문서 위쪽에 한 줄로 나와요\n👉 앱에서 저장하기: 코디야 앱 v1.2.25 를 깔면 [이미지 저장] 이 화면 그대로 갤러리에 저장돼요\n";
