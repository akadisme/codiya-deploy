<?php
/**
 * [v528] 회원 화면 간단하게 — 관리자만 쓰는 기능은 메뉴 말고 다른 곳(대시보드 · 버튼 · 링크)에서도 안 보이게
 *  회원에게 보이는 것: 네이버 자동입찰 · 부정클릭방지 · 황금키워드발굴 · 대행사용 보고서 · 요금제
 *  관리자만: 사이트 제작 · 견적서 · 카톡 자동발송 · 파워링크 자동세팅 · 연락처 · 고객스토리 · 단체·예약 무료문자 · 팀관리 · PC 전화팝업창 · 콜백문자 · 래퍼럴 신청
 *  [v529] 요금제 화면: [기능추가] 탭(전화팝업 · 콜백 · 무료문자 · 통화요약 요금) 숨김 · 처음엔 [자동입찰] 탭으로 · 이관 파트너 표에서도 그 줄들 숨김
 *  · 숨기기만 해요 (화면 파일 · 기능은 그대로 · 최고관리자는 전부 보여요)
 *  · 이 파일만 지우면 예전처럼 보여요
 * 업로드 위치: /var/www/html/extend/ab_codiya_member_hide.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (empty($is_member) || $is_admin === 'super') return;
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') return;
if (isset($_SERVER['REQUEST_METHOD']) && !in_array($_SERVER['REQUEST_METHOD'], array('GET', 'POST'), true)) return;

// [v529] 요금제: 처음 열면 [기능추가] 대신 [자동입찰] 탭으로
if (basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) === 'ads_plan.php' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && (!isset($_GET['svc']) || in_array((string)$_GET['svc'], array('', 'cd', 'rec'), true)) && !headers_sent()) {
    header('Location: '.G5_URL.'/my/ads_plan.php?svc=pwl'); exit;
}

ob_start(function ($html) {
    if (!is_string($html) || (strpos($html, 'cd-side') === false && strpos($html, 'cd-hello') === false)) return $html;
    $hide = array('/my/contacts.php', '/my/contact_form.php', '/my/contact_import.php', '/my/story.php', '/my/send.php', '/my/template.php',
        '/my/history.php', '/my/calendar.php', '/my/doc.php', '/my/team.php', '/my/pcpopup.php', '/my/app_setting.php', '/my/referral.php',
        '/appapi/callback.php', '/appapi/memo_pc.php', '/sites/pl_home.php', '/sites/index.php');
    $sel = array();
    foreach ($hide as $x) $sel[] = 'a[href*="'.$x.'"]';
    $sel[] = 'a[href$="/sites/"]'; $sel[] = 'a[href*="/sites/?"]';
    $sel = implode(',', $sel);
    $add = '<style id="cd-mhide">'.$sel.',.cd-stats,.cd-precard{display:none!important}</style>'
        .'<script>(function(){var S='.json_encode($sel).';document.querySelectorAll(".cd-card").forEach(function(c){var a=c.querySelector(".cd-card-hd a");if(a&&a.matches(S))c.style.display="none";});})();</script>';
    // 대시보드: 회원이 쓰는 5가지 바로가기
    $p = strpos($html, 'class="cd-hello"');
    if ($p !== false && ($q = strpos($html, '</section>', $p)) !== false) {
        $go = array(
            array(G5_URL.'/pwlink/', 'line-chart', '네이버 자동입찰'), array(G5_URL.'/cgw/', 'shield', '부정클릭방지'),
            array(G5_URL.'/my/golden.php', 'diamond', '황금키워드발굴'), array(G5_URL.'/my/report.php', 'bar-chart', '대행사용 보고서'),
            array(G5_URL.'/my/ads_plan.php', 'credit-card', '요금제'));
        $card = '<section class="cd-card cd-mgo"><div class="cd-card-hd"><h3><i class="fa fa-bolt"></i> 바로가기</h3></div><div class="cd-mgo-g">';
        foreach ($go as $g) $card .= '<a href="'.$g[0].'"><i class="fa fa-'.$g[1].'"></i><span>'.$g[2].'</span></a>';
        $card .= '</div></section><style>.cd-mgo-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}.cd-mgo-g a{display:flex;flex-direction:column;align-items:center;gap:8px;padding:18px 10px;border:1px solid #D6E0E3;border-radius:14px;background:#fff;color:#22313A;font-weight:800;font-size:15px;text-decoration:none}.cd-mgo-g a i{font-size:24px;color:#0AA394}.cd-mgo-g a:hover{border-color:#0AA394;background:#F2FAF8}</style>';
        $html = substr($html, 0, $q + 10).$card.substr($html, $q + 10);
    }
    // [v529] 요금제 [기능추가] 탭 · 이관 파트너 표의 관리자 기능 줄
    $html = preg_replace('#<a href="\?svc=cd"[^>]*>.*?</a>#s', '', $html);
    $html = preg_replace('#<tr><td><b>(?:📱 전화팝업|💬 카톡|🤖 통화요약|👥 팀원)[^<]*</b>.*?</tr>#su', '', $html);
    $e = strrpos($html, '</body>');
    return $e !== false ? substr($html, 0, $e).$add.substr($html, $e) : $html.$add;
});
