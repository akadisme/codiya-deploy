<?php
/**
 * [v533 · v535 밝은 노랑] 분양타겟문자 페이지(codiya.kr/target/) 상담 신청 버튼을 눈에 더 띄게
 *  · 전화 버튼(tel: 링크 중 '상담' 글이 있는 것) → 큰 번호 + 작은 '타겟문자 상담 신청 · 무료' · 반짝이는 테두리 · 흔들리는 전화 아이콘
 *  · 페이지 파일은 안 건드려요 (이 파일만 지우면 예전 버튼으로)
 * 업로드 위치: /var/www/html/extend/cd_target_cta.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (!preg_match('#^/target(/|/index\.php)?$#', (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH))) return;

ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</body>') === false) return $html;
    $add = <<<'H'
<style>
a.cd-cta{position:relative;display:flex!important;align-items:center;justify-content:center;gap:16px;width:100%;max-width:560px;margin:0 auto;box-sizing:border-box;
 padding:18px 22px!important;border-radius:22px!important;text-decoration:none!important;color:#14213D!important;
 background:linear-gradient(135deg,#FFFBD6 0%,#FFF27A 50%,#FFE83D 100%)!important;border:3px solid #fff!important;
 box-shadow:0 10px 28px rgba(255,236,90,.40),0 0 0 0 rgba(255,240,120,.7)!important;margin-top:14px!important;animation:cdCtaPulse 1.8s ease-out infinite;transition:transform .15s}
a.cd-cta:hover,a.cd-cta:active{transform:translateY(-2px) scale(1.02)}
a.cd-cta .cc-ic{flex:none;display:grid;place-items:center;width:58px;height:58px;border-radius:50%;background:#14213D;color:#FFD84D;font-size:28px;animation:cdCtaRing 1.6s ease-in-out infinite}
a.cd-cta .cc-t{display:flex;flex-direction:column;align-items:flex-start;line-height:1.15;text-align:left}
a.cd-cta .cc-t small{font-size:16px;font-weight:800;color:#3D4A66;letter-spacing:-.2px}
a.cd-cta .cc-t b{font-size:40px;font-weight:900;letter-spacing:-.5px;color:#14213D;font-variant-numeric:tabular-nums}
a.cd-cta .cc-go{flex:none;font-size:15px;font-weight:900;background:#14213D;color:#fff;border-radius:99px;padding:8px 14px;white-space:nowrap}
a.cd-cta .cc-free{position:absolute;top:-14px;right:18px;background:#FF4D4F;color:#fff;font-size:13px;font-weight:900;padding:4px 10px;border-radius:99px;box-shadow:0 4px 10px rgba(255,77,79,.4)}
@keyframes cdCtaPulse{0%{box-shadow:0 10px 28px rgba(255,236,90,.40),0 0 0 0 rgba(255,240,120,.8)}70%{box-shadow:0 10px 28px rgba(255,236,90,.40),0 0 0 18px rgba(255,240,120,0)}100%{box-shadow:0 10px 28px rgba(255,236,90,.40),0 0 0 0 rgba(255,240,120,0)}}
@keyframes cdCtaRing{0%,60%,100%{transform:rotate(0)}10%,30%,50%{transform:rotate(-14deg)}20%,40%{transform:rotate(14deg)}}
@media(max-width:600px){a.cd-cta{gap:12px;padding:16px 14px!important}a.cd-cta .cc-ic{width:50px;height:50px;font-size:24px}a.cd-cta .cc-t small{font-size:14.5px}a.cd-cta .cc-t b{font-size:33px}a.cd-cta .cc-go{display:none}}
</style>
<script>(function(){function go(){document.querySelectorAll('a[href^="tel:"]').forEach(function(a){
 var t=(a.textContent||'').replace(/\s+/g,' ').trim();if(!/상담/.test(t)||a.classList.contains('cd-cta'))return;
 var m=t.match(/[0-9]{2,4}-[0-9]{3,4}(-[0-9]{4})?/);var num=m?m[0]:a.getAttribute('href').replace('tel:','');
 a.classList.add('cd-cta');a.innerHTML='<span class="cc-free">무료 상담</span><span class="cc-ic"><svg viewBox="0 0 24 24" width="30" height="30" fill="#FFD84D"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/></svg></span><span class="cc-t"><small>분양타겟 문자 상담 신청</small><b>'+num+'</b></span><span class="cc-go">지금 전화 ›</span>';});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();})();</script>
H;
    $e = strripos($html, '</body>');
    return substr($html, 0, $e).$add.substr($html, $e);
});
