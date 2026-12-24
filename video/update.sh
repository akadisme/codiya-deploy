#!/bin/bash
# 코디야 영상 서버 프로그램만 최신으로 바꾸기 (토큰 · 만든 영상 · 글꼴은 그대로) — 영상 서버에서:  sudo cdvideo-update
[ "$(id -u)" = "0" ] || { echo "❌ sudo 를 붙여 주세요"; exit 1; }
REPO=akadisme/codiya-deploy
SHA=$(curl -fsSL "https://api.github.com/repos/$REPO/commits/main" 2>/dev/null | grep -m1 '"sha"' | cut -d'"' -f4)
[ -n "$SHA" ] || SHA=main
[ -d /opt/cdvideo ] || { echo "❌ 영상 서버가 아직 설치 전이에요"; exit 1; }
for f in api.py worker.py make.py; do
  curl -fsSL "https://raw.githubusercontent.com/$REPO/$SHA/video/$f" -o /opt/cdvideo/$f.new && python3 -c "import ast,sys;ast.parse(open('/opt/cdvideo/$f.new').read())" && mv /opt/cdvideo/$f.new /opt/cdvideo/$f || { echo "❌ $f 받기 실패 → 그대로 둠"; rm -f /opt/cdvideo/$f.new; }
done
curl -fsSL "https://raw.githubusercontent.com/$REPO/$SHA/video/update.sh" -o /usr/local/bin/cdvideo-update.new && mv /usr/local/bin/cdvideo-update.new /usr/local/bin/cdvideo-update && chmod 755 /usr/local/bin/cdvideo-update
mkdir -p /var/cdvideo/fonts
systemctl restart cdvideo-api cdvideo-worker
sleep 2
curl -fs -H "X-Token: $(cat /etc/cdvideo/token)" http://127.0.0.1:8090/ping >/dev/null && echo "✅ 영상 서버 최신으로 바꿨어요 (${SHA:0:7})" || echo "❌ 영상 서버가 안 켜졌어요: journalctl -u cdvideo-api -n 30"
