#!/usr/bin/env python3
"""코디야 영상 만들기 (영상 서버)
올린 영상들 → 가로 영상(1920x1080) + 쇼츠(1080x1920, 59초까지) + 썸네일 2장 + 유튜브 글
설정(opts):
  title      제목 (현장명 등)          sub_title  썸네일 둘째 줄 (예: 분양가 · 모델하우스 안내)
  phone      대표번호                  voice      orig(원래 목소리 + 자동 자막) | tts(AI 성우 + 대본 자막) | none
  script     AI 성우 대본 (줄마다 한 문장)   tts_voice  성우 id     tts_rate  말 빠르기 (예: +5%)
  orig_vol   AI 성우일 때 원래 소리 크기 (0~1, 기본 0.15)   bgm_vol  배경음악 크기 (기본 0.12)
  trim_start / trim_end   앞 · 뒤 자르기 (초)
  intro / outro   표지 · 끝 화면 넣기 (기본 켬)     color   띠 색 (#RRGGBB)
"""
import json, math, os, re, shutil, subprocess, sys, time

FONT = '/usr/share/fonts/truetype/nanum/NanumGothicExtraBold.ttf'
FONT_B = '/usr/share/fonts/truetype/nanum/NanumGothicBold.ttf'
FONT_NAME = 'NanumGothic ExtraBold'
W, H = 1920, 1080
SW, SH = 1080, 1920
ENC = ['-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-pix_fmt', 'yuv420p', '-r', '30', '-c:a', 'aac', '-b:a', '160k', '-ar', '48000', '-ac', '2']


def sh(cmd, **k):
    r = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, **k)
    if r.returncode != 0:
        raise RuntimeError((r.stderr or b'').decode('utf-8', 'ignore')[-1200:])
    return r.stdout.decode('utf-8', 'ignore')


def probe(f):
    o = json.loads(sh(['ffprobe', '-v', 'error', '-print_format', 'json', '-show_streams', '-show_format', f]))
    v = next((s for s in o['streams'] if s.get('codec_type') == 'video'), None)
    a = next((s for s in o['streams'] if s.get('codec_type') == 'audio'), None)
    dur = float(o['format'].get('duration') or 0)
    rot = 0
    if v:
        for sd in v.get('side_data_list', []) or []:
            if 'rotation' in sd:
                rot = int(sd['rotation'])
        rot = int((v.get('tags') or {}).get('rotate', rot) or 0)
    return {'dur': dur, 'v': v, 'a': a, 'rot': rot}


