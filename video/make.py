#!/usr/bin/env python3
"""코디야 영상 만들기 (영상 서버)
올린 영상들 → 가로 영상(1920x1080) + 쇼츠(1080x1920, 59초까지) + 썸네일 2장 + 유튜브 글
설정(opts):
  title      제목 (현장명 등)          sub_title  썸네일 둘째 줄 (예: 분양가 · 모델하우스 안내)
  phone      대표번호                  voice      orig(원래 목소리 + 자동 자막) | tts(AI 성우 + 대본 자막) | none
  script     AI 성우 대본 (줄마다 한 문장)   tts_voice  성우 id     tts_rate  말 빠르기 (예: +5%)
  orig_vol   AI 성우일 때 원래 소리 크기 (0~1, 기본 0.15)   bgm_vol  배경음악 크기 (기본 0.12)
  trim_start / trim_end   앞 · 뒤 자르기 (초)
  intro / outro   표지 · 끝 화면 넣기 (기본 켬)     color   현장명 바탕 색 (#RRGGBB)
  phone_top  대표번호 액자 윗줄 (예: 연중무휴 24시간 친절상담)     font  내 글꼴 파일 이름 (/var/cdvideo/fonts)
  label2     왼쪽 위 현장명 아랫줄 (예: 84㎡C 견본주택)   label_changes [{t, text}]  그 시간부터 아랫줄 바꾸기
  captions   [{s, e, text, style: outline|box, pos: bottom|middle}]  큰 글자 ([노랑]글자[/] 처럼 색 표시)
  images     [{s, e, n}]  영상 중간 이미지 (in/imgNN.bin)
  thumb_text 썸네일 큰 글자 (줄마다 · 색 표시)     yt {title, shorts_title, desc, tags}  유튜브 글 (AI 작성)
"""
import json, math, os, re, shutil, subprocess, sys, time

FONT = '/usr/share/fonts/truetype/nanum/NanumGothicExtraBold.ttf'
FONT_B = '/usr/share/fonts/truetype/nanum/NanumGothicBold.ttf'
FONT_NAME = 'NanumGothic ExtraBold'
W, H = 1920, 1080
SW, SH = 1080, 1920
FONTS = '/var/cdvideo/fonts'
FONT_RE = r'[0-9A-Za-z가-힣_.\- ]{1,80}\.(ttf|otf|TTF|OTF)'
COLORS = {'노랑': (255, 230, 0), '초록': (124, 252, 58), '연두': (140, 255, 100), '분홍': (255, 95, 200), '하늘': (79, 227, 255),
          '빨강': (255, 48, 48), '주황': (255, 154, 31), '보라': (213, 155, 255), '흰색': (255, 255, 255), '검정': (20, 20, 20)}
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


