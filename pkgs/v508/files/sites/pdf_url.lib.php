<?php
/**
 * 🌐 사이트 주소로 채우기 [v508]
 *  · 분양 홈피 주소를 넣으면 메뉴(사업안내 › 사업개요 · 입지환경 …)와 사진을 읽어 와요 (글자는 안 가져와요)
 *  · 위 메뉴 = 홈피 메뉴 · 아래 메뉴 = 탭 (아래 메뉴 2개 이상에 사진이 있을 때) · 이름은 원래 사이트 그대로
 *  · 첫 화면 큰 사진 = 메인 · 모든 페이지에 똑같이 있는 그림(로고 · 아이콘 · 아래 안내)과 작은 그림은 빼요
 *  · 사진을 이름 순서대로 PDF 로 묶어 vvc 서버로 보내요 → 나머지는 PDF 로 채우기와 같은 확인 화면 (체크박스로 넣을지 말지)
 *  · 사이트에서 나눈 메뉴 · 탭은 data/cd_farm_pdf/hint_<홈피번호>.json 에 두고 확인 화면이 그대로 써요
 * 업로드 위치: /var/www/html/sites/pdf_url.lib.php
 */
if (!defined('_GNUBOARD_')) exit;

function pdfurl_hint_file($sid) { return G5_DATA_PATH.'/cd_farm_pdf/hint_'.(int)$sid.'.json'; }

