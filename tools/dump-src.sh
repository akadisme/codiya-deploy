#!/bin/bash
# 코디야 서버: 폴더의 프로그램 파일(php · js · css · json)을 글자로 묶어 보여 줘요 (보기만 · 비밀 설정 파일은 빼요)
# 사용: bash dump-src.sh /var/www/html/lms [더할 파일 …]
D="$1"; shift
echo "== 파일 목록"; find "$D" -maxdepth 3 -type f ! -name "*.bak*" | grep -v -E "/(img|images|data/file)/" | xargs ls -la 2>/dev/null | awk '{print $5, $9}'
echo "== 묶음 시작 (아래부터 끝까지 전부 복사해서 보내 주세요)"
( cd /; tar -czf - --exclude='*.bak*' --exclude='dbconfig.php' --exclude='*.jpg' --exclude='*.png' --exclude='*.webp' --exclude='*.gif' --exclude='*.pdf' --exclude='*.mp4' "${D#/}" "${@#/}" 2>/dev/null ) | base64 -w 160
echo "== 묶음 끝"
