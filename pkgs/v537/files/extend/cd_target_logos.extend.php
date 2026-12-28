<?php
/**
 * [v530 · v532 로고 5개 더 · v534 토스 · v537 우리카드 (페이지에 없으면 롯데카드 옆에 붙여요)] 분양타겟문자 페이지(codiya.kr/target/)의 채널 이름 글자를 LMS 페이지(/lms/)에서 쓰는 로고 그림으로 바꿔 보여요
 *  · 로고: data/mklms/lms_*.png (v521) · 로고가 없는 채널은 글자 그대로
 *  · 페이지 파일은 안 건드려요 (이 파일만 지우면 예전 글자로)
 * 업로드 위치: /var/www/html/extend/cd_target_logos.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (!preg_match('#^/target(/|/index\.php)?$#', (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH))) return;

ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</body>') === false) return $html;
    $u = G5_DATA_URL.'/mklms/';
    $map = array(
        'LG U+' => 'lgu', 'LGU+' => 'lgu', 'LG유플러스' => 'lgu', 'SKT' => 'skt', 'SK텔레콤' => 'skt', 'KT' => 'kt',
        '신한카드' => 'shinhan', '현대카드' => 'hyundai', '삼성카드' => 'samsung', 'KB국민카드' => 'kb', '국민카드' => 'kb',
        '롯데카드' => 'lotte', '하나카드' => 'hana', 'BC카드' => 'bc', '비씨카드' => 'bc',
        '롯데 L.POINT' => 'lpoint', 'L.POINT' => 'lpoint', '엘포인트' => 'lpoint', 'OK캐쉬백' => 'okcashbag', 'OK캐시백' => 'okcashbag',
        '호갱노노' => 'hogang', '직방' => 'zigbang', 'TMAP' => 'tmap', '티맵' => 'tmap', '네이버부동산' => 'naverland', '네이버 부동산' => 'naverland',
        'NICE평가정보' => 'nice',
        // [v532] 새 로고 5개
        '신세계포인트' => 'ssgpoint', '신세계 포인트' => 'ssgpoint', 'SHINSEGAE POINT' => 'ssgpoint', 'SSG포인트' => 'ssgpoint',
        'H.POINT' => 'hpoint', 'H POINT' => 'hpoint', 'H.포인트' => 'hpoint', '에이치포인트' => 'hpoint',
        'CJ ONE' => 'cjone', 'CJONE' => 'cjone', 'CJ원' => 'cjone',
        '네이버페이' => 'npay', 'NPAY' => 'npay', 'N PAY' => 'npay', '카카오페이' => 'kakaopay', 'KAKAOPAY' => 'kakaopay',
        '토스' => 'toss', 'TOSS' => 'toss', // [v534]
        '우리카드' => 'woori', // [v537]
    );
    $js = array();
    foreach ($map as $k => $v) $js[preg_replace('/\s+/u', '', mb_strtoupper($k, 'UTF-8'))] = $u.'lms_'.$v.'.png';
    $add = '<style>.cd-tlogo{display:inline-block;height:34px;width:auto;max-width:150px;object-fit:contain;vertical-align:middle;opacity:1!important;filter:none!important}</style>'
        .'<script>(function(){var M='.json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).';'
        .'function go(){document.querySelectorAll("body *").forEach(function(e){if(e.children.length||/^(SCRIPT|STYLE|TITLE|OPTION|TEXTAREA|BUTTON|A|H1|H2|H3|LABEL)$/.test(e.tagName))return;'
        .'var t=(e.textContent||"").replace(/\s+/g,"").toUpperCase();if(!M[t])return;var n=e.textContent.trim();'
        .'e.innerHTML="";var i=new Image();i.src=M[t];i.alt=n;i.title=n;i.className="cd-tlogo";e.appendChild(i);e.style.opacity="1";e.style.filter="none";});}'
        .'function addW(){if(document.querySelector("img.cd-tlogo[src*=\\"lms_woori\\"]"))return;'
        .'document.querySelectorAll("img.cd-tlogo[src*=\\"lms_lotte\\"]").forEach(function(im){var el=im.parentElement,cl=el.cloneNode(true),i2=cl.querySelector("img");'
        .'i2.src='.json_encode($u.'lms_woori.png', JSON_UNESCAPED_SLASHES).';i2.alt=i2.title="우리카드";el.parentNode.insertBefore(cl,el.nextSibling);});}'
        .'function all(){go();addW();}'
        .'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",all);else all();})();</script>';
    $e = strripos($html, '</body>');
    return substr($html, 0, $e).$add.substr($html, $e);
});
