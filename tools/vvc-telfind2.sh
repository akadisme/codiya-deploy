#!/bin/bash
# vvc 서버: 화면의 위쪽 전화 링크가 어느 위젯에서 나오는지 (보기만) · 사용: bash vvc-telfind2.sh 홈피폴더
S=/var/www/$1
H=$(curl -sL -m 15 -A "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120" "https://xn--${1#cdy}.codiya.kr/")
echo "== 전화 링크 앞뒤 (PC 화면)"
echo "$H" | tr '\n' ' ' | grep -o -E '.{350}href="tel:010-6538-0030".{150}' | head -2 | cut -c1-520
echo; echo "== ictmarket 이 화면에 있나: $(echo "$H" | grep -c ictmarket)"
echo; echo "== 위젯 중 왼쪽/오른쪽 그림 링크를 쓰는 곳"
grep -rln -E "left_image_link|left_link|link1" $S/thema/*/widget/*/widget.php 2>/dev/null | head
echo; echo "== 이 홈피에 들어간 top-header 위젯들 (wid · 스킨)"
mysql -N -B site_$1 -e "SELECT data_q, data_1, LEFT(REPLACE(data_set,'\n',' '),0) FROM g5_apms_data WHERE data_q LIKE '%top-header%' OR data_1 LIKE '%top-header%'" 2>/dev/null | head
mysql -N -B site_$1 -e "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='site_$1' AND TABLE_NAME='g5_apms_data'" 2>/dev/null | tr '\n' ' '; echo
mysql -N -B site_$1 -e "SELECT id, type, data_q, data_1, data_2 FROM g5_apms_data WHERE data_set LIKE '%left_image%' OR data_set LIKE '%link1%'" 2>/dev/null | cut -c1-200 | head
