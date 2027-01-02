<?php
/** [v541] 견적서 · 계약서 목록: 굵은 제목 옆에 받는 분(문서의 '○○ 귀하' 칸) 이름도 — 예) 광주 챔피언시티 오미선 팀장님
 *  · 목록 보이는 글자만 (저장된 문서 · 다른 화면은 그대로) · 백업 .bak541 */
echo "🖥 ".gethostname()."\n";
$f = '/var/www/html/my/doc.php'; $s = (string)@file_get_contents($f);
if ($s === '') { echo "❌ my/doc.php 없음\n"; exit(1); }
if (strpos($s, '[v541]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$a = "<b><?php echo cd_h(\$r['dc_title']) ?></b>";
$b = "<b><?php echo cd_h(\$r['dc_title']) ?><?php if (trim((string)(\$r['dc_to'] ?? '')) !== '') echo ' <span style=\"font-weight:700;color:#0A8F82\">'.cd_h(trim(\$r['dc_to'])).'</span>'; /* [v541] 받는 분 */ ?></b>";
if (substr_count($s, $a) !== 1) { echo "❌ 목록 제목 자리를 못 찾았어요 → 안 바꿈 (결과를 보내 주세요)\n"; exit(1); }
copy($f, "$f.bak541");
file_put_contents($f, str_replace($a, $b, $s));
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { copy("$f.bak541", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 견적서 목록에 받는 분 이름도 나와요 (예: 광주 챔피언시티 오미선 팀장님)\n";
