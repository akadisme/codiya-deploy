#!/usr/bin/env python3
"""코디야 영상 서버 API (영상 서버 · 포트 8090)
코디야 서버(관리자 화면)만 부르도록 X-Token 으로 막아요. 토큰은 /etc/cdvideo/token (설치할 때 자동으로 만들어요)
  GET  /ping                         상태 (메모리 · 자막 모델)
  GET  /voices                       AI 성우 목록
  POST /upload?job=&kind=clip|bgm|img&n=&seq=&last=   파일 조각 올리기 (seq 0 이면 새로)
  POST /start?job=      (json 설정)  만들기 시작
  POST /rerender?job=   (json {subs} 또는 {opts, stage:'decor'})  자막 · 꾸미기 고쳐서 다시 만들기
  GET  /status?job=
  GET  /file?job=&name=              결과 파일 받기
  POST /delete?job=
  GET  /fonts                        내 글꼴 목록     POST /font?name=&seq=  글꼴 올리기(조각)
  POST /fontdel?name=                글꼴 지우기      GET  /fontfile?name=   글꼴 파일 (미리보기용)
"""
import json, os, re, shutil, time, urllib.parse
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

ROOT = '/var/cdvideo/jobs'
FONTS = '/var/cdvideo/fonts'
FONT_RE = r'[0-9A-Za-z가-힣_.\- ]{1,80}\.(ttf|otf|TTF|OTF)'
TOKEN = open('/etc/cdvideo/token').read().strip()
CONF = json.load(open('/etc/cdvideo/conf.json'))
VOICES = [
    {'id': 'ko-KR-SunHiNeural', 'name': '선히 (여 · 밝은)'},
    {'id': 'ko-KR-InJoonNeural', 'name': '인준 (남 · 차분한)'},
    {'id': 'ko-KR-HyunsuMultilingualNeural', 'name': '현수 (남 · 또렷한)'},
]
OUT_TYPES = {'.mp4': 'video/mp4', '.jpg': 'image/jpeg', '.png': 'image/png', '.txt': 'text/plain; charset=utf-8', '.json': 'application/json', '.srt': 'text/plain; charset=utf-8'}


def jdir(job):
    if not re.fullmatch(r'[a-z0-9]{8,40}', job or ''):
        return None
    return os.path.join(ROOT, job)


def read_job(d):
    try:
        return json.load(open(os.path.join(d, 'job.json')))
    except Exception:
        return None


def write_job(d, j):
    t = os.path.join(d, 'job.json.tmp')
    json.dump(j, open(t, 'w'), ensure_ascii=False)
    os.replace(t, os.path.join(d, 'job.json'))


