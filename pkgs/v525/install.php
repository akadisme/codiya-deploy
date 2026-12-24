<?php
/** [v525] 동영상 제작(my/video.php) 화면 칸 모양 맞추기 — 입력칸을 다른 관리자 화면처럼 꽉 찬 둥근 칸으로, 토글 스위치 겹침 고침 · 기능은 안 건드려요 · 백업 .bak525 */
$f = '/var/www/html/my/video.php'; $s = (string)@file_get_contents($f);
if ($s === '') { echo "❌ my/video.php 없음 (v520 먼저: sudo codiya-update v520)\n"; exit(1); }
if (strpos($s, '[v525]') !== false) { echo "✅ 이미 고쳐져 있어요\n"; exit(0); }
$css = <<<'CSS'
/* [v525] 칸 모양 맞추기 */
.cdv-grid>label{display:block!important;margin:0}
.cdv .ca-input{display:block;width:100%!important;max-width:none;height:44px;margin:6px 0 0;box-sizing:border-box;border:1px solid #CCD6DB;border-radius:10px;padding:0 12px;font-size:15px;font-weight:400;color:#25313A;background:#fff;font-family:inherit}
.cdv .ca-input:focus{outline:none;border-color:#0AA394;box-shadow:0 0 0 3px rgba(10,163,148,.15)}
.cdv textarea.ca-input{height:auto;padding:10px 12px;line-height:1.6}
.cdv input[type=color].ca-input{width:90px!important;padding:4px;cursor:pointer}
.cdv input[type=file].ca-input{height:auto;padding:9px 12px!important;font-size:14px}
.cdv-swbox{display:flex;flex-direction:column;gap:6px}
.cdv-swbox>b{font-size:14px;color:#3B4850}
.cdv-swrow{display:flex;gap:8px;flex-wrap:wrap}
.cdv .cdv-sw{display:flex!important;flex:1;min-width:170px;align-items:center;gap:10px;height:44px;margin:0;padding:0 12px;box-sizing:border-box;border:1px solid #CCD6DB;border-radius:10px;background:#fff;font-size:14px;font-weight:700;color:#3B4850;cursor:pointer;flex-direction:row}
.cdv .cdv-sw input{display:none!important}
.cdv .cdv-sw .cdv-k{position:relative;display:inline-block;width:42px;height:24px;flex:none;border-radius:99px;background:#CBD5DA;transition:.15s}
.cdv .cdv-sw .cdv-k:after{content:'';position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.2);transition:.15s}
.cdv .cdv-sw input:checked+.cdv-k{background:#0AA394}
.cdv .cdv-sw input:checked+.cdv-k:after{left:21px}
CSS;
$old_sw = '<div style="padding-top:24px"><label class="cdv-sw"><input type="checkbox" id="o_intro" checked><i></i>표지 화면</label><label class="cdv-sw"><input type="checkbox" id="o_outro" checked><i></i>끝 화면 (상담 문의)</label></div>';
$new_sw = '<div class="cdv-swbox"><b>앞 · 끝 화면</b><div class="cdv-swrow"><label class="cdv-sw"><input type="checkbox" id="o_intro" checked><span class="cdv-k"></span>표지 화면</label><label class="cdv-sw"><input type="checkbox" id="o_outro" checked><span class="cdv-k"></span>끝 화면 (상담 문의)</label></div></div>';
$n = $s;
$n = preg_replace('~\n</style>\n<div class="cdv">~', "\n$css\n</style>\n<div class=\"cdv\">", $n, 1, $c1);
$n = str_replace($old_sw, $new_sw, $n, $c2);
$n = str_replace(' style="height:44px;padding:4px"', '', $n);
if (!$c1 || !$c2) { echo "❌ 고칠 자리를 못 찾음 (스타일 $c1 · 스위치 $c2) → 안 바꿈\n"; exit(1); }
copy($f, "$f.bak525"); file_put_contents($f, $n);
exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc);
if ($rc) { copy("$f.bak525", $f); echo "❌ 문법 오류 → 되돌림\n"; exit(1); }
echo "✅ 동영상 제작 화면 칸 모양 · 토글 스위치 고침 → codiya.kr/my/video.php (새로고침)\n";
