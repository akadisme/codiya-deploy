<?php
/**
 * [v405] LMS 타겟문자 홍보 페이지  https://codiya.kr/lms/
 *  · /homepage · /marker 와 같은 방식: 최고관리자만 [✏️ 수정] → 칸별로 고쳐요 (디자인은 그대로)
 *  · 저장: data/codiya_lms_page.json  · 제휴 채널은 단지마커 LMS 칸과 같이 씀 (data/codiya_marker_lms.json · 로고 data/mklms/)
 *  · 상담 신청 + 금액 자동 계산(1건 100원 · VAT 별도) → 알림톡 "LMS님!" (단지마커 페이지와 같은 알리고 설정 · TG_5582)
 */
include_once('../common.php');
$page = G5_URL.'/lms/';
$is_sa = (isset($is_admin) && $is_admin === 'super');
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$CFG_F = G5_DATA_PATH.'/codiya_lms_page.json';
$PT_F = G5_DATA_PATH.'/codiya_marker_lms.json';

$def = array(
    'tel' => '1688-8559',
    'hero_eye' => 'TARGET MESSAGE · LMS 타겟문자',
    'hero_title' => "아무에게나 말고,\n**살 사람에게만** 보내는 문자",
    'hero_sub' => "통신사 · 카드사 · 멤버십 데이터로 우리 고객이 될 사람만 골라 문자를 보내요.\n분양 · 병원 · 학원 · 음식점 · 자동차 · 금융까지, 업종 상관없이 다 됩니다.",
    'hero_tags' => "카드사 · 통신사\n포인트 · 멤버십\n부동산 앱\n단지마커 · 지도광고", // [v521] 가격 칩 빼고 채널로
    'hero_best' => "대한민국 **최저가 발송!**", // [v410]
    'why_title' => "왜 **'타겟'** 문자일까요?",
    'why_sub' => '**원하는 지역!** **원하는 연령대**에 맞춰 문자발송을 할 수 있어요!
내 가게, 내 상품, 내 브랜드를 효과적으로 홍보 할 수 있는 **최고의 방법!**', // [v411]
    'why_items' => "🎯|필요한 사람만 골라요|나이 · 사는 곳 · 카드 쓰는 업종 · 앱 이용 기록으로 관심 있을 사람만 추려요.\n💸|헛돈 쓰지 않아요|반응할 가능성이 낮은 사람은 미리 빼고 보내서, 같은 예산으로 더 많은 문의를 만들어요.\n🛡|안전하게 보내요|(광고) 표기 · 무료수신거부 · 금지 문구를 미리 점검해서 문제없이 발송해요.",
    'ex_title' => "필라테스 신규 오픈, **이렇게 타겟을 짰어요**",
    'ex_box' => "📍 매장 반경 3km 거주 · 직장\n👩 28~45세 여성\n💳 최근 6개월 운동 · 뷰티 업종 결제\n📱 건강 · 운동 앱 이용\n🚫 이미 회원인 고객은 빼기",
    'ex_flow' => "🔍|조건으로 골라내기|반경 3km · 28~45세 여성 중 운동에 돈 쓰는 사람만\n📨|문자 도착|“집 앞 3분, 첫 달 체험 무료” — 받을 이유가 있는 내용\n👆|링크 눌러 예약|체험 예약 페이지 · 전화로 바로 연결\n📈|결과 리포트|몇 명이 눌렀고 몇 명이 예약했는지 알려드려요",
    'kpi_title' => "숫자로 증명된 성과",
    'kpi' => "2100|만+|월간 타겟 메시지 운영|분양 · 건강식품 등 다양한 업종\n30|+|데이터 제휴 채널|통신사 · 카드사 · 플랫폼\n2.7|%|평균 클릭률(CTR)|주요 캠페인 기준\n2.7|X|상담 문의 증가|일반 발송 대비",
    'types_sub' => "목적과 예산에 맞는 문자 형태를 골라 보세요.",
    'prices' => "LMS|100|3만 건~|글자 위주 장문 문자 · 링크로 홈페이지 · 상담폼 연결\nMMS|120 ~ 170|3만 건~|사진 + 글 · 눈에 확 띄는 광고형\nRCS|80 ~ 170|3만 건~|버튼 · 슬라이드 사진 · 누르면 바로 전화 · 링크\n앱 푸시|30 ~ 100|3만 건~|제휴 앱 설치 고객에게 알림 · 가장 저렴",
    'price_note' => "* 단가와 최소 건수는 제휴사 정책 · 시기에 따라 달라질 수 있어요. VAT 별도.",
    'proc' => "문의 접수|업종 · 목표 · 예산 · 날짜 확인\n타겟 설계|어떤 데이터로 누구를 고를지 정하기\n문구 점검|(광고) 표기 · 수신거부 · 금지 문구 검수\n발송|시간대 · 물량 맞춰 발송\n리포트|결과 정리 · 다음 발송 제안",
    'proc_tip' => "**빨리 보내는 것**보다 **정확한 타겟 조건**이 성과를 좌우해요.",
    'cases_sub' => "업종이 달라도 방법은 같아요. 살 사람을 골라서, 받을 이유가 있는 문자를 보내요.",
    'cases' => "🏢|분양 · 부동산|현장 반경 15km 거주 30~55세;최근 부동산 앱 · 시세 조회 이용;월 카드 사용 300만원 이상|광고 · ○○ 더퍼스트|(광고)[○○ 더퍼스트]/잔여세대 선착순 분양 중!/✔ 계약금 5% · 중도금 무이자/✔ 역세권 · 초품아/▶ 방문 예약하고 사은품 받기|무료수신거부 080-000-0000\n🏥|병원 · 의원|병원 반경 5km 25~49세;피부 · 미용 업종 결제 이력;최근 3개월 뷰티 앱 이용|광고 · ○○피부과|(광고)[○○피부과]/12월 첫 방문 고객 이벤트/✔ 피부 진단 무료/✔ 첫 시술 20% 할인/▶ 예약하기|무료수신거부 080-000-0000\n🍽|음식점 · 카페|매장 반경 2km 직장 · 거주;배달앱 월 10만원 이상 결제;20~45세|광고 · ○○식당|(광고)[○○식당]/점심 단체 예약 오픈!/✔ 10인 이상 음료 무료/✔ 주차 2시간 무료/▶ 메뉴 보기|무료수신거부 080-000-0000\n🚗|자동차|35~59세 · 차 바꿀 때 된 고객 추정;중고차 · 신차 앱 이용;시승 · 견적 페이지 방문|광고 · ○○모터스|(광고)[○○모터스]/연말 시승 이벤트/✔ 시승만 해도 주유권 증정/✔ 최대 300만원 할인/▶ 시승 신청|무료수신거부 080-000-0000\n📚|학원 · 교육|초 · 중등 자녀 둔 35~49세 추정;학원 반경 3km 거주;교육 업종 결제 이력|광고 · ○○수학학원|(광고)[○○수학학원]/겨울방학 특강 모집/✔ 레벨 테스트 무료/✔ 소수 정예 8명/▶ 상담 예약|무료수신거부 080-000-0000\n💳|금융 · 보험|25~44세 · 신혼 · 육아 추정;보험 · 재테크 앱 이용;최근 이사 · 가전 결제|광고 · ○○보험|(광고)[○○보험]/우리 가족 보장 무료 점검/✔ 지금 보험료 그대로 비교/✔ 상담만 해도 커피 쿠폰/▶ 무료 점검 받기|무료수신거부 080-000-0000",
    // [v521] 채널 · 분야 · 광고 상품 (수정에서 고치기)
    'ch_title' => "국내 대표 채널의 고객을 **우리 고객으로**",
    'ch_sub' => "카드사 · 통신사 · 포인트사 · 부동산 앱의 든든한 고객 데이터로, 우리 상품에 꼭 맞는 사람을 골라 알려 드려요.",
    'channels' => "💳|카드사|지역 · 연령 · 소득 수준\n📡|통신사|지역 · 연령 · 세부 관심사\n🎁|포인트사|지역 · 연령 · 소득 · 관심사\n📊|신용평가사|지역 · 연령 · 신용 · 자산 보유\n🏠|호갱노노 채널톡 · LMS|지역 · 연령 · 관심사\n🔑|직방 채널톡 · LMS|지역 · 연령 · 관심사\n📍|호갱노노 단지마커|지역 · 관심 단지 · 지도 노출\n🗺|직방 단지마커|지역 · 관심 단지 · 지도 노출\n🟢|네이버부동산|지역 · 매물 찾는 고객 · 지도 광고",
    'fd_title' => "업종에 꼭 맞춘 **정밀 타겟 설계**",
    'fd_sub' => "관심만 있던 고객을 실제 구매 고객으로 이어 드려요. 이런 업종에서 특히 좋은 결과를 내고 있어요.",
    'fields' => "🏢|분양 · 보험 · 수입차|분양대행사 · 분양상담사;보험설계사 (지점 · 대리점);수입차 딜러 (지점 · 대리점)|영업 매출을 힘 있게 끌어올려요\n🩺|식품 · 교육 · 의료|건강기능식품 (총판 · 대리점);종합학원 · 학습지 · 교습소;피부과 · 성형외과 · 치과|관심 고객을 든든한 구매 고객으로\n🚚|유통 · 서비스 · 광고|전국 프랜차이즈 (본사 · 대리점);청소 · 이사 · 렌탈 서비스;광고사 · 종합광고대행사|프랜차이즈 본사의 대표 광고로 딱 좋아요\n🎉|신상품 런칭 · 매장 오픈|의류 · 잡화 · 쇼핑몰 · 명품 · 뷰티;음식점 · 카페 · 애견 · 펜션 · 호텔;새 매장 오픈 · 신상품 출시|오픈 소식과 상시 이벤트를 널리 알려요",
    'products' => "카드사 문자광고\n통신사 문자광고\n포인트사 문자광고\n호갱노노 채널톡 광고\n호갱노노 LMS 광고\n직방 채널톡 광고\n직방 LMS 광고\n메타 타겟팅 광고\n호갱노노 단지마커\n직방 단지마커\n네이버부동산 지도광고",
    'pt_logos' => "신한카드|lms_shinhan.png\n현대카드|lms_hyundai.png\n삼성카드|lms_samsung.png\nKB국민카드|lms_kb.png\n롯데카드|lms_lotte.png\n하나카드|lms_hana.png\nBC카드|lms_bc.png\nSK텔레콤|lms_skt.png\nKT|lms_kt.png\nLG U+|lms_lgu.png\n포인트|lms_point.png\nL.POINT|lms_lpoint.png\nOK캐쉬백|lms_okcashbag.png\nNICE평가정보|lms_nice.png\nTMAP|lms_tmap.png\n호갱노노|lms_hogang.png\n네이버부동산|lms_naverland.png\n직방|lms_zigbang.png",
    'pt_title' => "제휴 채널 파트너",
    'pt_kpi' => "30+|채널 파트너\n1.4억+|도달 가능 고객\n100%|안심 데이터",
    'pt_note' => "검증된 안심 데이터만 써요 · 개인정보보호법 · 정보통신망법 준수",
    'form_title' => "지금 바로 시작하세요",
    'form_sub' => "원하는 광고 상품을 골라 주세요. 여러 개를 골라도 돼요.\n확인 후 담당자가 친절하게 바로 전화드려요.", // [v521]
    'form_points' => "업종 · 지역에 맞는 타겟 설계 무료 상담\n문자 문구도 같이 만들어 드려요\n발송 후 결과 리포트 제공",
    'end_title' => "필요한 고객에게, **필요한 순간!**",
    'end_sub' => "지금 전화 한 통이면 이번 주 안에 발송할 수 있어요.",
    'footer' => "운영 : (주)금와",
    'ft_title' => '✉ 코디야 LMS 타겟문자', 'ft_copy' => '© 코디야 · codiya.kr', // [v408]
);
$labels = array(
    'tel' => array('전화번호 (버튼 · 맨 아래 띠)', 1),
    'hero_eye' => array('맨 위 · 작은 글씨', 1), 'hero_title' => array('맨 위 · 큰 제목 (**굵게** = 노란 강조)', 2), 'hero_sub' => array('맨 위 · 설명', 3), 'hero_tags' => array('맨 위 · 작은 칩 (한 줄에 하나)', 4), 'hero_best' => array('맨 위 · 버튼 밑 큰 강조 문구 (**글자** = 노란 강조)', 1),
    'why_title' => array('왜 타겟 · 제목', 1), 'why_sub' => array('왜 타겟 · 설명', 2), 'why_items' => array('왜 타겟 · 카드 (아이콘|제목|설명)', 4),
    'ex_title' => array('타겟 설계 예시 · 제목', 1), 'ex_box' => array('타겟 설계 예시 · 조건 (한 줄에 하나)', 5), 'ex_flow' => array('타겟 설계 예시 · 흐름 (아이콘|제목|설명)', 4),
    'kpi_title' => array('숫자 · 제목', 1), 'kpi' => array('숫자 (숫자|단위|제목|설명)', 4),
    'types_sub' => array('발송 형태 · 설명', 1),
    'ch_title' => array('채널 · 제목', 1), 'ch_sub' => array('채널 · 설명', 2), 'channels' => array('채널 (아이콘|채널 이름|고를 수 있는 조건)', 6), // [v521]
    'fd_title' => array('업종별 타겟 설계 · 제목', 1), 'fd_sub' => array('업종별 타겟 설계 · 설명', 2), 'fields' => array('업종별 타겟 설계 (아이콘|분야|업종1;업종2;업종3|한 줄 설명)', 5),
    'products' => array('상담 신청 · 광고 상품 (한 줄에 하나 · 줄을 더하면 추가 · 지우면 삭제)', 8),
    'proc' => array('진행 순서 (제목|설명)', 5), 'proc_tip' => array('진행 순서 · TIP', 1),
    'cases_sub' => array('업종별 예시 · 설명', 1), 'cases' => array('업종별 예시 (아이콘|업종|타겟1;타겟2;타겟3|보낸 사람|문자 · 줄바꿈은 /|맨 아래 작은 글씨)', 6),
    'pt_logos' => array('제휴 채널 로고 (이름|파일명 · 한 줄에 하나 · 새 로고는 아래 [로고 사진 올리기]로 올린 뒤 파일명을 적어요)', 8), // [v521]
    'pt_title' => array('제휴 채널 · 제목', 1), 'pt_kpi' => array('제휴 채널 · 숫자 (숫자|설명)', 3), 'pt_note' => array('제휴 채널 · 아래 안내', 1),
    'form_title' => array('상담 신청 · 제목', 1), 'form_sub' => array('상담 신청 · 설명', 2), 'form_points' => array('상담 신청 · 체크 항목 (한 줄에 하나)', 3),
    'end_title' => array('맨 아래 배너 · 제목', 1), 'end_sub' => array('맨 아래 배너 · 설명', 1),
    'ft_title' => array('맨 아래 · 제목', 1),
    'footer' => array('맨 아래 · 운영 회사 · 사업자 정보 등 (한 줄에 하나)', 3),
    'ft_copy' => array('맨 아래 · 저작권 줄', 1),
);
function cd_lmsp_partners_def()
{
    return "## 📡 통신사\nSKT\nKT\nLG U+\n## 💳 카드사\n현대카드\nKB국민카드\nBC카드\n하나카드\n롯데카드\n우리카드\n삼성카드\n신한카드\n## 🎁 멤버십\n롯데 L.POINT\nCJ ONE\n신세계포인트\nOK캐쉬백\nH.POINT\n## 📱 앱\n카카오페이\nTMAP\n토스\n직방\n호갱노노";
}
$pt = @json_decode((string)@file_get_contents($PT_F), true); if (!is_array($pt)) $pt = array();
$partners = trim((string)($pt['partners'] ?? '')) !== '' ? (string)$pt['partners'] : cd_lmsp_partners_def();
$sv = @json_decode((string)@file_get_contents($CFG_F), true); if (!is_array($sv)) $sv = array();
$d = $def; foreach ($def as $k => $v) if (isset($sv[$k]) && trim((string)$sv[$k]) !== '') $d[$k] = (string)$sv[$k];
if (empty($_SESSION['cd_lmsp_tk'])) $_SESSION['cd_lmsp_tk'] = md5(uniqid('', true).mt_rand());

