# codiya-deploy
코디야 서버 업데이트 꾸러미 (공개 저장소 — 비밀번호·키·dbconfig 는 절대 넣지 않음)

- 처음 한 번: `sudo curl -fsSL https://raw.githubusercontent.com/akadisme/codiya-deploy/main/update.sh -o /usr/local/bin/codiya-update && sudo chmod 755 /usr/local/bin/codiya-update && sudo codiya-update`
- 그다음부터: `sudo codiya-update`
- `pkgs/vNNN/` 하나가 업데이트 하나 (install.php 또는 install.sh, 첫 줄 설명은 README.txt)
- 설치 기록: `/var/lib/codiya-deploy/done.txt`
