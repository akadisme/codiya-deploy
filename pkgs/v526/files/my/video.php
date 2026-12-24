<?php
/**
 * 🎬 동영상 제작 (최고관리자) [v520 → v526 틀 잡기]
 *  영상 올리기 → 영상 서버가 가로 영상(16:9) + 쇼츠(9:16 · 59초) + 썸네일 2장 + 유튜브 글을 한 번에 만들어요
 *  [v526] 대표번호 액자(윗줄 + 큰 번호 · 8초마다 움직임) · 왼쪽 위 현장명(아랫줄 장면마다 바꾸기) · 영상 보며 멈춘 곳에 큰 글자(색) · 이미지 넣기
 *         내 글꼴 올리기 · AI 가 검색 키워드형 제목 · 설명 · 태그 · 썸네일 글자 · 큰 글자 문구 만들기
 *  영상 서버 연결: data/codiya_video.json · AI 키: data/codiya_ai.json (sudo codiya-ai-key)
 * 위치: /var/www/html/my/video.php
 */
include_once('./_common.php');
if ($is_admin !== 'super') alert('최고관리자만 볼 수 있어요.', G5_URL.'/');

$CF = G5_DATA_PATH.'/codiya_video.json';
$JF = G5_DATA_PATH.'/codiya_video_jobs.json';
$AF = G5_DATA_PATH.'/codiya_ai.json';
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
/** 영상 서버 파일 그대로 흘려보내기 (앞뒤로 옮겨 보기 · 부분 받기 지원) */
function cdv_stream($path, $q, $ctype, $dlname = '')
{
    global $cf;
    @session_write_close(); while (ob_get_level()) @ob_end_clean();
    $hd = array('X-Token: '.$cf['token']);
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=\d*-\d*$/', $_SERVER['HTTP_RANGE'])) $hd[] = 'Range: '.$_SERVER['HTTP_RANGE'];
    $sent = false;
    $ch = curl_init(rtrim($cf['url'], '/').$path.'?'.http_build_query($q));
    curl_setopt_array($ch, array(CURLOPT_HTTPHEADER => $hd, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 0,
        CURLOPT_HEADERFUNCTION => function ($c, $h) {
            if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) http_response_code((int)$m[1]);
            elseif (preg_match('/^(Content-Length|Content-Range|Accept-Ranges):/i', $h)) header(trim($h));
            return strlen($h);
        },
        CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$sent, $ctype, $dlname) {
            if (!$sent) { header('Content-Type: '.$ctype); if ($dlname !== '') header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($dlname)); $sent = true; }
            echo $d; @flush(); return strlen($d);
        }));
    curl_exec($ch); curl_close($ch); exit;
}
/** AI (Claude) 부르기 → 글 */
function cdv_ai($prompt)
{
    global $AF;
    $k = is_file($AF) ? json_decode((string)file_get_contents($AF), true) : null;
    if (empty($k['key'])) return array(null, 'AI 키가 아직 없어요 → 코디야 서버 터미널에 sudo codiya-ai-key 를 넣고 키를 붙여 넣어 주세요');
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => 1, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 120, CURLOPT_POST => 1,
        CURLOPT_HTTPHEADER => array('x-api-key: '.$k['key'], 'anthropic-version: 2023-06-01', 'content-type: application/json'),
        CURLOPT_POSTFIELDS => json_encode(array('model' => $k['model'] ?? 'claude-sonnet-5-5', 'max_tokens' => 3000,
            'messages' => array(array('role' => 'user', 'content' => $prompt))), JSON_UNESCAPED_UNICODE)));
    $r = curl_exec($ch); $e = curl_error($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($e) return array(null, 'AI 연결이 안 돼요 ('.$e.')');
    $j = json_decode((string)$r, true);
    if ($code !== 200) return array(null, 'AI 가 거절했어요 ('.$code.' · '.($j['error']['message'] ?? '').')');
    $t = '';
    foreach (($j['content'] ?? array()) as $c) if (($c['type'] ?? '') === 'text') $t .= $c['text'];
    return array($t, '');
}
$tk = get_session('cdv_tk'); if (!$tk) { $tk = bin2hex(random_bytes(12)); set_session('cdv_tk', $tk); }
$act = isset($_REQUEST['act']) ? preg_replace('/[^a-z_]/', '', $_REQUEST['act']) : '';
$job = isset($_REQUEST['job']) ? preg_replace('/[^a-z0-9]/', '', $_REQUEST['job']) : '';
$FONT_RE = '/^[0-9A-Za-z가-힣_.\- ]{1,80}\.(ttf|otf|TTF|OTF)$/u';

