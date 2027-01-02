<?php
/**
 * 🔄 업데이트 넣기 (최고관리자) [v542 · v543 리드톡 추가]
 *  터미널 대신 버튼으로 코디야 서버에 업데이트 명령을 실행해요 (GitHub 에 올라간 새 업데이트를 받아 설치)
 *  · 🔄 코디야 = sudo codiya-update · 🔄 리드톡 = sudo leadtok-update
 *  · 서버 허락(sudoers): 웹서버가 이 두 명령만 인자 없이 실행 가능 (/etc/sudoers.d/codiya-web-update) · 실행 기록: data/codiya_update_log.txt
 * 위치: /var/www/html/my/update_run.php
 */
include_once('./_common.php');
if ($is_admin !== 'super') alert('최고관리자만 쓸 수 있어요.', G5_URL.'/');
$tk = get_session('cd_upd_tk'); if (!$tk) { $tk = bin2hex(random_bytes(12)); set_session('cd_upd_tk', $tk); }
$CMDS = array('codiya' => array('🔄 코디야 업데이트', '/usr/local/bin/codiya-update', 'sudo codiya-update'),
              'leadtok' => array('🔄 리드톡 업데이트', '/usr/local/bin/leadtok-update', 'sudo leadtok-update'));
$out = null; $ok = null; $which = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['tk'] ?? '') !== $tk) alert('화면을 새로고침한 뒤 다시 눌러 주세요.');
    $which = isset($CMDS[$_POST['t'] ?? '']) ? $_POST['t'] : 'codiya';
    @session_write_close(); @set_time_limit(600); @ignore_user_abort(true);
    $o = array(); $rc = 1;
    if (!is_file($CMDS[$which][1])) { $o[] = '이 서버에 '.$CMDS[$which][2].' 명령이 아직 없어요.'; }
    else exec('sudo -n '.$CMDS[$which][1].' 2>&1', $o, $rc);
    $out = implode("\n", $o); $ok = ($rc === 0);
    if (!$ok && stripos($out, 'password') !== false) $out .= "\n\n👉 버튼 실행 허락이 아직 없어요. 터미널에서 sudo codiya-update 를 한 번 넣으면 생겨요.";
    @file_put_contents(G5_DATA_PATH.'/codiya_update_log.txt', G5_TIME_YMDHIS.' '.$member['mb_id'].' '.$_SERVER['REMOTE_ADDR'].' '.$which.' '.($ok ? 'ok' : 'fail')."\n", FILE_APPEND);
}
$g5['title'] = '업데이트 넣기';
include_once(G5_PATH.'/head.php');
?>
<style>.up-box{white-space:pre-wrap;background:#F4F7F8;border:1px solid #DCE5E8;border-radius:12px;padding:14px;font:13.5px/1.6 ui-monospace,Menlo,Consolas,monospace;max-height:60vh;overflow:auto}</style>
<div class="ca-head"><div><h2 class="ca-h2">🔄 업데이트 넣기</h2><p class="ca-sub">터미널에 <b>sudo codiya-update</b> · <b>sudo leadtok-update</b> 넣는 것과 똑같아요 · GitHub 에 올라간 새 업데이트를 받아 설치해요</p></div></div>
<div class="cd-card">
    <?php foreach ($CMDS as $k => $c) { ?>
    <form method="post" style="margin-bottom:10px" onsubmit="document.querySelectorAll('.up-go').forEach(function(b){b.disabled=true;});var b=this.querySelector('button');b.textContent='⏳ 넣는 중… (1분쯤 · 창을 닫지 마세요)';">
        <input type="hidden" name="tk" value="<?php echo htmlspecialchars($tk) ?>"><input type="hidden" name="t" value="<?php echo $k ?>">
        <button class="cd-btn <?php echo $k === 'codiya' ? 'cd-btn-main' : 'cd-btn-line' ?> up-go" style="width:100%;height:52px;font-size:17px"><?php echo $c[0] ?> 넣기</button>
    </form>
    <?php } ?>
    <p style="color:#8A979E;font-size:13.5px;margin:10px 0 0">방금 올렸다고 들었는데 "새 업데이트 없음"이 나오면 5분 뒤에 다시 눌러 주세요 (GitHub 가 잠깐 예전 것을 보여줘요).</p>
    <?php if ($out !== null) { ?>
        <h3 class="ca-h3" style="margin-top:18px"><?php echo $CMDS[$which][0] ?> · <?php echo $ok ? '✅ 끝났어요' : '⚠️ 결과를 확인해 주세요' ?></h3>
        <div class="up-box"><?php echo htmlspecialchars($out) ?></div>
    <?php } ?>
</div>
<?php include_once(G5_PATH.'/tail.php');
