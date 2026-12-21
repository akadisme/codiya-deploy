<?php
/**
 * 🎬 영상 만들기 (최고관리자) [v520]
 *  영상 올리기 → 영상 서버가 가로 영상(16:9) + 쇼츠(9:16 · 59초) + 썸네일 2장 + 유튜브 글을 한 번에 만들어요
 *  목소리: 원래 목소리 + 자동 자막 / AI 성우 + 대본 자막 / 자막 없음 · 제목 · 대표번호 띠 · 표지 · 끝 화면 · 배경음악
 *  영상 서버 연결: data/codiya_video.json (영상 서버 설치 끝에 나오는 'sudo codiya-video-link …' 한 줄로 저장)
 * 위치: /var/www/html/my/video.php
 */
include_once('./_common.php');
if ($is_admin !== 'super') alert('최고관리자만 볼 수 있어요.', G5_URL.'/');

$CF = G5_DATA_PATH.'/codiya_video.json';
$JF = G5_DATA_PATH.'/codiya_video_jobs.json';
$cf = is_file($CF) ? json_decode((string)file_get_contents($CF), true) : null;
function cdv_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cdv_jobs() { global $JF; $j = is_file($JF) ? json_decode((string)file_get_contents($JF), true) : array(); return is_array($j) ? $j : array(); }
function cdv_save_jobs($j) { global $JF; file_put_contents($JF, json_encode(array_values($j), JSON_UNESCAPED_UNICODE)); }
function cdv_out($a) { while (ob_get_level()) @ob_end_clean(); header('Content-Type: application/json; charset=utf-8'); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
/** 영상 서버 부르기 */
function cdv_call($path, $q = array(), $body = null, $timeout = 60)
{
    global $cf;
    if (!$cf || empty($cf['url'])) return array(null, '영상 서버가 아직 연결되지 않았어요');
    $ch = curl_init(rtrim($cf['url'], '/').$path.($q ? '?'.http_build_query($q) : ''));
    $o = array(CURLOPT_RETURNTRANSFER => 1, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => $timeout, CURLOPT_HTTPHEADER => array('X-Token: '.$cf['token'], 'Content-Type: application/octet-stream'));
    if ($body !== null) { $o[CURLOPT_POST] = 1; $o[CURLOPT_POSTFIELDS] = $body; }
    curl_setopt_array($ch, $o);
    $r = curl_exec($ch); $e = curl_error($ch); curl_close($ch);
    if ($e) return array(null, '영상 서버에 연결이 안 돼요 ('.$e.')');
    $j = json_decode((string)$r, true);
    if (!is_array($j)) return array(null, '영상 서버 답이 이상해요');
    if (empty($j['ok'])) return array(null, $j['msg'] ?? '영상 서버에서 거절했어요');
    return array($j, '');
}
$tk = get_session('cdv_tk'); if (!$tk) { $tk = bin2hex(random_bytes(12)); set_session('cdv_tk', $tk); }
$act = isset($_REQUEST['act']) ? preg_replace('/[^a-z_]/', '', $_REQUEST['act']) : '';
$job = isset($_REQUEST['job']) ? preg_replace('/[^a-z0-9]/', '', $_REQUEST['job']) : '';

// 결과 파일 보기 · 받기 (영상 서버에서 그대로 흘려보내기)
if ($act === 'file') {
    $name = preg_replace('/[^a-z0-9_.]/', '', (string)($_GET['name'] ?? ''));
    if (!$cf || $job === '' || $name === '') exit;
    @session_write_close(); while (ob_get_level()) @ob_end_clean();
    $types = array('mp4' => 'video/mp4', 'jpg' => 'image/jpeg', 'txt' => 'text/plain; charset=utf-8', 'json' => 'application/json');
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    header('Content-Type: '.($types[$ext] ?? 'application/octet-stream'));
    if (!empty($_GET['dl'])) { $t = ''; foreach (cdv_jobs() as $x) if ($x['job'] === $job) $t = $x['title']; header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode(($t !== '' ? preg_replace('/[\\\\\/:*?"<>|\s]+/u', '_', $t).'_' : '').$name)); }
    $ch = curl_init(rtrim($cf['url'], '/').'/file?'.http_build_query(array('job' => $job, 'name' => $name)));
    curl_setopt_array($ch, array(CURLOPT_HTTPHEADER => array('X-Token: '.$cf['token']), CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 0,
        CURLOPT_WRITEFUNCTION => function ($c, $d) { echo $d; @flush(); return strlen($d); }));
    curl_exec($ch); curl_close($ch); exit;
}
if ($act !== '') {
    if (($_REQUEST['tk'] ?? '') !== $tk) cdv_out(array('ok' => false, 'msg' => '화면을 새로고침한 뒤 다시 해 주세요.'));
    @session_write_close();
    if ($act === 'new') { // 작업 번호 만들기
        $job = bin2hex(random_bytes(8));
        cdv_out(array('ok' => true, 'job' => $job));
    }
    if ($job === '') cdv_out(array('ok' => false, 'msg' => '작업 번호가 없어요'));
    if ($act === 'up') { // 조각 올리기
        $data = (string)file_get_contents($_FILES['c']['tmp_name'] ?? '');
        list($r, $e) = cdv_call('/upload', array('job' => $job, 'kind' => ($_POST['kind'] ?? '') === 'bgm' ? 'bgm' : 'clip', 'n' => (int)($_POST['n'] ?? 0), 'seq' => (int)($_POST['seq'] ?? 0)), $data, 120);
        cdv_out($r ? array('ok' => true) : array('ok' => false, 'msg' => $e));
    }
    if ($act === 'start') {
        $o = json_decode((string)($_POST['opts'] ?? '{}'), true); if (!is_array($o)) $o = array();
        list($r, $e) = cdv_call('/start', array('job' => $job), json_encode($o, JSON_UNESCAPED_UNICODE));
        if (!$r) cdv_out(array('ok' => false, 'msg' => $e));
        $all = cdv_jobs(); array_unshift($all, array('job' => $job, 'title' => (string)($o['title'] ?? ''), 'voice' => (string)($o['voice'] ?? ''), 'at' => G5_TIME_YMDHIS, 'names' => (string)($_POST['names'] ?? '')));
        cdv_save_jobs(array_slice($all, 0, 60));
        cdv_out(array('ok' => true));
    }
    if ($act === 'status') { list($r, $e) = cdv_call('/status', array('job' => $job)); cdv_out($r ? array('ok' => true, 'job' => $r['job']) : array('ok' => false, 'msg' => $e)); }
    if ($act === 'rerender') {
        $subs = json_decode((string)($_POST['subs'] ?? '[]'), true);
        list($r, $e) = cdv_call('/rerender', array('job' => $job), json_encode(array('subs' => is_array($subs) ? $subs : array()), JSON_UNESCAPED_UNICODE));
        cdv_out($r ? array('ok' => true) : array('ok' => false, 'msg' => $e));
    }
    if ($act === 'del') {
        cdv_call('/delete', array('job' => $job), '');
        cdv_save_jobs(array_filter(cdv_jobs(), function ($x) use ($job) { return $x['job'] !== $job; }));
        cdv_out(array('ok' => true));
    }
    cdv_out(array('ok' => false, 'msg' => 'bad'));
}

