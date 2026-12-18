<?php
/**
 * [v509] 사이트 주소로 채우기 확인 화면: 한 쪽의 메뉴를 바꾸거나 [+ 새 메뉴]를 만들면 아래 쪽들까지 다 같은 메뉴로 바뀌던 것 →
 *        사이트에서 가져온 쪽은 그 쪽만 바뀌게 (가져온 메뉴들은 그대로) · PDF 로 채우기는 예전 그대로
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/sites/pdf.php';
$s = (string)@file_get_contents($f);
if (strpos($s, '[v509]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$a = "p.why=h.from||'';}});data.info={};}";
$b = "p.why=h.from||'';p.manual=1;}});data.info={};} /* [v509] 쪽마다 따로 */";
if (substr_count($s, $a) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 (v508 이 먼저 들어가야 해요) → 아무것도 안 바꿈\n"; exit(1); }
copy($f, $f.'.bak509'); file_put_contents($f, str_replace($a, $b, $s));
if (strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') === false) { copy($f.'.bak509', $f); echo "❌ 문법 오류 → 원래대로\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 고침 (백업 pdf.php.bak509) → 확인 화면을 새로고침(F5) 한 뒤 [처음 추천대로]를 누르면 가져온 메뉴로 돌아와요\n";
