#!/bin/bash
# 코디야 서버: 견적서 '로고 사용 · 도장 사용 · 위치 처음으로' 버튼을 만드는 파일 찾기 (보기만)
R=/var/www/html
grep -rln --include=*.php --include=*.js --include=*.css -e "위치 처음으로" -e "로고 사용" $R/my $R/cdapi $R/extend $R/js 2>/dev/null | grep -v "\.bak" | head
for f in $(grep -rln --include=*.php --include=*.js -e "위치 처음으로" $R/my $R/cdapi $R/extend $R/js 2>/dev/null | grep -v "\.bak" | head -2); do
  echo "== $f ($(wc -l < $f)줄)"; grep -n -E "위치 처음으로|로고 사용|도장 사용|끌어서 옮기고|position:\s*absolute|@media|max-width" $f | cut -c1-260 | head -30
done