// 결과 파일 보기 · 받기
if ($act === 'file') {
    $name = preg_replace('/[^a-z0-9_.]/', '', (string)($_GET['name'] ?? ''));
    if (!$cf || $job === '' || $name === '') exit;
    $types = array('mp4' => 'video/mp4', 'jpg' => 'image/jpeg', 'bin' => 'image/jpeg', 'txt' => 'text/plain; charset=utf-8', 'json' => 'application/json');
    $dl = '';
    if (!empty($_GET['dl'])) { $t = ''; foreach (cdv_jobs() as $x) if ($x['job'] === $job) $t = $x['title']; $dl = ($t !== '' ? preg_replace('/[\\\\\/:*?"<>|\s]+/u', '_', $t).'_' : '').$name; }
    cdv_stream('/file', array('job' => $job, 'name' => $name), $types[pathinfo($name, PATHINFO_EXTENSION)] ?? 'application/octet-stream', $dl);
}
// 내 글꼴 파일 (미리보기용)
if ($act === 'fontfile') {
    $name = (string)($_GET['name'] ?? '');
    if (!$cf || !preg_match($FONT_RE, $name)) exit;
    header('Cache-Control: private, max-age=86400');
    cdv_stream('/fontfile', array('name' => $name), preg_match('/otf$/i', $name) ? 'font/otf' : 'font/ttf');
}
if ($act !== '') {
    if (($_REQUEST['tk'] ?? '') !== $tk) cdv_out(array('ok' => false, 'msg' => '화면을 새로고침한 뒤 다시 해 주세요.'));
    @session_write_close();
    if ($act === 'new') cdv_out(array('ok' => true, 'job' => bin2hex(random_bytes(8))));
    if ($act === 'fonts') { list($r, $e) = cdv_call('/fonts'); cdv_out($r ? array('ok' => true, 'fonts' => $r['fonts']) : array('ok' => false, 'msg' => $e)); }
    if ($act === 'fontup' || $act === 'fontdel') {
        $name = (string)($_POST['name'] ?? '');
        if (!preg_match($FONT_RE, $name)) cdv_out(array('ok' => false, 'msg' => '글꼴 파일 이름은 .ttf · .otf 로 끝나야 해요 (괄호 · 특수문자 빼고)'));
        if ($act === 'fontdel') { list($r, $e) = cdv_call('/fontdel', array('name' => $name), ''); cdv_out($r ? array('ok' => true) : array('ok' => false, 'msg' => $e)); }
        list($r, $e) = cdv_call('/font', array('name' => $name, 'seq' => (int)($_POST['seq'] ?? 0)), (string)file_get_contents($_FILES['c']['tmp_name'] ?? ''), 120);
        cdv_out($r ? array('ok' => true) : array('ok' => false, 'msg' => $e));
    }
    if ($act === 'ai') {
        $info = trim((string)($_POST['info'] ?? '')); $title = trim((string)($_POST['title'] ?? '')); $phone = trim((string)($_POST['phone'] ?? ''));
        if ($info === '' && $title === '') cdv_out(array('ok' => false, 'msg' => '현장명이나 현장 정보를 적어 주세요.'));
        $p = "너는 한국 아파트 분양 유튜브 채널의 카피라이터야. 아래 현장 정보만 가지고 유튜브 업로드용 글을 만들어.\n"
            ."[현장명] $title\n[대표번호] $phone\n[현장 정보]\n$info\n\n"
            ."규칙:\n- 주어진 정보에 없는 숫자 · 사실(가격 · 세대수 · 역 · 학교 · 입주일 등)은 절대 지어내지 마.\n"
            ."- '1위', '상위노출', '최고', '최저' 같은 과장 표현은 쓰지 마.\n- 꾸며 주는 말을 넣어서 매력 있게 (예: 편리한 역세권, 쾌적한 단지, 넉넉한 34평).\n"
            ."- title: 유튜브 제목. 검색 키워드를 쉼표로 이어 붙인 키워드형 (현장명 · 지역 · 역 · 평형 · 가격 · 혜택 · '줍줍' · '분양' 등), 90~100자.\n"
            ."- shorts_title: 쇼츠 제목 40자 안팎, 끝에 #shorts\n- desc: 유튜브 설명. 첫 줄 핵심 요약, 소개 4~6줄, '📞 상담 · 방문 예약 : 대표번호' 줄, 마지막 줄 해시태그 6~8개.\n"
            ."- tags: 유튜브 태그 15개를 쉼표로.\n"
            ."- thumb: 썸네일 큰 글자 3줄(줄바꿈 \\n). 1줄 지역·평형 등, 2줄 가장 강한 숫자 혜택, 3줄 현장명. 줄마다 14자 이내. 강조할 말은 [노랑]글자[/] [하늘]글자[/] [초록]글자[/] [분홍]글자[/] 처럼 색 표시.\n"
            ."- label2: 영상 왼쪽 위 현장명 아랫줄 (예: 84㎡ 견본주택) 12자 이내.\n"
            ."- captions: 영상 중간에 넣을 큰 글자 문구 6개. 각 1~2줄(줄바꿈 \\n), 줄마다 18자 이내, 핵심 숫자 · 혜택은 위처럼 색 표시.\n"
            ."JSON 한 개만 답해: {\"title\":\"\",\"shorts_title\":\"\",\"desc\":\"\",\"tags\":\"\",\"thumb\":\"\",\"label2\":\"\",\"captions\":[\"\"]}";
        list($t, $e) = cdv_ai($p);
        if ($t === null) cdv_out(array('ok' => false, 'msg' => $e));
        $a = strpos($t, '{'); $b = strrpos($t, '}');
        $j = ($a !== false && $b > $a) ? json_decode(substr($t, $a, $b - $a + 1), true) : null;
        if (!is_array($j)) cdv_out(array('ok' => false, 'msg' => 'AI 답을 읽지 못했어요. 한 번 더 눌러 주세요.'));
        cdv_out(array('ok' => true, 'r' => $j));
    }
    if ($job === '') cdv_out(array('ok' => false, 'msg' => '작업 번호가 없어요'));
    if ($act === 'up') {
        $kind = in_array(($_POST['kind'] ?? ''), array('bgm', 'img'), true) ? $_POST['kind'] : 'clip';
        list($r, $e) = cdv_call('/upload', array('job' => $job, 'kind' => $kind, 'n' => (int)($_POST['n'] ?? 0), 'seq' => (int)($_POST['seq'] ?? 0)), (string)file_get_contents($_FILES['c']['tmp_name'] ?? ''), 120);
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
    if ($act === 'redecor') { // 글자 · 이미지 · 대표번호 고쳐서 다시 만들기 (목소리 · 자막은 그대로)
        $o = json_decode((string)($_POST['opts'] ?? '{}'), true); if (!is_array($o)) $o = array();
        list($r, $e) = cdv_call('/rerender', array('job' => $job), json_encode(array('opts' => $o, 'stage' => 'decor'), JSON_UNESCAPED_UNICODE));
        if ($r) { $all = cdv_jobs(); foreach ($all as &$x) if ($x['job'] === $job && isset($o['title'])) $x['title'] = (string)$o['title']; unset($x); cdv_save_jobs($all); }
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
$hasAI = is_file($AF);
$jobs = cdv_jobs();
$g5['title'] = '동영상 제작';
include_once(G5_PATH.'/head.php');
?>
<style>
.cdv .cd-card{margin-bottom:16px}
.cdv-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 18px}
.cdv-grid>label{display:block!important;margin:0;font-weight:700;font-size:14px;color:#3B4850}
.cdv-grid label small,.cdv-h small{font-weight:400;color:#8A979E}
.cdv-full{grid-column:1/-1}
.cdv .ca-input{display:block;width:100%!important;max-width:none;height:44px;margin:6px 0 0;box-sizing:border-box;border:1px solid #CCD6DB;border-radius:10px;padding:0 12px;font-size:15px;font-weight:400;color:#25313A;background:#fff;font-family:inherit}
.cdv .ca-input:focus{outline:none;border-color:#0AA394;box-shadow:0 0 0 3px rgba(10,163,148,.15)}
.cdv textarea.ca-input{height:auto;padding:10px 12px;line-height:1.6}
.cdv input[type=color].ca-input{width:90px!important;padding:4px;cursor:pointer}
.cdv input[type=file].ca-input{height:auto;padding:9px 12px!important;font-size:14px}
.cdv-h{display:block;font-weight:700;font-size:15px;color:#25313A;margin:22px 0 8px;padding-top:16px;border-top:1px solid #E6ECEF}
.cdv-vs{display:flex;gap:8px;flex-wrap:wrap;margin-top:6px}
.cdv-vs label{flex:1;min-width:180px;border:2px solid #DCE5E8;border-radius:12px;padding:12px 14px;cursor:pointer;font-weight:700;background:#fff;font-size:14px}
.cdv-vs label small{display:block;font-weight:400;margin-top:3px;color:#8A979E}
.cdv-vs input{display:none}
.cdv-vs label.on{border-color:#0AA394;background:#EEF9F7}
.cdv-swbox{display:flex;flex-direction:column;gap:6px}
.cdv-swbox>b{font-size:14px;color:#3B4850}
.cdv-swrow{display:flex;gap:8px;flex-wrap:wrap}
.cdv .cdv-sw{display:flex!important;flex:1;min-width:150px;align-items:center;gap:10px;height:44px;margin:0;padding:0 12px;box-sizing:border-box;border:1px solid #CCD6DB;border-radius:10px;background:#fff;font-size:14px;font-weight:700;color:#3B4850;cursor:pointer}
.cdv .cdv-sw input{display:none!important}
.cdv .cdv-sw .cdv-k{position:relative;display:inline-block;width:42px;height:24px;flex:none;border-radius:99px;background:#CBD5DA;transition:.15s}
.cdv .cdv-sw .cdv-k:after{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:.15s}
.cdv .cdv-sw input:checked+.cdv-k{background:#0AA394}
.cdv .cdv-sw input:checked+.cdv-k:after{left:21px}
.cdv-drop{border:2px dashed #9FD8D1;border-radius:14px;padding:22px;text-align:center;background:#F4FBFA;cursor:pointer}
.cdv-drop.on{background:#E3F6F3}
.cdv-files{margin-top:8px;font-size:14px;color:#3B4850}
.cdv-bar{height:10px;border-radius:99px;background:#E6ECEF;overflow:hidden;margin:8px 0}
.cdv-bar b{display:block;height:100%;background:#0AA394;width:0;transition:width .3s}
.cdv-job{border:1px solid #E1E8EB;border-radius:14px;padding:14px 16px;margin-bottom:12px;background:#fff}
.cdv-job h4{margin:0 0 4px;font-size:17px}
.cdv-res{display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-top:10px}
.cdv-res video{width:100%;border-radius:10px;background:#1F3A5F}
.cdv-btns{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.cdv-btns .cd-btn{height:36px;font-size:14px}
.cdv-subs textarea{width:100%;min-height:180px;font-size:14px;line-height:1.6;padding:10px;border:1px solid #DCE5E8;border-radius:10px;box-sizing:border-box}
.cdv-err{color:#C62828;font-weight:700}
.cdv.ed .nw{display:none!important}
.cdv-cols{display:flex;gap:5px;flex-wrap:wrap;margin-top:6px}
.cdv-cols button{height:30px;padding:0 10px;border:1px solid #CCD6DB;border-radius:8px;background:#fff;font-size:13px;font-weight:700;cursor:pointer}
.cdv-cols button i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:4px;vertical-align:-1px;border:1px solid rgba(0,0,0,.25)}
.cdv-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.cdv-chips button{border:1px dashed #9FD8D1;background:#F4FBFA;border-radius:10px;padding:6px 10px;font-size:13px;cursor:pointer;text-align:left;white-space:pre-line;line-height:1.4}
.cdv-stage{position:relative;width:100%;max-width:880px;aspect-ratio:16/9;background:#25313A;border-radius:12px;overflow:hidden;margin:0 auto;container-type:inline-size}
.cdv-stage video{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.cdv-ov{position:absolute;inset:0;pointer-events:none;font-family:var(--cdvf,'Nanum Gothic',sans-serif);font-weight:800}
.cdv-ov .lb{position:absolute;left:1.5cqw;top:1.4cqw;padding:.4cqw 1cqw;border-radius:2px;text-align:center;line-height:1.25;font-size:2.5cqw}
.cdv-ov .bd{position:absolute;right:1.4cqw;top:1.4cqw;text-align:center}
.cdv-ov .bd .t{font-size:2cqw;color:#1A2018;-webkit-text-stroke:.25cqw #fff;paint-order:stroke fill;margin-bottom:.3cqw}
.cdv-ov .bd .n{background:#F8F3E1;border:.4cqw solid #D6B252;border-radius:.8cqw;padding:.2cqw 1.6cqw;font-size:4.4cqw;color:#1C2818;box-shadow:0 .3cqw .6cqw rgba(0,0,0,.35)}
.cdv-ov .cp{position:absolute;left:50%;transform:translateX(-50%);text-align:center;line-height:1.2;white-space:pre;max-width:94%}
.cdv-ov .cp.ol{font-size:4.3cqw;color:#fff;-webkit-text-stroke:.75cqw #111;paint-order:stroke fill}
.cdv-ov .cp.bx{font-size:3.8cqw;color:#fff;background:#E60012;padding:.8cqw 1.6cqw}
.cdv-ov .cp.bot{bottom:1.8cqw}.cdv-ov .cp.mid{top:50%;transform:translate(-50%,-50%)}
.cdv-ov .im{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);max-width:84%;max-height:78%;border:.3cqw solid #fff}
.cdv-ctl{display:flex;gap:8px;align-items:center;max-width:880px;margin:8px auto 0}
.cdv-ctl input[type=range]{flex:1}
.cdv-ctl b{font-variant-numeric:tabular-nums;min-width:110px;text-align:right;font-size:14px}
.cdv-adds{display:flex;gap:6px;flex-wrap:wrap;justify-content:center;margin:10px 0}
.cdv-form{border:2px solid #0AA394;border-radius:12px;padding:12px 14px;background:#F7FCFB;margin:8px 0;display:none}
.cdv-items{display:flex;flex-direction:column;gap:6px;margin-top:8px}
.cdv-it{display:flex;gap:8px;align-items:center;border:1px solid #E1E8EB;border-radius:10px;padding:8px 10px;background:#fff;font-size:14px}
.cdv-it .tx{flex:1;white-space:pre-line;line-height:1.35;background:#3B4850;color:#fff;border-radius:8px;padding:5px 9px;font-weight:700}
.cdv-it input{width:64px;height:32px;border:1px solid #CCD6DB;border-radius:8px;padding:0 6px}
.cdv-it button{border:0;background:none;cursor:pointer;font-size:16px}
.cdv-seg{display:flex;gap:6px;flex-wrap:wrap}
.cdv-seg label{display:flex;align-items:center;gap:6px;border:1px solid #CCD6DB;border-radius:10px;padding:0 12px;height:38px;cursor:pointer;font-size:14px;font-weight:700;background:#fff}
.cdv-seg input{display:none}.cdv-seg label:has(input:checked){border-color:#0AA394;background:#EEF9F7;color:#087F73}
@media(max-width:760px){.cdv-grid,.cdv-res{grid-template-columns:1fr}}
</style>
<div class="cdv">
<div class="ca-head"><div><h2 class="ca-h2">🎬 동영상 제작</h2><p class="ca-sub">영상을 올리면 가로 영상 + 쇼츠 + 썸네일 + 유튜브 글을 한 번에 만들어요</p></div></div>

<div class="cd-card">
<?php if (!$cf) { ?>
    <b class="cdv-err">⚠️ 영상 서버가 아직 연결되지 않았어요.</b>
    <p>① 영상 서버에 설치 명령을 넣고 ② 설치 끝에 나오는 <b>sudo codiya-video-link …</b> 한 줄을 <b>코디야 서버</b> 터미널에 넣으면 연결돼요.</p>
<?php } elseif (!$ping) { ?>
    <b class="cdv-err">❌ 영상 서버에 연결이 안 돼요.</b> <span><?php echo cdv_h($pe) ?></span>
    <p>영상 서버가 켜져 있는지, 라이트세일 방화벽에서 포트 8090 이 코디야 서버에 열려 있는지 확인해 주세요.</p>
<?php } else { ?>
    ✅ 영상 서버 연결됨 · 메모리 <?php echo number_format((int)$ping['ram_mb']) ?>MB · 자막 모델 <?php echo cdv_h($ping['model']) ?> · 남은 공간 <?php echo cdv_h($ping['free_gb']) ?>GB · 만드는 중 <?php echo (int)$ping['busy'] ?>개
    · AI 글쓰기 <?php echo $hasAI ? '✅ 켜짐' : '<b class="cdv-err">꺼짐</b> <small>(코디야 서버 터미널에 sudo codiya-ai-key)</small>' ?>
<?php } ?>
</div>

<div class="cd-card" id="cdvNew">
    <h3 class="ca-h3" id="cdvHd">새 영상 만들기</h3>
    <div id="cdvEditBar" style="display:none;margin:0 0 12px;padding:12px 14px;border-radius:12px;background:#FFF7E0;border:1px solid #F0D58A;font-size:14px"></div>
    <div class="cdv-grid">
        <div class="cdv-full nw"><div class="cdv-drop" id="cdvDrop">🎥 <b>영상 파일을 끌어다 놓거나 눌러서 고르세요</b><br><small>여러 개를 고르면 고른 순서대로 이어 붙여요 · 휴대폰 세로 영상도 돼요</small><input type="file" id="cdvFiles" accept="video/*" multiple hidden></div><div class="cdv-files" id="cdvList"></div></div>
        <label>현장명 <small>(왼쪽 위 윗줄 · 썸네일)</small><input class="ca-input" id="o_title" placeholder="예) 송도 한내들 센트럴리버"></label>
        <label>현장명 아랫줄 <small>(처음 나오는 글 · 장면마다 바꿀 수 있어요)</small><input class="ca-input" id="o_label2" placeholder="예) 84㎡A 견본주택"></label>
        <label>대표번호 <small>(오른쪽 위 액자)</small><input class="ca-input" id="o_phone" value="1688-8559"></label>
        <label>대표번호 윗줄 <small>(액자 위 작은 글)</small><input class="ca-input" id="o_ptop" value="연중무휴 24시간 친절상담"></label>
        <label>현장명 바탕색<input class="ca-input" id="o_color" type="color" value="#1F3A5F"></label>
        <label>글꼴 <small>(현장명 · 대표번호 · 큰 글자 · 썸네일)</small><select class="ca-input" id="o_font"><option value="">나눔고딕 굵게 (기본)</option></select></label>

        <div class="cdv-full nw"><span class="cdv-h">🎙 목소리 · 자막</span>
            <div class="cdv-vs" id="cdvVoice">
                <label class="on"><input type="radio" name="vo" value="orig" checked>🎙 원래 목소리 + 자동 자막<small>찍을 때 한 말을 글자로 바꿔 자막으로 넣어요</small></label>
                <label><input type="radio" name="vo" value="tts">🤖 AI 성우 + 대본 자막<small>적은 대본을 AI 성우가 읽고, 그 글이 자막이 돼요</small></label>
                <label><input type="radio" name="vo" value="none">🔇 자막 없이<small>원래 소리 그대로</small></label>
            </div>
        </div>
        <div class="cdv-full nw" id="cdvTts" style="display:none">
            <div class="cdv-grid">
                <label>AI 성우<select class="ca-input" id="o_tv"><?php foreach ($voices as $v) echo '<option value="'.cdv_h($v['id']).'">'.cdv_h($v['name']).'</option>'; ?></select></label>
                <label>말 빠르기<select class="ca-input" id="o_rate"><option value="-10%">조금 천천히</option><option value="+0%" selected>보통</option><option value="+10%">조금 빠르게</option><option value="+20%">빠르게</option></select></label>
                <label class="cdv-full">대본 <small>(한 줄에 한 문장 · 줄마다 자막 한 장면)</small><textarea class="ca-input" id="o_script" rows="7" placeholder="송도 한내들 센트럴리버를 소개해 드릴게요.&#10;입주 때까지 필요한 자금은 2천만 원이에요.&#10;상담과 방문 예약은 대표번호로 연락 주세요."></textarea></label>
                <label>원래 영상 소리 <small>(AI 성우 뒤에 작게)</small><select class="ca-input" id="o_ov"><option value="0">끄기</option><option value="0.15" selected>작게</option><option value="0.35">조금</option></select></label>
            </div>
        </div>
        <label class="nw">앞 자르기 <small>(초)</small><input class="ca-input" id="o_ts" type="number" min="0" step="0.5" value="0"></label>
        <label class="nw">뒤 자르기 <small>(초)</small><input class="ca-input" id="o_te" type="number" min="0" step="0.5" value="0"></label>
        <label class="nw">배경음악 <small>(선택 · mp3 · 저작권 없는 음악만)</small><input class="ca-input" id="o_bgm" type="file" accept="audio/*"></label>
        <div class="cdv-swbox"><b>앞 · 끝 화면</b><div class="cdv-swrow"><label class="cdv-sw"><input type="checkbox" id="o_intro" checked><span class="cdv-k"></span>표지 화면</label><label class="cdv-sw"><input type="checkbox" id="o_outro" checked><span class="cdv-k"></span>끝 화면 (상담 문의)</label></div></div>

        <div class="cdv-full"><span class="cdv-h">✨ AI 제목 · 설명 · 썸네일 글자 <small>(현장 정보만 적으면 검색 키워드형으로 써 줘요 · 고쳐 써도 돼요)</small></span>
            <textarea class="ca-input" id="o_info" rows="4" placeholder="예) 인천 송도국제도시 11공구, 34평(84㎡) A·C 타입, 1차 계약금 500만원, 입주 때까지 2,000만원, 2029년 3월 입주, 발코니 확장 무상, 비규제지역 전매 가능, GTX-B 예정, 송도 트램 역세권"></textarea>
            <button type="button" class="cd-btn cd-btn-main" id="cdvAi" style="margin-top:8px">✨ AI로 제목 · 설명 · 문구 만들기</button> <small id="cdvAiMsg" style="color:#8A979E"></small>
        </div>
        <label class="cdv-full">유튜브 제목<input class="ca-input" id="y_title"></label>
        <label>쇼츠 제목<input class="ca-input" id="y_stitle"></label>
        <label>태그 <small>(쉼표로)</small><input class="ca-input" id="y_tags"></label>
        <label class="cdv-full">유튜브 설명<textarea class="ca-input" id="y_desc" rows="6"></textarea></label>
        <div class="cdv-full"><b style="font-size:14px;color:#3B4850">썸네일 큰 글자</b> <small style="color:#8A979E">(줄마다 · 1~2줄은 위, 3줄째는 아래 · 비우면 예전 모양 · 글자를 고른 뒤 색 버튼)</small>
            <textarea class="ca-input" id="o_thumb" rows="3" placeholder="[하늘]송도신도시[/] 34평 신축아파트&#10;[노랑]2,000만원 끝[/]&#10;송도한내들 센트럴리버"></textarea>
            <div class="cdv-cols" data-for="o_thumb"></div>
        </div>

        <div class="cdv-full" id="cdvEd" style="display:none"><span class="cdv-h">🎞 영상 보며 꾸미기 <small>(재생하다 멈춘 곳에 큰 글자 · 이미지 · 현장명 아랫줄 바꾸기를 넣어요 · 미리보기는 대략 모양이에요)</small></span>
            <div class="cdv-stage" id="cdvStage"><video id="pv" playsinline muted></video><div class="cdv-ov" id="pvOv"></div></div>
            <div class="cdv-ctl"><button type="button" class="cd-btn cd-btn-line" id="pvPlay" style="height:36px">▶ 재생</button><input type="range" id="pvSeek" min="0" max="1" step="0.05" value="0"><b id="pvT">0:00.0</b></div>
            <div class="cdv-adds">
                <button type="button" class="cd-btn cd-btn-main" id="addCap" style="height:38px">＋ 큰 글자 여기에</button>
                <button type="button" class="cd-btn cd-btn-line" id="addImg" style="height:38px">🖼 이미지 여기에</button>
                <button type="button" class="cd-btn cd-btn-line" id="addLab" style="height:38px">🏷 현장명 아랫줄 여기부터 바꾸기</button>
                <input type="file" id="imgPick" accept="image/*" hidden>
            </div>
            <div class="cdv-form" id="capForm">
                <b>큰 글자</b> <small style="color:#8A979E">(줄바꿈으로 2줄까지 · 글자를 고른 뒤 색 버튼)</small>
                <textarea class="ca-input" id="capText" rows="2" placeholder="1차 계약금 500만원&#10;2,000만원으로 입주시까지 끝"></textarea>
                <div class="cdv-cols" data-for="capText"></div>
                <div class="cdv-chips" id="capChips"></div>
                <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:10px;align-items:center">
                    <div class="cdv-seg"><label><input type="radio" name="capSt" value="outline" checked>테두리 글자</label><label><input type="radio" name="capSt" value="box">빨간 상자</label></div>
                    <div class="cdv-seg"><label><input type="radio" name="capPos" value="bottom" checked>아래</label><label><input type="radio" name="capPos" value="middle">가운데</label></div>
                    <label style="font-size:14px;font-weight:700">길이 <input type="number" id="capDur" value="5" min="1" step="0.5" style="width:70px;height:36px;border:1px solid #CCD6DB;border-radius:8px;padding:0 6px"> 초</label>
                    <button type="button" class="cd-btn cd-btn-main" id="capOk" style="height:38px">넣기</button><button type="button" class="cd-btn cd-btn-line" id="capNo" style="height:38px">닫기</button>
                </div>
            </div>
            <div class="cdv-form" id="labForm">
                <b>현장명 아랫줄</b> <small style="color:#8A979E">(이 시간부터 바뀌어요 · 예: 84㎡C 견본주택)</small>
                <input class="ca-input" id="labText"><div class="cdv-cols" data-for="labText"></div>
                <div class="cdv-btns"><button type="button" class="cd-btn cd-btn-main" id="labOk">넣기</button><button type="button" class="cd-btn cd-btn-line" id="labNo">닫기</button></div>
            </div>
            <div class="cdv-items" id="cdvItems"></div>
        </div>
    </div>
    <div id="cdvProg" style="display:none;margin-top:14px"><div class="cdv-bar"><b id="cdvBar"></b></div><span id="cdvTxt"></span></div>
    <button class="cd-btn cd-btn-main" id="cdvGo" style="margin-top:16px;width:100%;height:48px;font-size:17px" <?php echo $ping ? '' : 'disabled' ?>>🎬 가로 영상 + 쇼츠 만들기</button>
</div>

<div class="cd-card">
    <h3 class="ca-h3">🔤 내 글꼴 <small style="font-weight:400;color:#8A979E">(.ttf · .otf · 상업용 무료 글꼴만 · 올리면 위 '글꼴'에서 골라요)</small></h3>
    <div id="cdvFonts" style="font-size:14px;color:#3B4850">불러오는 중…</div>
    <div class="cdv-btns"><button type="button" class="cd-btn cd-btn-line" id="fontAdd">＋ 글꼴 올리기</button><input type="file" id="fontPick" accept=".ttf,.otf" hidden><small id="fontMsg" style="color:#8A979E;align-self:center"></small></div>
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
var COLORS={'노랑':'#FFE600','하늘':'#4FE3FF','초록':'#7CFC3A','분홍':'#FF5FC8','빨강':'#FF3030','주황':'#FF9A1F','보라':'#D59BFF','흰색':'#FFFFFF'};
var files=[],durs=[],urls=[],caps=[],imgs=[],labs=[],aiCaps=[],editIdx=-1,EDIT=null;
function post(o,blob){var fd=new FormData();fd.append('tk',TK);for(var k in o)fd.append(k,o[k]);if(blob)fd.append('c',blob,'c');return fetch(SELF,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
function mk(s,def){return esc(s).replace(/\[(노랑|하늘|초록|분홍|빨강|주황|보라|흰색|연두|검정)\]([\s\S]*?)\[\/\]/g,function(m,c,t){return '<span style="color:'+(COLORS[c]||'#8CFF64')+'">'+t+'</span>';});}
function fmt(t){t=Math.max(0,t||0);return Math.floor(t/60)+':'+('0'+(t%60).toFixed(1)).slice(-4);}
// 저장해 둔 기본값 (대표번호 · 윗줄 · 색 · 글꼴)
try{var sv=JSON.parse(localStorage.getItem('cdvDef')||'{}');['o_phone','o_ptop','o_color'].forEach(function(k){if(sv[k])$(k).value=sv[k];});}catch(e){var sv={};}
function saveDef(){try{localStorage.setItem('cdvDef',JSON.stringify({o_phone:$('o_phone').value,o_ptop:$('o_ptop').value,o_color:$('o_color').value,o_font:$('o_font').value}));}catch(e){}}
// 색 버튼
document.querySelectorAll('.cdv-cols').forEach(function(box){
  box.innerHTML=Object.keys(COLORS).map(function(c){return '<button type="button" data-c="'+c+'"><i style="background:'+COLORS[c]+'"></i>'+c+'</button>';}).join('')+'<button type="button" data-c="">색 빼기</button>';
  box.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;var ta=$(box.dataset.for),s=ta.selectionStart,en=ta.selectionEnd,v=ta.value;
    if(!b.dataset.c){ta.value=v.slice(0,s)+v.slice(s,en).replace(/\[\/?[^\]]{0,3}\]/g,'')+v.slice(en);ta.dispatchEvent(new Event('input'));return;}
    if(s===en){alert('색을 바꿀 글자를 먼저 마우스로 골라 주세요.');return;}
    var mid=v.slice(s,en).replace(/\[\/?[^\]]{0,3}\]/g,''),ins='['+b.dataset.c+']'+mid+'[/]';ta.value=v.slice(0,s)+ins+v.slice(en);ta.focus();ta.setSelectionRange(s,s+ins.length);ta.dispatchEvent(new Event('input'));});
});
// 파일 고르기
function list(){
  $('cdvList').innerHTML=EDIT?'':files.map(function(f,i){return (i+1)+'. '+esc(f.name)+' <small>('+(f.size/1048576).toFixed(1)+'MB'+(durs[i]?' · '+fmt(durs[i]):'')+')</small> <a href="#" data-x="'+i+'" style="color:#C62828">✕</a>';}).join('<br>');
  $('cdvEd').style.display=files.length?'':'none';
}
function addFiles(fl){fl.forEach(function(f){var u=URL.createObjectURL(f),i=files.length;files.push(f);urls.push(u);durs.push(0);var v=document.createElement('video');v.preload='metadata';v.onloadedmetadata=function(){durs[files.indexOf(f)]=v.duration||0;list();pvInit();};v.src=u;});list();pvInit();}
$('cdvList').addEventListener('click',function(e){var x=e.target.dataset.x;if(x!==undefined){e.preventDefault();files.splice(+x,1);urls.splice(+x,1);durs.splice(+x,1);list();pvInit();}});
$('cdvDrop').addEventListener('click',function(){$('cdvFiles').click();});
$('cdvFiles').addEventListener('change',function(){addFiles([].slice.call(this.files));this.value='';});
['dragenter','dragover'].forEach(function(e){$('cdvDrop').addEventListener(e,function(ev){ev.preventDefault();this.classList.add('on');});});
['dragleave','drop'].forEach(function(e){$('cdvDrop').addEventListener(e,function(ev){ev.preventDefault();this.classList.remove('on');});});
$('cdvDrop').addEventListener('drop',function(ev){addFiles([].slice.call(ev.dataTransfer.files).filter(function(f){return /^video\//.test(f.type);}));});
document.querySelectorAll('#cdvVoice input').forEach(function(r){r.addEventListener('change',function(){document.querySelectorAll('#cdvVoice label').forEach(function(l){l.classList.toggle('on',l.querySelector('input').checked);});$('cdvTts').style.display=this.value==='tts'?'':'none';});});

// ---------- 미리보기 (고른 영상을 이어서 재생 · 시간 = 앞 자르기 뺀 영상 시간) ----------
var pv=$('pv'),cur=-1,playing=false;
function offs(){var o=[],t=0;durs.forEach(function(d){o.push(t);t+=d||0;});return {o:o,total:t};}
function ts(){return EDIT?0:(+$('o_ts').value||0);}
function mainLen(){var r=offs();return Math.max(0,r.total-ts()-(EDIT?0:(+$('o_te').value||0)));}
function nowT(){if(cur<0)return 0;return offs().o[cur]+(pv.currentTime||0)-ts();}
function loadIdx(i,at,play){if(i!==cur){cur=i;pv.src=urls[i];}var go=function(){pv.currentTime=Math.max(0,at);if(play)pv.play().catch(function(){});};if(pv.readyState>=1)go();else pv.onloadedmetadata=function(){pv.onloadedmetadata=null;go();};}
function seekTo(t){var r=offs(),g=Math.max(0,t)+ts();for(var i=0;i<files.length;i++){if(g<r.o[i]+(durs[i]||0)||i===files.length-1){loadIdx(i,g-r.o[i],playing);break;}}draw(t);}
function pvInit(){$('pvSeek').max=Math.max(1,mainLen()).toFixed(1);if(files.length&&cur<0)seekTo(0);if(!files.length){cur=-1;pv.removeAttribute('src');}drawItems();}
$('o_ts').addEventListener('change',pvInit);$('o_te').addEventListener('change',pvInit);
pv.addEventListener('ended',function(){if(cur<files.length-1)loadIdx(cur+1,0,playing);else{playing=false;$('pvPlay').textContent='▶ 재생';}});
pv.addEventListener('timeupdate',function(){var t=nowT();if(t>mainLen()&&playing){pv.pause();playing=false;$('pvPlay').textContent='▶ 재생';}$('pvSeek').value=t.toFixed(1);draw(t);});
$('pvPlay').addEventListener('click',function(){if(!files.length)return;playing=!playing;this.textContent=playing?'⏸ 멈춤':'▶ 재생';if(playing){if(nowT()<0)seekTo(0);pv.play().catch(function(){});}else pv.pause();});
$('pvSeek').addEventListener('input',function(){seekTo(+this.value);});
function lab2At(t){var s=$('o_label2').value;labs.slice().sort(function(a,b){return a.t-b.t;}).forEach(function(l){if(l.t<=t)s=l.text;});return s;}
function draw(t){
  if(t===undefined)t=nowT();
  $('pvT').textContent=fmt(t)+' / '+fmt(mainLen());
  var col=$('o_color').value,h='';
  if($('o_title').value.trim())h+='<div class="lb" style="background:'+col+'dd"><div style="color:#FFE128">'+mk($('o_title').value)+'</div>'+(lab2At(t)?'<div style="color:#8CFF64">'+mk(lab2At(t))+'</div>':'')+'</div>';
  imgs.forEach(function(m){if(t>=m.s&&t<m.e)h+='<img class="im" src="'+m.url+'">';});
  caps.forEach(function(c){if(t>=c.s&&t<c.e)h+='<div class="cp '+(c.style==='box'?'bx':'ol')+' '+(c.pos==='middle'?'mid':'bot')+'">'+mk(c.text)+'</div>';});
  if($('o_phone').value.trim())h+='<div class="bd">'+($('o_ptop').value.trim()?'<div class="t">'+esc($('o_ptop').value)+'</div>':'')+'<div class="n">'+esc($('o_phone').value)+'</div></div>';
  $('pvOv').innerHTML=h;
}
['o_title','o_label2','o_phone','o_ptop','o_color'].forEach(function(k){$(k).addEventListener('input',function(){draw();});});
// 큰 글자
function capOpen(i){editIdx=i;var c=i>=0?caps[i]:null;$('capText').value=c?c.text:'';document.querySelector('input[name=capSt][value='+(c?c.style:'outline')+']').checked=true;document.querySelector('input[name=capPos][value='+(c?c.pos:'bottom')+']').checked=true;$('capDur').value=c?(c.e-c.s).toFixed(1):5;$('capOk').textContent=i>=0?'고치기':'넣기';$('capForm').style.display='block';$('labForm').style.display='none';chips();$('capText').focus();}
function chips(){$('capChips').innerHTML=aiCaps.length?'<small style="width:100%;color:#8A979E">✨ AI 추천 문구 (누르면 칸에 들어가요)</small>'+aiCaps.map(function(c,i){return '<button type="button" data-i="'+i+'">'+mk(c)+'</button>';}).join(''):'';}
$('capChips').addEventListener('click',function(e){var b=e.target.closest('button');if(b)$('capText').value=aiCaps[+b.dataset.i];});
$('addCap').addEventListener('click',function(){if(playing)$('pvPlay').click();capOpen(-1);});
$('capNo').addEventListener('click',function(){$('capForm').style.display='none';});
$('capOk').addEventListener('click',function(){var tx=$('capText').value.replace(/\r/g,'').split('\n').slice(0,3).join('\n');if(!tx.trim()){alert('글자를 적어 주세요.');return;}
  var d=Math.max(1,+$('capDur').value||5),s=editIdx>=0?caps[editIdx].s:Math.max(0,+nowT().toFixed(1)),o={s:s,e:+(s+d).toFixed(1),text:tx,style:document.querySelector('input[name=capSt]:checked').value,pos:document.querySelector('input[name=capPos]:checked').value};
  if(editIdx>=0)caps[editIdx]=o;else caps.push(o);$('capForm').style.display='none';drawItems();draw();});
// 이미지
$('addImg').addEventListener('click',function(){if(playing)$('pvPlay').click();$('imgPick').click();});
$('imgPick').addEventListener('change',function(){var f=this.files[0];this.value='';if(!f)return;var s=Math.max(0,+nowT().toFixed(1));imgs.push({s:s,e:+(s+4).toFixed(1),file:f,url:URL.createObjectURL(f),name:f.name});drawItems();draw();});
// 현장명 아랫줄
$('addLab').addEventListener('click',function(){if(playing)$('pvPlay').click();$('labText').value=lab2At(nowT());$('labForm').style.display='block';$('capForm').style.display='none';$('labText').focus();});
$('labNo').addEventListener('click',function(){$('labForm').style.display='none';});
$('labOk').addEventListener('click',function(){labs.push({t:Math.max(0,+nowT().toFixed(1)),text:$('labText').value.trim()});$('labForm').style.display='none';drawItems();draw();});
// 넣은 것 목록
function drawItems(){
  var all=[];caps.forEach(function(c,i){all.push({k:'c',i:i,s:c.s});});imgs.forEach(function(m,i){all.push({k:'i',i:i,s:m.s});});labs.forEach(function(l,i){all.push({k:'l',i:i,s:l.t});});
  all.sort(function(a,b){return a.s-b.s;});
  $('cdvItems').innerHTML=all.map(function(x){var o=x.k==='c'?caps[x.i]:x.k==='i'?imgs[x.i]:labs[x.i];
    var ic=x.k==='c'?(o.style==='box'?'🟥':'🔤'):x.k==='i'?'🖼':'🏷',tx=x.k==='c'?mk(o.text):x.k==='i'?esc(o.name):'현장명 아랫줄 → '+mk(o.text||'(비움)');
    return '<div class="cdv-it" data-k="'+x.k+'" data-i="'+x.i+'"><button type="button" data-a="go" title="그 장면으로">▶</button><span>'+ic+'</span>'
      +'<label>시작 <input type="number" step="0.1" min="0" data-a="s" value="'+(x.k==='l'?o.t:o.s)+'"></label>'+(x.k!=='l'?'<label>길이 <input type="number" step="0.5" min="0.5" data-a="d" value="'+(o.e-o.s).toFixed(1)+'"></label>':'')
      +'<span class="tx">'+tx+'</span>'+(x.k==='c'?'<button type="button" data-a="ed" title="고치기">✏️</button>':'')+'<button type="button" data-a="rm" title="빼기">🗑</button></div>';}).join('')
    ||'<small style="color:#8A979E">아직 넣은 게 없어요 · 재생하다 멈추고 위 버튼을 눌러 보세요</small>';
}
$('cdvItems').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;var r=b.closest('.cdv-it'),k=r.dataset.k,i=+r.dataset.i,arr=k==='c'?caps:k==='i'?imgs:labs,o=arr[i];
  if(b.dataset.a==='go'){seekTo(k==='l'?o.t:o.s);}
  if(b.dataset.a==='ed')capOpen(i);
  if(b.dataset.a==='rm'){arr.splice(i,1);drawItems();draw();}});
$('cdvItems').addEventListener('change',function(e){var r=e.target.closest('.cdv-it');if(!r)return;var k=r.dataset.k,i=+r.dataset.i,o=(k==='c'?caps:k==='i'?imgs:labs)[i],v=Math.max(0,+e.target.value||0);
  if(e.target.dataset.a==='s'){if(k==='l')o.t=v;else{var d=o.e-o.s;o.s=v;o.e=+(v+d).toFixed(1);}}
  if(e.target.dataset.a==='d'){o.e=+(o.s+Math.max(0.5,v)).toFixed(1);}
  drawItems();draw();});
drawItems();

// ---------- 내 글꼴 ----------
function fontsLoad(){post({act:'fonts'}).then(function(j){
  if(!j.ok){$('cdvFonts').innerHTML='<span class="cdv-err">'+esc(j.msg||'')+'</span>';return;}
  var sel=$('o_font'),want=sel.value||(sv&&sv.o_font)||'';sel.innerHTML='<option value="">나눔고딕 굵게 (기본)</option>'+j.fonts.map(function(f){return '<option>'+esc(f.name)+'</option>';}).join('');sel.value=want;if(sel.value!==want)sel.value='';fontPreview();
  $('cdvFonts').innerHTML=j.fonts.length?j.fonts.map(function(f){return '<div style="display:flex;gap:8px;align-items:center;padding:4px 0">🔤 '+esc(f.name)+' <small style="color:#8A979E">'+(f.size/1048576).toFixed(1)+'MB</small> <a href="#" data-fd="'+esc(f.name)+'" style="color:#C62828">지우기</a></div>';}).join(''):'<small style="color:#8A979E">아직 올린 글꼴이 없어요 · 기본은 나눔고딕 굵게예요</small>';
});}
function fontPreview(){var n=$('o_font').value,st=$('cdvStage');if(!n){st.style.removeProperty('--cdvf');return;}try{var ff=new FontFace('cdvF',"url("+SELF+"?act=fontfile&name="+encodeURIComponent(n)+")");ff.load().then(function(f){document.fonts.add(f);st.style.setProperty('--cdvf',"'cdvF'");});}catch(e){}}
$('o_font').addEventListener('change',function(){fontPreview();saveDef();});
$('cdvFonts').addEventListener('click',function(e){var n=e.target.dataset.fd;if(!n)return;e.preventDefault();if(confirm(n+' 글꼴을 지울까요?'))post({act:'fontdel',name:n}).then(fontsLoad);});
$('fontAdd').addEventListener('click',function(){$('fontPick').click();});
$('fontPick').addEventListener('change',function(){var f=this.files[0];this.value='';if(!f)return;var name=f.name.replace(/[^0-9A-Za-z가-힣_.\- ]/g,''),seq=0,tot=Math.ceil(f.size/CH)||1;
  (function next(){return post({act:'fontup',name:name,seq:seq},f.slice(seq*CH,(seq+1)*CH)).then(function(j){if(!j.ok)throw new Error(j.msg);seq++;$('fontMsg').textContent='⏫ '+Math.round(100*seq/tot)+'%';if(seq<tot)return next();});})()
  .then(function(){$('fontMsg').textContent='✅ 올렸어요';$('o_font').value=name;fontsLoad();}).catch(function(e){$('fontMsg').textContent='';alert(e.message);});});
<?php if ($ping) echo 'fontsLoad();'; else echo "\$('cdvFonts').textContent='영상 서버 연결 뒤에 쓸 수 있어요';"; ?>

// ---------- AI ----------
$('cdvAi').addEventListener('click',function(){var b=this;b.disabled=true;$('cdvAiMsg').textContent='✍️ AI가 쓰는 중… (20초쯤)';
  post({act:'ai',info:$('o_info').value,title:$('o_title').value,phone:$('o_phone').value}).then(function(j){b.disabled=false;
    if(!j.ok){$('cdvAiMsg').textContent='';alert(j.msg);return;}var r=j.r;
    $('y_title').value=r.title||'';$('y_stitle').value=r.shorts_title||'';$('y_desc').value=r.desc||'';$('y_tags').value=r.tags||'';
    if(r.thumb)$('o_thumb').value=r.thumb;if(r.label2&&!$('o_label2').value.trim())$('o_label2').value=r.label2;
    aiCaps=(r.captions||[]).filter(Boolean);chips();draw();
    $('cdvAiMsg').textContent='✅ 다 썼어요 · 큰 글자 추천 문구는 [＋ 큰 글자 여기에]에서 골라요';
  }).catch(function(){b.disabled=false;$('cdvAiMsg').textContent='';alert('끊겼어요. 다시 눌러 주세요.');});});

// ---------- 만들기 ----------
function prog(p,t){$('cdvProg').style.display='';$('cdvBar').style.width=p+'%';$('cdvTxt').textContent=t;}
function sendFile(job,f,kind,n,base,span){
  var seq=0,total=Math.ceil(f.size/CH)||1;
  function next(){var b=f.slice(seq*CH,(seq+1)*CH);return post({act:'up',job:job,kind:kind,n:n,seq:seq},b).then(function(j){if(!j.ok)throw new Error(j.msg||'올리지 못했어요');seq++;prog(Math.round(base+span*seq/total),'⏫ 올리는 중… '+f.name+' ('+Math.round(100*seq/total)+'%)');if(seq<total)return next();});}
  return next();
}
$('cdvGo').addEventListener('click',function(){
  if(EDIT)return redecor(this);
  if(!files.length){alert('영상 파일을 골라 주세요.');return;}
  var vo=document.querySelector('#cdvVoice input:checked').value;
  if(vo==='tts'&&!$('o_script').value.trim()){alert('AI 성우 대본을 적어 주세요.');return;}
  saveDef();
  var opts={title:$('o_title').value.trim(),label2:$('o_label2').value.trim(),phone:$('o_phone').value.trim(),phone_top:$('o_ptop').value.trim(),color:$('o_color').value,font:$('o_font').value,
    voice:vo,script:$('o_script').value,tts_voice:$('o_tv').value,tts_rate:$('o_rate').value,orig_vol:+$('o_ov').value,trim_start:ts(),trim_end:+$('o_te').value||0,intro:$('o_intro').checked,outro:$('o_outro').checked,
    captions:caps,images:imgN(),label_changes:labs,thumb_text:$('o_thumb').value.trim(),
    yt:{title:$('y_title').value.trim(),shorts_title:$('y_stitle').value.trim(),desc:$('y_desc').value.trim(),tags:$('y_tags').value.trim()}};
  if(vo!=='tts')delete opts.orig_vol;
  var btn=this;btn.disabled=true;var job,bgm=$('o_bgm').files[0];
  post({act:'new'}).then(function(j){if(!j.ok)throw new Error(j.msg);job=j.job;
    var p=Promise.resolve(),n=files.length+(bgm?1:0)+imgs.length,span=90/n,k=0;
    files.forEach(function(f,i){p=p.then(function(){return sendFile(job,f,'clip',i,(k++)*span,span);});});
    imgs.forEach(function(m){p=p.then(function(){return sendFile(job,m.file,'img',m.n,(k++)*span,span);});});
    if(bgm)p=p.then(function(){return sendFile(job,bgm,'bgm',0,(k++)*span,span);});
    return p;})
  .then(function(){prog(95,'🎬 만들기 시작…');return post({act:'start',job:job,opts:JSON.stringify(opts),names:files.map(function(f){return f.name;}).join(', ')});})
  .then(function(j){if(!j.ok)throw new Error(j.msg);prog(100,'✅ 영상 서버가 만들기 시작했어요. 아래 목록에서 진행 상황을 볼 수 있어요 (이 창을 닫아도 계속 만들어요)');setTimeout(function(){location.reload();},1800);})
  .catch(function(e){alert(e.message||'끊겼어요. 다시 해 주세요.');btn.disabled=false;});
});
// 이미지 번호: 예전에 넣은 건 그대로, 새로 넣은 건 다음 번호
function imgN(){var mx=-1;imgs.forEach(function(m){if(m.n!==undefined)mx=Math.max(mx,m.n);});imgs.forEach(function(m){if(m.n===undefined)m.n=++mx;});return imgs.map(function(m){return {s:m.s,e:m.e,n:m.n};});}
function decorOpts(){return {title:$('o_title').value.trim(),label2:$('o_label2').value.trim(),phone:$('o_phone').value.trim(),phone_top:$('o_ptop').value.trim(),color:$('o_color').value,font:$('o_font').value,
  intro:$('o_intro').checked,outro:$('o_outro').checked,captions:caps,images:imgN(),label_changes:labs,thumb_text:$('o_thumb').value.trim(),
  yt:{title:$('y_title').value.trim(),shorts_title:$('y_stitle').value.trim(),desc:$('y_desc').value.trim(),tags:$('y_tags').value.trim()}};}
// ---------- 만든 영상 고치기 (글자 · 이미지 · 대표번호 · 썸네일 · 유튜브 글) ----------
function editLoad(job,o){
  EDIT={job:job};document.querySelector('.cdv').classList.add('ed');
  var v=function(id,x){$(id).value=x||'';};
  v('o_title',o.title);v('o_label2',o.label2);v('o_phone',o.phone);v('o_ptop',o.phone_top);$('o_color').value=o.color||'#1F3A5F';
  if(o.font){var has=[].some.call($('o_font').options,function(op){return op.value===o.font;});if(!has)$('o_font').insertAdjacentHTML('beforeend','<option>'+esc(o.font)+'</option>');}$('o_font').value=o.font||'';fontPreview();
  $('o_intro').checked=o.intro!==false;$('o_outro').checked=o.outro!==false;v('o_thumb',o.thumb_text);
  var y=o.yt||{};v('y_title',y.title);v('y_stitle',y.shorts_title);v('y_desc',y.desc);v('y_tags',y.tags);
  caps=JSON.parse(JSON.stringify(o.captions||[]));labs=JSON.parse(JSON.stringify(o.label_changes||[]));
  imgs=(o.images||[]).map(function(m){var nn=('0'+m.n).slice(-2);return {s:m.s,e:m.e,n:m.n,name:'넣었던 이미지 '+(m.n+1),url:fileUrl(job,'img'+nn+'.bin')};});
  files=[{name:'만든 영상',size:0}];urls=[fileUrl(job,'src.mp4')];durs=[0];cur=-1;
  var t=document.createElement('video');t.preload='metadata';t.onloadedmetadata=function(){durs[0]=t.duration||0;pvInit();draw();};t.src=urls[0];
  $('cdvHd').textContent='✏️ 만든 영상 고치기';
  $('cdvEditBar').style.display='';$('cdvEditBar').innerHTML='✏️ <b>'+esc(o.title||'(제목 없음)')+'</b> 고치는 중이에요 · 글자 · 이미지 · 현장명 · 대표번호 · 썸네일 · 유튜브 글을 고치고, 넣은 건 🗑 로 뺄 수 있어요 (목소리 · 자막은 그대로) <button type="button" class="cd-btn cd-btn-line" id="edCancel" style="height:32px;margin-left:6px">고치기 그만</button>';
  $('edCancel').onclick=function(){location.reload();};
  $('cdvGo').textContent='🔁 고친 대로 다시 만들기';$('cdvGo').disabled=false;
  list();pvInit();drawItems();draw();$('cdvNew').scrollIntoView({behavior:'smooth'});
}
function redecor(btn){
  btn.disabled=true;var opts=decorOpts(),nw=imgs.filter(function(m){return m.file;}),p=Promise.resolve(),k=0,span=90/Math.max(1,nw.length);
  nw.forEach(function(m){p=p.then(function(){return sendFile(EDIT.job,m.file,'img',m.n,(k++)*span,span);});});
  p.then(function(){prog(95,'🔁 다시 만들기 시작…');return post({act:'redecor',job:EDIT.job,opts:JSON.stringify(opts)});})
   .then(function(j){if(!j.ok)throw new Error(j.msg);prog(100,'✅ 고친 대로 다시 만들기 시작했어요 (목소리 · 자막은 그대로라 더 빨라요)');EDIT=null;setTimeout(function(){location.reload();},1500);})
   .catch(function(e){alert(e.message||'끊겼어요. 다시 해 주세요.');btn.disabled=false;});
}
window.addEventListener('beforeunload',function(e){if(!EDIT&&(caps.length||imgs.length)&&!$('cdvGo').disabled){e.preventDefault();e.returnValue='';}});

// ---------- 목록 · 진행 상황 ----------
function fileUrl(job,n,dl){return SELF+'?act=file&job='+job+'&name='+n+(dl?'&dl=1':'');}
function render(box,j){
  var st=box.querySelector('.cdv-st'),job=box.dataset.job;
  if(j.status==='queued'||j.status==='working'){st.innerHTML='<div class="cdv-bar"><b style="width:'+(j.progress||2)+'%"></b></div>⏳ '+esc(j.step||'')+' ('+(j.progress||0)+'%)';return true;}
  if(j.status==='error'){st.innerHTML='<span class="cdv-err">❌ '+esc(j.err||'만들지 못했어요')+'</span><div class="cdv-btns"><button class="cd-btn cd-btn-line" data-del>🗑 지우기</button></div>';return false;}
  st.innerHTML='<div class="cdv-res"><div><b>📺 가로 영상</b><video controls preload="metadata" src="'+fileUrl(job,'long.mp4')+'" poster="'+fileUrl(job,'thumb.jpg')+'"></video>'
   +'<div class="cdv-btns"><a class="cd-btn cd-btn-main" href="'+fileUrl(job,'long.mp4',1)+'">⬇ 가로 영상</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'thumb.jpg',1)+'">⬇ 썸네일</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'youtube.txt',1)+'">⬇ 유튜브 글</a><button class="cd-btn cd-btn-line" data-yt>📋 유튜브 글 복사</button></div></div>'
   +'<div><b>📱 쇼츠</b><video controls preload="metadata" src="'+fileUrl(job,'shorts.mp4')+'" poster="'+fileUrl(job,'thumb_shorts.jpg')+'" style="max-height:420px"></video>'
   +'<div class="cdv-btns"><a class="cd-btn cd-btn-main" href="'+fileUrl(job,'shorts.mp4',1)+'">⬇ 쇼츠</a><a class="cd-btn cd-btn-line" href="'+fileUrl(job,'thumb_shorts.jpg',1)+'">⬇ 쇼츠 표지</a></div></div></div>'
   +(j.opts&&j.opts.voice!=='none'?'<details class="cdv-subs" style="margin-top:10px"><summary style="cursor:pointer;font-weight:700">✏️ 자막 고치기 <small style="font-weight:400;color:#8A979E">(한 줄 = 자막 한 장면 · 고친 뒤 [다시 만들기])</small></summary><textarea></textarea><div class="cdv-btns"><button class="cd-btn cd-btn-main" data-re>🔁 자막 고쳐서 다시 만들기</button></div></details>':'')
   +'<div class="cdv-btns"><button class="cd-btn cd-btn-main" data-edit>🎨 글자 · 이미지 고쳐서 다시 만들기</button><button class="cd-btn cd-btn-line" data-del style="color:#C62828">🗑 지우기</button>'+(j.took?'<small style="color:#8A979E;align-self:center">만드는 데 '+Math.round(j.took/60*10)/10+'분</small>':'')+'</div>';
  box._opts=j.opts||{};
  var ta=st.querySelector('textarea');
  if(ta)fetch(fileUrl(job,'subs.json')).then(function(r){return r.json();}).then(function(s){box._subs=s;ta.value=s.map(function(x){return x.t;}).join('\n');}).catch(function(){});
  return false;
}
function poll(box){post({act:'status',job:box.dataset.job}).then(function(j){if(!j.ok){box.querySelector('.cdv-st').innerHTML='<span class="cdv-err">'+esc(j.msg||'')+'</span> <button class="cd-btn cd-btn-line" data-del>🗑 목록에서 지우기</button>';return;}if(render(box,j.job))setTimeout(function(){poll(box);},4000);});}
document.querySelectorAll('.cdv-job').forEach(poll);
$('cdvJobs').addEventListener('click',function(e){
  var box=e.target.closest('.cdv-job');if(!box)return;var job=box.dataset.job;
  if(e.target.matches('[data-edit]')){if(EDIT||((caps.length||imgs.length)&&!confirm('지금 만들던 내용은 사라져요. 이 영상을 고칠까요?')))return;editLoad(job,box._opts||{});return;}
  if(e.target.matches('[data-del]')){if(confirm('이 영상을 지울까요? (영상 서버에서도 지워요)'))post({act:'del',job:job}).then(function(){box.remove();});}
  if(e.target.matches('[data-yt]')){fetch(fileUrl(job,'youtube.txt')).then(function(r){return r.text();}).then(function(t){navigator.clipboard.writeText(t).then(function(){e.target.textContent='✅ 복사됨';});});}
  if(e.target.matches('[data-re]')){
    var lines=box.querySelector('textarea').value.split('\n').map(function(x){return x.trim();}).filter(Boolean),old=box._subs||[];
    var subs=lines.map(function(t,i){var o=old[i]||old[old.length-1]||{s:0,e:3};return {s:o.s,e:o.e,t:t};});
    if(old.length&&lines.length!==old.length&&!confirm('줄 수가 바뀌었어요 ('+old.length+' → '+lines.length+'). 원래 목소리 영상이면 자막 시간이 어긋날 수 있어요. 그래도 할까요?'))return;
    post({act:'rerender',job:job,subs:JSON.stringify(subs)}).then(function(j){if(!j.ok){alert(j.msg);return;}poll(box);});
  }
});
})();
</script>
<?php include_once(G5_PATH.'/tail.php');
