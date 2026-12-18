#!/bin/bash
# 코디야 서버: 네이버 검색로봇(Yeti)이 codiya.kr 을 잘 읽는지 보기 (보기만)
UA="Mozilla/5.0 (compatible; Yeti/1.1; +https://naver.me/spd)"
for U in https://codiya.kr/ https://www.codiya.kr/ http://codiya.kr/ http://www.codiya.kr/; do
  R=$(curl -s -o /tmp/nv.html -w "%{http_code} → %{redirect_url}" -m 15 -A "$UA" "$U")
  echo "🌐 $U : $R  ($(wc -c < /tmp/nv.html)B)"
  grep -o -i -E '<link[^>]*canonical[^>]*>|<meta[^>]*(robots|naver-site-verification)[^>]*>' /tmp/nv.html | cut -c1-160 | sed 's/^/     /'
done
echo; echo "🤖 robots.txt"; curl -s -m 10 -A "$UA" https://codiya.kr/robots.txt | head -30 | sed 's/^/   /'
echo; echo "🗺 사이트맵"; for S in https://codiya.kr/sitemap.xml https://www.codiya.kr/sitemap.xml; do echo "   $S : $(curl -s -o /tmp/sm.xml -w '%{http_code}' -m 10 -A "$UA" $S) · 주소 $(grep -o '<loc>' /tmp/sm.xml | wc -l)개 · 첫 주소 $(grep -o '<loc>[^<]*' /tmp/sm.xml | head -1 | sed 's/<loc>//')"; done
echo; echo "🛡 Yeti 막는 설정 찾기"; grep -rn -i -E "yeti|naver" /var/www/html/.htaccess /etc/apache2/sites-enabled/ 2>/dev/null | grep -v -i "verification" | head -10 | cut -c1-200
grep -rln -i "yeti" /var/www/html/extend /var/www/html/cgw 2>/dev/null | head -5
echo; echo "📜 오늘 Yeti 접속 수: $(sudo grep -h -i yeti /var/log/apache2/*access*.log 2>/dev/null | grep -c "$(date +%d/%b/%Y)")  · 최근 응답코드:"; sudo grep -h -i yeti /var/log/apache2/*access*.log 2>/dev/null | tail -300 | awk '{print $9}' | sort | uniq -c | sort -rn | head -5
