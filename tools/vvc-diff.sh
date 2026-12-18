#!/bin/bash
# vvc 서버: 두 홈피의 같은 파일 차이 보기 (보기만) · 사용: bash vvc-diff.sh 홈피A 홈피B 파일경로
A=/var/www/$1; B=/var/www/$2; F=$3
echo "📄 $F  ($1 ↔ $2)"
diff -u "$A/$F" "$B/$F" | head -80 | cut -c1-220
echo "--- 같은 파일을 가진 다른 홈피들 (md5 별 개수)"
md5sum /var/www/cdy*/"$F" /var/www/tplcodiya/"$F" /var/www/manager/tpl-codiya/www/"$F" 2>/dev/null | awk '{print $1}' | sort | uniq -c
md5sum /var/www/tplcodiya/"$F" "$B/$F" | sed 's#/var/www/##'
