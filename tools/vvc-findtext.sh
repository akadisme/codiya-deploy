#!/bin/bash
# vvc 서버: 글자가 어디 들어 있는지 찾기 (보기만) · 사용: bash vvc-findtext.sh 홈피폴더 '찾을 글자'
S=/var/www/$1; T="$2"; DB=site_$1
echo "== 파일"; grep -rl --exclude=*.bak* -F "$T" $S --include=*.php --include=*.html --include=*.js --include=*.json 2>/dev/null | head -20
echo "== 데이터 폴더 (캐시 등)"; grep -rl -F "$T" $S/data 2>/dev/null | grep -v "\.bak" | head -10
echo "== DB"
mysql -N -B $DB -e "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='$DB' AND DATA_TYPE IN ('text','mediumtext','longtext','varchar')" 2>/dev/null | while read t c; do n=$(mysql -N -B $DB -e "SELECT COUNT(*) FROM \`$t\` WHERE \`$c\` LIKE '%$T%'" 2>/dev/null); [ -n "$n" ] && [ "$n" != "0" ] && echo "   $t.$c : $n"; done
