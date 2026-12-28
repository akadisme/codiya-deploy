<?php
/**
 * [v531] 분양타겟문자 페이지(codiya.kr/target/) 링크 미리보기 그림(썸네일)
 *  "대한민국 최저가 발송! / 분양타겟 문자 전문 발송!" 큰 글자 그림 → data/mklms/og_target.jpg
 *  · 이 페이지만 바꿔요 (다른 페이지 미리보기는 그대로) · 이 파일만 지우면 예전 그림으로
 * 업로드 위치: /var/www/html/extend/cd_target_og.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (!preg_match('#^/target(/|/index\.php)?$#', (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH))) return;

ob_start(function ($html) {
    if (!is_string($html) || stripos($html, '</head>') === false) return $html;
    $f = G5_DATA_PATH.'/mklms/og_target.jpg';
    if (!is_file($f)) return $html;
    $img = G5_DATA_URL.'/mklms/og_target.jpg?v='.filemtime($f);
    if (strpos($img, '//') === false) $img = 'https://codiya.kr'.$img;
    $html = preg_replace('#<meta[^>]+(?:property|name)=["\'](?:og:image(?::(?:url|secure_url|width|height|alt|type))?|twitter:image(?::src)?)["\'][^>]*>\s*#i', '', $html);
    $tags = '<meta property="og:image" content="'.$img.'">'."\n".'<meta property="og:image:width" content="1200">'."\n".'<meta property="og:image:height" content="630">'."\n"
        .'<meta property="og:image:alt" content="대한민국 최저가 발송! 분양타겟 문자 전문 발송!">'."\n".'<meta name="twitter:image" content="'.$img.'">'."\n";
    $p = stripos($html, '</head>');
    return substr($html, 0, $p).$tags.substr($html, $p);
});
