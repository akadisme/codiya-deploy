<?php
/**
 * [v540] 견적서 · 문서 표 칸 너비 (휴대폰에서 항목 글이 한두 글자씩 세로로 꺾이던 것)
 *  · 항목(글자) 칸은 넓게 · 금액 · 숫자 · 부가세포함 칸은 숫자 길이만큼 · 단어 단위로 줄바꿈
 *  · 보이는 모양만 바꿔요 (저장된 문서 내용 · 고치기 · 계산은 그대로) · 이 파일만 지우면 예전 모양
 * 업로드 위치: /var/www/html/extend/cd_doc_grid_fit.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') return;

ob_start(function ($html) {
    if (!is_string($html) || strpos($html, 'dc-grid') === false || stripos($html, '</body>') === false) return $html;
    $css = '<style id="cd-doc-grid-fit">'
        .'.dc-grid{table-layout:auto!important;width:100%!important}'
        .'.dc-grid th.t-text,.dc-grid td.t-text{word-break:keep-all!important;overflow-wrap:anywhere;white-space:normal!important;min-width:38%!important}'
        .'.dc-grid th.t-amount,.dc-grid td.t-amount,.dc-grid th.t-num,.dc-grid td.t-num,.dc-grid th.t-vatin,.dc-grid td.t-vatin,.dc-grid tfoot td{white-space:nowrap!important;width:1%!important}'
        .'.dc-grid tfoot th{white-space:nowrap!important}'
        .'.dc-grid td.t-text .dc-in,.dc-grid th .dc-in{min-width:0;width:100%}'
        .'@media(max-width:600px){.dc-grid th,.dc-grid td{padding-left:8px!important;padding-right:8px!important}.dc-grid td.t-amount,.dc-grid td.t-num,.dc-grid td.t-vatin,.dc-grid tfoot td{font-size:.95em}}'
        .'</style>';
    $e = strripos($html, '</body>');
    return substr($html, 0, $e).$css.substr($html, $e);
});
