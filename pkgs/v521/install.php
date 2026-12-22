<?php
/**
 * [v521] LMS 타겟문자 페이지 (codiya.kr/lms/)
 *  · 새 칸: 대표 채널(카드사 · 통신사 …) · 업종별 정밀 타겟 설계(분양 · 보험 · 수입차 …) · 제휴 채널 로고 모음
 *  · 상담 폼: 발송 건수 · 예상 광고비 빼고 '광고 상품' 고르기 (여러 개) · 단가표 칸 뺌 · 알림톡에 고른 상품이 들어가요
 *  · [✏️ 수정]에서 광고 상품 · 채널 · 업종 · 로고를 한 줄씩 추가 · 고치기 · 지우기
 *  · 광고대행 메뉴: 분양타겟문자 → LMS 타겟문자 (/target/ 페이지는 그대로 남겨 둬요)
 *  백업 .bak521
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$lint = function ($f) { return strpos((string)shell_exec('php -l '.escapeshellarg($f).' 2>&1'), 'No syntax errors') !== false; };
$R = '/var/www/html';
// 1) LMS 페이지 (12월 17일 받은 파일을 고친 것 · 그 뒤에 바뀌었으면 멈춤)
$f = "$R/lms/index.php"; $cur = (string)@file_get_contents($f);
if (strpos($cur, '[v521]') !== false) echo "✅ LMS 페이지 이미 들어가 있어요\n";
else {
  if (md5($cur) !== 'b2143198245b3dc5724a17f7139f889b') { echo "❌ LMS 페이지가 그 사이 바뀌었어요 → 안 바꿈 (이 화면을 캡처해 알려 주세요)\n"; exit(1); }
  copy($f, "$f.bak521"); copy(__DIR__.'/files/lms/index.php', $f);
  if (!$lint($f)) { copy("$f.bak521", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
  @chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
  echo "✅ LMS 페이지 고침 (백업 index.php.bak521)\n";
}
// 2) 로고 18개 → data/mklms/
$d = "$R/data/mklms"; if (!is_dir($d)) @mkdir($d, 0755, true);
$n = 0; foreach (glob(__DIR__.'/files/data/mklms/*.png') as $p) { $t = $d.'/'.basename($p); if (!is_file($t)) { copy($p, $t); @chown($t, 'www-data'); @chgrp($t, 'www-data'); $n++; } }
echo "✅ 제휴 채널 로고 ".$n."개 넣음\n";
// 3) 광고대행 메뉴
$m = "$R/theme/codiya/top_menu.php"; $s = (string)@file_get_contents($m);
$a = "    array('/target/', '📨', '분양타겟문자'),\n";
if (strpos($s, "'/lms/'") !== false) echo "✅ 메뉴 이미 들어가 있어요\n";
elseif (substr_count($s, $a) === 1) {
  copy($m, "$m.bak521"); file_put_contents($m, str_replace($a, "    array('/lms/', '📨', 'LMS 타겟문자'), // [v521] 분양타겟문자(/target/) 대신 · /target/ 페이지는 남겨 둠\n", $s));
  if (!$lint($m)) { copy("$m.bak521", $m); echo "❌ 메뉴 문법 오류 → 되돌림\n"; } else echo "✅ 광고대행 메뉴: 분양타겟문자 → LMS 타겟문자\n";
} else echo "⚠️ 메뉴 자리를 못 찾아 건너뜀\n";
// 저장해 둔 글 중 가격 · 건수 이야기가 남은 칸 알려 주기
$sv = json_decode((string)@file_get_contents("$R/data/codiya_lms_page.json"), true);
if (is_array($sv)) foreach (array('hero_tags' => '맨 위 · 작은 칩', 'form_sub' => '상담 신청 · 설명', 'hero_title' => '맨 위 · 큰 제목', 'hero_sub' => '맨 위 · 설명') as $k => $lb)
  if (!empty($sv[$k]) && preg_match('/100원|건수|광고비|계산/u', $sv[$k])) echo "ℹ️ [✏️ 수정] '$lb' 칸에 가격 · 건수 글이 남아 있어요 → 그 칸을 비우고 저장하면 새 글로 바뀌어요\n";
echo "👉 codiya.kr/lms/ 새로고침\n";
