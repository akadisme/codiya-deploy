#!/bin/bash
# 코디야 서버: 이미지 저장 동작 파일 보기 (보기만)
F=/var/www/html/cdapi/img_save.js
echo "== img_save.js ($(wc -c < $F)B)"; cut -c1-260 $F | head -120
echo; echo "== doc_share.js 에서 저장·이동 관련 줄"; grep -n -E "location|href|window.open|download|img_save|CodiyaApp|codiya://|leadtok" /var/www/html/cdapi/doc_share.js | cut -c1-220 | head -40
echo; echo "== img_save 관련 php"; ls /var/www/html/cdapi | grep -i -E "img|save|share"
