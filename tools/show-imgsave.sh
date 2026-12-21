#!/bin/bash
# 코디야 서버: 이미지 저장 동작 파일 보기 (보기만)
F=/var/www/html/cdapi/img_save.js
echo "== img_save.js ($(wc -c < $F)B)"; cut -c1-260 $F | head -120
echo; echo "== doc_share.js 에서 저장·이동 관련 줄"; grep -n -E "location|href|window.open|download|img_save|CodiyaApp|codiya://|leadtok" /var/www/html/cdapi/doc_share.js | cut -c1-220 | head -40
echo; echo "== img_save 관련 php"; ls /var/www/html/cdapi | grep -i -E "img|save|share"
echo; echo "== doc.php 로고·도장 버튼 관련 (화면 겹침 확인용)"
D=/var/www/html/my/doc.php; echo "($(wc -l < $D)줄)"
grep -n -E "로고 사용|도장 사용|위치 처음으로|끌어서 옮기고|dc-lt|dc-logo|dc-seal|dcLogo|dcSeal" $D | cut -c1-240 | head -30
for k in $(grep -o -E "\.(dc-lt|dc-logo[a-z-]*|dc-seal[a-z-]*|dc-tools?[a-z-]*)\b" $D | sort -u | head -8); do grep -n -E "^\s*\\$k|[ ,}]\\$k[ {,:]" $D | cut -c1-240 | head -3; done