def dur(f):
    return float(sh(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', f]).strip() or 0)


def hex2ass(h, alpha='00'):
    h = (h or '#1F3A5F').lstrip('#')
    if not re.fullmatch(r'[0-9a-fA-F]{6}', h):
        h = '1F3A5F'
    return '&H%s%s%s%s' % (alpha, h[4:6], h[2:4], h[0:2])


def asstime(t):
    t = max(0, t)
    return '%d:%02d:%02d.%02d' % (int(t // 3600), int(t % 3600 // 60), int(t % 60), int(round((t - int(t)) * 100)) % 100)


def esc(s):
    return (s or '').replace('\\', '').replace('{', '(').replace('}', ')').replace('\n', '\\N')


def wrap(text, n):
    """한 줄 n 글자 정도로 나누기 (띄어쓰기 기준)"""
    out, cur = [], ''
    for w in (text or '').split():
        if cur and len(cur) + 1 + len(w) > n:
            out.append(cur)
            cur = w
        else:
            cur = (cur + ' ' + w).strip()
    if cur:
        out.append(cur)
    return out or ['']


class Job:
    def __init__(self, d, upd):
        self.d = d
        self.upd = upd
        self.j = json.load(open(os.path.join(d, 'job.json')))
        self.o = self.j.get('opts') or {}
        self.w = os.path.join(d, 'work')
        self.out = os.path.join(d, 'out')
        os.makedirs(self.w, exist_ok=True)
        os.makedirs(self.out, exist_ok=True)
        self.conf = json.load(open('/etc/cdvideo/conf.json'))

    def p(self, *a):
        return os.path.join(self.w, *a)

    # ---------- 1. 올린 영상 → 같은 크기로 맞춰 이어 붙이기 ----------
    def normalize(self):
        clips = sorted(f for f in os.listdir(os.path.join(self.d, 'in')) if f.startswith('clip'))
        parts = []
        for i, c in enumerate(clips):
            self.upd('영상 맞추는 중 (%d/%d)' % (i + 1, len(clips)), 5 + int(15 * i / max(1, len(clips))))
            src = os.path.join(self.d, 'in', c)
            pr = probe(src)
            if not pr['v']:
                continue
            o = self.p('n%02d.mp4' % i)
            vf = ('[0:v]split[a][b];[a]scale=%d:%d:force_original_aspect_ratio=increase,crop=%d:%d,boxblur=28:4,eq=brightness=-0.08[bg];'
                  '[b]scale=%d:%d:force_original_aspect_ratio=decrease[fg];[bg][fg]overlay=(W-w)/2:(H-h)/2,fps=30,setsar=1,format=yuv420p[v]') % (W, H, W, H, W, H)
            cmd = ['ffmpeg', '-y', '-v', 'error', '-i', src]
            if pr['a']:
                cmd += ['-filter_complex', vf, '-map', '[v]', '-map', '0:a:0']
            else:
                cmd += ['-f', 'lavfi', '-i', 'anullsrc=r=48000:cl=stereo', '-filter_complex', vf, '-map', '[v]', '-map', '1:a', '-shortest']
            sh(cmd + ENC + [o])
            parts.append(o)
        if not parts:
            raise RuntimeError('영상을 읽지 못했어요 (영상 파일이 맞는지 확인해 주세요)')
        lst = self.p('list.txt')
        open(lst, 'w').write(''.join("file '%s'\n" % x for x in parts))
        base = self.p('base.mp4')
        sh(['ffmpeg', '-y', '-v', 'error', '-f', 'concat', '-safe', '0', '-i', lst, '-c', 'copy', base])
        ts, te = float(self.o.get('trim_start') or 0), float(self.o.get('trim_end') or 0)
        if ts > 0 or te > 0:
            total = dur(base)
            end = max(ts + 1, total - te)
            sh(['ffmpeg', '-y', '-v', 'error', '-ss', str(ts), '-to', str(end), '-i', base] + ENC + [self.p('base2.mp4')])
            os.replace(self.p('base2.mp4'), base)
        return base

    # ---------- 2. 목소리 · 자막 ----------
    def transcribe(self, base):
        self.upd('자막 만드는 중 (말소리 → 글자 · 영상 길이만큼 걸려요)', 25)
        wav = self.p('a16.wav')
        sh(['ffmpeg', '-y', '-v', 'error', '-i', base, '-vn', '-ac', '1', '-ar', '16000', wav])
        from faster_whisper import WhisperModel
        m = WhisperModel(self.conf.get('model', 'small'), device='cpu', compute_type='int8', cpu_threads=2)
        segs, _ = m.transcribe(wav, language='ko', vad_filter=True, beam_size=1)
        out = []
        for s in segs:
            t = s.text.strip()
            if t:
                out.append({'s': round(s.start, 2), 'e': round(s.end, 2), 't': t})
        return out

    def tts(self, lines, voice, rate):
        """대본 한 줄씩 AI 성우 → 이어 붙이기 · 줄마다 시간 = 자막"""
        subs, files, t = [], [], 0.4
        for i, line in enumerate(lines):
            self.upd('AI 성우 녹음 중 (%d/%d)' % (i + 1, len(lines)), 25 + int(20 * i / max(1, len(lines))))
            f = self.p('t%03d.mp3' % i)
            for k in range(3):
                try:
                    sh(['edge-tts', '--voice', voice, '--rate', rate, '--text', line, '--write-media', f])
                    break
                except Exception:
                    if k == 2:
                        raise RuntimeError('AI 성우 연결이 안 돼요. 잠시 뒤 다시 해 주세요.')
                    time.sleep(2)
            d = dur(f)
            subs.append({'s': round(t, 2), 'e': round(t + d, 2), 't': line})
            files.append((f, t))
            t += d + 0.35
        # 시간에 맞춰 한 줄로 섞기
        nar = self.p('narration.wav')
        inputs, flt = [], []
        for i, (f, st) in enumerate(files):
            inputs += ['-i', f]
            flt.append('[%d:a]adelay=%d|%d,aresample=48000[a%d]' % (i, int(st * 1000), int(st * 1000), i))
        flt.append(''.join('[a%d]' % i for i in range(len(files))) + 'amix=inputs=%d:normalize=0,apad=pad_dur=0.5[o]' % len(files))
        sh(['ffmpeg', '-y', '-v', 'error'] + inputs + ['-filter_complex', ';'.join(flt), '-map', '[o]', '-ac', '2', '-ar', '48000', '-t', str(t + 0.5), nar])
        return subs, nar, t + 0.5

    def voice(self, base):
        """→ (자막 목록, 소리 섞은 영상)"""
        mode = self.o.get('voice', 'orig')
        edit = self.o.get('subs_edit')
        bgm = os.path.join(self.d, 'in', 'bgm.bin')
        bgm = bgm if os.path.isfile(bgm) and os.path.getsize(bgm) > 1000 else ''
        vdur = dur(base)
        subs, nar, ndur = [], '', 0
        if mode == 'tts':
            lines = [x['t'] for x in edit] if isinstance(edit, list) else [x.strip() for x in (self.o.get('script') or '').split('\n') if x.strip()]
            if not lines:
                raise RuntimeError('AI 성우 대본이 비어 있어요')
            subs, nar, ndur = self.tts(lines, self.o.get('tts_voice') or 'ko-KR-SunHiNeural', self.o.get('tts_rate') or '+0%')
        elif mode == 'orig':
            subs = edit if isinstance(edit, list) else self.transcribe(base)
        # 소리 섞기
        self.upd('소리 맞추는 중', 48)
        total = max(vdur, ndur)
        v = self.p('voiced.mp4')
        inputs = ['-i', base]
        vf = '[0:v]tpad=stop_mode=clone:stop_duration=%.2f[v]' % max(0, total - vdur + 0.05)
        ov = float(self.o.get('orig_vol', 0.15 if mode == 'tts' else 1.0))
        flt = ['[0:a]volume=%.2f,apad[o0]' % ov]
        mix = ['[o0]']
        k = 1
        if nar:
            inputs += ['-i', nar]
            flt.append('[%d:a]volume=1.0[n]' % k)
            mix.append('[n]')
            k += 1
        if bgm:
            inputs += ['-stream_loop', '-1', '-i', bgm]
            flt.append('[%d:a]volume=%.2f[b]' % (k, float(self.o.get('bgm_vol', 0.12))))
            mix.append('[b]')
            k += 1
        flt.append(''.join(mix) + 'amix=inputs=%d:normalize=0:duration=first[a]' % len(mix))
        sh(['ffmpeg', '-y', '-v', 'error'] + inputs + ['-filter_complex', vf + ';' + ';'.join(flt), '-map', '[v]', '-map', '[a]', '-t', '%.2f' % total] + ENC + [v])
        return subs, v

    # ---------- 3. 글자 (제목 · 대표번호 · 자막) ----------
    def ass(self, subs, total, vert=False):
        X, Y = (SW, SH) if vert else (W, H)
        col = hex2ass(self.o.get('color') or '#1F3A5F')
        title = esc(self.o.get('title') or '')
        phone = esc(self.o.get('phone') or '')
        if vert:
            st = ['Style: Title,%s,86,&H00FFFFFF,&H00FFFFFF,%s,%s,-1,0,0,0,100,100,0,0,3,26,0,8,40,40,150,1' % (FONT_NAME, col, col),
                  'Style: Phone,%s,72,&H0000E5FF,&H0000E5FF,%s,%s,-1,0,0,0,100,100,0,0,3,24,0,2,40,40,170,1' % (FONT_NAME, col, col),
                  'Style: Sub,%s,74,&H00FFFFFF,&H00FFFFFF,&H00151515,&H64000000,-1,0,0,0,100,100,0,0,1,6,2,2,60,60,520,1' % FONT_NAME]
            n = 13
        else:
            mr = 46 + (self.phone_w(phone, 50) + 90 if phone else 0)  # 제목이 오른쪽 위 대표번호 밑으로 안 들어가게
            st = ['Style: Title,%s,54,&H00FFFFFF,&H00FFFFFF,%s,%s,-1,0,0,0,100,100,0,0,3,16,0,7,46,%d,38,1' % (FONT_NAME, col, col, mr),
                  'Style: Phone,%s,50,&H0000E5FF,&H0000E5FF,%s,%s,-1,0,0,0,100,100,0,0,3,14,0,3,46,46,40,1' % (FONT_NAME, col, col),
                  'Style: Sub,%s,60,&H00FFFFFF,&H00FFFFFF,&H00151515,&H64000000,-1,0,0,0,100,100,0,0,1,5,2,2,160,160,130,1' % FONT_NAME]
            n = 26
        ev = []
        self.tlines = 1
        if title:
            if vert:  # 쇼츠: 제목이 길면 화면 밖으로 잘리지 않게 줄 나눔 (최대 3줄)
                tl = wrap(self.o.get('title') or '', 13)[:3]
                self.tlines = len(tl)
                title = '\\N'.join(esc(x) for x in tl)
            ev.append('Dialogue: 0,%s,%s,Title,,0,0,0,,%s' % (asstime(0), asstime(total), title))
        if phone:
            ev += self.phone_dance(phone, total, X, vert)
        for s in subs or []:
            lines = wrap(s['t'], n)
            # 길면 두 줄씩 나눠서 차례로
            chunks = ['\\N'.join(esc(x) for x in lines[i:i + 2]) for i in range(0, len(lines), 2)]
            span = (s['e'] - s['s']) / max(1, len(chunks))
            for i, c in enumerate(chunks):
                ev.append('Dialogue: 1,%s,%s,Sub,,0,0,0,,%s' % (asstime(s['s'] + i * span), asstime(s['s'] + (i + 1) * span), c))
        txt = ('[Script Info]\nScriptType: v4.00+\nPlayResX: %d\nPlayResY: %d\nWrapStyle: 2\n\n[V4+ Styles]\n'
               'Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n'
               '%s\n\n[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n%s\n') % (X, Y, '\n'.join(st), '\n'.join(ev))
        f = self.p('v.ass' if vert else 'h.ass')
        open(f, 'w', encoding='utf-8').write(txt)
        return f

    @staticmethod
    def phone_w(phone, fs):
        return int((len(phone) * 0.6 + 1.3) * fs)

    def phone_dance(self, phone, total, X, vert):
        """대표번호: 오른쪽 위에서 계속 움직여요 (위아래 통통 → 좌우 흔들 → 한 바퀴 회전 → 커졌다 작아졌다)"""
        fs = 72 if vert else 50
        w = self.phone_w(phone, fs)
        cx = X - (40 if vert else 46) - 14 - w // 2
        cy = (150 + 112 * getattr(self, 'tlines', 1) + 70) if vert else 40 + fs // 2 + 8
        a = 1.4 if vert else 1.0
        # (길이초, 시작 dx,dy,회전,크기 → 끝 dx,dy,회전,크기)  회전: 글자 판이 Y축으로 한 바퀴
        k = [(0, 0, 0, 100), (0, -16, 0, 104), (0, 0, 0, 100), (0, -12, 0, 103), (0, 0, 0, 100),
             (-14, 0, -5, 100), (14, 0, 5, 100), (-14, 0, -5, 100), (14, 0, 5, 100), (0, 0, 0, 100),
             ('spin',), (0, 0, 0, 100), (0, 0, 0, 114), (0, 0, 0, 100), (0, 0, 0, 114), (0, 0, 0, 100)]
        steps = []
        for i in range(len(k) - 1):
            if k[i] == ('spin',) or k[i + 1] == ('spin',):
                continue
            steps.append((0.22, k[i], k[i + 1]))
            if k[i + 1] == (0, 0, 0, 100) and i + 2 < len(k) and k[i + 2] == ('spin',):
                steps.append((0.7, 'spin', None))
        txt = '☎ ' + esc(phone)
        ev, t = [], 0.0
        while t < total - 0.01:
            for d, f, g in steps:
                if t >= total - 0.01:
                    break
                e = min(total, t + d); ms = int((e - t) * 1000)
                if f == 'spin':
                    tag = '\\an5\\pos(%d,%d)\\fry0\\t(0,%d,\\fry360)' % (cx, cy, ms)
                else:
                    x1, y1 = cx + f[0] * a, cy + f[1] * a; x2, y2 = cx + g[0] * a, cy + g[1] * a
                    tag = ('\\an5\\move(%d,%d,%d,%d)\\org(%d,%d)\\frz%d\\fscx%d\\fscy%d\\t(0,%d,\\frz%d\\fscx%d\\fscy%d)'
                           % (x1, y1, x2, y2, cx, cy, f[2], f[3], f[3], ms, g[2], g[3], g[3]))
                ev.append('Dialogue: 0,%s,%s,Phone,,0,0,0,,{%s}%s' % (asstime(t), asstime(e), tag, txt))
                t = e
        return ev

    # ---------- 4. 썸네일 · 표지 · 끝 화면 (그림) ----------
    def pick_frame(self, v):
        from PIL import Image, ImageFilter, ImageStat
        d = dur(v)
        best, bs = None, -1
        for i, r in enumerate((0.12, 0.3, 0.45, 0.6, 0.78)):
            f = self.p('c%d.jpg' % i)
            try:
                sh(['ffmpeg', '-y', '-v', 'error', '-ss', '%.2f' % (d * r), '-i', v, '-frames:v', '1', '-q:v', '3', f])
                im = Image.open(f).convert('L').resize((480, 270))
                sharp = ImageStat.Stat(im.filter(ImageFilter.FIND_EDGES)).var[0]
                br = ImageStat.Stat(im).mean[0]
                score = sharp * (0.4 if br < 50 or br > 215 else 1)
                if score > bs:
                    best, bs = f, score
            except Exception:
                pass
        return best

    def font(self, size, bold=True):
        from PIL import ImageFont
        return ImageFont.truetype(FONT if bold else FONT_B, size)

    def fit_lines(self, draw, text, maxw, size, maxlines):
        while size > 30:
            f = self.font(size)
            words, lines, cur = text.split(), [], ''
            for w in words:
                t = (cur + ' ' + w).strip()
                if draw.textlength(t, font=f) <= maxw or not cur:
                    cur = t
                else:
                    lines.append(cur)
                    cur = w
            if cur:
                lines.append(cur)
            if len(lines) <= maxlines and all(draw.textlength(l, font=f) <= maxw for l in lines):
                return f, lines
            size -= 6
        return self.font(30), [text]

    def card(self, frame, w, h, kind):
        """kind: thumb(썸네일) | outro(끝 화면)"""
        from PIL import Image, ImageDraw, ImageFilter, ImageOps
        col = self.o.get('color') or '#1F3A5F'
        if frame and os.path.isfile(frame):
            bg = ImageOps.fit(Image.open(frame).convert('RGB'), (w, h), Image.LANCZOS)
        else:
            bg = Image.new('RGB', (w, h), col)
        if kind == 'outro':
            bg = bg.filter(ImageFilter.GaussianBlur(18))
        ov = Image.new('RGBA', (w, h), (0, 0, 0, 0))
        g = ImageDraw.Draw(ov)
        vert = h > w
        if kind == 'thumb' and not vert:
            for x in range(w):  # 왼쪽이 진한 그라데이션
                a = int(215 * max(0, 1 - x / (w * 0.78)))
                g.line([(x, 0), (x, h)], fill=(10, 22, 38, a))
        else:
            g.rectangle([0, 0, w, h], fill=(10, 22, 38, 150))
        img = Image.alpha_composite(bg.convert('RGBA'), ov)
        d = ImageDraw.Draw(img)
        title = self.o.get('title') or ''
        sub = self.o.get('sub_title') or ''
        phone = self.o.get('phone') or ''
        pad = int(w * 0.06)
        if kind == 'thumb' and not vert:
            size = 150
            while True:  # 제목 · 둘째 줄이 아래 대표번호와 겹치지 않게
                f, lines = self.fit_lines(d, title, int(w * 0.62), size, 2)
                need = len(lines) * int(f.size * 1.15) + (120 if sub else 0)
                if int(h * 0.14) + need <= h - 175 or size <= 60:
                    break
                size -= 8
            y = int(h * 0.14)
            for l in lines:
                d.text((pad + 4, y + 4), l, font=f, fill=(0, 0, 0))
                d.text((pad, y), l, font=f, fill=(255, 255, 255))
                y += int(f.size * 1.15)
            if sub:
                fs = self.font(60)
                d.rounded_rectangle([pad, y + 14, pad + d.textlength(sub, font=fs) + 44, y + 14 + 92], 18, fill=col)
                d.text((pad + 22, y + 26), sub, font=fs, fill=(255, 255, 255))
                y += 120
            if phone:
                fp = self.font(64)
                t = '☎ ' + phone
                tw = d.textlength(t, font=fp)
                d.rounded_rectangle([pad, h - 150, pad + tw + 52, h - 52], 22, fill=(255, 214, 10))
                d.text((pad + 26, h - 138), t, font=fp, fill=(20, 24, 28))
        else:
            cx = w // 2
            f, lines = self.fit_lines(d, title, int(w * 0.86), 150 if vert else 120, 3)
            total_h = len(lines) * int(f.size * 1.18)
            y = int(h * (0.3 if vert else 0.26)) - (total_h // 2 if vert else 0)
            if kind == 'outro':
                fo = self.font(70 if vert else 64)
                tt = '상담 · 방문 예약 문의'
                d.text((cx - d.textlength(tt, font=fo) / 2, y - 120), tt, font=fo, fill=(255, 214, 10))
            for l in lines:
                d.text((cx - d.textlength(l, font=f) / 2 + 4, y + 4), l, font=f, fill=(0, 0, 0))
                d.text((cx - d.textlength(l, font=f) / 2, y), l, font=f, fill=(255, 255, 255))
                y += int(f.size * 1.18)
            if sub:
                fs = self.font(64 if vert else 58)
                tw = d.textlength(sub, font=fs)
                d.rounded_rectangle([cx - tw / 2 - 26, y + 20, cx + tw / 2 + 26, y + 120], 20, fill=col)
                d.text((cx - tw / 2, y + 34), sub, font=fs, fill=(255, 255, 255))
                y += 150
            if phone:
                fp = self.font(110 if vert else 96)
                t = '☎ ' + phone
                tw = d.textlength(t, font=fp)
                yy = int(h * (0.72 if vert else 0.7))
                d.rounded_rectangle([cx - tw / 2 - 40, yy, cx + tw / 2 + 40, yy + fp.size + 50], 30, fill=(255, 214, 10))
                d.text((cx - tw / 2, yy + 22), t, font=fp, fill=(20, 24, 28))
        return img.convert('RGB')

    def still(self, img_path, seconds, out, w, h):
        sh(['ffmpeg', '-y', '-v', 'error', '-loop', '1', '-i', img_path, '-f', 'lavfi', '-i', 'anullsrc=r=48000:cl=stereo',
            '-vf', 'scale=%d:%d,fade=t=in:st=0:d=0.3,fade=t=out:st=%.2f:d=0.3,format=yuv420p' % (w, h, seconds - 0.3), '-t', '%.2f' % seconds] + ENC + [out])

    # ---------- 5. 만들기 ----------
    def render(self, voiced, subs):
        total = dur(voiced)
        frame = self.pick_frame(voiced)
        self.upd('썸네일 만드는 중', 55)
        self.card(frame, 1280, 720, 'thumb').save(os.path.join(self.out, 'thumb.jpg'), quality=92)
        self.card(frame, 1080, 1920, 'thumb').save(os.path.join(self.out, 'thumb_shorts.jpg'), quality=92)
        # 가로 영상
        self.upd('가로 영상 만드는 중 (글자 · 자막 넣기)', 60)
        ha = self.ass(subs, total)
        main = self.p('main_h.mp4')
        sh(['ffmpeg', '-y', '-v', 'error', '-i', voiced, '-vf', "subtitles=%s:fontsdir=/usr/share/fonts/truetype/nanum" % ha] + ENC + [main])
        parts = []
        if self.o.get('intro', True):
            self.card(frame, W, H, 'thumb').save(self.p('intro.png'))
            self.still(self.p('intro.png'), 2.5, self.p('intro.mp4'), W, H)
            parts.append(self.p('intro.mp4'))
        parts.append(main)
        if self.o.get('outro', True):
            self.card(frame, W, H, 'outro').save(self.p('outro.png'))
            self.still(self.p('outro.png'), 3.5, self.p('outro.mp4'), W, H)
            parts.append(self.p('outro.mp4'))
        lst = self.p('hlist.txt')
        open(lst, 'w').write(''.join("file '%s'\n" % x for x in parts))
        sh(['ffmpeg', '-y', '-v', 'error', '-f', 'concat', '-safe', '0', '-i', lst, '-c', 'copy', '-movflags', '+faststart', os.path.join(self.out, 'long.mp4')])
        # 쇼츠 (세로 · 59초까지)
        self.upd('쇼츠 만드는 중', 80)
        sd = min(total, 59.0)
        va = self.ass([s for s in subs if s['s'] < sd], sd, vert=True)
        vf = ('[0:v]split[a][b];[a]scale=%d:%d:force_original_aspect_ratio=increase,crop=%d:%d,boxblur=24:4,eq=brightness=-0.1[bg];'
              '[b]scale=%d:-2[fg];[bg][fg]overlay=(W-w)/2:(H-h)/2-60,subtitles=%s:fontsdir=/usr/share/fonts/truetype/nanum,format=yuv420p[v]') % (SW, SH, SW, SH, SW, va)
        sh(['ffmpeg', '-y', '-v', 'error', '-i', voiced, '-filter_complex', vf, '-map', '[v]', '-map', '0:a', '-t', '%.2f' % sd,
            '-af', 'afade=t=out:st=%.2f:d=0.8' % max(0, sd - 0.8)] + ENC + ['-movflags', '+faststart', os.path.join(self.out, 'shorts.mp4')])
        # 유튜브 글
        self.upd('유튜브 글 만드는 중', 95)
        t, p, st = self.o.get('title') or '', self.o.get('phone') or '', self.o.get('sub_title') or '분양가 · 모델하우스 안내'
        body = ' '.join(s['t'] for s in subs)[:600]
        yt = ('[제목]\n%s | %s\n\n[쇼츠 제목]\n%s %s #shorts\n\n[설명]\n%s 정보를 영상으로 알기 쉽게 정리했어요.\n%s\n\n📞 상담 · 방문 예약 : %s\n\n[태그]\n%s, %s 분양, %s 모델하우스, %s 분양가, 분양 정보\n'
              % (t, st, t, st, t, body, p, t, t, t, t))
        open(os.path.join(self.out, 'youtube.txt'), 'w', encoding='utf-8').write(yt)
        json.dump(subs, open(os.path.join(self.out, 'subs.json'), 'w'), ensure_ascii=False)

    def run(self):
        t0 = time.time()
        if self.j.get('stage') == 'render' and os.path.isfile(self.p('base.mp4')):
            base = self.p('base.mp4')
        else:
            base = self.normalize()
        subs, voiced = self.voice(base)
        self.render(voiced, subs)
        return int(time.time() - t0)


if __name__ == '__main__':
    Job(sys.argv[1], lambda s, p: print(p, s)).run()
