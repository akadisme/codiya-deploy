#!/bin/bash
# vvc 서버: hs-top-header 위젯(왼쪽·오른쪽 이미지 링크) 코드 보기 (보기만) · 사용: bash vvc-topheader.sh 홈피폴더
S=/var/www/$1
W=$S/thema/Basic/widget/top-header
echo "== 위젯 파일"; ls $W
echo; echo "== widget.php 링크 줄"; grep -n -E "href|link|target|tel:|onclick|wset\[|is_mobile|G5_IS_MOBILE" $W/widget.php | cut -c1-230 | head -50
echo; echo "== 코디야가 top-header 링크를 바꾸는 곳"; grep -rn -E "top-header|hs-top-header|tel:" $S/extend/codiya_*.php $S/codiya/*.php 2>/dev/null | grep -v "^\s*//" | cut -c1-230 | head -30
echo; echo "== 이 홈피 위젯 설정 값(링크만)"; mysql -N -B site_$1 -e "SELECT REPLACE(wr_content,'\n',' ') FROM g5_apms_data WHERE type='widget' AND REPLACE(data_1,'\n','') LIKE '%top-header%' LIMIT 3" 2>/dev/null | grep -o -E '"(link|link1|link2|left_link|right_link|[a-z_]*link[a-z_0-9]*)":"[^"]*"' | head
ls $S/data/apms/widget 2>/dev/null | grep -i top | head; for f in $(ls $S/data/apms/widget/*top-header* 2>/dev/null | head -3); do echo "-- $f"; grep -o -E "'[a-z_]*link[a-z_0-9]*'\s*=>\s*'[^']*'|\"[a-z_]*link[a-z_0-9]*\":\"[^\"]*\"" $f | head; done
