#!/bin/bash
# 코디야 영상 서버 설치 (새 인스턴스 · Ubuntu 22.04) — 처음 한 번:  curl -fsSL https://raw.githubusercontent.com/akadisme/codiya-deploy/main/video/install.sh | sudo bash
# 다시 넣으면 프로그램만 최신으로 바꿔요 (토큰 · 만든 영상은 그대로)
set -e
[ "$(id -u)" = "0" ] || { echo "❌ sudo 를 붙여 주세요"; exit 1; }
REPO=akadisme/codiya-deploy
echo "🎬 코디야 영상 서버 설치를 시작해요 (처음엔 5~10분)"
command -v apt-get >/dev/null || { echo "❌ 우분투(Ubuntu) 서버가 아니에요 → 멈춤"; exit 1; }
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq ffmpeg python3-venv python3-pip fonts-nanum fonts-nanum-extra curl >/dev/null
# 다른 사이트가 쓰는 파이썬과 섞이지 않게 영상 서버 전용 칸(venv)에 설치
mkdir -p /opt/cdvideo
[ -x /opt/cdvideo/venv/bin/python ] || python3 -m venv /opt/cdvideo/venv
/opt/cdvideo/venv/bin/pip install -q --upgrade pip >/dev/null
/opt/cdvideo/venv/bin/pip install -q --upgrade faster-whisper edge-tts pillow
RAM=$(awk '/MemTotal/{print int($2/1024)}' /proc/meminfo)
# 메모리가 적으면 여유 공간(스왑) 4GB (이미 스왑이 있으면 그대로)
if [ "$RAM" -lt 3500 ] && [ -z "$(swapon --noheadings 2>/dev/null)" ]; then
  fallocate -l 4G /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
  echo "✅ 여유 공간(스왑) 4GB 만들었어요"
fi
MODEL=small; [ "$RAM" -ge 3500 ] && MODEL=medium
mkdir -p /opt/cdvideo /var/cdvideo/jobs /etc/cdvideo
SHA=$(curl -fsSL "https://api.github.com/repos/$REPO/commits/main" 2>/dev/null | grep -m1 '"sha"' | cut -d'"' -f4); [ -n "$SHA" ] || SHA=main
for f in api.py worker.py make.py; do curl -fsSL "https://raw.githubusercontent.com/$REPO/$SHA/video/$f" -o /opt/cdvideo/$f; done
curl -fsSL "https://raw.githubusercontent.com/$REPO/$SHA/video/update.sh" -o /usr/local/bin/cdvideo-update && chmod 755 /usr/local/bin/cdvideo-update
mkdir -p /var/cdvideo/fonts
[ -s /etc/cdvideo/token ] || { head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n' > /etc/cdvideo/token; chmod 600 /etc/cdvideo/token; }
echo "{\"model\":\"$MODEL\",\"ram_mb\":$RAM,\"port\":8090,\"ver\":\"$(date +%Y%m%d)\"}" > /etc/cdvideo/conf.json
echo "⏳ 자막 모델($MODEL) 내려받는 중…"
/opt/cdvideo/venv/bin/python -c "from faster_whisper import WhisperModel; WhisperModel('$MODEL', device='cpu', compute_type='int8')" >/dev/null 2>&1 || echo "⚠️ 자막 모델은 첫 영상 때 받아요"
for s in api worker; do cat > /etc/systemd/system/cdvideo-$s.service <<UNIT
[Unit]
Description=codiya video $s
After=network.target
[Service]
Environment=PATH=/opt/cdvideo/venv/bin:/usr/local/bin:/usr/bin:/bin
ExecStart=/opt/cdvideo/venv/bin/python /opt/cdvideo/$s.py
Restart=always
RestartSec=3
Nice=$([ $s = worker ] && echo 10 || echo 0)
[Install]
WantedBy=multi-user.target
UNIT
done
systemctl daemon-reload
systemctl enable -q cdvideo-api cdvideo-worker
systemctl restart cdvideo-api cdvideo-worker
sleep 2
PIP=$(hostname -I | awk '{print $1}')
ss -ltn 2>/dev/null | grep -q ":8090 " || true
curl -fs -H "X-Token: $(cat /etc/cdvideo/token)" http://127.0.0.1:8090/ping >/dev/null && echo "✅ 영상 서버가 켜졌어요 (메모리 ${RAM}MB · 자막 모델 $MODEL)" || echo "❌ 영상 서버가 안 켜졌어요: journalctl -u cdvideo-api -n 30"
echo ""
echo "━━━━━━━━ 이제 '코디야 서버' 터미널에 아래 한 줄을 넣어 주세요 (영상 서버 연결) ━━━━━━━━"
echo "sudo codiya-video-link http://$PIP:8090 $(cat /etc/cdvideo/token)"
echo "━━━━━━━━ (이 줄은 채팅창에 붙여넣지 말고 터미널에만 넣어 주세요) ━━━━━━━━"
