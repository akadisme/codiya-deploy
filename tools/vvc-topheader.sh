#!/bin/bash
# vvc 서버: hs-top-header 위젯(왼쪽·오른쪽 이미지 링크) 코드 보기 (보기만) · 사용: bash vvc-topheader.sh 홈피폴더
S=/var/www/$1
W=$(find -L $S/thema $S/theme -maxdepth 4 -type d -name 'top-header' 2>/dev/null | head -3)
echo "== 위젯 폴더: $W"
for d in $W; do ls $d; echo "-- $d/widget.php ($(wc -l < $d/widget.php)줄)"; grep -n -E "href|link|target|tel|onclick|is_mobile|G5_IS_MOBILE|img|exp" $d/widget.php | cut -c1-230 | head -60; done
echo; echo "== '6538' 번호가 어디서 오나 (php · 설정)"
grep -rl -E "6538-?0030" $S --include=*.php 2>/dev/null | head -10
grep -rl -E "6538-?0030" $S/data 2>/dev/null | head -10
echo; echo "== 화면에 나오는 위쪽 링크"
curl -sL -m 15 "https://xn--${1#cdy}.codiya.kr/" | grep -o -E '<a [^>]*(tel:|ictmarket)[^>]*>' | head -6 | cut -c1-230