function pdfurl_get($u, $max = 30000000)
{
    $ch = curl_init($u);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_MAXREDIRS => 5, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_ENCODING => '', CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
        CURLOPT_NOPROGRESS => 0, CURLOPT_PROGRESSFUNCTION => function ($c, $dt, $d) use ($max) { return ($dt > $max || $d > $max) ? 1 : 0; }));
    $b = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $fin = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL); curl_close($ch);
    return array(($code >= 200 && $code < 300 && $b !== false) ? $b : '', $fin ?: $u, $code);
}
function pdfurl_html($u)
{
    list($h, $fin) = pdfurl_get($u, 5000000);
    if ($h === '') return array('', $fin);
    $head = substr($h, 0, 4000);
    if (!preg_match('/charset=["\']?utf-?8/i', $head) && (preg_match('/charset=["\']?(euc-kr|ks_c_5601-1987|cp949)/i', $head) || !mb_check_encoding($h, 'UTF-8'))) $h = (string)@iconv('CP949', 'UTF-8//IGNORE', $h);
    return array($h, $fin);
}
function pdfurl_abs($base, $r)
{
    $r = trim(html_entity_decode((string)$r, ENT_QUOTES, 'UTF-8'));
    if ($r === '' || preg_match('/^(javascript:|#|mailto:|tel:|sms:|data:)/i', $r)) return '';
    if (preg_match('#^https?://#i', $r)) return $r;
    $p = parse_url($base); if (empty($p['host'])) return '';
    $root = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
    if (substr($r, 0, 2) === '//') return $p['scheme'].':'.$r;
    if ($r[0] === '?') return $root.($p['path'] ?? '/').$r;
    if ($r[0] === '/') $u = $r; else $u = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/').$r;
    $u = str_replace('/./', '/', $u);
    while (preg_match('#/(?!\.\.)[^/]+/\.\./#', $u)) $u = preg_replace('#/(?!\.\.)[^/]+/\.\./#', '/', $u, 1);
    return $root.preg_replace('#^/(\.\./)+#', '/', $u);
}
function pdfurl_dom($h) { $d = new DOMDocument(); libxml_use_internal_errors(true); @$d->loadHTML('<?xml encoding="utf-8"?>'.$h); libxml_clear_errors(); return $d; }
function pdfurl_txt($n) { return trim(preg_replace('/\s+/u', ' ', (string)$n->textContent)); }
/** 한 페이지의 그림 주소 (img · 숨겨 둔 그림 · style 의 배경그림) */
function pdfurl_imgs($h, $base)
{
    $out = array(); $d = pdfurl_dom($h);
    foreach ($d->getElementsByTagName('img') as $i) foreach (array('data-original', 'data-src', 'data-lazy', 'src') as $a) { $u = pdfurl_abs($base, $i->getAttribute($a)); if ($u) { $out[] = $u; break; } }
    if (preg_match_all('/url\(\s*["\']?([^"\')\s]+\.(?:jpe?g|png|webp|gif))(?:\?[^"\')]*)?["\']?\s*\)/i', $h, $m)) foreach ($m[1] as $u) { $u = pdfurl_abs($base, $u); if ($u) $out[] = $u; }
    return array_values(array_unique($out));
}
/** 내부 주소는 못 읽게 (서버 안쪽 보호) */
function pdfurl_public($u)
{
    $h = parse_url($u, PHP_URL_HOST); if (!$h) return false;
    $ip = filter_var($h, FILTER_VALIDATE_IP) ? $h : gethostbyname($h);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
    return (bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}
/** 메뉴 묶음 읽기 → [[위 메뉴 이름, [[아래 메뉴 이름, 주소] …]] …] */
function pdfurl_nav($h, $base)
{
    $host = parse_url($base, PHP_URL_HOST); $d = pdfurl_dom($h); $xp = new DOMXPath($d);
    $best = array(); $bestN = 0;
    foreach ($xp->query('//ul[li/ul or li/div/ul or li/div/div/ul]') as $ul) {
        $nav = array(); $n = 0;
        foreach ($xp->query('./li', $ul) as $li) {
            $a = $xp->query('./a|./*[not(self::ul)]/a', $li)->item(0); $top = $a ? pdfurl_txt($a) : '';
            if ($top === '' && $a && ($im = $a->getElementsByTagName('img')->item(0))) $top = trim($im->getAttribute('alt'));
            $subs = array(); $seen = array();
            foreach ($xp->query('.//ul/li/a', $li) as $s) {
                $u = pdfurl_abs($base, $s->getAttribute('href')); $t = pdfurl_txt($s);
                if (!$u || $t === '' || parse_url($u, PHP_URL_HOST) !== $host) continue;
                $u = preg_replace('/#.*$/', '', $u); if (isset($seen[$u])) continue; $seen[$u] = 1;
                $subs[] = array(mb_substr($t, 0, 20, 'UTF-8'), $u); $n++;
            }
            if (!$subs && $a) { $u = pdfurl_abs($base, $a->getAttribute('href')); if ($u && parse_url($u, PHP_URL_HOST) === $host && $top !== '') { $subs[] = array(mb_substr($top, 0, 20, 'UTF-8'), preg_replace('/#.*$/', '', $u)); $n++; } }
            if ($top !== '' && $subs) $nav[] = array(mb_substr($top, 0, 20, 'UTF-8'), $subs);
        }
        if (count($nav) >= 2 && $n > $bestN) { $best = $nav; $bestN = $n; }
    }
    if ($best) return $best;
    // 묶음이 없으면: 사이트 안 링크마다 메뉴 하나
    $seen = array(); $flat = array();
    foreach ($xp->query('//a[@href]') as $a) {
        $u = pdfurl_abs($base, $a->getAttribute('href')); $t = pdfurl_txt($a);
        if (!$u || $t === '' || mb_strlen($t, 'UTF-8') > 15 || parse_url($u, PHP_URL_HOST) !== $host || preg_match('/\.(jpe?g|png|gif|pdf|zip)$/i', $u)) continue;
        $u = preg_replace('/#.*$/', '', $u); if (isset($seen[$u]) || rtrim($u, '/') === rtrim(preg_replace('#^(https?://[^/]+).*$#', '$1', $u), '/')) continue; $seen[$u] = 1;
        $flat[] = array(mb_substr($t, 0, 20, 'UTF-8'), array(array(mb_substr($t, 0, 20, 'UTF-8'), $u)));
        if (count($flat) >= 30) break;
    }
    return $flat;
}
/** 그림 여러 장 → PDF (한 장 = 한 쪽 · 가로 1600 까지 · 투명한 곳은 흰색) */
function pdfurl_pdf($imgs, $out)
{
    $fp = fopen($out, 'wb'); if (!$fp) return 0;
    $off = array(); $kids = array(); $obj = 3; $n = 0;
    $w = function ($s) use ($fp) { fwrite($fp, $s); };
    $w("%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");
    foreach ($imgs as $p) {
        $im = @imagecreatefromstring((string)file_get_contents($p)); @unlink($p);
        if (!$im) continue;
        $iw = imagesx($im); $ih = imagesy($im);
        $nw = min($iw, 1600); $nh = max(1, (int)round($ih * $nw / $iw));
        if ($nh > 19000) { $nh = 19000; $nw = max(1, (int)round($iw * $nh / $ih)); } // PDF 쪽 크기 한도
        $t = imagecreatetruecolor($nw, $nh); imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255));
        imagecopyresampled($t, $im, 0, 0, 0, 0, $nw, $nh, $iw, $ih); imagedestroy($im);
        ob_start(); imagejpeg($t, null, 90); $jpg = ob_get_clean(); imagedestroy($t);
        $pw = round($nw * 0.75, 2); $ph = round($nh * 0.75, 2);
        $io = $obj++; $co = $obj++; $po = $obj++;
        $off[$io] = ftell($fp); $w($io." 0 obj\n<< /Type /XObject /Subtype /Image /Width {$nw} /Height {$nh} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($jpg)." >>\nstream\n"); $w($jpg); $w("\nendstream\nendobj\n");
        $cs = "q {$pw} 0 0 {$ph} 0 0 cm /Im0 Do Q";
        $off[$co] = ftell($fp); $w($co." 0 obj\n<< /Length ".strlen($cs)." >>\nstream\n{$cs}\nendstream\nendobj\n");
        $off[$po] = ftell($fp); $w($po." 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pw} {$ph}] /Resources << /XObject << /Im0 {$io} 0 R >> >> /Contents {$co} 0 R >>\nendobj\n");
        $kids[] = $po.' 0 R'; $n++; unset($jpg);
    }
    $off[1] = ftell($fp); $w("1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n");
    $off[2] = ftell($fp); $w("2 0 obj\n<< /Type /Pages /Kids [".implode(' ', $kids)."] /Count {$n} >>\nendobj\n");
    $xref = ftell($fp); $w("xref\n0 {$obj}\n0000000000 65535 f \n");
    for ($i = 1; $i < $obj; $i++) $w(sprintf("%010d 00000 n \n", $off[$i]));
    $w("trailer\n<< /Size {$obj} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n");
    fclose($fp);
    if (!$n) @unlink($out);
    return $n;
}

