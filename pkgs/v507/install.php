<?php
/**
 * [v507] PC·노트북 브라우저도 [로그아웃]을 누르기 전까지 로그인 유지
 *  · 앱에만 있던 '로그인 열쇠(10년)'를 브라우저에도 똑같이 적용 (extend/a00_codiya_app_keep.extend.php)
 *  · 2차인증(휴대폰 확인)을 마친 뒤에만 열쇠를 만들어요
 *  · 관리자가 회원 아이디로 보는 중(로그인 대신하기)에는 열쇠를 바꾸지 않아요
 *  · 백업: .bak507
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/extend/a00_codiya_app_keep.extend.php';
if (!is_file($f)) { echo "❌ 파일이 없어요: $f\n"; exit(1); }
$s = file_get_contents($f);
if (strpos($s, '[v507]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }

$rep = array(
  "if (empty(\$_SERVER['HTTP_USER_AGENT']) || stripos(\$_SERVER['HTTP_USER_AGENT'], 'CodiyaApp') === false) return;"
  => "// [v507] PC·휴대폰 브라우저도 [로그아웃] 전까지 로그인 유지 (예전: 앱에서만)",

  "if (!empty(\$member['mb_id'])) {\n    if (!\$cd_keep || \$cd_keep[0] !== \$member['mb_id']) {"
  => "if (!empty(\$member['mb_id'])) {\n"
   . "    if (get_session('cd_la_admin')) return; // [v507] 관리자가 회원으로 보는 중엔 열쇠 그대로\n"
   . "    if (is_file(G5_PATH.'/auth2/config.php')) { // [v507] 2차인증을 마친 뒤에만 열쇠 만들기\n"
   . "        include_once(G5_PATH.'/auth2/config.php');\n"
   . "        if (!empty(\$A2['use']) && get_session('ss_a2_ok') !== \$member['mb_id']) return;\n"
   . "    }\n"
   . "    if (!\$cd_keep || \$cd_keep[0] !== \$member['mb_id']) {",
);
$n = $s;
foreach ($rep as $a => $b) {
  if (substr_count($n, $a) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 → 아무것도 안 바꿈\n   (".substr(str_replace("\n",' ',$a),0,60)."…)\n"; exit(1); }
  $n = str_replace($a, $b, $n);
}
copy($f, $f.'.bak507');
file_put_contents($f, $n);
$l = (string)shell_exec('php -l '.escapeshellarg($f).' 2>&1');
if (strpos($l, 'No syntax errors') === false) { copy($f.'.bak507', $f); echo "❌ 문법 오류 → 원래대로 되돌림\n$l\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
echo "✅ 브라우저 로그인 유지 적용 (백업: a00_codiya_app_keep.extend.php.bak507)\n";
echo "👉 노트북에서 한 번만 다시 로그인하면, 그다음부터는 [로그아웃]을 누르기 전까지 유지돼요\n";
