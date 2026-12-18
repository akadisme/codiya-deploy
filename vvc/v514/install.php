<?php
/** [v514] 카카오 채널 미리보기 한글 주소 — 시험으로 보령엘리체헤리티지 한 곳에만 */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$sites = array('cdy2n2bo0aa174ag5orvffvf32omog');
foreach ($sites as $s) {
  $d = '/var/www/'.$s.'/extend'; if (!is_dir($d)) { echo "❌ $s 없음\n"; continue; }
  $t = $d.'/cd_kakao_canon.extend.php'; copy(__DIR__.'/cd_kakao_canon.extend.php', $t);
  if (strpos((string)shell_exec('php -l '.escapeshellarg($t).' 2>&1'), 'No syntax errors') === false) { unlink($t); echo "❌ 문법 오류 → 뺌\n"; exit(1); }
  @chown($t, 'www-data'); @chgrp($t, 'www-data'); @chmod($t, 0644);
  $host = 'xn--'.substr($s, 3).'.codiya.kr';
  $k = (string)shell_exec('curl -sL -m 15 -A "kakaotalk-scrap/1.0" '.escapeshellarg('https://'.$host.'/').' | grep -o -i "<link[^>]*canonical[^>]*>"');
  $p = (string)shell_exec('curl -sL -m 15 -A "Mozilla/5.0" '.escapeshellarg('https://'.$host.'/').' | grep -o -i "<link[^>]*canonical[^>]*>"');
  echo "✅ $s 넣음\n   카카오가 볼 때: ".trim($k)."\n   사람·검색이 볼 때: ".trim($p)."\n";
}
echo "👉 카카오톡 채널에 https://보령엘리체헤리티지.codiya.kr/?c=1 로 보내서 확인해 주세요 (?c=1 은 카카오가 새로 읽게)\n";
