<?php
/** [v515] v514 시험(카카오용 canonical)이 채널에서 효과가 없어서 원래대로 — 시험 파일만 빼요 */
echo "🖥 ".gethostname()."\n";
if (!is_dir('/var/www/manager/data/seo')) { echo "❌ vvc 서버가 아니에요 → 멈춤\n"; exit(1); }
$n = 0; foreach (glob('/var/www/*/extend/cd_kakao_canon.extend.php') ?: array() as $f) { if (@unlink($f)) { $n++; echo "🗑 $f\n"; } }
echo "✅ 원래대로 (".$n."개 뺌)\n";