/** act=url : 사이트 읽기 → PDF → vvc 서버로 보내기 → 확인 화면 */
function pdfurl_run($site, $sid, $tmp_dir)
{
    @set_time_limit(0); @ignore_user_abort(true); @ini_set('memory_limit', '1024M');
    @session_write_close(); // 오래 걸려도 다른 화면이 멈추지 않게
    $url = trim((string)($_POST['url'] ?? ''));
    if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'http://'.$url;
    if (!preg_match('#^https?://[^/\s]+#i', $url)) farm_json(false, '사이트 주소를 확인해 주세요. 예) http://www.사이트.com');
    if (!pdfurl_public($url)) farm_json(false, '이 주소는 읽을 수 없어요.');
    list($h, $fin) = pdfurl_html($url);
    if ($h === '') farm_json(false, '사이트를 열지 못했어요. 주소를 확인하거나 PDF 로 올려 주세요.');
    $p = parse_url($fin); $root = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '').'/';
    $nav = pdfurl_nav($h, $fin);
    if (!$nav) { list($hh, $ff) = pdfurl_html($root); if ($hh !== '') $nav = pdfurl_nav($hh, $ff); }
    if (!$nav) farm_json(false, '이 사이트에서 메뉴를 찾지 못했어요 (화면을 자바스크립트로 그리는 사이트일 수 있어요). PDF 로 올려 주세요.');

    // 페이지마다 그림 모으기 (첫 화면 먼저)
    $pages = array(array('home', '', '', $root));
    foreach ($nav as $tv) foreach ($tv[1] as $sv) $pages[] = array('menu', $tv[0], $sv[0], $sv[1]);
    $pages = array_slice($pages, 0, 60);
    $per = array(); $cnt = array(); $doneUrl = array();
    foreach ($pages as $k => $pg) {
        if (isset($doneUrl[$pg[3]])) { $per[$k] = array(); continue; } $doneUrl[$pg[3]] = 1;
        list($ph, $pf) = ($pg[3] === $fin) ? array($h, $fin) : pdfurl_html($pg[3]);
        $list = $ph !== '' ? pdfurl_imgs($ph, $pf) : array();
        if ($pg[0] === 'home' && $ph !== '') { // 첫 화면 큰 사진은 CSS 파일에 있을 때가 많아요
            $d = pdfurl_dom($ph); $nc = 0;
            foreach ($d->getElementsByTagName('link') as $l) {
                if (stripos($l->getAttribute('rel'), 'stylesheet') === false) continue;
                $cu = pdfurl_abs($pf, $l->getAttribute('href')); if (!$cu || parse_url($cu, PHP_URL_HOST) !== $p['host'] || ++$nc > 6) continue;
                list($css, $cf) = pdfurl_get($cu, 2000000);
                if ($css !== '' && preg_match_all('/url\(\s*["\']?([^"\')\s]+\.(?:jpe?g|png|webp))/i', $css, $m))
                    foreach ($m[1] as $iu) if (preg_match('/(vis|main|slide|bg|banner|key)/i', basename($iu))) { $iu = pdfurl_abs($cf, $iu); if ($iu) $list[] = $iu; }
            }
            $list = array_values(array_unique($list));
        }
        $per[$k] = $list;
        foreach ($list as $iu) $cnt[$iu] = ($cnt[$iu] ?? 0) + 1;
    }
    $np = max(1, count(array_filter($per)));
    $common = function ($iu) use ($cnt, $np) { return ($cnt[$iu] ?? 0) >= max(3, (int)ceil($np * 0.4)); }; // 모든 페이지에 똑같은 그림

    // 아래 메뉴 2개 이상에 사진이 있는 위 메뉴만 탭으로
    $subWithImg = array();
    foreach ($pages as $k => $pg) if ($pg[0] === 'menu') foreach ($per[$k] as $iu) if (!$common($iu)) { $subWithImg[$pg[1]][$pg[2]] = 1; break; }

    // 그림 받기
    if (!is_dir($tmp_dir)) { @mkdir($tmp_dir, 0755, true); @file_put_contents($tmp_dir.'/index.php', ''); }
    $wd = $tmp_dir.'/url_'.$sid; if (!is_dir($wd)) @mkdir($wd, 0755, true);
    foreach (glob($wd.'/*') ?: array() as $x) @unlink($x);
    $files = array(); $hint = array(); $used = array(); $bytes = 0;
    foreach ($pages as $k => $pg) foreach ($per[$k] as $iu) {
        if (isset($used[$iu]) || $common($iu) || count($files) >= 250 || $bytes > 250000000) continue; $used[$iu] = 1;
        if (preg_match('/\.svg(\?|$)/i', $iu)) continue;
        $nm = basename((string)parse_url($iu, PHP_URL_PATH));
        if ($pg[0] === 'home' && preg_match('/(logo|icon|ico_|btn|arrow|arr[_-]|txt|text|tit|quick|sns|kakao|play|stop)/i', $nm)) continue;
        list($b) = pdfurl_get($iu, 40000000);
        if ($b === '' || !($sz = @getimagesizefromstring($b))) continue;
        if ($sz[0] < ($pg[0] === 'home' ? 600 : 400) || $sz[1] < 150) continue; // 작은 그림 (아이콘 · 버튼 · 글자 조각)
        $f = sprintf('%s/%04d.img', $wd, count($files) + 1); file_put_contents($f, $b); $bytes += strlen($b);
        $files[] = $f; $n = count($files);
        if ($pg[0] === 'home') $hint[$n] = array('sec' => '표지', 'tab' => '', 'menu' => 0, 'main' => $sz[0] >= 900 ? 1 : 0, 'from' => '첫 화면 · '.$nm);
        else $hint[$n] = array('sec' => $pg[1], 'tab' => count($subWithImg[$pg[1]] ?? array()) >= 2 ? $pg[2] : '', 'menu' => 1, 'main' => 0, 'from' => $pg[1].' › '.$pg[2].' · '.$nm);
        unset($b);
    }
    if (!$files) { @rmdir($wd); farm_json(false, '이 사이트에서 가져올 사진을 찾지 못했어요. PDF 로 올려 주세요.'); }
    $f = $tmp_dir.'/'.$sid.'.pdf'; @unlink($f);
    $n = pdfurl_pdf($files, $f); @rmdir($wd);
    if (!$n || $n !== count($files)) { @unlink($f); farm_json(false, '사진을 PDF 로 묶지 못했어요. 다시 해 주세요.'); }

    // vvc 서버로 보내기 (PDF 올리기와 같은 방법)
    $newjob = bin2hex(random_bytes(8));
    clearstatcache(true, $f); $size = filesize($f);
    $fp = fopen($f, 'rb'); $k = 0; $tmpc = $tmp_dir.'/'.$sid.'.part';
    while (!feof($fp)) {
        $buf = fread($fp, PDF_CHUNK); if ($buf === '' || $buf === false) break;
        file_put_contents($tmpc, $buf); $isLast = (ftell($fp) >= $size) ? 1 : 0;
        $post = array('site_id' => $site['site_id'], 'job' => $newjob, 'seq' => $k, 'last' => $isLast,
                      'site_name' => $site['site_name'], 'domain' => $site['domain'], 'chunk' => new CURLFile($tmpc, 'application/octet-stream', 'chunk'));
        $ch = curl_init(farm_api('pdf-upload.php'));
        curl_setopt_array($ch, array(CURLOPT_POST => 1, CURLOPT_POSTFIELDS => $post, CURLOPT_RETURNTRANSFER => 1, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60));
        $resp = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
        $r = json_decode((string)$resp, true);
        if ($err || !is_array($r) || empty($r['ok'])) { fclose($fp); @unlink($tmpc); @unlink($f); farm_json(false, $err ? 'vvc 서버로 보내지 못했어요 ('.$err.').' : 'vvc 서버: '.(is_array($r) ? ($r['msg'] ?? '') : mb_substr(strip_tags((string)$resp), 0, 120))); }
        $k++; if ($isLast) break;
    }
    fclose($fp); @unlink($tmpc); @unlink($f);
    pdf_cache_clear($sid);
    $hj = array('job' => $newjob, 'url' => $fin, 'pages' => $hint, 'uncrop' => 0, 'n' => $n);
    file_put_contents(pdfurl_hint_file($sid), json_encode($hj, JSON_UNESCAPED_UNICODE));
    sql_query(" UPDATE ".FARM_SITE_TABLE." SET pdf_job = '{$newjob}', pdf_status = 'queued', pdf_name = '".farm_esc(mb_substr('🌐 '.$p['host'], 0, 100, 'UTF-8'))."', pdf_date = '".G5_TIME_YMDHIS."' WHERE id = '".(int)$sid."' ");
    $secs = array(); foreach ($hint as $x) if ($x['menu']) $secs[$x['sec']] = 1;
    farm_json(true, 'done', array('job' => $newjob, 'hint' => array('job' => $newjob, 'pages' => (object)$hint), 'n' => $n, 'secs' => array_keys($secs)));
}

