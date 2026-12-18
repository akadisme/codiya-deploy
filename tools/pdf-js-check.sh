#!/bin/bash
# 확인 화면(sites/pdf.php)에서 메뉴 고르기 관련 줄만 보여 줘요 (아무것도 안 바꿈)
F=/var/www/html/sites/pdf.php
grep -n "function secList\|function addSec\|function setSecFrom\|__new'\|if(HINT\|function render()\|function refresh\|\.c-sec')\|setSecFrom(" "$F" | cut -c1-400
echo "---- 크기: $(wc -c < "$F") · 바뀐 날짜: $(date -r "$F" '+%F %T')"