def parse_markup(text, default=None):
    """'[노랑]2,000만원[/]으로 입주' → 줄마다 [(글자, 색)] · 색 없는 글자는 default"""
    out = []
    for line in (text or '').replace('\r', '').split('\n'):
        segs, pos = [], 0
        for m in re.finditer(r'\[(%s)\](.*?)\[/\]' % '|'.join(COLORS), line):
            if m.start() > pos:
                segs.append((line[pos:m.start()], default))
            segs.append((m.group(2), COLORS[m.group(1)]))
            pos = m.end()
        if pos < len(line):
            segs.append((line[pos:], default))
        segs = [(re.sub(r'\[/?[^\]]{0,4}\]', '', t), c) for t, c in segs]
        if any(t.strip() for t, c in segs):
            out.append(segs)
    return out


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

    # ---------- 3. 자막 (말소리 · 대본) ----------
    def ass(self, subs, total, vert=False, raise_=None):
        """raise_: [(s, e, 아래 여백px)] — 아래쪽 큰 글자가 나오는 동안 자막을 그 위로 올려요"""
        X, Y = (SW, SH) if vert else (W, H)
        if vert:
            st = ['Style: Sub,%s,74,&H00FFFFFF,&H00FFFFFF,&H00151515,&H64000000,-1,0,0,0,100,100,0,0,1,6,2,2,60,60,520,1' % FONT_NAME]
            n = 13
        else:
            st = ['Style: Sub,%s,60,&H00FFFFFF,&H00FFFFFF,&H00151515,&H64000000,-1,0,0,0,100,100,0,0,1,5,2,2,160,160,60,1' % FONT_NAME]
            n = 26
        ev = []
        for s in subs or []:
            lines = wrap(s['t'], n)
            chunks = ['\\N'.join(esc(x) for x in lines[i:i + 2]) for i in range(0, len(lines), 2)]
            span = (s['e'] - s['s']) / max(1, len(chunks))
            for i, c in enumerate(chunks):
                a0, a1 = s['s'] + i * span, s['s'] + (i + 1) * span
                mv = 0
                for (r0, r1, m) in (raise_ or []):
                    if a0 < r1 and a1 > r0:
                        mv = max(mv, m)
                ev.append('Dialogue: 1,%s,%s,Sub,,0,0,%d,,%s' % (asstime(a0), asstime(a1), mv, c))
        txt = ('[Script Info]\nScriptType: v4.00+\nPlayResX: %d\nPlayResY: %d\nWrapStyle: 2\n\n[V4+ Styles]\n'
               'Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n'
               '%s\n\n[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n%s\n') % (X, Y, '\n'.join(st), '\n'.join(ev))
        f = self.p('v.ass' if vert else 'h.ass')
        open(f, 'w', encoding='utf-8').write(txt)
        return f

    # ---------- 3-2. 꾸미기 그림 (대표번호 액자 · 현장명 · 큰 글자 · 넣은 이미지) ----------
    def bigfont(self, size):
        """내 글꼴(올린 글꼴)이 있으면 그걸로, 없으면 나눔고딕 굵게"""
        from PIL import ImageFont
        fn = self.o.get('font') or ''
        f = os.path.join(FONTS, fn) if fn and re.fullmatch(FONT_RE, fn) else ''
        try:
            return ImageFont.truetype(f if f and os.path.isfile(f) else FONT, size)
        except Exception:
            return ImageFont.truetype(FONT, size)

    def mk_text(self, lines, fs, maxw, stroke, default=(255, 255, 255), gap=1.18):
        """색 글자 여러 줄 → 투명 PNG (글자 테두리 두껍게) · 넓으면 글자 크기를 줄여요"""
        from PIL import Image, ImageDraw
        while True:
            f = self.bigfont(fs)
            sw = max(2, int(fs * stroke))
            tmp = ImageDraw.Draw(Image.new('RGBA', (8, 8)))
            ws = [sum(tmp.textlength(t, font=f) for t, c in ln) for ln in lines]
            if max(ws or [0]) + sw * 2 <= maxw or fs <= 28:
                break
            fs = int(fs * 0.92)
        asc, desc = f.getmetrics()
        lh = int((asc + desc) * gap)
        w = int(max(ws or [1]) + sw * 2 + 8)
        h = int(lh * len(lines) + sw * 2 + 6)
        im = Image.new('RGBA', (max(w, 8), max(h, 8)), (0, 0, 0, 0))
        d = ImageDraw.Draw(im)
        y = sw + 2
        for ln, lw in zip(lines, ws):
            x = (w - lw) / 2
            for t, c in ln:
                d.text((x, y), t, font=f, fill=c or default, stroke_width=sw, stroke_fill=(17, 17, 17))
                x += d.textlength(t, font=f)
            y += lh
        return im

    def badge(self, vert):
        """대표번호 액자: 윗줄 작은 글 + 크림색 액자 안 큰 번호"""
        from PIL import Image, ImageDraw
        phone = (self.o.get('phone') or '').strip()
        top = (self.o.get('phone_top') or '').strip()
        k = 1.25 if vert else 1.0
        fnum = self.bigfont(int(86 * k))
        ftop = self.bigfont(int(40 * k))
        tmp = ImageDraw.Draw(Image.new('RGBA', (8, 8)))
        nw = tmp.textlength(phone, font=fnum)
        tw = tmp.textlength(top, font=ftop) if top else 0
        a, dsc = fnum.getmetrics()
        pad = int(34 * k)
        bw = int(max(nw + pad * 2, tw + 20))
        bh = int(a + dsc + 30 * k)
        th = int(sum(ftop.getmetrics()) + 10 * k) if top else 0
        im = Image.new('RGBA', (bw + 16, th + bh + 16), (0, 0, 0, 0))
        d = ImageDraw.Draw(im)
        if top:
            d.text(((bw + 16 - tw) / 2, 2), top, font=ftop, fill=(26, 32, 24), stroke_width=max(3, int(5 * k)), stroke_fill=(255, 255, 255))
        x0, y0, x1, y1 = 8, th + 4, 8 + bw, th + 4 + bh
        d.rounded_rectangle([x0 + 4, y0 + 6, x1 + 4, y1 + 6], int(16 * k), fill=(0, 0, 0, 90))  # 그림자
        d.rounded_rectangle([x0, y0, x1, y1], int(16 * k), fill=(214, 178, 82), outline=(120, 92, 30), width=2)
        g = int(7 * k)
        d.rounded_rectangle([x0 + g, y0 + g, x1 - g, y1 - g], int(10 * k), fill=(248, 243, 225), outline=(150, 118, 44), width=max(2, int(3 * k)))
        d.text(((bw + 16 - nw) / 2, y0 + (bh - (a + dsc)) / 2 - 2), phone, font=fnum, fill=(28, 40, 24))
        return im

    def label(self, line2, vert):
        """왼쪽 위 현장명: 윗줄 현장명(노랑) · 아랫줄 타입 등(연두 · [색] 표시 가능)"""
        from PIL import Image, ImageDraw
        col = self.o.get('color') or '#1F3A5F'
        rgb = tuple(int(col.lstrip('#')[i:i + 2], 16) for i in (0, 2, 4)) if re.fullmatch(r'#[0-9a-fA-F]{6}', col) else (31, 58, 95)
        k = 1.1 if vert else 1.0
        t1 = self.mk_text(parse_markup(self.o.get('title') or '', (255, 225, 40)), int(50 * k), (SW - 120) if vert else 900, 0.1)
        t2 = self.mk_text(parse_markup(line2, (140, 255, 100)), int(50 * k), (SW - 120) if vert else 900, 0.1) if line2 else None
        w = max(t1.width, t2.width if t2 else 0) + 36
        h = t1.height + (t2.height - 6 if t2 else 0) + 20
        im = Image.new('RGBA', (w, h), rgb + (215,))
        im.alpha_composite(t1, ((w - t1.width) // 2, 8))
        if t2:
            im.alpha_composite(t2, ((w - t2.width) // 2, 8 + t1.height - 6))
        return im

    def caption(self, c, vert):
        """큰 글자: outline(테두리 글자) | box(빨간 상자)"""
        from PIL import Image
        lines = parse_markup(c.get('text') or '')
        if not any(t.strip() for ln in lines for t, _ in ln):
            return None
        box = c.get('style') == 'box'
        fs = (86 if box else 92) if vert else (74 if box else 84)
        maxw = (SW - 90) if vert else (W - 140)
        if box:
            t = self.mk_text(lines, fs, maxw - 60, 0.05, gap=1.22)
            im = Image.new('RGBA', (t.width + 60, t.height + 34), (230, 0, 18, 245))
            im.alpha_composite(t, (30, 17))
            return im
        return self.mk_text(lines, fs, maxw, 0.11)

    def insert_img(self, n, vert):
        from PIL import Image, ImageOps
        f = os.path.join(self.d, 'in', 'img%02d.bin' % int(n))
        if not os.path.isfile(f):
            return None
        try:
            im = ImageOps.exif_transpose(Image.open(f)).convert('RGB')
        except Exception:
            return None
        mw, mh = (SW - 60, 1150) if vert else (int(W * 0.84), int(H * 0.78))
        im.thumbnail((mw, mh), Image.LANCZOS)
        out = Image.new('RGBA', (im.width + 12, im.height + 12), (255, 255, 255, 255))
        out.paste(im, (6, 6))
        return out

    def decor(self, total, vert):
        """→ (ffmpeg 입력 목록, 필터 목록, 마지막 이름, 자막 올릴 구간)"""
        tag = 'v' if vert else 'h'
        X, Y = (SW, SH) if vert else (W, H)
        inputs, flt, cur, k, rise = [], [], 'b0', 1, []
        bi = self.badge(vert) if (self.o.get('phone') or '').strip() else None
        self._badge_h = bi.height if bi else 0

        def add(img, name, s, e, x, y, fade=0.25):
            nonlocal cur, k
            s, e = max(0.0, float(s)), min(float(total), float(e))
            if img is None or e - s < 0.2:
                return
            f = self.p('%s_%s.png' % (tag, name))
            img.save(f)
            d = e - s
            inputs.extend(['-loop', '1', '-framerate', '30', '-t', '%.2f' % d, '-i', f])
            fl = 'format=rgba'
            if fade:
                fl += ',fade=t=in:st=0:d=%.2f:alpha=1,fade=t=out:st=%.2f:d=%.2f:alpha=1' % (fade, max(0, d - fade), fade)
            flt.append('[%d:v]%s,setpts=PTS-STARTPTS+%.3f/TB[i%d]' % (k, fl, s, k))
            flt.append('[%s][i%d]overlay=%s:%s:eof_action=pass[o%d]' % (cur, k, x, y, k))
            cur = 'o%d' % k
            k += 1

        # 현장명 (아랫줄은 장면마다 바뀜)
        if (self.o.get('title') or '').strip():
            segs = [(0.0, self.o.get('label2') or '')]
            for ch in sorted(self.o.get('label_changes') or [], key=lambda x: float(x.get('t') or 0)):
                t = float(ch.get('t') or 0)
                if 0 < t < total:
                    segs.append((t, ch.get('text') or ''))
                elif t <= 0:
                    segs[0] = (0.0, ch.get('text') or '')
            for i, (s, txt) in enumerate(segs):
                e = segs[i + 1][0] if i + 1 < len(segs) else total
                im = self.label(txt, vert)
                if vert:
                    add(im, 'lab%d' % i, s, e, '(W-w)/2', str(int(self._badge_h) + 70 if self._badge_h else 60), 0)
                else:
                    add(im, 'lab%d' % i, s, e, '28', '26', 0)
        # 넣은 이미지
        for i, m in enumerate(self.o.get('images') or []):
            im = self.insert_img(m.get('n', i), vert)
            yy = '(H-h)/2-60' if vert else '(H-h)/2'
            add(im, 'img%d' % i, m.get('s', 0), m.get('e', 0), '(W-w)/2', yy, 0.3)
        # 큰 글자
        for i, c in enumerate(self.o.get('captions') or []):
            im = self.caption(c, vert)
            if im is None:
                continue
            if vert:
                y = '990-h/2'
            elif c.get('pos') == 'middle':
                y = '(H-h)/2'
            else:
                y = 'H-h-34'
                rise.append((float(c.get('s', 0)), float(c.get('e', 0)), im.height + 34 + 16))
            add(im, 'cap%d' % i, c.get('s', 0), c.get('e', 0), '(W-w)/2', y)
        # 대표번호 액자 (맨 위 · 8초마다 위아래 통통 → 좌우 흔들 → 시계추 회전)
        if bi is not None:
            f = self.p('%s_badge.png' % tag)
            bi.save(f)
            inputs.extend(['-loop', '1', '-framerate', '30', '-t', '%.2f' % total, '-i', f])
            u = 'mod(t\\,8)'
            ang = "if(between(%s\\,1.6\\,2.6)\\,sin((%s-1.6)*PI/0.25)*0.16*(2.6-%s)\\,0)" % (u, u, u)  # 시계추처럼 흔들흔들 회전
            flt.append("[%d:v]format=rgba,rotate=a='%s':c=black@0:ow='hypot(iw\\,ih)':oh='ow'[i%d]" % (k, ang, k))
            dy = "if(lt(%s\\,0.9)\\,-abs(sin(%s*PI/0.3))*%d\\,0)" % (u, u, 18 if vert else 14)
            dx = "if(between(%s\\,0.9\\,1.6)\\,sin((%s-0.9)*PI/0.175)*%d\\,0)" % (u, u, 16 if vert else 12)
            cx = (X / 2) if vert else (X - 26 - bi.width / 2)
            cy = 30 + bi.height / 2
            flt.append("[%s][i%d]overlay=x='%d-w/2+%s':y='%d-h/2+%s':eof_action=pass[o%d]" % (cur, k, cx, dx, cy, dy, k))
            cur = 'o%d' % k
            k += 1
        return inputs, flt, cur, rise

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

    def thumb2(self, frame, w, h):
        """유튜브식 썸네일: 큰 색 글자 (윗줄 1~2줄 · 셋째 줄은 아래)"""
        from PIL import Image, ImageDraw, ImageOps
        if frame and os.path.isfile(frame):
            bg = ImageOps.fit(Image.open(frame).convert('RGB'), (w, h), Image.LANCZOS).convert('RGBA')
        else:
            bg = Image.new('RGBA', (w, h), self.o.get('color') or '#1F3A5F')
        sh_ = Image.new('RGBA', (w, h), (0, 0, 0, 0))
        g = ImageDraw.Draw(sh_)
        for yy in range(h):  # 위 · 아래만 살짝 어둡게 (글자 잘 보이게)
            r = yy / h
            a = int(120 * max(0, 1 - r / 0.35)) + int(110 * max(0, (r - 0.7) / 0.3))
            g.line([(0, yy), (w, yy)], fill=(0, 0, 0, min(200, a)))
        img = Image.alpha_composite(bg, sh_)
        lines = parse_markup(self.o.get('thumb_text') or '', (255, 255, 255))[:4]
        vert = h > w
        fs = int(w * (0.115 if vert else 0.085))
        ims = [self.mk_text([ln], fs, int(w * 0.94), 0.09, gap=1.08) for ln in lines]
        top, bot = (ims[:2], ims[2:]) if len(ims) >= 3 and not vert else (ims, [])
        y = int(h * (0.08 if vert else 0.035))
        for im in top:
            img.alpha_composite(im, ((w - im.width) // 2, y))
            y += im.height - int(fs * 0.12)
        y = h - int(h * 0.04)
        for im in reversed(bot):
            y -= im.height
            img.alpha_composite(im, ((w - im.width) // 2, y))
            y += int(fs * 0.12)
        return img.convert('RGB')

    def card(self, frame, w, h, kind):
        """kind: thumb(썸네일) | outro(끝 화면)"""
        from PIL import Image, ImageDraw, ImageFilter, ImageOps
        if kind == 'thumb' and (self.o.get('thumb_text') or '').strip():
            return self.thumb2(frame, w, h)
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
    def compose(self, src, total, vert, subs, out, extra_a=None):
        inputs, flt, cur, rise = self.decor(total, vert)
        sa = self.ass([s for s in subs if s['s'] < total], total, vert, rise)
        fd = 'fontsdir=/usr/share/fonts/truetype/nanum'
        if vert:
            head = ('[0:v]split[a][b];[a]scale=%d:%d:force_original_aspect_ratio=increase,crop=%d:%d,boxblur=24:4,eq=brightness=-0.1[bg];'
                    '[b]scale=%d:-2[fg];[bg][fg]overlay=(W-w)/2:(H-h)/2-60,subtitles=%s:%s[b0]') % (SW, SH, SW, SH, SW, sa, fd)
        else:
            head = '[0:v]subtitles=%s:%s[b0]' % (sa, fd)
        fc = ';'.join([head] + flt)
        sh(['ffmpeg', '-y', '-v', 'error', '-i', src] + inputs + ['-filter_complex', fc, '-map', '[%s]' % cur, '-map', '0:a', '-t', '%.2f' % total]
           + (extra_a or []) + ENC + ['-movflags', '+faststart', out])

    def render(self, voiced, subs):
        total = dur(voiced)
        frame = self.pick_frame(voiced)
        self.upd('썸네일 만드는 중', 55)
        self.card(frame, 1280, 720, 'thumb').save(os.path.join(self.out, 'thumb.jpg'), quality=92)
        self.card(frame, 1080, 1920, 'thumb').save(os.path.join(self.out, 'thumb_shorts.jpg'), quality=92)
        # 가로 영상
        self.upd('가로 영상 만드는 중 (대표번호 · 현장명 · 큰 글자 · 자막 넣기)', 60)
        main = self.p('main_h.mp4')
        self.compose(voiced, total, False, subs, main)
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
        self.compose(voiced, sd, True, subs, os.path.join(self.out, 'shorts.mp4'), ['-af', 'afade=t=out:st=%.2f:d=0.8' % max(0, sd - 0.8)])
        # 유튜브 글
        self.upd('유튜브 글 만드는 중', 95)
        t, p, st = self.o.get('title') or '', self.o.get('phone') or '', self.o.get('sub_title') or '분양가 · 모델하우스 안내'
        y = self.o.get('yt') if isinstance(self.o.get('yt'), dict) else {}
        if (y.get('title') or '').strip():
            yt = '[제목]\n%s\n\n[쇼츠 제목]\n%s\n\n[설명]\n%s\n\n[태그]\n%s\n' % (y.get('title', ''), y.get('shorts_title', ''), y.get('desc', ''), y.get('tags', ''))
        else:
            body = ' '.join(s['t'] for s in subs)[:600]
            yt = ('[제목]\n%s | %s\n\n[쇼츠 제목]\n%s %s #shorts\n\n[설명]\n%s 정보를 영상으로 알기 쉽게 정리했어요.\n%s\n\n📞 상담 · 방문 예약 : %s\n\n[태그]\n%s, %s 분양, %s 모델하우스, %s 분양가, 분양 정보\n'
                  % (t, st, t, st, t, body, p, t, t, t, t))
        open(os.path.join(self.out, 'youtube.txt'), 'w', encoding='utf-8').write(yt)
        json.dump(subs, open(os.path.join(self.out, 'subs.json'), 'w'), ensure_ascii=False)

    def run(self):
        t0 = time.time()
        sj = os.path.join(self.out, 'subs.json')
        if self.j.get('stage') == 'decor' and os.path.isfile(self.p('voiced.mp4')) and os.path.isfile(sj):
            # 글자 · 이미지 · 대표번호만 고쳤을 때: 목소리 · 자막은 그대로 두고 꾸미기만 다시
            self.render(self.p('voiced.mp4'), json.load(open(sj)))
            return int(time.time() - t0)
        if self.j.get('stage') == 'render' and os.path.isfile(self.p('base.mp4')):
            base = self.p('base.mp4')
        else:
            base = self.normalize()
        subs, voiced = self.voice(base)
        self.render(voiced, subs)
        return int(time.time() - t0)


if __name__ == '__main__':
    Job(sys.argv[1], lambda s, p: print(p, s)).run()
