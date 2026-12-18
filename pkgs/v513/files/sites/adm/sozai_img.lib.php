<?php
/**
 * 🖼 소재제작 사진 [v513] — 페이지마다 사진 여러 장 (🔖 참고 · 🏁 완성)
 *  · 올리기: [📷 참고 사진] [🏁 완성 소재] 버튼 · 끌어다 놓기 · 캡처 후 Ctrl+V 붙여넣기 (그 페이지 안에서)
 *  · 사진마다: 누르면 크게 · [📋 복사](챗GPT 등에 바로 붙여넣기) · [⬇ 받기] · [참고↔완성] · [✕ 지우기]
 *  · 저장: /var/www/html/data/codiya_sozai/<페이지 id>/ (최고관리자만 · 이 화면을 거쳐서만 보여요) · 목록은 codiya_sozai.json 의 imgs
 *  · 페이지를 지우면 사진 폴더도 같이 지워요
 * 업로드 위치: /var/www/html/sites/adm/sozai_img.lib.php
 */
if (!defined('_GNUBOARD_')) exit;

function szi_dir($id = '')
{
    $d = G5_DATA_PATH.'/codiya_sozai';
    if (!is_dir($d)) { @mkdir($d, 0755, true); @file_put_contents($d.'/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($d.'/index.php', ''); }
    if ($id !== '') { $d .= '/'.preg_replace('/[^a-z0-9]/', '', $id); if (!is_dir($d)) @mkdir($d, 0755, true); }
    return $d;
}
function szi_rmdir($id)
{
    $id = preg_replace('/[^a-z0-9]/', '', (string)$id); if ($id === '') return;
    $d = G5_DATA_PATH.'/codiya_sozai/'.$id; if (!is_dir($d)) return;
    foreach (glob($d.'/*') ?: array() as $f) @unlink($f); @rmdir($d);
}
function szi_json($ok, $msg = '', $more = array()) { while (ob_get_level()) @ob_end_clean(); header('Content-Type: application/json; charset=utf-8'); echo json_encode(array_merge(array('ok' => $ok, 'msg' => $msg), $more), JSON_UNESCAPED_UNICODE); exit; }

/** 사진 보여 주기 · 받기 (GET img=페이지id/파일) */
function szi_serve()
{
    $v = (string)($_GET['img'] ?? '');
    if (!preg_match('#^([a-z0-9]+)/([a-z0-9]+\.(jpg|png|webp|gif))$#', $v, $m)) { http_response_code(404); exit; }
    $f = G5_DATA_PATH.'/codiya_sozai/'.$m[1].'/'.$m[2];
    if (!is_file($f)) { http_response_code(404); exit; }
    $ct = array('jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif');
    @session_write_close(); while (ob_get_level()) @ob_end_clean();
    header('Content-Type: '.$ct[$m[3]]); header('Content-Length: '.filesize($f)); header('Cache-Control: private, max-age=31536000');
    if (!empty($_GET['dl'])) header('Content-Disposition: attachment; filename="sozai_'.$m[2].'"');
    readfile($f); exit;
}

/** img_up · img_del · img_kind (AJAX) */
function szi_handle($act, $id, &$list, $db)
{
    $k = -1; foreach ($list as $i => $x) if ($x['id'] === $id) $k = $i;
    if ($id === '' || $k < 0) szi_json(false, '페이지를 먼저 저장해 주세요.');
    $imgs = isset($list[$k]['imgs']) && is_array($list[$k]['imgs']) ? $list[$k]['imgs'] : array();
    if ($act === 'img_up') {
        $kind = ($_POST['kind'] ?? '') === 'done' ? 'done' : 'ref';
        $added = array();
        $fs = $_FILES['f'] ?? null; if (!$fs) szi_json(false, '사진을 받지 못했어요.');
        $n = is_array($fs['tmp_name']) ? count($fs['tmp_name']) : 1;
        for ($i = 0; $i < $n && count($imgs) < 60; $i++) {
            $tmp = is_array($fs['tmp_name']) ? $fs['tmp_name'][$i] : $fs['tmp_name'];
            if (!$tmp || !is_uploaded_file($tmp) || filesize($tmp) > 25 * 1024 * 1024) continue;
            $info = @getimagesize($tmp); if (!$info) continue;
            $ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif')[$info[2]] ?? '';
            if ($ext === '') continue;
            $name = bin2hex(random_bytes(6)).'.'.$ext;
            if (!@move_uploaded_file($tmp, szi_dir($id).'/'.$name)) continue;
            @chmod(szi_dir($id).'/'.$name, 0644);
            $row = array('f' => $name, 'k' => $kind, 'w' => (int)$info[0], 'h' => (int)$info[1], 'at' => G5_TIME_YMDHIS);
            $imgs[] = $row; $added[] = $row;
        }
        if (!$added) szi_json(false, '사진을 올리지 못했어요 (jpg · png · webp · gif · 25MB 까지 · 페이지마다 60장까지).');
        $list[$k]['imgs'] = $imgs; sz_save($db, $list);
        szi_json(true, '', array('imgs' => $imgs));
    }
    $f = preg_replace('/[^a-z0-9.]/', '', (string)($_POST['f'] ?? ''));
    $j = -1; foreach ($imgs as $i => $im) if ($im['f'] === $f) $j = $i;
    if ($j < 0) szi_json(false, '사진을 찾지 못했어요.');
    if ($act === 'img_del') { @unlink(G5_DATA_PATH.'/codiya_sozai/'.$id.'/'.$f); array_splice($imgs, $j, 1); }
    elseif ($act === 'img_kind') { $imgs[$j]['k'] = $imgs[$j]['k'] === 'done' ? 'ref' : 'done'; }
    else szi_json(false, 'bad request');
    $list[$k]['imgs'] = array_values($imgs); sz_save($db, $list);
    szi_json(true, '', array('imgs' => array_values($imgs)));
}

/** 페이지 아래 사진 칸 */
function szi_box($x, $h)
{
    if (($x['id'] ?? '') === '') return '<div class="szi-box szi-wait">🖼 [💾 저장] 한 뒤에 사진을 올릴 수 있어요</div>';
    $imgs = isset($x['imgs']) && is_array($x['imgs']) ? $x['imgs'] : array();
    return '<div class="szi-box" data-id="'.$h($x['id']).'" data-imgs="'.$h(json_encode($imgs, JSON_UNESCAPED_UNICODE)).'">'
        .'<div class="szi-bar"><b>🖼 사진</b><label class="cd-btn cd-btn-line szi-up" data-k="ref">🔖 참고 사진 올리기<input type="file" accept="image/*" multiple hidden></label>'
        .'<label class="cd-btn cd-btn-line szi-up szi-up-done" data-k="done">🏁 완성 소재 올리기<input type="file" accept="image/*" multiple hidden></label>'
        .'<span class="hp-sub">끌어다 놓기 · 캡처 후 이 페이지를 누르고 <b>Ctrl+V</b> 도 돼요 (참고로 들어가요)</span></div>'
        .'<div class="szi-grid"></div></div>';
}

/** 화면 꾸밈 · 동작 */
function szi_assets($tk, $self)
{
    ob_start(); ?>
<style>
.szi-box{margin-top:12px;border:1px dashed #CFDCE0;border-radius:12px;padding:10px 12px;background:#FBFDFD}
.szi-box.on{border-color:#0AA394;background:#EEF9F7}
.szi-wait{color:#8A979E;font-size:14px}
.szi-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.szi-bar>b{font-size:15px;color:#3B4850}
.szi-up{height:34px!important;font-size:13.5px!important;cursor:pointer}
.szi-up-done{color:#B4570B!important;border-color:#F1C9A4!important}
.szi-grid{display:flex;flex-wrap:wrap;gap:10px;margin-top:10px}
.szi-grid:empty{display:none}
.szi-it{width:150px;border:2px solid #9FD8D1;border-radius:10px;overflow:hidden;background:#fff;position:relative}
.szi-it.done{border-color:#F3B27A}
.szi-it img{width:100%;height:120px;object-fit:cover;display:block;cursor:zoom-in;background:#EEF1F3}
.szi-tag{position:absolute;top:6px;left:6px;font-size:12px;font-weight:800;padding:2px 8px;border-radius:99px;background:#E6F7F4;color:#0B6E66;border:0;cursor:pointer}
.szi-it.done .szi-tag{background:#FFF0E2;color:#B4570B}
.szi-act{display:flex;justify-content:space-between;padding:4px}
.szi-act button,.szi-act a{border:0;background:none;font-size:13px;cursor:pointer;padding:4px 5px;border-radius:6px;color:#3B4850;text-decoration:none}
.szi-act button:hover,.szi-act a:hover{background:#F0F4F5}
.szi-zoom{position:fixed;inset:0;background:rgba(20,30,35,.85);display:none;align-items:center;justify-content:center;z-index:9999;padding:16px;cursor:zoom-out}
.szi-zoom img{max-width:100%;max-height:100%;border-radius:8px}
.szi-msg{font-size:13px;color:#0B6E66;margin-left:4px}
</style>
<div class="szi-zoom" id="sziZoom"><img alt=""></div>
<script>
(function(){
var TOK=<?php echo json_encode($tk) ?>, SELF=<?php echo json_encode($self) ?>;
function url(id,f,dl){return SELF+'?img='+id+'/'+f+(dl?'&dl=1':'');}
function post(fd){fd.append('tok',TOK);return fetch(SELF,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function shrink(f){ // 아주 큰 사진은 올리기 전에 줄여요 (가로·세로 3000 · 8MB 넘을 때만)
  return new Promise(function(ok){
    if(!/^image\/(jpeg|png|webp)$/.test(f.type)||f.size<8*1024*1024){ok(f);return;}
    var im=new Image();im.onload=function(){var s=Math.min(1,3000/Math.max(im.width,im.height)),c=document.createElement('canvas');c.width=Math.round(im.width*s);c.height=Math.round(im.height*s);
      c.getContext('2d').drawImage(im,0,0,c.width,c.height);c.toBlob(function(b){ok(b?new File([b],'p.jpg',{type:'image/jpeg'}):f);},'image/jpeg',0.9);URL.revokeObjectURL(im.src);};
    im.onerror=function(){ok(f);};im.src=URL.createObjectURL(f);});
}
function msg(box,t){var m=box.querySelector('.szi-msg');if(!m){m=document.createElement('span');m.className='szi-msg';box.querySelector('.szi-bar').appendChild(m);}m.textContent=t;if(t)setTimeout(function(){if(m.textContent===t)m.textContent='';},2500);}
function upload(box,files,kind){
  files=Array.prototype.filter.call(files||[],function(f){return /^image\//.test(f.type);});if(!files.length)return;
  msg(box,'⏳ 올리는 중… ('+files.length+'장)');
  Promise.all(files.map(shrink)).then(function(fs){var fd=new FormData();fd.append('act','img_up');fd.append('id',box.dataset.id);fd.append('kind',kind);
    fs.forEach(function(f,i){fd.append('f[]',f,f.name||('p'+i+'.png'));});
    return post(fd);}).then(function(j){if(!j.ok){alert(j.msg||'올리지 못했어요.');msg(box,'');return;}box._imgs=j.imgs;draw(box);msg(box,'✅ 올렸어요');})
  .catch(function(){alert('올리다가 끊겼어요. 다시 해 주세요.');msg(box,'');});
}
function toPng(src){return new Promise(function(ok,no){var im=new Image();im.onload=function(){var c=document.createElement('canvas');c.width=im.naturalWidth;c.height=im.naturalHeight;c.getContext('2d').drawImage(im,0,0);c.toBlob(function(b){b?ok(b):no();},'image/png');};im.onerror=no;im.src=src;});}
function copyImg(src,btn){
  var o=btn.textContent,done=function(t){btn.textContent=t;setTimeout(function(){btn.textContent=o;},1600);};
  if(!navigator.clipboard||!window.ClipboardItem){alert('이 브라우저는 사진 복사를 못 해요. [⬇ 받기]로 받아서 올려 주세요.');return;}
  // 크롬: 사진을 만드는 동안 기다리게 Promise 를 그대로 넘겨요
  try{navigator.clipboard.write([new ClipboardItem({'image/png':toPng(src)})]).then(function(){done('✅ 복사됨');},function(){done('❌ 실패');});}
  catch(e){toPng(src).then(function(b){return navigator.clipboard.write([new ClipboardItem({'image/png':b})]);}).then(function(){done('✅ 복사됨');},function(){done('❌ 실패');});}
}
function act(box,a,f){var fd=new FormData();fd.append('act',a);fd.append('id',box.dataset.id);fd.append('f',f);post(fd).then(function(j){if(!j.ok){alert(j.msg||'하지 못했어요.');return;}box._imgs=j.imgs;draw(box);});}
function draw(box){
  var g=box.querySelector('.szi-grid'),id=box.dataset.id;g.innerHTML='';
  var list=(box._imgs||[]).slice().sort(function(a,b){return (a.k===b.k?0:(a.k==='ref'?-1:1));});
  list.forEach(function(im){
    var d=document.createElement('div');d.className='szi-it'+(im.k==='done'?' done':'');
    var src=url(id,im.f);
    d.innerHTML='<img loading="lazy" alt=""><button type="button" class="szi-tag" title="눌러서 참고 ↔ 완성 바꾸기">'+(im.k==='done'?'🏁 완성':'🔖 참고')+'</button>'
      +'<div class="szi-act"><button type="button" class="b-cp" title="복사해서 챗GPT 등에 Ctrl+V">📋 복사</button><a class="b-dl" title="내 컴퓨터로 받기">⬇ 받기</a><button type="button" class="b-x" title="지우기" style="color:#C62828">✕</button></div>';
    d.querySelector('img').src=src;d.querySelector('.b-dl').href=url(id,im.f,1);
    d.querySelector('img').addEventListener('click',function(){var z=document.getElementById('sziZoom');z.querySelector('img').src=src;z.style.display='flex';});
    d.querySelector('.szi-tag').addEventListener('click',function(){act(box,'img_kind',im.f);});
    d.querySelector('.b-cp').addEventListener('click',function(){copyImg(src,this);});
    d.querySelector('.b-x').addEventListener('click',function(){if(confirm('이 사진을 지울까요?'))act(box,'img_del',im.f);});
    g.appendChild(d);
  });
}
function bind(box){
  if(box._b||!box.dataset.id)return;box._b=1;
  try{box._imgs=JSON.parse(box.dataset.imgs||'[]');}catch(e){box._imgs=[];}draw(box);
  box.querySelectorAll('.szi-up').forEach(function(l){var i=l.querySelector('input');i.addEventListener('change',function(){upload(box,i.files,l.dataset.k);i.value='';});});
  ['dragenter','dragover'].forEach(function(e){box.addEventListener(e,function(ev){ev.preventDefault();box.classList.add('on');});});
  ['dragleave','drop'].forEach(function(e){box.addEventListener(e,function(ev){ev.preventDefault();box.classList.remove('on');});});
  box.addEventListener('drop',function(ev){upload(box,ev.dataTransfer.files,'ref');});
  var pg=box.closest('.sz-pg')||box;
  pg.addEventListener('mousedown',function(){LAST=box;});pg.addEventListener('focusin',function(){LAST=box;});
}
var LAST=null; // 마지막으로 누른 페이지에 Ctrl+V 사진 붙여넣기
document.addEventListener('paste',function(ev){
  var it=(ev.clipboardData||{}).items||[],fs=[];for(var i=0;i<it.length;i++)if(it[i].kind==='file'&&/^image\//.test(it[i].type))fs.push(it[i].getAsFile());
  if(!fs.length)return;
  var a=document.activeElement,pg=a&&a.closest?a.closest('.sz-pg'):null,box=pg?pg.querySelector('.szi-box[data-id]'):LAST;
  if(!box||!box.dataset.id){if(pg||LAST)alert('[💾 저장] 한 뒤에 사진을 붙여넣을 수 있어요.');return;}
  ev.preventDefault();upload(box,fs,'ref');
});
document.querySelectorAll('.szi-box').forEach(bind);
document.getElementById('sziZoom').addEventListener('click',function(){this.style.display='none';});
})();
</script>
<?php return ob_get_clean();
}