// ── 최고관리자 저장 ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['cd_lmsp_save']) && $is_sa) {
    if (hash_equals((string)$_SESSION['cd_lmsp_tk'], (string)($_POST['tk'] ?? ''))) {
        if (!empty($_POST['reset'])) { @unlink($CFG_F); }
        else {
            $o = array();
            foreach ($def as $k => $v) { $x = trim(str_replace("\r", '', strip_tags(stripslashes((string)($_POST['f'][$k] ?? ''))))); if ($x !== '' && $x !== $v) $o[$k] = mb_substr($x, 0, 8000, 'UTF-8'); }
            @file_put_contents($CFG_F, json_encode($o, JSON_UNESCAPED_UNICODE));
            $p = trim(str_replace("\r", '', strip_tags(stripslashes((string)($_POST['partners'] ?? '')))));
            if ($p !== '') { $pt['partners'] = mb_substr($p, 0, 6000, 'UTF-8'); if (!isset($pt['on'])) $pt['on'] = 1; @file_put_contents($PT_F, json_encode($pt, JSON_UNESCAPED_UNICODE)); }
            if (!empty($_FILES['imgs']['name']) && is_array($_FILES['imgs']['name'])) {
                $dir = G5_DATA_PATH.'/mklms'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $ex = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
                foreach ($_FILES['imgs']['name'] as $i => $nm) {
                    if (empty($_FILES['imgs']['tmp_name'][$i]) || $_FILES['imgs']['size'][$i] > 5242880) continue;
                    $info = @getimagesize($_FILES['imgs']['tmp_name'][$i]); if (!$info || !isset($ex[$info[2]])) continue;
                    $base = preg_replace('/[^a-z0-9_\-]/i', '', pathinfo((string)$nm, PATHINFO_FILENAME)); if ($base === '') $base = 'logo'.date('ymdHis').$i;
                    @move_uploaded_file($_FILES['imgs']['tmp_name'][$i], $dir.'/'.$base.'.'.$ex[$info[2]]);
                }
            }
        }
    }
    header('Location: '.$page.'?saved=1'); exit;
}

