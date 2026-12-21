#!/usr/bin/env python3
"""코디야 영상 서버 일꾼: 기다리는 작업을 하나씩 차례로 만들어요 · 7일 지난 작업은 지워요"""
import json, os, shutil, sys, time, traceback
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import make

ROOT = '/var/cdvideo/jobs'


def save(d, j):
    t = os.path.join(d, 'job.json.tmp')
    json.dump(j, open(t, 'w'), ensure_ascii=False)
    os.replace(t, os.path.join(d, 'job.json'))


def load(d):
    try:
        return json.load(open(os.path.join(d, 'job.json')))
    except Exception:
        return None


def main():
    os.makedirs(ROOT, exist_ok=True)
    # 서버가 꺼졌다 켜지면 하던 작업은 다시 처음부터
    for x in os.listdir(ROOT):
        d = os.path.join(ROOT, x); j = load(d)
        if j and j.get('status') == 'working':
            j['status'] = 'queued'; save(d, j)
    last_clean = 0
    while True:
        if time.time() - last_clean > 3600:
            last_clean = time.time()
            for x in os.listdir(ROOT):
                d = os.path.join(ROOT, x)
                if os.path.isdir(d) and time.time() - os.path.getmtime(d) > 7 * 86400:
                    shutil.rmtree(d, ignore_errors=True)
        q = []
        for x in os.listdir(ROOT):
            d = os.path.join(ROOT, x); j = load(d)
            if j and j.get('status') == 'queued':
                q.append((j.get('created', 0), d, j))
        if not q:
            time.sleep(2); continue
        q.sort(key=lambda r: r[0])
        _, d, j = q[0]
        j.update(status='working', step='시작', progress=1, started=int(time.time()), err=''); save(d, j)

        def upd(step, prog, d=d):
            jj = load(d) or j
            jj.update(step=step, progress=int(prog)); save(d, jj)
        try:
            sec = make.Job(d, upd).run()
            jj = load(d) or j
            jj.update(status='done', step='다 만들었어요', progress=100, took=sec, finished=int(time.time())); save(d, jj)
        except Exception as e:
            jj = load(d) or j
            jj.update(status='error', step='만들지 못했어요', err=str(e)[-900:]); save(d, jj)
            traceback.print_exc()


if __name__ == '__main__':
    main()
