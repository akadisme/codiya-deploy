#!/bin/bash
# vvc 서버: 카톡 미리보기 태그 · og:url 만드는 줄 보기 (보기만) · 사용: bash vvc-og2.sh 홈피폴더 [예전홈피폴더]
for S in "$@"; do
  H="xn--${S#cdy}.codiya.kr"
  echo "🏠 $S ($H)"
  curl -sL -m 15 -A "facebookexternalhit/1.1" "https://$H/" | grep -o -i -E '<meta[^>]+og:(url|site_name|title)[^>]*>|<link[^>]+canonical[^>]*>' | cut -c1-200
  echo "  · codiya_kw.extend.php og:url 줄:"; grep -n -E "og:url|canonical|idn_to_utf8|punycode" "/var/www/$S/extend/codiya_kw.extend.php" | cut -c1-240
  echo "  · __site__.php 주소:"; grep -o -E "https?://[^'\" ]+" "/var/www/$S/data/__site__.php" | head -3
  php -r 'var_dump(function_exists("idn_to_utf8"));' | tr -d '\n'; echo " ← 이 서버 PHP 에 한글주소 바꾸기(intl) 있음?"
done
