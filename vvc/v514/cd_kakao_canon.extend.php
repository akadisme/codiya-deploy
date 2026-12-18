<?php
/**
 * [v514] 카카오(카톡 · 카카오톡 채널)가 미리보기를 읽으러 올 때만 canonical 주소를 한글 주소(og:url 과 같게)로
 *  · 사람 · 네이버 · 구글이 볼 때는 그대로 (영어 주소 xn--…) → 검색에는 영향 없음
 *  · 이름이 cd_ 로 시작해서 codiya_kw 보다 먼저 켜지고, 화면을 내보낼 때는 맨 마지막에 바꿔요
 */
if (!defined('_GNUBOARD_')) exit;
if (PHP_SAPI === 'cli' || stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'kakao') === false) return;
ob_start(function ($buf) {
    if (!preg_match('#<meta\s+property=["\']og:url["\']\s+content=["\']([^"\']+)["\']#i', $buf, $m)) return $buf;
    return preg_replace('#(<link\s+rel=["\']canonical["\']\s+href=["\'])[^"\']*(["\'])#i', '${1}'.str_replace('$', '\\$', $m[1]).'${2}', $buf, 1);
});
