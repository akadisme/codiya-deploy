<?php
/**
 * [v516] hs-top-header 위쪽 왼쪽 · 오른쪽 그림 링크가 화면에 안 나오던 것 고침
 *  · 설정 화면은 링크를 left_link / right_link 로 저장하는데 화면(widget.php)은 left_image_link 만 읽어서 링크가 빠졌어요
 *  · 이제 두 이름 다 읽어요 · [새창] 이면 새 창으로 (전화 tel: 은 새 창 없이)
 *  · 코디야 홈피 전체(/var/www/cdy*) + 템플릿(tplcodiya · 템플릿 저장본) · vvc 홈피는 안 건드려요 · 백업 .bak516
 */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$W = '/thema/Basic/widget/top-header/widget.php';
$list = array_merge(glob('/var/www/cdy*'.$W) ?: array(), array('/var/www/tplcodiya'.$W, '/var/www/manager/tpl-codiya/www'.$W));
$fix = function ($s, $side) {
  $k = $side.'_image_link';
  $s = preg_replace(
    '#<\?php\s+echo\s+\(\$wset\[\''.$k.'\'\]\s*\?\s*sprintf\(\'<a href="%s">\',\s*\$wset\[\''.$k.'\'\]\)\s*:\s*\'\'\);\s*\?>#',
    '<?php $cd_'.$side.' = trim((string)(($wset[\''.$k.'\'] ?? \'\') ?: ($wset[\''.$side.'_link\'] ?? \'\'))); $cd_'.$side.'_t = (string)(($wset[\''.$side.'_image_target\'] ?? \'\') ?: ($wset[\''.$side.'_target\'] ?? \'\')); echo ($cd_'.$side.' !== \'\' ? sprintf(\'<a href="%s"%s>\', $cd_'.$side.', ($cd_'.$side.'_t !== \'\' && $cd_'.$side.'_t !== \'_self\' && stripos($cd_'.$side.', \'tel:\') !== 0) ? \' target="\'.$cd_'.$side.'_t.\'" rel="noopener"\' : \'\') : \'\'); /* [v516] */ ?>',
    $s, 1, $c1);
  $s = preg_replace('#<\?php\s+echo\s+\(\$wset\[\''.$k.'\'\]\s*\?\s*\'</a>\'\s*:\s*\'\'\);\s*\?>#', '<?php echo ($cd_'.$side.' !== \'\' ? \'</a>\' : \'\'); ?>', $s, 1, $c2);
  return array($s, $c1 + $c2);
};
$ok = 0; $skip = 0;
foreach ($list as $f) {
  if (!is_file($f)) continue;
  $s = file_get_contents($f);
  if (strpos($s, '[v516]') !== false) { $ok++; continue; }
  list($n1, $a) = $fix($s, 'left'); list($n2, $b) = $fix($n1, 'right');
  if ($a + $b === 0) { $skip++; echo "ℹ️ 모양이 달라 건너뜀: $f\n"; continue; }
  copy($f, "$f.bak516"); file_put_contents($f, $n2);
  if (strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') === false) { copy("$f.bak516", $f); echo "❌ 문법 오류 → 되돌림: $f\n"; continue; }
  @chown($f, 'www-data'); @chgrp($f, 'www-data'); $ok++;
}
echo "✅ ".$ok."곳 고침 (건너뜀 $skip)\n";
// 확인: 옆커폰성지영어교육도시점
$st = (string)@file_get_contents('/var/www/cdy9d0bk6jtsm4sb62fgn7a97rs1civgtrs8wo/thema/Basic/widget/top-header/widget.setup.php');
preg_match_all('/wset\[((left|right)_[a-z_]*)\]/', $st, $mm); echo "ℹ️ 설정 화면이 저장하는 칸: ".implode(', ', array_unique($mm[1]))."\n";
$h = (string)shell_exec('curl -sL -m 15 -A "Mozilla/5.0 (Windows NT 10.0) Chrome/120" https://xn--9d0bk6jtsm4sb62fgn7a97rs1civgtrs8wo.codiya.kr/');
echo "🔎 옆커폰성지 화면에 ictmarket 링크: ".(strpos($h, 'ictmarket') !== false ? '✅ 나옴' : '❌ 아직 없음')."\n";
