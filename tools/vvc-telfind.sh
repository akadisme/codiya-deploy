#!/bin/bash
# vvc 서버: 위쪽 이미지 링크를 전화(tel:)로 바꾸는 코드 찾기 (보기만) · 사용: bash vvc-telfind.sh 홈피폴더
S=/var/www/$1
grep -rn --include=*.php --include=*.js -E "tel:" $S/extend $S/codiya $S/thema/Basic/head.php $S/thema/Basic/tail.php $S/thema/Basic/widget/top-header $S/js 2>/dev/null | grep -v -E "^\S+:\s*[0-9]+:\s*(//|\*)" | cut -c1-260 | head -40
echo "== left_image / top-header 를 건드리는 곳"
grep -rn --include=*.php --include=*.js -E "left_image|right_image|hd-top|top-header|header-top|tp-left|top_left" $S/extend $S/codiya $S/js 2>/dev/null | cut -c1-260 | head -20
echo "== 위젯 설정에 저장된 왼쪽 링크"
grep -rl "ictmarket" $S/data 2>/dev/null | head -5
mysql -N -B site_$1 -e "SELECT CONCAT(TABLE_NAME,'.',COLUMN_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='site_$1' AND DATA_TYPE IN ('text','mediumtext','longtext')" 2>/dev/null | while read tc; do t=${tc%%.*}; c=${tc#*.}; n=$(mysql -N -B site_$1 -e "SELECT COUNT(*) FROM \`$t\` WHERE \`$c\` LIKE '%ictmarket%'" 2>/dev/null); [ "$n" != "0" ] && [ -n "$n" ] && echo "   DB $t.$c : $n"; done
