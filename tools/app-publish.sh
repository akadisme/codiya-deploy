#!/bin/bash
# 코디야 서버: GitHub 에서 만든 최신 코디야 앱(apk)을 [앱 받기] 파일(api.codiya.kr/codiya.apk)로 넣고, 앱 관리의 '최신 버전'도 맞춰요
#  (예전엔 파일질라로 올리던 것 · 새 앱이 나올 때마다 이 한 줄만)
set -e
case "$(hostname)" in *11-223*) ;; *) echo "❌ 코디야 서버가 아니에요"; exit 1;; esac
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
V=$(curl -fsSL "https://raw.githubusercontent.com/akadisme/codiya-app/builds/version.json?t=$(date +%s)")
VER=$(echo "$V" | grep -o '"version":"[^"]*"' | cut -d'"' -f4)
echo "📦 GitHub 최신 앱: $VER  ($V)"
curl -fsSL "https://github.com/akadisme/codiya-app/raw/builds/codiya-app.apk" -o "$T/a.apk"
S=$(stat -c %s "$T/a.apk"); [ "$S" -gt 3000000 ] || { echo "❌ 앱 파일을 제대로 받지 못했어요 ($S B)"; exit 1; }
head -c 2 "$T/a.apk" | grep -q PK || { echo "❌ 앱 파일 모양이 아니에요"; exit 1; }
DST=$(find /var/www -maxdepth 4 -name codiya.apk -not -path "*/.git/*" 2>/dev/null | head -1)
[ -n "$DST" ] || DST=/var/www/api/public/codiya.apk
[ -f "$DST" ] && cp -p "$DST" "$DST.old"
install -m 644 "$T/a.apk" "$DST"; chown ubuntu:www-data "$DST" 2>/dev/null || true
echo "✅ 앱 파일 바꿈: $DST ($(($S/1024/1024))MB · 예전 것은 codiya.apk.old)"
# 앱 관리 '최신 버전'
DB=$(grep -o "G5_MYSQL_DB'\s*,\s*'[^']*" /var/www/html/data/dbconfig.php | sed "s/.*'//")
K=$(mysql -N -B "$DB" -e "SHOW COLUMNS FROM g5_cd_config" | awk 'NR==1{print $1}'); C=$(mysql -N -B "$DB" -e "SHOW COLUMNS FROM g5_cd_config" | awk 'NR==2{print $1}')
if [ -n "$VER" ] && [ -n "$K" ] && [ -n "$C" ]; then
  mysql "$DB" -e "UPDATE g5_cd_config SET \`$C\`='$VER' WHERE \`$K\`='app_latest'"
  echo "✅ 앱 관리 최신 버전 → $(mysql -N -B "$DB" -e "SELECT \`$C\` FROM g5_cd_config WHERE \`$K\`='app_latest'")"
fi
echo "🔎 api 버전 확인: $(curl -s -m 8 https://api.codiya.kr/v1/app/version | cut -c1-80)"
echo "👉 휴대폰 크롬에서 codiya.kr/app → [앱 받기] 로 새로 받아 설치하세요 (다운로드 폴더의 예전 codiya-app 파일은 지우고)"
