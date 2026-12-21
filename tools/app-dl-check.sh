#!/bin/bash
# 코디야 서버: [앱 받기]가 어느 버전 앱 파일을 주는지 확인 (보기만)
R=/var/www/html
echo "== app 폴더"; ls -la $R/app 2>/dev/null | head -15
echo; echo "== 다운로드 주소 · 버전 읽는 줄"; grep -rn -E "apk|version\.json|builds|raw\.githubusercontent|1\.2\.[0-9]+" $R/app/*.php $R/app.html 2>/dev/null | grep -v "^\s*//" | cut -c1-230 | head -20
echo; echo "== 서버에 보관된 apk 파일"; find $R/app $R/data -maxdepth 3 -name "*.apk" -printf "%TY-%Tm-%Td %TH:%TM  %s  %p\n" 2>/dev/null | sort | tail -5
for f in $(find $R/app $R/data -maxdepth 3 -name "version.json" 2>/dev/null | head -3); do echo "$f: $(cat $f)"; done
echo; echo "== GitHub 최신: $(curl -s https://raw.githubusercontent.com/akadisme/codiya-app/builds/version.json)"
echo "== 앱 버전 확인 주소(api): $(curl -s -m 8 https://api.codiya.kr/v1/app/version | cut -c1-200)"