// ── 상담 신청 (알림톡) ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['cd_lmsp_lead'])) {
    header('Content-Type: application/json; charset=utf-8');
    $out = function ($ok, $msg) { echo json_encode(array('ok' => $ok, 'msg' => $msg), JSON_UNESCAPED_UNICODE); exit; };
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || !empty($_POST['website'])) $out(false, '잘못된 요청이에요');
    $p = function ($k, $max = 60) { return mb_substr(trim(strip_tags(str_replace(array("\r", "\n"), ' ', stripslashes((string)($_POST[$k] ?? ''))))), 0, $max, 'UTF-8'); };
    $co = $p('co'); $biz = $p('biz', 30); $nm = $p('nm', 30); $hp = preg_replace('/[^0-9]/', '', $p('hp', 20)); $memo = $p('memo', 300);
    $plist = array_values(array_filter(array_map('trim', explode("\n", (string)$d['products'])), 'strlen')); // [v521] 광고 상품
    $prods = array_values(array_intersect($plist, array_map(function ($x) { return trim(strip_tags((string)$x)); }, (array)($_POST['prod'] ?? array()))));
    if ($co === '') $out(false, '업체명(현장명)을 넣어 주세요');
    if (!$prods) $out(false, '광고 상품을 하나 이상 골라 주세요');
    if ($nm === '') $out(false, '담당자명을 넣어 주세요');
    if (!preg_match('/^0\d{8,10}$/', $hp)) $out(false, '연락처를 정확히 넣어 주세요');
    if (empty($_POST['agree'])) $out(false, '개인정보 수집 · 이용에 동의해 주세요');
    $hpf = preg_replace('/^(01\d|02|0\d\d)(\d{3,4})(\d{4})$/', '$1-$2-$3', $hp);
    $reg = "📨 [LMS 타겟문자 예약]\n\n🏢 업체명 : {$co}".($biz !== '' ? "\n\n🏷 업종 : {$biz}" : '')
        ."\n\n📦 광고 상품 : ".implode(', ', $prods)
        ."\n\n👤 담당자명 : {$nm}\n\n📞 연락처 : {$hpf}".($memo !== '' ? "\n\n💬 문의 : {$memo}" : '')."\n\n🕒 접수 : ".date('Y-m-d H:i');
    // 단지마커 페이지와 같은 알리고 설정
    $c = array('to' => '01038785227', 'tpl' => 'TG_5582', 'skey' => '');
    $lf = G5_DATA_PATH.'/codiya_marker_lead.php';
    if (is_file($lf)) { $j = json_decode(substr((string)@file_get_contents($lf), 15), true); if (is_array($j)) $c = array_merge($c, array_filter($j, 'strlen')); }
    if ($c['skey'] === '' && function_exists('farm_cfgv')) $c['skey'] = trim((string)farm_cfgv('hp_done_al_skey', ''));
    $g = function ($k) { return function_exists('cd_cfg') ? trim((string)cd_cfg($k)) : ''; };
    $aid = $g('aligo_id'); $akey = $g('aligo_key'); $snd = preg_replace('/[^0-9]/', '', $g('aligo_sender')); $to = preg_replace('/[^0-9]/', '', $c['to']);
    $res = 'FAIL 알리고 설정이 비어 있어요';
    if ($aid !== '' && $akey !== '' && $snd !== '' && $c['skey'] !== '' && $to !== '') {
        $text = "LMS님!\n\n관심고객문자가 등록되었습니다.\n\n".$reg;
        $post = array('apikey' => $akey, 'userid' => $aid, 'senderkey' => $c['skey'], 'tpl_code' => $c['tpl'], 'sender' => $snd,
            'receiver_1' => $to, 'subject_1' => '관심고객 등록', 'message_1' => $text, 'failover' => 'Y', 'fsubject_1' => '관심고객 등록', 'fmessage_1' => $text);
        $ch = curl_init('https://kakaoapi.aligo.in/akv10/alimtalk/send/');
        curl_setopt_array($ch, array(CURLOPT_POST => 1, CURLOPT_POSTFIELDS => http_build_query($post), CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8));
        $r = curl_exec($ch); $e = curl_error($ch); curl_close($ch);
        $jj = json_decode((string)$r, true);
        $res = ($r !== false && is_array($jj) && (string)($jj['code'] ?? '') === '0') ? 'OK' : 'FAIL '.($r === false ? $e : (is_array($jj) ? ($jj['code'] ?? '').' '.($jj['message'] ?? '') : substr((string)$r, 0, 120)));
    }
    $dir = G5_DATA_PATH.'/codiya_marker_lead'; if (!is_dir($dir)) { @mkdir($dir, 0755, true); @file_put_contents($dir.'/index.php', ''); }
    $f = $dir.'/'.date('Ym').'.php';
    @file_put_contents($f, (is_file($f) ? '' : "<?php exit; ?>\n").json_encode(array('t' => date('Y-m-d H:i:s'), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'type' => 'lms-page', 'reg' => $reg, 'send' => $res), JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
    $out(true, '접수되었어요! 확인 후 바로 전화드릴게요.');
}

// ── 화면 도우미 ──
$tx = function ($s) use ($h) { return preg_replace('/\*\*(.+?)\*\*/u', '<em>$1</em>', nl2br($h(trim((string)$s)))); };
$lines = function ($s) { return array_values(array_filter(array_map('trim', explode("\n", (string)$s)), 'strlen')); };
$cols = function ($s, $n) { return array_pad(array_map('trim', explode('|', $s)), $n, ''); };
$tel = trim($d['tel']); $teld = preg_replace('/[^0-9]/', '', $tel);
$phone = function ($inner, $cls = '') { return '<div class="ph '.$cls.'"><div class="ph-in"><div class="ph-bar"><span>9:41</span><span class="ph-not"></span><span>▮▮▮ ◔</span></div>'.$inner.'</div></div>'; };
$bubble = function ($from, $body, $foot, $extra = '') use ($h) {
    $b = implode('<br>', array_map($h, array_map('trim', explode('/', (string)$body))));
    return '<div class="ms-top"><span class="ms-av">'.$h(mb_substr(preg_replace('/^광고\s*·\s*/u', '', $from), 0, 1, 'UTF-8')).'</span><b>'.$h($from).'</b></div><div class="ms-body">'.$extra.'<div class="ms-bub">'.$b.($foot !== '' ? '<small>'.$h($foot).'</small>' : '').'</div><span class="ms-t">오후 2:03</span></div>';
};
$saved = isset($_GET['saved']);
?><!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>LMS 타겟문자 · 통신사 · 카드사 데이터 타겟 문자광고 | 코디야</title>
<meta name="description" content="통신사 · 카드사 · 멤버십 데이터로 우리 고객이 될 사람만 골라 보내는 LMS 타겟문자. 분양 · 병원 · 학원 · 음식점 · 자동차 · 금융 등 모든 업종 가능. 1건 100원, 광고비 자동 계산.">
<meta property="og:title" content="LMS 타겟문자 · 코디야">
<meta property="og:description" content="살 사람에게만 보내는 문자 — 통신사 · 카드사 · 멤버십 데이터 타겟팅, 모든 업종 가능">
<meta property="og:url" content="<?php echo $h($page) ?>">
<meta property="og:type" content="website">
<link rel="canonical" href="<?php echo $h($page) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<style>
:root{--nv:#13264a;--nv2:#1d3768;--y:#ffcd38;--y2:#fff4cc;--ink:#172338;--mut:#5d6878;--bg:#f5f7fb;--ln:#e2e8f1;--w:#fff}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Pretendard Variable',Pretendard,'Noto Sans KR','Malgun Gothic',sans-serif;background:var(--bg);color:var(--ink);word-break:keep-all;-webkit-font-smoothing:antialiased;overflow-x:hidden}
a{color:inherit;text-decoration:none}
em{font-style:normal}
.w{max-width:1160px;margin:0 auto;padding:0 20px}
.sec{padding:110px 0}
.eye{display:inline-block;font-size:13px;font-weight:800;letter-spacing:.14em;color:#7a8597;margin-bottom:12px}
.h2{font-size:40px;font-weight:900;letter-spacing:-1.2px;line-height:1.3}
.h2 em{background:linear-gradient(transparent 62%,var(--y) 62%)}
.lead{font-size:18px;color:var(--mut);line-height:1.7;margin-top:14px}
.lead-em{color:var(--nv);font-weight:800;font-size:21px;line-height:1.75;letter-spacing:-.3px}
.lead-em em{background:linear-gradient(transparent 60%,var(--y) 60%);padding:0 2px}
.btn{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:15px 28px;font-weight:800;font-size:17px;transition:transform .2s,box-shadow .2s;cursor:pointer;border:0;font-family:inherit}
.btn:hover{transform:translateY(-2px)}
.btn-y{background:var(--y);color:var(--nv);box-shadow:0 14px 28px -14px rgba(214,160,0,.9)}
.btn-n{background:var(--nv);color:#fff;box-shadow:0 14px 28px -16px rgba(19,38,74,.9)}
.btn-o{background:#fff;color:var(--nv);border:1.5px solid var(--ln)}
.rv{opacity:0;transform:translateY(34px);transition:opacity .8s ease,transform .8s cubic-bezier(.2,.7,.2,1)}
.rv.on{opacity:1;transform:none}
.rv.d1{transition-delay:.1s}.rv.d2{transition-delay:.2s}.rv.d3{transition-delay:.3s}.rv.d4{transition-delay:.4s}.rv.d5{transition-delay:.5s}
/* 머리말 */
.top{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.86);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid rgba(226,232,241,.8)}
.top .w{display:flex;align-items:center;justify-content:space-between;height:66px}
.logo{display:flex;align-items:center;gap:8px;font-weight:900;font-size:21px;color:var(--nv)}
.logo i{width:30px;height:30px;border-radius:10px;background:var(--nv);color:var(--y);display:grid;place-items:center;font-style:normal;font-size:16px}
.logo small{font-size:13px;font-weight:800;color:#8b95a5;margin-left:2px}
.nav{display:flex;gap:26px;font-weight:700;font-size:15.5px;color:#4a5566}
.nav a:hover{color:var(--nv)}
.top .btn{padding:10px 18px;font-size:15px}
/* 히어로 */
.hero{position:relative;padding:90px 0 110px;overflow:hidden;background:radial-gradient(900px 500px at 85% 10%,#fff3c4 0,rgba(255,243,196,0) 60%),radial-gradient(700px 500px at 0% 100%,#e3ecff 0,rgba(227,236,255,0) 60%),#fff}
.hero .w{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center}
.hero .eye{color:var(--nv);background:var(--y2);padding:7px 14px;border-radius:999px;letter-spacing:.08em}
.hero h1{font-size:58px;font-weight:900;letter-spacing:-2px;line-height:1.2;margin:8px 0 22px}
.hero h1 em{position:relative;color:var(--nv);z-index:1}
.hero h1 em:after{content:"";position:absolute;left:-4px;right:-4px;bottom:6px;height:18px;background:var(--y);z-index:-1;border-radius:4px;transform-origin:left;animation:hl 1s .5s both cubic-bezier(.2,.7,.2,1)}
@keyframes hl{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.hero p{font-size:19px;color:var(--mut);line-height:1.75}
.tags{display:flex;flex-wrap:wrap;gap:8px;margin:22px 0 30px}
.tags span{background:#fff;border:1px solid var(--ln);border-radius:999px;padding:7px 14px;font-weight:800;font-size:15px;color:var(--nv)}
.tags span:before{content:"✓ ";color:#e0a800}
.hbtn{display:flex;gap:10px;flex-wrap:wrap}
.best{margin-top:30px;font-size:40px;font-weight:900;letter-spacing:-1.4px;line-height:1.25;color:var(--nv)}
.best em{background:linear-gradient(transparent 58%,var(--y) 58%);padding:0 4px}
.hvis{position:relative;height:540px}
/* 휴대폰 */
.ph{width:270px;border-radius:42px;background:#1f2d47;padding:10px;box-shadow:0 40px 80px -30px rgba(19,38,74,.55),inset 0 0 0 2px #33456a}
.ph-in{background:#eef2f8;border-radius:33px;overflow:hidden;height:100%;min-height:500px;position:relative}
.ph-bar{display:flex;justify-content:space-between;align-items:center;padding:12px 22px 6px;font-size:12px;font-weight:800;color:#26324a}
.ph-not{width:80px;height:22px;background:#1f2d47;border-radius:999px}
.ms-top{display:flex;align-items:center;gap:8px;padding:8px 14px 12px;border-bottom:1px solid #dfe5ee;background:#f7f9fc;font-size:13.5px}
.ms-av{width:28px;height:28px;border-radius:50%;background:var(--nv);color:var(--y);display:grid;place-items:center;font-weight:900;font-size:13px}
.ms-body{padding:14px 12px}
.ms-bub{background:#fff;border-radius:18px 18px 18px 6px;padding:13px 14px;font-size:13.5px;line-height:1.6;color:#1d2738;box-shadow:0 6px 14px -10px rgba(19,38,74,.4)}
.ms-bub small{display:block;color:#98a1b0;font-size:11.5px;margin-top:6px}
.ms-t{display:block;font-size:11px;color:#98a1b0;margin:6px 4px}
.ms-img{height:130px;border-radius:14px;margin-bottom:8px;display:grid;place-items:center;font-size:44px;color:#fff;font-weight:900}
.hero .ph{position:absolute;right:40px;top:10px;transform:rotate(4deg);animation:fl 6s ease-in-out infinite}
@keyframes fl{0%,100%{transform:rotate(4deg) translateY(0)}50%{transform:rotate(4deg) translateY(-14px)}}
.noti{position:absolute;left:0;background:#fff;border-radius:18px;padding:13px 16px;box-shadow:0 20px 40px -20px rgba(19,38,74,.45);display:flex;gap:10px;align-items:center;font-size:14px;max-width:260px;border:1px solid var(--ln)}
.noti b{display:block;font-size:14.5px}.noti span{color:var(--mut);font-size:13px}
.noti i{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;font-style:normal;font-size:18px;flex:none}
.n1{top:70px;animation:pop .7s .6s both}.n2{top:250px;left:-20px;animation:pop .7s 1.1s both}.n3{bottom:60px;left:30px;animation:pop .7s 1.6s both}
@keyframes pop{from{opacity:0;transform:translateY(20px) scale(.9)}to{opacity:1;transform:none}}
/* 왜 */
.cards3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:44px}
.cd{background:#fff;border:1px solid var(--ln);border-radius:24px;padding:30px 28px;transition:transform .25s,box-shadow .25s}
.cd:hover{transform:translateY(-6px);box-shadow:0 26px 50px -30px rgba(19,38,74,.45)}
.cd .ic{width:54px;height:54px;border-radius:16px;background:var(--y2);display:grid;place-items:center;font-size:26px;margin-bottom:18px}
.cd .no{float:right;font-weight:900;color:#d5dbe5;font-size:22px}
.cd h3{font-size:21px;font-weight:900;margin-bottom:10px}.cd p{color:var(--mut);font-size:16px;line-height:1.7}
/* 예시 */
.ex{background:#fff}
.exg{display:grid;grid-template-columns:.85fr 1.15fr;gap:22px;margin-top:44px;align-items:stretch}
.exbox{background:var(--nv);color:#fff;border-radius:26px;padding:32px 30px;position:relative;overflow:hidden}
.exbox:after{content:"🎯";position:absolute;right:-10px;bottom:-24px;font-size:120px;opacity:.12}
.exbox .eb{display:inline-block;background:var(--y);color:var(--nv);font-weight:900;font-size:13px;border-radius:999px;padding:5px 12px;margin-bottom:16px}
.exbox h4{font-size:22px;margin-bottom:16px}
.exbox li{list-style:none;padding:11px 0;border-top:1px solid rgba(255,255,255,.14);font-size:16.5px}
.exflow{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;counter-reset:f}
.ef{background:var(--bg);border:1px solid var(--ln);border-radius:22px;padding:22px;position:relative}
.ef:before{counter-increment:f;content:counter(f);position:absolute;right:18px;top:16px;width:28px;height:28px;border-radius:50%;background:var(--nv);color:var(--y);font-weight:900;display:grid;place-items:center;font-size:14px}
.ef i{font-style:normal;font-size:30px;display:block;margin-bottom:10px}
.ef b{display:block;font-size:18px;margin-bottom:6px}.ef p{color:var(--mut);font-size:15.5px;line-height:1.6}
/* 숫자 */
.kpi{background:linear-gradient(135deg,var(--nv),var(--nv2));color:#fff;position:relative;overflow:hidden}
.kpi:before{content:"";position:absolute;width:520px;height:520px;border-radius:50%;background:radial-gradient(circle,rgba(255,205,56,.22),transparent 70%);right:-160px;top:-200px}
.kpi .eye{color:#a9b7d3}.kpi .h2 em{background:none;color:var(--y)}
.kg{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:46px}
.kc{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.13);border-radius:22px;padding:28px 22px;text-align:center}
.kc .n{font-size:50px;font-weight:900;color:var(--y);letter-spacing:-1.5px;line-height:1}
.kc .n small{font-size:24px;margin-left:2px}
.kc b{display:block;font-size:17px;margin:14px 0 6px}.kc p{font-size:14px;color:#b6c2da}
/* 발송 형태 */
.tg{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-top:44px}
.tc{background:#fff;border:1px solid var(--ln);border-radius:26px;padding:22px 18px 0;overflow:hidden;display:flex;flex-direction:column;transition:transform .25s,box-shadow .25s}
.tc:hover{transform:translateY(-6px);box-shadow:0 26px 50px -30px rgba(19,38,74,.45)}
.tc .tt{display:flex;align-items:center;gap:10px;margin-bottom:8px}
.tc .tt i{font-style:normal;width:42px;height:42px;border-radius:13px;display:grid;place-items:center;font-size:20px;background:var(--y2)}
.tc h3{font-size:21px;font-weight:900}.tc h3 small{display:block;font-size:13px;color:#8b95a5;font-weight:700}
.tc ul{list-style:none;margin:8px 0 16px}.tc li{font-size:14.5px;color:var(--mut);padding:3px 0}.tc li:before{content:"• ";color:#e0a800}
.tc .ph{width:100%;max-width:228px;height:290px;margin:auto auto 0;border-radius:34px 34px 0 0;padding:8px 8px 0;overflow:hidden}
.tc .ph-in{min-height:0;height:100%;border-radius:27px 27px 0 0}
.rcsc{background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 6px 14px -10px rgba(19,38,74,.4);font-size:13px}
.rcsc .im{height:96px;background:linear-gradient(135deg,#2f6bff,#7aa6ff);display:grid;place-items:center;font-size:36px}
.rcsc .bd{padding:10px 12px;line-height:1.55}.rcsc .bt{display:block;text-align:center;border-top:1px solid #e6ebf2;padding:9px;font-weight:800;color:#2f6bff}
.lock{background:linear-gradient(160deg,#3a5596,#13264a);min-height:100%;padding:24px 12px;color:#fff;text-align:center}
.lock .tm{font-size:44px;font-weight:300;margin:6px 0 2px}.lock .dt{font-size:13px;opacity:.8;margin-bottom:20px}
.pn{background:rgba(255,255,255,.92);color:#1d2738;border-radius:16px;padding:11px 12px;text-align:left;font-size:12.5px;line-height:1.5;margin-bottom:8px}
.pn b{display:flex;justify-content:space-between;font-size:12px;color:#5d6878;margin-bottom:2px}.pn b span{font-weight:600}
/* 단가 */
.pr{background:#fff}
.tbl{margin-top:40px;border:1px solid var(--ln);border-radius:22px;overflow:hidden;background:#fff}
.tbl table{width:100%;border-collapse:collapse}
.tbl th{background:var(--nv);color:#fff;font-size:15.5px;padding:16px 18px;text-align:left;font-weight:800}
.tbl td{padding:18px;border-top:1px solid var(--ln);font-size:16.5px}
.tbl td:first-child{font-weight:900;color:var(--nv)}
.tbl td.p{font-weight:900;font-size:19px;color:var(--ink);white-space:nowrap}.tbl td.p small{font-size:13px;color:var(--mut);font-weight:700;margin-left:3px}
.tbl td.m{color:var(--mut);white-space:nowrap}
.tbl tr.hot td{background:#fffbea}.tbl tr.hot td:first-child:after{content:"추천";margin-left:8px;background:var(--y);color:var(--nv);font-size:11.5px;border-radius:999px;padding:3px 8px;vertical-align:middle}
.pnote{font-size:14px;color:#8b95a5;margin-top:12px}
/* 진행 */
.pg{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-top:46px;position:relative}
.pg:before{content:"";position:absolute;left:10%;right:10%;top:34px;height:3px;background:repeating-linear-gradient(90deg,#d6dde8 0 10px,transparent 10px 18px)}
.ps{text-align:center;position:relative}
.ps .c{width:70px;height:70px;border-radius:50%;background:#fff;border:3px solid var(--nv);display:grid;place-items:center;margin:0 auto 16px;font-weight:900;font-size:20px;color:var(--nv);transition:background .3s,color .3s}
.ps:hover .c{background:var(--nv);color:var(--y)}
.ps b{display:block;font-size:18px;margin-bottom:6px}.ps p{font-size:14.5px;color:var(--mut);line-height:1.6}
.tip{margin-top:40px;background:var(--y2);border:1px solid #f3df9a;border-radius:18px;padding:18px 22px;font-size:17px;display:flex;gap:12px;align-items:center}
.tip b{background:var(--nv);color:var(--y);border-radius:8px;padding:3px 9px;font-size:13px}.tip em{font-weight:900;color:var(--nv)}
/* 사례 */
.cs{background:#fff}
.cg{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:44px}
.cc{background:var(--bg);border:1px solid var(--ln);border-radius:26px;overflow:hidden;display:flex;flex-direction:column;transition:transform .25s,box-shadow .25s}
.cc:hover{transform:translateY(-6px);box-shadow:0 26px 50px -30px rgba(19,38,74,.45)}
.cc .hd{display:flex;align-items:center;gap:10px;padding:20px 22px 0}
.cc .hd i{font-style:normal;font-size:26px}.cc .hd b{font-size:20px;font-weight:900}
.cc .tgt{margin:14px 22px 0;background:#fff;border-radius:16px;padding:14px 16px;border:1px solid var(--ln)}
.cc .tgt span{display:block;font-size:12px;font-weight:900;letter-spacing:.12em;color:#e0a800;margin-bottom:6px}
.cc .tgt li{list-style:none;font-size:14.5px;padding:3px 0;color:#3b4658}.cc .tgt li:before{content:"✓ ";color:var(--nv);font-weight:900}
.cc .ph{width:236px;margin:22px auto -170px;border-radius:34px 34px 0 0;padding:8px 8px 0}
.cc .ph-in{min-height:400px;border-radius:27px 27px 0 0}
.cc .pw{height:330px;overflow:hidden;margin-top:auto}
/* 제휴 */
.ptk{display:grid;grid-template-columns:repeat(3,1fr);background:linear-gradient(135deg,var(--nv),var(--nv2));border-radius:24px;margin-top:40px;color:#fff;overflow:hidden}
.ptk div{text-align:center;padding:28px 10px;border-left:1px solid rgba(255,255,255,.12)}.ptk div:first-child{border-left:0}
.ptk b{display:block;font-size:40px;font-weight:900;color:var(--y);letter-spacing:-1px}.ptk span{font-size:15px;color:#c3cde2}
.pgp{margin-top:26px;display:grid;gap:14px}
.prow{display:flex;align-items:center;gap:16px;background:#fff;border:1px solid var(--ln);border-radius:20px;padding:14px 18px;overflow:hidden}
.prow>b{flex:none;width:120px;font-size:16px;font-weight:900}
.mq{overflow:hidden;flex:1;-webkit-mask:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent);mask:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.mq .tr{display:flex;gap:10px;width:max-content;animation:mq 30s linear infinite}
.prow:nth-child(2n) .mq .tr{animation-direction:reverse}
.mq:hover .tr{animation-play-state:paused}
@keyframes mq{to{transform:translateX(-50%)}}
.chip{display:flex;align-items:center;gap:6px;border:1px solid var(--ln);border-radius:12px;padding:8px 14px;font-weight:800;font-size:15px;white-space:nowrap;background:#fafbfd}
.chip img{height:24px;width:auto;max-width:90px;object-fit:contain}
.ptn{font-size:14px;color:#8b95a5;margin-top:16px;text-align:center}
/* 신청 */
.ap .w{display:grid;grid-template-columns:.9fr 1.1fr;gap:40px;align-items:start}
.apl ul{list-style:none;margin-top:26px}.apl li{display:flex;gap:10px;align-items:center;font-size:17px;padding:9px 0;font-weight:700}
.apl li:before{content:"✓";width:28px;height:28px;border-radius:50%;background:var(--y);color:var(--nv);font-weight:900;display:grid;place-items:center;flex:none;font-size:14px}
.telbox{margin-top:26px;display:flex;align-items:center;gap:14px;background:#fff;border:1px solid var(--ln);border-radius:20px;padding:18px 20px}
.telbox i{font-style:normal;width:46px;height:46px;border-radius:14px;background:var(--nv);color:var(--y);display:grid;place-items:center;font-size:22px}
.telbox span{display:block;font-size:14px;color:var(--mut)}.telbox b{font-size:24px;font-weight:900;color:var(--nv)}
.fm{background:#fff;border:1px solid var(--ln);border-radius:28px;padding:32px 30px;box-shadow:0 30px 60px -40px rgba(19,38,74,.5)}
.fm h3{font-size:24px;font-weight:900;margin-bottom:4px}.fm>p{color:var(--mut);font-size:15.5px;margin-bottom:20px}
.fr{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.fl{margin-bottom:14px}.fl>b{display:block;font-size:15.5px;margin-bottom:7px}.fl>b i{font-style:normal;color:#e0453a}
.fl input,.fl select,.fl textarea{width:100%;height:52px;border:1.5px solid #d4dce7;border-radius:14px;padding:0 15px;font-size:16.5px;font-family:inherit;background:#fff;color:var(--ink)}
.fl textarea{height:84px;padding:12px 15px;resize:vertical}
.fl input:focus,.fl select:focus,.fl textarea:focus{outline:0;border-color:var(--nv);box-shadow:0 0 0 4px rgba(19,38,74,.08)}
.cnt{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.cnt label{cursor:pointer;position:relative}.cnt input{position:absolute;opacity:0}
.cnt span{display:block;text-align:center;border:2px solid #dbe2ec;border-radius:16px;padding:13px 6px;font-weight:900;font-size:18px;transition:all .2s}
.cnt span small{display:block;font-size:13.5px;color:var(--mut);font-weight:700;margin-top:2px}
.cnt input:checked+span{border-color:var(--nv);background:var(--nv);color:#fff}.cnt input:checked+span small{color:var(--y)}
.sum{display:flex;justify-content:space-between;align-items:center;background:var(--y2);border:1px solid #f1dc93;border-radius:16px;padding:16px 18px;margin:4px 0 16px}
.sum span{font-size:15px;color:#6b5a1d;font-weight:700}.sum b{white-space:nowrap;font-size:28px;font-weight:900;color:var(--nv)}.sum b small{font-size:14px;color:#6b5a1d;margin-left:4px}
.agr{display:flex;align-items:center;gap:8px;font-size:15px;margin:2px 0 16px;cursor:pointer}.agr input{width:19px;height:19px;accent-color:var(--nv)}
.agr a{color:#8b95a5;font-size:13.5px;text-decoration:underline;margin-left:auto}
.agbox{display:none;background:var(--bg);border-radius:12px;padding:12px 14px;font-size:13px;color:var(--mut);line-height:1.6;margin:-8px 0 14px}
.fm .btn{width:100%;justify-content:center;font-size:18.5px;padding:17px}
.fmsg{margin-top:12px;text-align:center;font-weight:800;font-size:15.5px;min-height:20px}
.fmsg.ok{color:#118a52}.fmsg.no{color:#d23b2f}
.hp{position:absolute!important;left:-9999px!important}
/* 끝 배너 */
.endb{padding:0 0 100px;background:#fff}
.endb .in{background:linear-gradient(135deg,var(--nv),var(--nv2));border-radius:32px;color:#fff;text-align:center;padding:64px 24px;position:relative;overflow:hidden}
.endb .in:before{content:"";position:absolute;width:420px;height:420px;border-radius:50%;background:radial-gradient(circle,rgba(255,205,56,.25),transparent 70%);left:-120px;bottom:-200px}
.endb h2{font-size:38px;font-weight:900;letter-spacing:-1px;position:relative}.endb h2 em{color:var(--y)}
.endb p{font-size:18px;color:#c3cde2;margin:12px 0 28px;position:relative}
.endb .hbtn{justify-content:center;position:relative}
.ft{border-top:1px solid var(--ln);background:#fff;padding:34px 0 110px}
.ft .w{display:flex;justify-content:center;text-align:center}
.ft p{font-size:20px;color:var(--mut);line-height:1.8}.ft p:first-line{font-weight:800;color:var(--ink)}
.ft .lg{font-weight:900;color:var(--nv);font-size:28px;margin-bottom:12px}
.ft-ed{margin-top:14px;background:#e0453a;color:#fff;border:0;border-radius:999px;padding:9px 16px;font-weight:900;font-size:14px;cursor:pointer;font-family:inherit}
.ft small{display:block;font-size:17px;color:#9aa3b1;margin-top:8px}
/* 아래 띠 */
.bar{position:fixed;left:0;right:0;bottom:0;z-index:60;background:var(--nv);padding:10px 16px calc(10px + env(safe-area-inset-bottom));display:flex;justify-content:center;gap:10px;transform:translateY(110%);transition:transform .35s}
.bar.on{transform:none}
.bar a{flex:1;max-width:280px;text-align:center;border-radius:14px;padding:13px 10px;font-weight:900;font-size:16.5px}
.bar .t{background:var(--y);color:var(--nv)}.bar .a{background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.2)}
/* 관리자 */
.adm-b{position:fixed;right:18px;top:80px;z-index:90;background:#e0453a;color:#fff;border:0;border-radius:999px;padding:11px 18px;font-weight:900;font-size:15px;cursor:pointer;box-shadow:0 10px 24px -10px rgba(0,0,0,.4);font-family:inherit}
.adm{display:none;position:fixed;inset:0;z-index:100;background:rgba(19,38,74,.45)}
.adm.on{display:block}
.adm form{position:absolute;right:0;top:0;bottom:0;width:min(620px,100%);background:#fff;overflow:auto;padding:24px 22px 120px}
.adm h3{font-size:21px;margin-bottom:6px}.adm .hl{font-size:13.5px;color:var(--mut);margin-bottom:16px;line-height:1.6}
.adm label{display:block;margin-bottom:14px}.adm label b{display:block;font-size:14px;margin-bottom:5px;color:var(--nv)}
.adm textarea{width:100%;border:1.5px solid #d4dce7;border-radius:10px;padding:9px 11px;font-size:14px;font-family:inherit;line-height:1.55}
.adm .lib{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.adm .lib span{font-size:12px;border:1px solid var(--ln);border-radius:8px;padding:4px 6px;display:flex;gap:4px;align-items:center}.adm .lib img{height:18px}
.adm .ab{position:fixed;bottom:0;right:0;width:min(620px,100%);background:#fff;border-top:1px solid var(--ln);padding:12px 22px;display:flex;gap:8px}
.adm .ab button{flex:1;border:0;border-radius:12px;padding:14px;font-weight:900;font-size:16px;cursor:pointer;font-family:inherit}
.adm .sv{background:var(--nv);color:#fff}.adm .cl{background:var(--bg);color:var(--ink)}.adm .rs{background:#fdecec;color:#c62828;flex:.6!important}
.saved{position:fixed;left:50%;top:84px;transform:translateX(-50%);z-index:95;background:#118a52;color:#fff;font-weight:900;border-radius:999px;padding:10px 20px;animation:pop .5s both}
/* 휴대폰 화면 */
@media (max-width:1000px){
 .hero .w,.ap .w,.exg{grid-template-columns:1fr}
 .hvis{height:520px;max-width:420px;margin:0 auto;width:100%}
 .tg{grid-template-columns:repeat(2,1fr)}.cg{grid-template-columns:repeat(2,1fr)}.kg{grid-template-columns:repeat(2,1fr)}
 .pg{grid-template-columns:1fr;gap:10px}.pg:before{display:none}.ps{display:flex;gap:14px;text-align:left;align-items:center;background:#fff;border:1px solid var(--ln);border-radius:18px;padding:14px}.ps .c{margin:0;width:52px;height:52px;flex:none;font-size:17px}
 .nav{display:none}
}
@media (max-width:640px){
 .sec{padding:76px 0}.w{padding:0 16px}
 .hero{padding:50px 0 70px}.best{font-size:30px;margin-top:24px}.hero h1{font-size:38px;letter-spacing:-1.2px}.hero p{font-size:16.5px}
 .h2{font-size:29px;letter-spacing:-.8px}.lead{font-size:16px}.lead-em{font-size:17.5px}
 .cards3,.tg,.cg,.exflow{grid-template-columns:1fr}
 .kg{gap:10px}.kc{padding:20px 10px}.kc .n{font-size:36px}.kc .n small{font-size:18px}.kc b{font-size:15px}.kc p{font-size:12.5px}
 .hero .ph{right:10px;width:230px}.hero .ph-in{min-height:430px}.noti{max-width:220px;font-size:13px}.n2{left:-6px}
 .tbl{overflow-x:auto}.tbl table{min-width:640px}
 .ptk b{font-size:28px}.ptk span{font-size:13px}
 .prow{flex-direction:column;align-items:flex-start;gap:10px}.prow>b{width:auto}.mq{width:100%}
 .fr,.cnt{grid-template-columns:1fr 1fr 1fr}.fr{grid-template-columns:1fr}
 .fm{padding:24px 18px}.sum span{font-size:13.5px}.sum b{font-size:23px}.endb h2{font-size:27px}.endb p{font-size:16px}
 .logo small{display:none}
}
/* [v521] 채널 · 업종별 설계 · 로고 · 상품 고르기 */
.chs{background:#fff}
.chg{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:40px}
.chc{display:flex;flex-direction:column;align-items:center;text-align:center;gap:6px;background:var(--bg);border:1px solid var(--ln);border-radius:22px;padding:24px 16px;transition:transform .25s,box-shadow .25s}
.chc:hover{transform:translateY(-5px);box-shadow:0 22px 44px -30px rgba(19,38,74,.45)}
.chc i{font-style:normal;width:52px;height:52px;border-radius:16px;display:grid;place-items:center;font-size:25px;background:var(--y2)}
.chc b{font-size:19px;font-weight:900}.chc span{font-size:14.5px;color:var(--mut)}
.fdg{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:40px}
.fdc{background:#fff;border:1px solid var(--ln);border-radius:24px;padding:22px 20px;display:flex;flex-direction:column}
.fdc .hd{display:flex;align-items:center;gap:10px;margin-bottom:12px}.fdc .hd i{font-style:normal;font-size:26px}.fdc .hd b{font-size:19px;font-weight:900}
.fdc ul{list-style:none;flex:1}.fdc li{font-size:15px;color:#3b4658;padding:5px 0;border-bottom:1px dashed var(--ln)}.fdc li:before{content:"✓ ";color:var(--nv);font-weight:900}
.fdc p{margin-top:14px;font-size:14.5px;font-weight:800;color:var(--nv);background:var(--y2);border-radius:12px;padding:9px 12px}
.plg{display:grid;grid-template-columns:repeat(6,1fr);gap:12px;margin-top:28px}
.plg span{display:grid;place-items:center;height:74px;background:#fff;border:1px solid var(--ln);border-radius:16px;padding:10px 14px}
.plg img{max-width:100%;max-height:40px;object-fit:contain}.plg b{font-size:15px}
.prd{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.prd label{display:flex;align-items:center;gap:8px;border:1.5px solid #d4dce7;border-radius:12px;padding:11px 12px;cursor:pointer;font-size:15px;font-weight:700;line-height:1.3;background:#fff}
.prd input{width:18px;height:18px;flex:none;accent-color:var(--nv)}
.prd label:has(input:checked){border-color:var(--nv);background:#eef2fa}
@media(max-width:1000px){.chg{grid-template-columns:repeat(2,1fr)}.fdg{grid-template-columns:repeat(2,1fr)}.plg{grid-template-columns:repeat(4,1fr)}}
@media(max-width:620px){.chg,.fdg{grid-template-columns:1fr}.plg{grid-template-columns:repeat(3,1fr)}.plg span{height:60px}.prd{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php if ($saved && $is_sa) echo '<div class="saved">✅ 저장했어요</div>'; ?>
<header class="top"><div class="w">
  <a class="logo" href="<?php echo G5_URL ?>/"><i>✉</i>코디야<small>LMS 타겟문자</small></a>
  <nav class="nav"><a href="#why">왜 타겟</a><a href="#channels">채널</a><a href="#fields">업종별 설계</a><a href="#types">발송 형태</a><a href="#cases">업종 예시</a><a href="#partners">제휴 채널</a></nav>
  <a class="btn btn-y" href="#apply">상담 신청</a>
</div></header>

<section class="hero"><div class="w">
  <div>
    <span class="eye rv"><?php echo $h($d['hero_eye']) ?></span>
    <h1 class="rv d1"><?php echo $tx($d['hero_title']) ?></h1>
    <p class="rv d2"><?php echo $tx($d['hero_sub']) ?></p>
    <div class="tags rv d3"><?php foreach ($lines($d['hero_tags']) as $t) echo '<span>'.$h($t).'</span>'; ?></div>
    <div class="hbtn rv d4"><a class="btn btn-n" href="#apply">상담 신청하기 →</a><?php if ($teld) echo '<a class="btn btn-o" href="tel:'.$h($teld).'">📞 '.$h($tel).'</a>'; ?></div>
    <div class="best rv d5"><?php echo $tx($d['hero_best']) ?></div>
  </div>
  <div class="hvis">
    <?php echo $phone($bubble('광고 · ○○필라테스', '(광고)[○○필라테스]/집 앞 3분, 새로 오픈했어요!/✔ 첫 달 체험 무료/✔ 1:1 체형 분석/▶ 체험 예약하기', '무료수신거부 080-000-0000', '<div class="ms-img" style="background:linear-gradient(135deg,#ffcd38,#ff9f43)">🧘</div>')) ?>
    <div class="noti n1"><i style="background:#e8f0ff">🎯</i><div><b>반경 3km · 28~45세 여성</b><span>운동 업종 결제 고객만</span></div></div>
    <div class="noti n2"><i style="background:var(--y2)">📨</i><div><b>문자 도착</b><span>받을 이유가 있는 내용</span></div></div>
    <div class="noti n3"><i style="background:#e6f7ee">📞</i><div><b>체험 예약 · 전화 문의</b><span>링크 한 번에 바로 연결</span></div></div>
  </div>
</div></section>

<section class="sec" id="why"><div class="w">
  <span class="eye rv">WHY TARGETING</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['why_title']) ?></h2>
  <p class="lead lead-em rv d2"><?php echo $tx($d['why_sub']) ?></p>
  <div class="cards3"><?php $i = 0; foreach ($lines($d['why_items']) as $ln) { list($ic, $ti, $ds) = $cols($ln, 3); $i++;
    echo '<div class="cd rv d'.$i.'"><span class="no">0'.$i.'</span><div class="ic">'.$h($ic).'</div><h3>'.$h($ti).'</h3><p>'.$h($ds).'</p></div>'; } ?></div>
</div></section>

<section class="sec ex"><div class="w">
  <span class="eye rv">TARGETING EXAMPLE</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['ex_title']) ?></h2>
  <div class="exg">
    <div class="exbox rv"><span class="eb">타겟 조건</span><h4>이런 사람에게만 보내요</h4><ul><?php foreach ($lines($d['ex_box']) as $t) echo '<li>'.$h($t).'</li>'; ?></ul></div>
    <div class="exflow"><?php $i = 0; foreach ($lines($d['ex_flow']) as $ln) { list($ic, $ti, $ds) = $cols($ln, 3); $i++;
      echo '<div class="ef rv d'.$i.'"><i>'.$h($ic).'</i><b>'.$h($ti).'</b><p>'.$h($ds).'</p></div>'; } ?></div>
  </div>
</div></section>

<section class="sec kpi"><div class="w" style="position:relative">
  <span class="eye rv">PROVEN</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['kpi_title']) ?></h2>
  <div class="kg"><?php $i = 0; foreach ($lines($d['kpi']) as $ln) { list($n, $u, $ti, $ds) = $cols($ln, 4); $i++;
    echo '<div class="kc rv d'.$i.'"><div class="n"><span class="cnum" data-n="'.$h($n).'">'.$h($n).'</span><small>'.$h($u).'</small></div><b>'.$h($ti).'</b><p>'.$h($ds).'</p></div>'; } ?></div>
</div></section>

<section class="sec chs" id="channels"><div class="w"><!-- [v521] 대표 채널 -->
  <span class="eye rv">CHANNELS</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['ch_title']) ?></h2>
  <p class="lead rv d2"><?php echo $tx($d['ch_sub']) ?></p>
  <div class="chg"><?php $i = 0; foreach ($lines($d['channels']) as $ln) { list($ic, $ti, $ds) = $cols($ln, 3); $i++;
    echo '<div class="chc rv d'.(($i - 1) % 4 + 1).'"><i>'.$h($ic).'</i><b>'.$h($ti).'</b><span>'.$h($ds).'</span></div>'; } ?></div>
</div></section>

<section class="sec" id="types"><div class="w">
  <span class="eye rv">MESSAGE TYPES</span>
  <h2 class="h2 rv d1">발송 형태</h2>
  <p class="lead rv d2"><?php echo $tx($d['types_sub']) ?></p>
  <div class="tg">
    <div class="tc rv d1"><div class="tt"><i>💬</i><h3>LMS<small>장문 문자</small></h3></div><ul><li>한글 최대 1,000자까지</li><li>링크로 홈페이지 · 상담폼 연결</li></ul>
      <?php echo $phone($bubble('광고 · ○○치과', '(광고)[○○치과]/12월 스케일링 예약 오픈/✔ 야간 진료 밤 9시까지/✔ 주차 무료/▶ 예약하기', '무료수신거부 080-000-0000')) ?></div>
    <div class="tc rv d2"><div class="tt"><i>🖼</i><h3>MMS<small>사진 + 글 문자</small></h3></div><ul><li>사진으로 한눈에 주목</li><li>긴 글과 사진을 같이</li></ul>
      <?php echo $phone($bubble('광고 · ○○가구', '(광고)[○○가구]/연말 전시상품 최대 60%/▶ 매장 위치 보기', '무료수신거부 080-000-0000', '<div class="ms-img" style="background:linear-gradient(135deg,#7b5cff,#c19bff)">🛋</div>')) ?></div>
    <div class="tc rv d3"><div class="tt"><i>🔘</i><h3>RCS<small>버튼 달린 문자</small></h3></div><ul><li>전화 · 링크 버튼</li><li>슬라이드 사진 카드</li></ul>
      <?php echo $phone('<div class="ms-top"><span class="ms-av">○</span><b>○○모터스 ✔</b></div><div class="ms-body"><div class="rcsc"><div class="im">🚙</div><div class="bd"><b>연말 시승 이벤트</b><br>시승만 해도 주유권 증정!</div><a class="bt">📞 전화 상담</a><a class="bt">🔗 시승 신청</a></div></div>') ?></div>
    <div class="tc rv d4"><div class="tt"><i>🔔</i><h3>앱 푸시<small>앱 알림</small></h3></div><ul><li>제휴 앱 설치 고객 대상</li><li>가장 저렴한 단가</li></ul>
      <?php echo $phone('<div class="lock"><div class="tm">9:41</div><div class="dt">12월 8일 월요일</div><div class="pn"><b>○○페이 <span>지금</span></b>근처 ○○마트 주말 특가! 최대 50% 할인 🛒</div><div class="pn"><b>○○맵 <span>5분 전</span></b>퇴근길 주유 할인 쿠폰 도착 ⛽</div></div>', '') ?></div>
  </div>
</div></section>

<section class="sec fd" id="fields"><div class="w"><!-- [v521] 업종별 타겟 설계 -->
  <span class="eye rv">CORE TARGETING</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['fd_title']) ?></h2>
  <p class="lead rv d2"><?php echo $tx($d['fd_sub']) ?></p>
  <div class="fdg"><?php $i = 0; foreach ($lines($d['fields']) as $ln) { list($ic, $ti, $it, $ds) = $cols($ln, 4); $i++;
    echo '<div class="fdc rv d'.min($i, 4).'"><div class="hd"><i>'.$h($ic).'</i><b>'.$h($ti).'</b></div><ul>'
      .implode('', array_map(function ($x) use ($h) { return '<li>'.$h(trim($x)).'</li>'; }, array_filter(explode(';', $it), function ($x) { return trim($x) !== ''; })))
      .'</ul>'.($ds !== '' ? '<p>→ '.$h($ds).'</p>' : '').'</div>'; } ?></div>
</div></section>

<section class="sec"><div class="w">
  <span class="eye rv">PROCESS</span>
  <h2 class="h2 rv d1">문의부터 리포트까지</h2>
  <div class="pg"><?php $i = 0; foreach ($lines($d['proc']) as $ln) { list($ti, $ds) = $cols($ln, 2); $i++;
    echo '<div class="ps rv d'.min($i, 5).'"><div class="c">0'.$i.'</div><div><b>'.$h($ti).'</b><p>'.$h($ds).'</p></div></div>'; } ?></div>
  <div class="tip rv"><b>TIP</b><span><?php echo $tx($d['proc_tip']) ?></span></div>
</div></section>

<section class="sec cs" id="cases"><div class="w">
  <span class="eye rv">ALL INDUSTRIES</span>
  <h2 class="h2 rv d1">업종 상관없이 <em>다 됩니다</em></h2>
  <p class="lead rv d2"><?php echo $tx($d['cases_sub']) ?></p>
  <div class="cg"><?php $i = 0; foreach ($lines($d['cases']) as $ln) { list($ic, $nm, $tg, $from, $body, $foot) = $cols($ln, 6); $i++;
    echo '<div class="cc rv d'.(($i - 1) % 3 + 1).'"><div class="hd"><i>'.$h($ic).'</i><b>'.$h($nm).'</b></div><div class="tgt"><span>TARGETING</span><ul>'
      .implode('', array_map(function ($x) use ($h) { return '<li>'.$h(trim($x)).'</li>'; }, array_filter(explode(';', $tg), function ($x) { return trim($x) !== ''; })))
      .'</ul></div><div class="pw">'.$phone($bubble($from, $body, $foot)).'</div></div>'; } ?></div>
</div></section>

<section class="sec" id="partners"><div class="w">
  <span class="eye rv">PARTNERS</span>
  <h2 class="h2 rv d1"><?php echo $tx($d['pt_title']) ?></h2>
  <div class="ptk rv d2"><?php foreach ($lines($d['pt_kpi']) as $ln) { list($n, $ds) = $cols($ln, 2); echo '<div><b>'.$h($n).'</b><span>'.$h($ds).'</span></div>'; } ?></div>
  <div class="plg rv d2"><?php foreach ($lines($d['pt_logos']) as $ln) { list($nm, $fn) = $cols($ln, 2); // [v521] 로고 모음
      $img = $fn !== '' ? (preg_match('#^https?://#i', $fn) ? $fn : G5_URL.'/data/mklms/'.rawurlencode(basename($fn))) : '';
      echo '<span>'.($img !== '' ? '<img src="'.$h($img).'" alt="'.$h($nm).'" loading="lazy">' : '<b>'.$h($nm).'</b>').'</span>'; } ?></div>
  <p class="ptn rv">🔒 <?php echo $h($d['pt_note']) ?></p>
</div></section>

<section class="sec ap" id="apply" style="background:#fff"><div class="w">
  <div class="apl">
    <span class="eye rv">CONTACT</span>
    <h2 class="h2 rv d1"><?php echo $tx($d['form_title']) ?></h2>
    <p class="lead rv d2"><?php echo $tx($d['form_sub']) ?></p>
    <ul class="rv d3"><?php foreach ($lines($d['form_points']) as $t) echo '<li>'.$h($t).'</li>'; ?></ul>
    <?php if ($teld) echo '<a class="telbox rv d4" href="tel:'.$h($teld).'"><i>📞</i><div><span>바로 전화 상담</span><b>'.$h($tel).'</b></div></a>'; ?>
  </div>
  <form class="fm rv d2" id="lf" novalidate>
    <h3>📨 LMS 타겟문자 예약</h3><p>원하는 광고 상품을 골라 주세요 (여러 개 가능)</p>
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
    <div class="fr"><div class="fl"><b>업체명 · 현장명 <i>*</i></b><input name="co" maxlength="60" placeholder="예) ○○필라테스 · ○○ 더퍼스트"></div>
      <div class="fl"><b>업종</b><select name="biz"><option value="">골라 주세요</option><?php foreach (array('분양 · 부동산', '병원 · 의원', '음식점 · 카페', '자동차', '학원 · 교육', '금융 · 보험', '뷰티 · 피트니스', '쇼핑 · 유통', '기타') as $o) echo '<option>'.$h($o).'</option>'; ?></select></div></div>
    <div class="fl"><b>광고 상품 <i>*</i></b><div class="prd"><?php foreach ($lines($d['products']) as $pn) echo '<label><input type="checkbox" name="prod[]" value="'.$h($pn).'"><span>'.$h($pn).'</span></label>'; ?></div></div>
    <div class="fr"><div class="fl"><b>담당자명 <i>*</i></b><input name="nm" maxlength="30" placeholder="홍길동"></div>
      <div class="fl"><b>연락처 <i>*</i></b><input name="hp" inputmode="tel" maxlength="20" placeholder="010-0000-0000"></div></div>
    <div class="fl"><b>문의 내용</b><textarea name="memo" maxlength="300" placeholder="원하는 지역 · 나이대 · 발송 날짜 등 (선택)"></textarea></div>
    <label class="agr"><input type="checkbox" name="agree" value="1"> 개인정보 수집 · 이용에 동의해요 (필수)<a href="#" id="agv">자세히</a></label>
    <div class="agbox" id="agb">■ 수집 목적 : 상담 신청 접수 · 연락<br>■ 수집 항목 : 업체명, 업종, 광고 상품, 담당자명, 연락처, 문의 내용<br>■ 보유 기간 : 상담 목적을 이룰 때까지 (법령에 따라 보관해야 하는 경우는 그 기간)<br>* 동의하지 않을 수 있지만, 그러면 상담 신청을 할 수 없어요.</div>
    <button type="submit" class="btn btn-y">💰 상담 신청하기</button>
    <div class="fmsg" id="lmsg"></div>
  </form>
</div></section>

<section class="endb"><div class="w"><div class="in rv">
  <h2><?php echo $tx($d['end_title']) ?></h2>
  <p><?php echo $tx($d['end_sub']) ?></p>
  <div class="hbtn"><?php if ($teld) echo '<a class="btn btn-y" href="tel:'.$h($teld).'">📞 '.$h($tel).'</a>'; ?><a class="btn btn-o" href="#apply">상담 신청</a></div>
</div></div></section>

<footer class="ft"><div class="w">
  <div><div class="lg"><?php echo $h($d['ft_title']) ?></div><p><?php echo implode('<br>', array_map($h, $lines($d['footer']))) ?></p><small><?php echo preg_replace('/codiya\.kr/u', '<a href="https://codiya.kr/" style="color:inherit;text-decoration:underline">codiya.kr</a>', $h($d['ft_copy']), 1) /* [v409] */ ?></small><?php if ($is_sa) echo '<button type="button" class="ft-ed" onclick="document.getElementById(\'adm\').classList.add(\'on\');var t=document.querySelector(\'[name=&quot;f[ft_title]&quot;]\');if(t){t.scrollIntoView({block:\'center\'});t.focus();}">✏️ 맨 아래 수정</button>'; ?></div><?php /* [v406] */ ?>
</div></footer>

<div class="bar" id="bar"><?php if ($teld) echo '<a class="t" href="tel:'.$h($teld).'">📞 '.$h($tel).'</a>'; ?><a class="a" href="#apply">상담 신청</a></div>

<?php if ($is_sa) { ?>
<button type="button" class="adm-b" onclick="document.getElementById('adm').classList.add('on')">✏️ 수정</button>
<div class="adm" id="adm" onclick="if(event.target===this)this.classList.remove('on')">
<form method="post" action="<?php echo $h($page) ?>" enctype="multipart/form-data">
  <input type="hidden" name="cd_lmsp_save" value="1"><input type="hidden" name="tk" value="<?php echo $h($_SESSION['cd_lmsp_tk']) ?>">
  <h3>✏️ LMS 타겟문자 페이지 수정</h3>
  <p class="hl">칸을 고치고 저장하면 바로 바뀌어요 · <b>**글자**</b> = 강조 · 칸을 비우면 처음 글로 돌아가요 · 최고관리자에게만 보여요</p>
  <?php foreach ($labels as $k => $lb) echo '<label><b>'.$h($lb[0]).'</b><textarea name="f['.$k.']" rows="'.($lb[1] + 1).'">'.$h($d[$k]).'</textarea></label>'; ?>
  <label><b>제휴 채널 (## 묶음 이름 · 한 줄에 하나 · 로고는 이름|파일명) — 단지마커 페이지 LMS 칸과 같이 바뀌어요</b><textarea name="partners" rows="12"><?php echo $h($partners) ?></textarea></label>
  <label><b>로고 사진 올리기 (여러 장 · 5MB 이하)</b><input type="file" name="imgs[]" accept="image/*" multiple></label>
  <div class="lib"><?php foreach (glob(G5_DATA_PATH.'/mklms/*.{jpg,png,gif,webp}', GLOB_BRACE) ?: array() as $p) { $n = basename($p); echo '<span><img src="'.$h(G5_URL.'/data/mklms/'.rawurlencode($n)).'" alt="">'.$h($n).'</span>'; } ?></div>
  <div class="ab"><button type="button" class="cl" onclick="document.getElementById('adm').classList.remove('on')">닫기</button><button type="submit" name="reset" value="1" class="rs" onclick="return confirm('글을 모두 처음 글로 되돌릴까요?')">처음 글로</button><button type="submit" class="sv">💾 저장</button></div>
</form></div>
<?php } ?>

<script>
(function(){
  // 나타나기
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target);}});},{threshold:.12});
  document.querySelectorAll('.rv').forEach(function(el){io.observe(el);});
  // 숫자 올라가기
  var cio=new IntersectionObserver(function(es){es.forEach(function(e){if(!e.isIntersecting)return;cio.unobserve(e.target);var el=e.target,t=el.getAttribute('data-n'),v=parseFloat(String(t).replace(/,/g,''));if(isNaN(v))return;var dec=(String(t).split('.')[1]||'').length,s=null;
    function f(ts){if(!s)s=ts;var p=Math.min(1,(ts-s)/1400),q=1-Math.pow(1-p,3);el.textContent=(v*q).toFixed(dec).replace(/\B(?=(\d{3})+(?!\d))/g,dec?'':',');if(p<1)requestAnimationFrame(f);else el.textContent=t;}requestAnimationFrame(f);});},{threshold:.5});
  document.querySelectorAll('.cnum').forEach(function(el){cio.observe(el);});
  // 아래 띠
  var bar=document.getElementById('bar'),ap=document.getElementById('apply');
  function sb(){var r=ap.getBoundingClientRect();bar.classList.toggle('on',window.scrollY>500&&!(r.top<window.innerHeight&&r.bottom>0));}
  window.addEventListener('scroll',sb,{passive:true});sb();
  var f=document.getElementById('lf'),msg=document.getElementById('lmsg'); // [v521] 금액 계산 빼고 상품 고르기
  document.getElementById('agv').onclick=function(e){e.preventDefault();var b=document.getElementById('agb');b.style.display=b.style.display==='block'?'none':'block';};
  var busy=false;
  f.addEventListener('submit',function(e){e.preventDefault();if(busy)return;
    var g=function(n){var x=f.querySelector('[name='+n+']');return x?x.value.trim():'';};
    var err=function(t,el){msg.className='fmsg no';msg.textContent=t;if(el)el.focus();return false;};
    if(!g('co'))return err('업체명(현장명)을 넣어 주세요',f.querySelector('[name=co]'));
    if(!f.querySelector('[name="prod[]"]:checked'))return err('광고 상품을 하나 이상 골라 주세요');
    if(!g('nm'))return err('담당자명을 넣어 주세요',f.querySelector('[name=nm]'));
    if(!/^0\d{8,10}$/.test(g('hp').replace(/\D/g,'')))return err('연락처를 정확히 넣어 주세요',f.querySelector('[name=hp]'));
    if(!f.querySelector('[name=agree]').checked)return err('개인정보 수집 · 이용에 동의해 주세요');
    busy=true;msg.className='fmsg';msg.textContent='보내는 중…';
    var fd=new FormData(f);fd.append('cd_lmsp_lead','1');
    fetch(location.pathname,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();}).then(function(j){busy=false;msg.className='fmsg '+(j.ok?'ok':'no');msg.textContent=(j.ok?'✅ ':'')+j.msg;if(j.ok){f.reset();}}).catch(function(){busy=false;err('잠시 후 다시 시도해 주세요');});
  });
})();
</script>
</body>
</html>