class H(BaseHTTPRequestHandler):
    server_version = 'cdvideo/1'

    def log_message(self, *a):
        pass

    def send(self, code, obj):
        b = json.dumps(obj, ensure_ascii=False).encode()
        self.send_response(code)
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        self.send_header('Content-Length', str(len(b)))
        self.end_headers()
        self.wfile.write(b)

    def ok(self, **k):
        k['ok'] = True
        self.send(200, k)

    def err(self, msg, code=400):
        self.send(code, {'ok': False, 'msg': msg})

    def body(self):
        n = int(self.headers.get('Content-Length') or 0)
        return self.rfile.read(n) if n else b''

    def route(self, method):
        if self.headers.get('X-Token', '') != TOKEN:
            return self.err('토큰이 맞지 않아요', 403)
        u = urllib.parse.urlparse(self.path)
        q = {k: v[0] for k, v in urllib.parse.parse_qs(u.query).items()}
        p = u.path.rstrip('/') or '/'
        if p == '/ping':
            st = os.statvfs('/var/cdvideo')
            busy = sum(1 for x in os.listdir(ROOT) if (read_job(os.path.join(ROOT, x)) or {}).get('status') in ('queued', 'working'))
            return self.ok(model=CONF.get('model'), ram_mb=CONF.get('ram_mb'), free_gb=round(st.f_bavail * st.f_frsize / 1e9, 1), busy=busy, ver=CONF.get('ver', ''))
        if p == '/voices':
            return self.ok(voices=VOICES)
        if p in ('/fonts', '/font', '/fontdel', '/fontfile'):
            os.makedirs(FONTS, exist_ok=True)
            if p == '/fonts':
                return self.ok(fonts=[{'name': x, 'size': os.path.getsize(os.path.join(FONTS, x))} for x in sorted(os.listdir(FONTS)) if re.fullmatch(FONT_RE, x)])
            name = q.get('name', '')
            if not re.fullmatch(FONT_RE, name):
                return self.err('글꼴 파일 이름은 .ttf · .otf 로 끝나야 해요 (특수문자 빼고)')
            f = os.path.join(FONTS, name)
            if p == '/font' and method == 'POST':
                seq = int(q.get('seq', '0') or 0)
                with open(f, 'wb' if seq == 0 else 'ab') as fp:
                    fp.write(self.body())
                if os.path.getsize(f) > 40 * 1024 * 1024:
                    os.remove(f)
                    return self.err('글꼴 파일이 너무 커요 (40MB까지)')
                return self.ok(size=os.path.getsize(f))
            if p == '/fontdel' and method == 'POST':
                if os.path.isfile(f):
                    os.remove(f)
                return self.ok()
            if p == '/fontfile' and os.path.isfile(f):
                self.send_response(200)
                self.send_header('Content-Type', 'font/otf' if f.lower().endswith('.otf') else 'font/ttf')
                self.send_header('Content-Length', str(os.path.getsize(f)))
                self.end_headers()
                with open(f, 'rb') as fp:
                    shutil.copyfileobj(fp, self.wfile, 1024 * 256)
                return
            return self.err('글꼴이 없어요', 404)
        job = q.get('job', '')
        d = jdir(job)
        if not d:
            return self.err('작업 번호가 이상해요')
        if p == '/upload' and method == 'POST':
            kind = q.get('kind', 'clip')
            if kind not in ('clip', 'bgm', 'img'):
                return self.err('kind')
            n = int(q.get('n', '0') or 0)
            seq = int(q.get('seq', '0') or 0)
            os.makedirs(os.path.join(d, 'in'), exist_ok=True)
            f = os.path.join(d, 'in', 'bgm.bin' if kind == 'bgm' else ('img%02d.bin' if kind == 'img' else 'clip%02d.bin') % n)
            data = self.body()
            with open(f, 'wb' if seq == 0 else 'ab') as fp:
                fp.write(data)
            return self.ok(size=os.path.getsize(f))
        if p == '/start' and method == 'POST':
            try:
                opts = json.loads(self.body() or b'{}')
            except Exception:
                return self.err('설정이 이상해요')
            clips = sorted(x for x in os.listdir(os.path.join(d, 'in')) if x.startswith('clip')) if os.path.isdir(os.path.join(d, 'in')) else []
            if not clips:
                return self.err('올린 영상이 없어요')
            j = {'job': job, 'status': 'queued', 'step': '순서 기다리는 중', 'progress': 0, 'opts': opts, 'created': int(time.time()), 'stage': 'all'}
            write_job(d, j)
            return self.ok(job=job)
        if p == '/rerender' and method == 'POST':
            j = read_job(d)
            if not j:
                return self.err('작업이 없어요')
            try:
                b = json.loads(self.body() or b'{}')
            except Exception:
                return self.err('자막이 이상해요')
            if isinstance(b.get('opts'), dict):
                j['opts'].update(b['opts'])
            if 'subs' in b:
                j['opts']['subs_edit'] = b.get('subs')
            stage = 'decor' if b.get('stage') == 'decor' else 'render'
            j.update(status='queued', step='순서 기다리는 중', progress=0, stage=stage, err='')
            write_job(d, j)
            return self.ok()
        if p == '/status':
            j = read_job(d)
            if not j:
                return self.err('작업이 없어요', 404)
            j['files'] = sorted(os.listdir(os.path.join(d, 'out'))) if os.path.isdir(os.path.join(d, 'out')) else []
            return self.ok(job=j)
        if p == '/file':
            name = q.get('name', '')
            if name == 'src.mp4':  # 고치기 미리보기용: 목소리까지 넣은 원본 (꾸미기 전)
                f = os.path.join(d, 'work', 'voiced.mp4')
            elif re.fullmatch(r'img\d{2}\.bin', name):  # 넣었던 이미지
                f = os.path.join(d, 'in', name)
            elif re.fullmatch(r'[a-z0-9_]+\.(mp4|jpg|png|txt|json|srt)', name):
                f = os.path.join(d, 'out', name)
            else:
                return self.err('파일 이름')
            if not os.path.isfile(f):
                return self.err('파일이 없어요', 404)
            size = os.path.getsize(f)
            a, b = 0, size - 1
            m = re.match(r'bytes=(\d*)-(\d*)', self.headers.get('Range', '') or '')
            if m and (m.group(1) or m.group(2)):  # 영상 앞뒤로 옮겨 보기 (부분 받기)
                if m.group(1):
                    a = int(m.group(1)); b = min(size - 1, int(m.group(2))) if m.group(2) else size - 1
                else:
                    a = max(0, size - int(m.group(2)))
                if a > b:
                    self.send_response(416); self.send_header('Content-Range', 'bytes */%d' % size); self.end_headers(); return
                self.send_response(206)
                self.send_header('Content-Range', 'bytes %d-%d/%d' % (a, b, size))
            else:
                self.send_response(200)
            ct = 'image/jpeg' if name.endswith('.bin') else OUT_TYPES.get(os.path.splitext(name)[1], 'application/octet-stream')
            self.send_header('Content-Type', ct)
            self.send_header('Accept-Ranges', 'bytes')
            self.send_header('Content-Length', str(b - a + 1))
            self.end_headers()
            with open(f, 'rb') as fp:
                fp.seek(a)
                left = b - a + 1
                while left > 0:
                    buf = fp.read(min(262144, left))
                    if not buf:
                        break
                    self.wfile.write(buf)
                    left -= len(buf)
            return
        if p == '/delete' and method == 'POST':
            shutil.rmtree(d, ignore_errors=True)
            return self.ok()
        return self.err('없는 주소', 404)

    def do_GET(self):
        try:
            self.route('GET')
        except BrokenPipeError:
            pass

    def do_POST(self):
        try:
            self.route('POST')
        except BrokenPipeError:
            pass


if __name__ == '__main__':
    os.makedirs(ROOT, exist_ok=True)
    ThreadingHTTPServer(('0.0.0.0', int(CONF.get('port', 8090))), H).serve_forever()
