#!/bin/bash
# 코디야 메뉴 · 화면 곳곳 링크 찾기 (읽기만 해요 · 아무것도 안 바꿔요)
R=/var/www/html; cd $R || exit 1
echo "===== 1. 왼쪽 메뉴 (theme/codiya/head.php) ====="
awk '/\$cd_menu *= *array/{f=1} f{print FNR": "$0} f&&/^\);/{exit}' theme/codiya/head.php | cut -c1-170
echo; echo "===== 2. 맨 위 메뉴 (top_menu.php) ====="
grep -nE "array\('|href=" theme/codiya/top_menu.php | cut -c1-170 | head -30
echo; echo "===== 3. 다른 곳에 나오는 링크 · 글 ====="
P='사이트 제작|견적서|카톡 자동발송|자동세팅|연락처|고객 ?스토리|단체|예약 무료문자|팀 ?관리|전화 ?팝업|콜백문자|래퍼럴|레퍼럴|contacts\.php|story\.php|send\.php|doc\.php|team\.php|pcpopup|app_setting|referral|/sites/|kakao\.php|pwl_auto|autoset'
grep -rnE "$P" --include=*.php theme/codiya index.php my/*.php extend 2>/dev/null | grep -vE '\.bak[0-9]*:|^\S+:[0-9]+:\s*(//|\*|/\*)' | grep -E "href|array\(|=>|<a |location|url" | cut -c1-190 | awk -F: '{c[$1]++; if(c[$1]<=12) print}' | head -260
echo; echo "===== 4. 파일 목록 (my/) ====="; ls my/*.php | grep -v bak | tr '\n' ' '; echo
