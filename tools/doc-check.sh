#!/bin/bash
# 견적서(문서) 고치기 안 될 때 확인 (읽기만 해요 · 아무것도 안 바꿔요)
R=/var/www/html; cd $R || exit 1
echo "===== 1. 최근 14일 안에 바뀐 파일 (my · extend · theme) ====="
find my extend theme/codiya -type f -name '*.php' -mtime -14 ! -name '*.bak*' -printf '%TY-%Tm-%Td %TH:%TM  %p\n' 2>/dev/null | sort -r | head -40
echo; echo "===== 2. 문서 파일 문법 ====="
for f in my/doc.php my/doc_update.php my/lib/codiya.work.php my/lib/codiya.docopt.php my/lib/codiya.docfree.php; do [ -f "$f" ] && php -l "$f" 2>&1 | head -1; done
echo; echo "===== 3. 문서 화면에 끼어드는 extend ====="
grep -lE "doc\.php|dc-grid|dc-in|docopt" extend/*.php 2>/dev/null | grep -v '\.bak'
echo; echo "===== 4. 최근 에러 기록 (doc) ====="
for L in /var/log/apache2/error.log /var/log/nginx/error.log /var/log/php*-fpm.log; do [ -f "$L" ] && grep -iE "doc|work\.php|docopt" "$L" | tail -8; done
echo; echo "===== 5. 설치된 업데이트 (최근) ====="; tail -12 /var/lib/codiya-deploy/done.txt 2>/dev/null
