<?php
/**
 * [v513] 소재제작(sites/adm/sozai.php) 페이지마다 사진 올리기 — 🔖 참고 · 🏁 완성 · 📋 복사 · ⬇ 받기
 *  · 새 파일: sites/adm/sozai_img.lib.php · 고치는 곳: sites/adm/sozai.php (사진 칸 · 올리기 · 지울 때 사진도) · 백업 .bak513
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$D = '/var/www/html/sites/adm'; $f = $D.'/sozai.php';
$s = (string)@file_get_contents($f); if ($s === '') { echo "❌ sozai.php 가 없어요\n"; exit(1); }
$lint = function ($x) { return strpos((string)shell_exec('php -l '.escapeshellarg($x).' 2>&1'), 'No syntax errors') !== false; };
$lib = $D.'/sozai_img.lib.php'; if (is_file($lib)) copy($lib, $lib.'.bak513');
copy(__DIR__.'/files/sites/adm/sozai_img.lib.php', $lib);
if (!$lint($lib)) { echo "❌ sozai_img.lib.php 문법 오류 → 멈춤\n"; exit(1); }
@chown($lib, 'www-data'); @chgrp($lib, 'www-data'); @chmod($lib, 0644);
if (strpos($s, '[v513]') !== false) { echo "✅ 이미 들어가 있어요 (사진 기능 파일만 새로 넣음)\n"; exit(0); }
$E = array(
  array("\$db = G5_DATA_PATH.'/codiya_sozai.json';\n", "\$db = G5_DATA_PATH.'/codiya_sozai.json';\ninclude_once(__DIR__.'/sozai_img.lib.php'); // [v513] 사진\nif (isset(\$_GET['img'])) szi_serve(); // [v513]\n"),
  array("    if (\$act === 'save') {\n", "    if (strpos(\$act, 'img_') === 0) szi_handle(\$act, \$id, \$list, \$db); // [v513] 사진 올리기 · 지우기 · 참고↔완성\n    if (\$act === 'save') {\n"),
  array("        \$list = array_values(array_filter(\$list, function (\$x) use (\$id) { return \$x['id'] !== \$id; }));\n", "        \$list = array_values(array_filter(\$list, function (\$x) use (\$id) { return \$x['id'] !== \$id; }));\n        szi_rmdir(\$id); // [v513] 그 페이지 사진도 지우기\n"),
  array("    </div>\n    <?php return ob_get_clean();\n}\n/** 분류 하나", "    <?php echo szi_box(\$x, \$h); /* [v513] 사진 칸 */ ?>\n    </div>\n    <?php return ob_get_clean();\n}\n/** 분류 하나"),
  array("<?php include_once(dirname(__DIR__).'/tail.php');", "<?php echo szi_assets(\$tk, \$self); /* [v513] */ ?>\n<?php include_once(dirname(__DIR__).'/tail.php');"),
);
$n = $s;
foreach ($E as $e) { if (substr_count($n, $e[0]) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 → sozai.php 안 바꿈\n   ".mb_substr(str_replace("\n", ' ', trim($e[0])), 0, 70)."\n"; exit(1); } $n = str_replace($e[0], $e[1], $n); }
copy($f, $f.'.bak513'); file_put_contents($f, $n);
if (!$lint($f)) { copy($f.'.bak513', $f); echo "❌ 문법 오류 → 원래대로\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 소재제작에 사진 칸을 넣었어요 (백업 sozai.php.bak513)\n👉 codiya.kr/sites/adm/sozai.php 새로고침 → 페이지마다 '🖼 사진' 칸\n";
