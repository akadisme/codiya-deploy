#!/bin/bash
# 코디야 서버 업데이트 — sudo codiya-update
#   sudo codiya-update            아직 안 들어간 업데이트를 순서대로 모두 설치
#   sudo codiya-update list       업데이트 목록과 설치 여부 보기
#   sudo codiya-update v507       v507 하나만 (다시) 설치
# 코디야 서버 → pkgs/vNNN · vvc 서버 → vvc/vNNN (서버 이름을 보고 알아서 골라요)
# 저장소: https://github.com/akadisme/codiya-deploy (공개) — 비밀번호·키는 절대 올리지 않아요
set -u
REPO="akadisme/codiya-deploy"
STATE_DIR="/var/lib/codiya-deploy"
DONE="$STATE_DIR/done.txt"  # 서버마다 따로 (그 서버에 들어간 것만)
LOG="$STATE_DIR/update.log"

if [ "$(id -u)" != "0" ]; then echo "❌ sudo 를 붙여서 실행해 주세요:  sudo codiya-update"; exit 1; fi
HN="$(hostname)"
case "$HN" in
  *11-223*) PK="pkgs"; SV="코디야 서버";;
  *8-136*)  PK="vvc";  SV="vvc 서버";;
  *) echo "❌ 코디야 서버 · vvc 서버가 아니에요 ($HN) → 멈춤"; exit 1;;
esac
echo "🖥 $SV"

mkdir -p "$STATE_DIR"; touch "$DONE"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT

# 최신 커밋을 받아요 (캐시 때문에 옛날 것이 오지 않게 커밋 번호로 받기)
SHA="$(curl -fsSL "https://api.github.com/repos/$REPO/commits/main" 2>/dev/null | grep -m1 '"sha"' | sed 's/.*"sha": *"\([0-9a-f]*\)".*/\1/')"
REF="${SHA:-main}"
if ! curl -fsSL "https://codeload.github.com/$REPO/tar.gz/$REF" -o "$TMP/r.tgz"; then
  echo "❌ GitHub 에서 받지 못했어요 (인터넷 · 저장소 확인)"; exit 1
fi
tar -xzf "$TMP/r.tgz" -C "$TMP" || { echo "❌ 압축 풀기 실패"; exit 1; }
SRC="$(find "$TMP" -mindepth 1 -maxdepth 1 -type d | head -1)"

# 이 명령 자체도 최신으로
if [ -f "$SRC/update.sh" ] && ! cmp -s "$SRC/update.sh" "$0"; then
  install -m 755 "$SRC/update.sh" /usr/local/bin/codiya-update && echo "🔄 codiya-update 명령을 최신으로 바꿨어요"
fi

ALL="$(ls -1 "$SRC/$PK" 2>/dev/null | grep -E '^v[0-9]+' | sort -V)"

if [ "${1:-}" = "list" ]; then
  echo "📦 업데이트 목록"
  [ -z "$ALL" ] && echo "  (아직 없어요)"
  for v in $ALL; do
    t="$(head -1 "$SRC/$PK/$v/README.txt" 2>/dev/null)"
    if grep -qx "$v" "$DONE"; then echo "  ✅ $v  $t"; else echo "  ⏳ $v  $t"; fi
  done
  exit 0
fi

if [ -n "${1:-}" ]; then
  [ -d "$SRC/$PK/$1" ] || { echo "❌ $1 이 저장소에 없어요"; exit 1; }
  TODO="$1"
else
  TODO=""
  for v in $ALL; do grep -qx "$v" "$DONE" || TODO="$TODO $v"; done
fi

if [ -z "$(echo $TODO)" ]; then echo "✅ 새 업데이트 없음 — 모두 최신이에요"; exit 0; fi

OK=1
for v in $TODO; do
  echo ""; echo "━━━━━━━━ $v 설치 ━━━━━━━━"
  W="$TMP/run-$v"; cp -a "$SRC/$PK/$v" "$W"
  ( cd "$W" && if [ -f install.php ]; then php install.php; elif [ -f install.sh ]; then bash install.sh; else echo "❌ 설치 파일이 없어요"; exit 1; fi )
  RC=$?
  echo "$(date '+%F %T') $v rc=$RC" >> "$LOG"
  if [ $RC -eq 0 ]; then
    grep -qx "$v" "$DONE" || echo "$v" >> "$DONE"
    echo "✅ $v 완료"
  else
    echo "❌ $v 에서 멈췄어요 (rc=$RC) — 위 내용을 그대로 복사해서 보내 주세요"; OK=0; break
  fi
done

if systemctl is-active --quiet apache2 2>/dev/null; then systemctl reload apache2 && echo "🔁 apache 새로고침"; fi
for u in $(systemctl list-units --type=service --state=active --no-legend 2>/dev/null | awk '{print $1}' | grep -E '^php[0-9.]*-fpm'); do systemctl reload "$u" && echo "🔁 $u 새로고침"; done
[ $OK -eq 1 ] && echo "" && echo "🎉 끝났어요"