/** 상태 볼 때: vvc 서버가 처음 자동으로 자른 틀을 '자르지 않기'로 한 번 되돌려요 (사이트 사진은 틀이 없어요) → 다시 자르는 중이면 true */
function pdfurl_uncrop($sid, $job)
{
    $hf = pdfurl_hint_file($sid);
    $hj = is_file($hf) ? json_decode((string)file_get_contents($hf), true) : null;
    if (!is_array($hj) || ($hj['job'] ?? '') !== $job || !empty($hj['uncrop'])) return false;
    $hj['uncrop'] = 1; file_put_contents($hf, json_encode($hj, JSON_UNESCAPED_UNICODE));
    list($resp, $err) = farm_http_post(farm_api('pdf-recrop.php'), array('job' => $job, 'from' => 1, 'to' => max(1, (int)($hj['n'] ?? 9999)), 'box' => 'none', 'erase' => '[]'), array('connect_timeout' => 8));
    $r = $err ? null : json_decode((string)$resp, true);
    return is_array($r) && !empty($r['ok']);
}
/** 확인 화면에 넘길 사이트 메뉴 · 탭 (지금 작업 것만) */
function pdfurl_hint_js($sid, $job)
{
    $hf = pdfurl_hint_file($sid);
    $hj = is_file($hf) ? json_decode((string)file_get_contents($hf), true) : null;
    if (!is_array($hj) || $job === '' || ($hj['job'] ?? '') !== $job) return 'null';
    return json_encode(array('job' => $job, 'pages' => (object)($hj['pages'] ?? array())), JSON_UNESCAPED_UNICODE);
}
