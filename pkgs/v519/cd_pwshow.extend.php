<?php
/**
 * [v519] 비밀번호 칸 오른쪽에 👁 보이기 버튼 — 로그인 · 회원가입 · 정보수정 확인 · 비밀번호 찾기 화면
 *  · 누르면 글자가 보이고 한 번 더 누르면 다시 가려져요 (손님 화면 · 관리자 화면 모두)
 * 위치: /var/www/html/extend/cd_pwshow.extend.php
 */
if (!defined('_GNUBOARD_')) exit;
if (!in_array(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')), array('login.php', 'register_form.php', 'member_confirm.php', 'password_lost.php', 'password_reset.php'), true)) return;
if (!function_exists('add_javascript')) return;
add_javascript('<style>.cd-pw-wrap{position:relative;display:block}.cd-pw-wrap>input{padding-right:46px!important;width:100%}.cd-pw-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:36px;height:36px;border:0;background:none;cursor:pointer;color:#7A8A93;display:flex;align-items:center;justify-content:center;border-radius:8px;padding:0;z-index:2}.cd-pw-eye:hover{background:#EEF3F4;color:#3B4850}.cd-pw-eye svg{width:20px;height:20px}</style>'
 .'<script>(function(){var EYE=\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>\',OFF=\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-7 0-11-7-11-7a18.6 18.6 0 0 1 5.1-5.9M9.9 5.2A9.7 9.7 0 0 1 12 5c7 0 11 7 11 7a18.4 18.4 0 0 1-2.2 3.2M14.1 14.1a3 3 0 1 1-4.2-4.2"/><line x1="1" y1="1" x2="23" y2="23"/></svg>\';'
 .'function go(){document.querySelectorAll(\'input[type=password]\').forEach(function(i){if(i.dataset.cdpw)return;i.dataset.cdpw=1;var w=document.createElement("span");w.className="cd-pw-wrap";i.parentNode.insertBefore(w,i);w.appendChild(i);'
 .'var b=document.createElement("button");b.type="button";b.className="cd-pw-eye";b.innerHTML=EYE;b.title="비밀번호 보기";b.setAttribute("aria-label","비밀번호 보기");w.appendChild(b);'
 .'b.addEventListener("click",function(){var s=i.type==="password";i.type=s?"text":"password";b.innerHTML=s?OFF:EYE;b.title=s?"비밀번호 가리기":"비밀번호 보기";i.focus();});});}'
 .'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go();})();</script>', 100);
