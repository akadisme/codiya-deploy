<?php
/**
 * [v539] 구글 스토어용 '코디야 전화팝업' 앱(브라우저 정보에 CodiyaPopup)으로 열었을 때
 *  · 왼쪽 메뉴 · 위쪽 메뉴 등 다른 기능은 숨기고 (로그인 · 콜백문자 · 전화팝업 화면만)
 *  · 그 밖의 코디야 링크도 숨겨요 · 지금 코디야 앱 · PC 화면은 그대로
 * 업로드 위치: /var/www/html/extend/ab_codiya_popup_app.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'CodiyaPopup') === false) return;
if (strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') return;

ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</body>') === false) return $html;
    $ok = array('/bbs/login', '/bbs/logout', '/bbs/register', '/bbs/password', '/bbs/member_confirm', '/bbs/member_leave', '/bbs/content.php',
        '/plugin/', '/auth2/', '/appapi/', '/my/app_setting.php', '/my/template', '/my/setting.php', '/my/connect.php', '/my/solapi_connect.php');
    $add = '<style id="cd-popup-app">.cd-side,.cd-nav,.cd-topmenu,.tm-wrap,.cd-tm,.cd-foot-links,.cd-chat-fab,#cd-chat{display:none!important}.cd-main,.cd-wrap{margin-left:0!important}</style>'
        .'<script>(function(){var OK='.json_encode($ok).';function ok(u){try{var x=new URL(u,location.href);if(!/(^|\.)codiya\.kr$/.test(x.hostname))return true;if(x.hostname==="api.codiya.kr")return true;'
        .'return OK.some(function(p){return x.pathname.indexOf(p)===0;});}catch(e){return true;}}'
        .'function go(){document.querySelectorAll("a[href]").forEach(function(a){var h=a.getAttribute("href")||"";if(/^(#|javascript:|tel:|sms:|mailto:|codiya:)/.test(h))return;if(!ok(a.href))a.style.display="none";});}'
        .'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();})();</script>';
    $e = strripos($html, '</body>');
    return substr($html, 0, $e).$add.substr($html, $e);
});
