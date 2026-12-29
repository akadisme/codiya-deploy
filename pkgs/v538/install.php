<?php
/**
 * [v538] 앱(또는 로그인 유지된 브라우저)에서 그누보드 관리자(/adm/)에 들어가면
 *        "정상적으로 로그인하여 접근하시기 바랍니다" + 'XSS 공격 알림' 메일이 오던 것 고치기
 *  원인: 관리자 화면은 로그인할 때의 [IP + 브라우저 정보]로 만든 확인 값(ss_mb_key)과 지금 값을 비교해요.
 *        휴대폰은 와이파이 ↔ LTE 로 IP 가 자주 바뀌고, 앱 업데이트 때마다 브라우저 정보도 바뀌어서 어긋나요.
 *        로그인 유지 열쇠로 다시 로그인될 때는 이 값을 아예 안 만들어서 관리자 화면에서 계속 튕겼어요.
 *  고침: extend/a00_codiya_app_keep.extend.php
 *        ① 열쇠로 다시 로그인할 때 확인 값도 같이 만들기
 *        ② 관리자 화면(/adm/)을 열 때, 이 기기의 로그인 유지 열쇠(스크립트로 못 읽는 쿠키 · DB 확인)가 맞으면 확인 값을 지금 IP 로 새로 맞추기
 *           → 세션만 훔친 경우(열쇠 없음)는 지금처럼 막혀요
 *  백업: .bak538
 */
echo "🖥 ".gethostname()."\n";
if (strpos(gethostname(), '11-223') === false) { echo "❌ 코디야 서버가 아니에요 → 멈춤\n"; exit(1); }
$f = '/var/www/html/extend/a00_codiya_app_keep.extend.php';
$s = (string)@file_get_contents($f);
if ($s === '') { echo "❌ 파일이 없어요: $f\n"; exit(1); }
if (strpos($s, '[v538]') !== false) { echo "✅ 이미 들어가 있어요\n"; exit(0); }
$key = "md5(%s.(function_exists('get_real_client_ip') ? get_real_client_ip() : (\$_SERVER['REMOTE_ADDR'] ?? '')).(\$_SERVER['HTTP_USER_AGENT'] ?? ''))";
$rep = array(
    "if (function_exists('update_auth_session_token')) update_auth_session_token(\$cd_row['mb_datetime']);\n"
      => "if (function_exists('update_auth_session_token')) update_auth_session_token(\$cd_row['mb_datetime']);\n"
       . "set_session('ss_mb_key', ".sprintf($key, "\$cd_row['mb_datetime']")."); // [v538] 관리자 화면 확인 값도 같이\n",
    "if (!empty(\$member['mb_id'])) {\n"
      => "if (!empty(\$member['mb_id'])) {\n"
       . "    // [v538] 관리자 화면: 이 기기의 로그인 유지 열쇠가 맞으면 확인 값을 지금 IP · 브라우저로 새로 맞춤 (와이파이 ↔ LTE · 앱 업데이트로 튕기지 않게)\n"
       . "    if (\$cd_keep && \$cd_keep[0] === \$member['mb_id'] && !get_session('cd_la_admin') && defined('G5_ADMIN_DIR')\n"
       . "        && strpos((string)(\$_SERVER['SCRIPT_NAME'] ?? ''), '/'.G5_ADMIN_DIR.'/') !== false) {\n"
       . "        \$cd_ok = sql_fetch(\" select al_id from {\$g5['member_auto_login_table']} where mb_id = '\".sql_real_escape_string(\$cd_keep[0]).\"' and al_token = '\".hash('sha256', \$cd_keep[1]).\"' and al_expire > '\".G5_TIME_YMDHIS.\"' \", false);\n"
       . "        if (!empty(\$cd_ok['al_id'])) set_session('ss_mb_key', ".sprintf($key, "\$member['mb_datetime']").");\n"
       . "    }\n",
);
$n = $s;
foreach ($rep as $a => $b) {
    if (substr_count($n, $a) !== 1) { echo "❌ 고칠 자리를 못 찾았어요 → 아무것도 안 바꿈 (".substr(str_replace("\n", ' ', $a), 0, 50)."…)\n"; exit(1); }
    $n = str_replace($a, $b, $n);
}
copy($f, $f.'.bak538');
file_put_contents($f, $n);
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { copy($f.'.bak538', $f); echo "❌ 문법 오류 → 원래대로 되돌림\n"; exit(1); }
@chown($f, 'www-data'); @chgrp($f, 'www-data'); @chmod($f, 0644);
// 관리자 화면 확인 방식이 예상과 같은지 (읽기만)
$al = (string)@file_get_contents('/var/www/html/'.(is_dir('/var/www/html/adm') ? 'adm' : 'admin').'/admin.lib.php');
echo strpos($al, 'ss_mb_key') !== false ? "✅ 관리자 화면 확인 방식 맞음 (ss_mb_key)\n" : "⚠️ 관리자 화면 확인 방식이 달라요 → 결과 화면을 보내 주세요\n";
echo "✅ 고쳤어요 · 앱에서 [로그아웃] → 다시 로그인 한 번 하고 관리자 메뉴를 눌러 보세요\n";