list($ping, $pe) = $cf ? cdv_call('/ping', array(), null, 8) : array(null, '');
list($vo) = $ping ? cdv_call('/voices', array(), null, 8) : array(null);
$voices = $vo['voices'] ?? array(array('id' => 'ko-KR-SunHiNeural', 'name' => '선히 (여 · 밝은)'), array('id' => 'ko-KR-InJoonNeural', 'name' => '인준 (남 · 차분한)'));
$jobs = cdv_jobs();
$g5['title'] = '영상 만들기';
include_once(G5_PATH.'/head.php');
?>
<style>
.cdv .cd-card{margin-bottom:16px}
.cdv-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 18px}
.cdv-grid label{display:block;font-weight:700;font-size:14px;color:#3B4850}
.cdv-grid label small{font-weight:400;color:#8A979E}
.cdv-full{grid-column:1/-1}
.cdv-vs{display:flex;gap:8px;flex-wrap:wrap;margin-top:6px}
.cdv-vs label{flex:1;min-width:180px;border:2px solid #DCE5E8;border-radius:12px;padding:12px 14px;cursor:pointer;font-weight:700;background:#fff}
.cdv-vs label small{display:block;font-weight:400;margin-top:3px}
.cdv-vs input{display:none}
.cdv-vs label.on{border-color:#0AA394;background:#EEF9F7}
.cdv-sw{display:inline-flex;align-items:center;gap:10px;cursor:pointer;font-weight:700;margin-right:20px}
.cdv-sw input{display:none}
.cdv-sw i{width:44px;height:24px;border-radius:99px;background:#CBD5DA;position:relative;transition:.15s;flex:none}
.cdv-sw i:after{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:.15s}
.cdv-sw input:checked+i{background:#0AA394}
.cdv-sw input:checked+i:after{left:23px}
.cdv-drop{border:2px dashed #9FD8D1;border-radius:14px;padding:22px;text-align:center;background:#F4FBFA;cursor:pointer}
.cdv-drop.on{background:#E3F6F3}
.cdv-files{margin-top:8px;font-size:14px;color:#3B4850}
.cdv-bar{height:10px;border-radius:99px;background:#E6ECEF;overflow:hidden;margin:8px 0}
.cdv-bar b{display:block;height:100%;background:#0AA394;width:0;transition:width .3s}
.cdv-job{border:1px solid #E1E8EB;border-radius:14px;padding:14px 16px;margin-bottom:12px;background:#fff}
.cdv-job h4{margin:0 0 4px;font-size:17px}
.cdv-res{display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-top:10px}
.cdv-res video{width:100%;border-radius:10px;background:#1F3A5F}
.cdv-res img{width:100%;border-radius:10px;border:1px solid #E1E8EB}
.cdv-btns{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.cdv-btns .cd-btn{height:36px;font-size:14px}
.cdv-subs textarea{width:100%;min-height:180px;font-size:14px;line-height:1.6;padding:10px;border:1px solid #DCE5E8;border-radius:10px}
.cdv-err{color:#C62828;font-weight:700}
@media(max-width:760px){.cdv-grid,.cdv-res{grid-template-columns:1fr}}
</style>
<div class="cdv">
<div class="ca-head"><div><h2 class="ca-h2">🎬 영상 만들기</h2><p class="ca-sub">영상을 올리면 가로 영상 + 쇼츠 + 썸네일 + 유튜브 글을 한 번에 만들어요</p></div></div>

<div class="cd-card">
<?php if (!$cf) { ?>
    <b class="cdv-err">⚠️ 영상 서버가 아직 연결되지 않았어요.</b>
    <p>① 영상 서버(새 인스턴스)에 설치 명령을 넣고 ② 설치 끝에 나오는 <b>sudo codiya-video-link …</b> 한 줄을 <b>코디야 서버</b> 터미널에 넣으면 연결돼요.</p>
<?php } elseif (!$ping) { ?>
    <b class="cdv-err">❌ 영상 서버에 연결이 안 돼요.</b> <span><?php echo cdv_h($pe) ?></span>
    <p>영상 서버가 켜져 있는지, 라이트세일 방화벽에서 포트 8090 이 코디야 서버에 열려 있는지 확인해 주세요.</p>
<?php } else { ?>
    ✅ 영상 서버 연결됨 · 메모리 <?php echo number_format((int)$ping['ram_mb']) ?>MB · 자막 모델 <?php echo cdv_h($ping['model']) ?> · 남은 공간 <?php echo cdv_h($ping['free_gb']) ?>GB · 만드는 중 <?php echo (int)$ping['busy'] ?>개
<?php } ?>
</div>

<div class="cd-card" id="cdvNew">
    <h3 class="ca-h3">새 영상 만들기</h3>
    <div class="cdv-grid">
        <div class="cdv-full"><div class="cdv-drop" id="cdvDrop">🎥 <b>영상 파일을 끌어다 놓거나 눌러서 고르세요</b><br><small>여러 개를 고르면 고른 순서대로 이어 붙여요 · 휴대폰 세로 영상도 돼요</small><input type="file" id="cdvFiles" accept="video/*" multiple hidden></div><div class="cdv-files" id="cdvList"></div></div>
        <label>제목 <small>(영상 위쪽 · 썸네일 큰 글자)</small><input class="ca-input" id="o_title" placeholder="예) 보령 엘리체 헤리티지"></label>
        <label>둘째 줄 <small>(썸네일 · 끝 화면)</small><input class="ca-input" id="o_sub" value="분양가 · 모델하우스 안내"></label>
        <label>대표번호 <small>(아래쪽 띠 · 썸네일)</small><input class="ca-input" id="o_phone" value="1688-8559"></label>
        <label>띠 색 <small>(제목 · 대표번호 띠)</small><input class="ca-input" id="o_color" type="color" value="#1F3A5F" style="height:44px;padding:4px"></label>
        <div class="cdv-full"><b>목소리 · 자막</b>
            <div class="cdv-vs" id="cdvVoice">
                <label class="on"><input type="radio" name="vo" value="orig" checked>🎙 원래 목소리 + 자동 자막<small>찍을 때 한 말을 글자로 바꿔 자막으로 넣어요</small></label>
                <label><input type="radio" name="vo" value="tts">🤖 AI 성우 + 대본 자막<small>적은 대본을 AI 성우가 읽고, 그 글이 자막이 돼요</small></label>
                <label><input type="radio" name="vo" value="none">🔇 자막 없이<small>원래 소리 그대로 · 제목 · 대표번호만</small></label>
            </div>
        </div>
        <div class="cdv-full" id="cdvTts" style="display:none">
            <div class="cdv-grid">
                <label>AI 성우<select class="ca-input" id="o_tv"><?php foreach ($voices as $v) echo '<option value="'.cdv_h($v['id']).'">'.cdv_h($v['name']).'</option>'; ?></select></label>
                <label>말 빠르기<select class="ca-input" id="o_rate"><option value="-10%">조금 천천히</option><option value="+0%" selected>보통</option><option value="+10%">조금 빠르게</option><option value="+20%">빠르게</option></select></label>
                <label class="cdv-full">대본 <small>(한 줄에 한 문장 · 줄마다 자막 한 장면)</small><textarea class="ca-input" id="o_script" rows="7" style="height:auto;padding:10px" placeholder="보령 엘리체 헤리티지, 677세대 프리미엄 아파트를 소개해 드릴게요.&#10;단지 바로 앞에 초등학교가 있는 편리한 학세권이에요.&#10;상담과 방문 예약은 대표번호로 연락 주세요."></textarea></label>
                <label>원래 영상 소리 <small>(AI 성우 뒤에 작게)</small><select class="ca-input" id="o_ov"><option value="0">끄기</option><option value="0.15" selected>작게</option><option value="0.35">조금</option></select></label>
            </div>
        </div>
        <label>앞 자르기 <small>(초)</small><input class="ca-input" id="o_ts" type="number" min="0" step="0.5" value="0"></label>
        <label>뒤 자르기 <small>(초)</small><input class="ca-input" id="o_te" type="number" min="0" step="0.5" value="0"></label>
        <label>배경음악 <small>(선택 · mp3 · 저작권 없는 음악만)</small><input class="ca-input" id="o_bgm" type="file" accept="audio/*" style="padding:8px"></label>
        <div style="padding-top:24px"><label class="cdv-sw"><input type="checkbox" id="o_intro" checked><i></i>표지 화면</label><label class="cdv-sw"><input type="checkbox" id="o_outro" checked><i></i>끝 화면 (상담 문의)</label></div>
    </div>
    <div id="cdvProg" style="display:none;margin-top:14px"><div class="cdv-bar"><b id="cdvBar"></b></div><span id="cdvTxt"></span></div>
    <button class="cd-btn cd-btn-main" id="cdvGo" style="margin-top:16px;width:100%;height:48px;font-size:17px" <?php echo $ping ? '' : 'disabled' ?>>🎬 가로 영상 + 쇼츠 만들기</button>
</div>

<div class="cd-card">
    <h3 class="ca-h3">만든 영상 <small style="font-weight:400;color:#8A979E">(영상 서버에 7일 동안 보관해요 · 받아 두세요)</small></h3>
    <div id="cdvJobs"><?php if (!$jobs) echo '<p style="color:#8A979E">아직 만든 영상이 없어요.</p>'; foreach ($jobs as $j) { ?>
        <div class="cdv-job" data-job="<?php echo cdv_h($j['job']) ?>"><h4><?php echo cdv_h($j['title'] ?: '(제목 없음)') ?></h4><small style="color:#8A979E"><?php echo cdv_h($j['at']) ?> · <?php echo cdv_h(array('orig' => '원래 목소리', 'tts' => 'AI 성우', 'none' => '자막 없음')[$j['voice']] ?? '') ?></small><div class="cdv-st">불러오는 중…</div></div>
    <?php } ?></div>
</div>
</div>
<script>
(function(){
var TK=<?php echo json_encode($tk) ?>,SELF='video.php',CH=4*1024*1024,$=function(i){return document.getElementById(i);};
var files=[];
function post(o,blob){var fd=new FormData();fd.append('tk',TK);for(var k in o)fd.append(k,o[k]);if(blob)fd.append('c',blob,'c');return fetch(SELF,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function list(){$('cdvList').innerHTML=files.map(function(f,i){return (i+1)+'. '+f.name+' <small>('+(f.size/1048576).toFixed(1)+'MB)</small> <a href="#" data-x="'+i+'" style="color:#C62828">✕</a>';}).join('<br>');}
$('cdvList').addEventListener('click',function(e){var x=e.target.dataset.x;if(x!==undefined){e.preventDefault();files.splice(+x,1);list();}});
$('cdvDrop').addEventListener('click',function(){$('cdvFiles').click();});
$('cdvFiles').addEventListener('change',function(){files=files.concat([].slice.call(this.files));this.value='';list();});
['dragenter','dragover'].forEach(function(e){$('cdvDrop').addEventListener(e,function(ev){ev.preventDefault();this.classList.add('on');});});
['dragleave','drop'].forEach(function(e){$('cdvDrop').addEventListener(e,function(ev){ev.preventDefault();this.classList.remove('on');});});
$('cdvDrop').addEventListener('drop',function(ev){files=files.concat([].slice.call(ev.dataTransfer.files).filter(function(f){return /^video\//.test(f.type);}));list();});
document.querySelectorAll('#cdvVoice input').forEach(function(r){r.addEventListener('change',function(){document.querySelectorAll('#cdvVoice label').forEach(function(l){l.classList.toggle('on',l.querySelector('input').checked);});$('cdvTts').style.display=this.value==='tts'?'':'none';});});
function prog(p,t){$('cdvProg').style.display='';$('cdvBar').style.width=p+'%';$('cdvTxt').textContent=t;}
function sendFile(job,f,kind,n,base,span){
  var seq=0,total=Math.ceil(f.size/CH)||1;
  function next(){var b=f.slice(seq*CH,(seq+1)*CH);return post({act:'up',job:job,kind:kind,n:n,seq:seq},b).then(function(j){if(!j.ok)throw new Error(j.msg||'올리지 못했어요');seq++;prog(Math.round(base+span*seq/total),'⏫ 올리는 중… '+f.name+' ('+Math.round(100*seq/total)+'%)');if(seq<total)return next();});}
  return next();
}
$('cdvGo').addEventListener('click',function(){
  if(!files.length){alert('영상 파일을 골라 주세요.');return;}
  var vo=document.querySelector('#cdvVoice input:checked').value;
  if(vo==='tts'&&!$('o_script').value.trim()){alert('AI 성우 대본을 적어 주세요.');return;}
  var opts={title:$('o_title').value.trim(),sub_title:$('o_sub').value.trim(),phone:$('o_phone').value.trim(),color:$('o_color').value,voice:vo,script:$('o_script').value,tts_voice:$('o_tv').value,tts_rate:$('o_rate').value,orig_vol:+$('o_ov').value,trim_start:+$('o_ts').value||0,trim_end:+$('o_te').value||0,intro:$('o_intro').checked,outro:$('o_outro').checked};
  if(vo!=='tts')delete opts.orig_vol;
  var btn=this;btn.disabled=true;var job,bgm=$('o_bgm').files[0];
  post({act:'new'}).then(function(j){if(!j.ok)throw new Error(j.msg);job=j.job;
    var p=Promise.resolve(),span=90/(files.length+(bgm?1:0));
    files.forEach(function(f,i){p=p.then(function(){return sendFile(job,f,'clip',i,i*span,span);});});
    if(bgm)p=p.then(function(){return sendFile(job,bgm,'bgm',0,files.length*span,span);});
    return p;})
  .then(function(){prog(95,'🎬 만들기 시작…');return post({act:'start',job:job,opts:JSON.stringify(opts),names:files.map(function(f){return f.name;}).join(', ')});})
  .then(function(j){if(!j.ok)throw new Error(j.msg);prog(100,'✅ 영상 서버가 만들기 시작했어요. 아래 목록에서 진행 상황을 볼 수 있어요 (이 창을 닫아도 계속 만들어요)');setTimeout(function(){location.reload();},1800);})
  .catch(function(e){alert(e.message||'끊겼어요. 다시 해 주세요.');btn.disabled=false;});
});
// 목록 · 진행 상황
function fileUrl(job,n,dl){return SELF+'?act=file&job='+job+'&name='+n+(dl?'&dl=1':'');}
function render(box,j){
  var st=box.querySelector('.cdv-st'),job=box.dataset.job;
  if(j.status==='queued'||j.status==='working'){st.innerHTML='<div class="cdv-bar"><b style="width:'+(j.progress||2)+'%"></b></div>⏳ '+(j.step||'')+' ('+(j.progress||0)+'%)';return true;}
  if(j.status==='error'){st.innerHTML='<span class="cdv-err">❌ '+(j.err||'만들지 못했어요')+'</span><div class="cdv-btns"><button class="cd-btn cd-btn-line" data-del>🗑 지우기</button></div>';return false;}
  var has=function(n){return (j.files||[]).indexOf(n)>=0;};
  st.innerHTML='<div class="cdv-res"><div><b>📺 가로 영상</b><video controls preload="metadata" src="'+fileUrl(job,'long.mp4')+'" poster="'+fileUrl(job,'thumb.jpg')+'"></video>'
   +'<div class="cdv-btns"><a class="cd-btn cd-btn-main" href="'+fileUrl(job,'long.mp4',1)+'">⬇ 가로 영상</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'thumb.jpg',1)+'">⬇ 썸네일</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'youtube.txt',1)+'">⬇ 유튜브 글</a><button class="cd-btn cd-btn-line" data-yt>📋 유튜브 글 복사</button></div></div>'
   +'<div><b>📱 쇼츠</b><video controls preload="metadata" src="'+fileUrl(job,'shorts.mp4')+'" poster="'+fileUrl(job,'thumb_shorts.jpg')+'" style="max-height:420px"></video>'
   +'<div class="cdv-btns"><a class="cd-btn cd-btn-main" href="'+fileUrl(job,'shorts.mp4',1)+'">⬇ 쇼츠</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'thumb_shorts.jpg',1)+'">⬇ 쇼츠 표지</a></div></div></div>'
   +(j.opts&&j.opts.voice!=='none'?'<details class="cdv-subs" style="margin-top:10px"><summary style="cursor:pointer;font-weight:700">✏️ 자막 고치기 <small style="font-weight:400;color:#8A979E">(한 줄 = 자막 한 장면 · 고친 뒤 [다시 만들기])</small></summary><textarea></textarea><div class="cdv-btns"><button class="cd-btn cd-btn-main" data-re>🔁 자막 고쳐서 다시 만들기</button></div></details>':'')
   +'<div class="cdv-btns"><button class="cd-btn cd-btn-line" data-del style="color:#C62828">🗑 지우기</button>'+(j.took?'<small style="color:#8A979E;align-self:center">만드는 데 '+Math.round(j.took/60*10)/10+'분</small>':'')+'</div>';
  var ta=st.querySelector('textarea');
  if(ta)fetch(fileUrl(job,'subs.json')).then(function(r){return r.json();}).then(function(s){box._subs=s;ta.value=s.map(function(x){return x.t;}).join('\n');}).catch(function(){});
  return false;
}
function poll(box){post({act:'status',job:box.dataset.job}).then(function(j){if(!j.ok){box.querySelector('.cdv-st').innerHTML='<span class="cdv-err">'+(j.msg||'')+'</span> <button class="cd-btn cd-btn-line" data-del>🗑 목록에서 지우기</button>';return;}if(render(box,j.job))setTimeout(function(){poll(box);},4000);});}
document.querySelectorAll('.cdv-job').forEach(poll);
$('cdvJobs').addEventListener('click',function(e){
  var box=e.target.closest('.cdv-job');if(!box)return;var job=box.dataset.job;
  if(e.target.matches('[data-del]')){if(confirm('이 영상을 지울까요? (영상 서버에서도 지워요)'))post({act:'del',job:job}).then(function(){box.remove();});}
  if(e.target.matches('[data-yt]')){fetch(fileUrl(job,'youtube.txt')).then(function(r){return r.text();}).then(function(t){navigator.clipboard.writeText(t).then(function(){e.target.textContent='✅ 복사됨';});});}
  if(e.target.matches('[data-re]')){
    var lines=box.querySelector('textarea').value.split('\n').map(function(x){return x.trim();}).filter(Boolean),old=box._subs||[];
    // 원래 목소리: 장면 시간은 그대로 두고 글자만 바꿔요 (줄 수가 같아야 해요) · AI 성우: 고친 대본으로 다시 녹음
    var subs=lines.map(function(t,i){var o=old[i]||old[old.length-1]||{s:0,e:3};return {s:o.s,e:o.e,t:t};});
    if(old.length&&lines.length!==old.length&&!confirm('줄 수가 바뀌었어요 ('+old.length+' → '+lines.length+'). 원래 목소리 영상이면 자막 시간이 어긋날 수 있어요. 그래도 할까요?'))return;
    post({act:'rerender',job:job,subs:JSON.stringify(subs)}).then(function(j){if(!j.ok){alert(j.msg);return;}poll(box);});
  }
});
})();
</script>
<?php include_once(G5_PATH.'/tail.php');
