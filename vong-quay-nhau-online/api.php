<?php
/* Vòng Quay Nhậu – API (PHP 7.2+, không cần database) */
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
require __DIR__ . '/config.php';

define('DATA_DIR', __DIR__ . '/data');
define('UP_DIR', __DIR__ . '/uploads');
define('STATE_FILE', DATA_DIR . '/state.php');
define('REV_FILE', DATA_DIR . '/rev.txt');
define('GUARD', "<?php exit; ?>\n");

class Fail extends Exception {}

function out($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function fail($m, $c = 400) { http_response_code($c); out(['ok' => false, 'error' => $m]); }
function ms() { return (int) round(microtime(true) * 1000); }
function rid($n = 6) { return bin2hex(random_bytes($n)); }
function cut($s, $n) {
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $s);
    if ($s === null) return '';
    if (function_exists('mb_substr')) return mb_substr($s, 0, $n, 'UTF-8');
    return preg_match('/^.{0,' . (int) $n . '}/us', $s, $m) ? $m[0] : '';
}
function cleanName($s) { return cut(trim(preg_replace('/\s+/u', ' ', (string) $s) ?? ''), 30); }
function lower($s) { return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s); }

/* ---------- storage ---------- */
function protectDir($dir, $deny) {
    if (!is_file("$dir/index.html")) @file_put_contents("$dir/index.html", '');
    if (!is_file("$dir/.htaccess")) {
        $rule = $deny
            ? "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n"
            : "<FilesMatch \"\\.(?i:php\\d?|phtml|phar|pl|py|cgi|sh|html?|svg)$\">\n  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n</FilesMatch>\n";
        @file_put_contents("$dir/.htaccess", $rule);
    }
}
function ensureDirs() {
    foreach ([DATA_DIR => true, UP_DIR => false] as $d => $deny) {
        if (!is_dir($d) && !@mkdir($d, 0755, true)) fail('Không tạo được thư mục "' . basename($d) . '". Hãy tạo thủ công và cấp quyền ghi (755/775).', 500);
        if (!is_writable($d)) fail('Thư mục "' . basename($d) . '" chưa có quyền ghi (chmod 755 hoặc 775).', 500);
        protectDir($d, $deny);
    }
}
function defaultPrizes() {
    $L = [
        ['🍺', '1/2 ly', 'Uống nửa ly', 6, ''],
        ['🍻', '1 ly', 'Cạn 1 ly – 100%!', 5, ''],
        ['💯', 'Cạn 2 ly', 'Liên hoàn 2 ly', 1, ''],
        ['🆘', 'Nhờ trợ giúp', 'Chọn 1 người uống chung, mỗi người 1/2 ly', 3, 'pick'],
        ['👉', 'Chỉ định người uống', 'Bạn chọn 1 người uống thay 1 ly', 3, 'pick'],
        ['🥂', 'Cả bàn cùng dzô', 'Tất cả cùng nâng ly 1/2 ly', 2, ''],
        ['⬅️', 'Người bên trái uống', '1/2 ly cho người ngồi bên trái', 2, ''],
        ['➡️', 'Người bên phải uống', '1/2 ly cho người ngồi bên phải', 2, ''],
        ['🔙', 'Người quay trước uống', 'Người trúng lượt trước uống 1/2 ly', 2, 'prev'],
        ['🛡️', 'Miễn uống', 'Số đỏ! Qua lượt an toàn', 2, ''],
        ['🔁', 'Quay lại', 'Quay thêm 1 lần nữa', 1, 'again'],
        ['✖️', 'Nhân đôi', 'Lượt sau của bạn x2 số ly', 1, ''],
        ['🤝', 'Uống giao bôi', 'Chọn 1 người khoác tay uống chung', 1, 'pick'],
        ['✊', 'Oẳn tù tì', 'Chọn đối thủ, ai thua uống 1 ly', 2, 'pick'],
        ['🎤', 'Hát 1 đoạn', 'Không hát được thì uống 1 ly', 1, ''],
        ['🗣️', 'Phát biểu chúc mừng', 'Chúc 1 câu thật hay, cả bàn uống theo', 1, ''],
        ['🤫', 'Sự thật', 'Trả lời 1 câu hỏi của cả bàn hoặc uống 1 ly', 1, ''],
        ['👑', 'Vua 1 phút', 'Chọn 1 người phải làm theo lệnh của bạn', 1, 'pick'],
        ['🤳', 'Selfie tập thể', 'Chụp 1 tấm thật lầy, người cuối vào hình uống', 1, ''],
    ];
    $o = [];
    foreach ($L as $i => $z) $o[] = ['id' => 'z' . $i, 'e' => $z[0], 't' => $z[1], 'd' => $z[2], 'w' => $z[3], 'a' => $z[4]];
    return $o;
}
function defaults() {
    return ['rev' => 0, 'title' => 'VÒNG QUAY NHẬU',
        'settings' => ['autoApprove' => false, 'fair' => true, 'dur' => 5, 'confetti' => true, 'selfSpin' => true, 'mode' => 'random'],
        'players' => [], 'gallery' => [], 'prizes' => defaultPrizes(), 'bag' => [], 'history' => [], 'spin' => null];
}
function decodeState($s) {
    if (strpos($s, GUARD) === 0) $s = substr($s, strlen(GUARD));
    $d = json_decode($s, true);
    if (!is_array($d)) return defaults();
    $d = array_merge(defaults(), $d);
    $d['settings'] = array_merge(defaults()['settings'], (array) $d['settings']);
    return $d;
}
function readState() {
    if (!is_file(STATE_FILE)) return defaults();
    $h = fopen(STATE_FILE, 'r');
    flock($h, LOCK_SH);
    $s = stream_get_contents($h);
    flock($h, LOCK_UN); fclose($h);
    return decodeState($s);
}
/** Khóa file, cho $fn sửa state, ghi lại. Trả về [state, kết quả của $fn]. */
function mutate($fn) {
    $h = fopen(STATE_FILE, 'c+');
    if (!$h) fail('Không ghi được dữ liệu', 500);
    flock($h, LOCK_EX);
    try {
        $d = decodeState(stream_get_contents($h));
        $r = $fn($d);
        $d['rev'] = (int) $d['rev'] + 1;
        ftruncate($h, 0); rewind($h);
        fwrite($h, GUARD . json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fflush($h);
        @file_put_contents(REV_FILE, (string) $d['rev']);
    } catch (Fail $e) {
        flock($h, LOCK_UN); fclose($h);
        fail($e->getMessage());
    }
    flock($h, LOCK_UN); fclose($h);
    return [$d, $r];
}

/* ---------- auth ---------- */
$CSRF = '';
function startSess() {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('vqnadm');
    session_start();
}
function admin() {
    static $r = null; global $CSRF;
    if ($r !== null) return $r;
    $r = false;
    if (!empty($_COOKIE['vqnadm'])) {
        startSess();
        if (!empty($_SESSION['adm'])) { $r = true; $CSRF = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : ''; }
        session_write_close();
    }
    return $r;
}
function needAdmin() {
    global $CSRF;
    if (!admin()) fail('Cần đăng nhập admin', 401);
    $h = isset($_SERVER['HTTP_X_CSRF']) ? $_SERVER['HTTP_X_CSRF'] : '';
    if ($CSRF === '' || !hash_equals($CSRF, $h)) fail('Phiên làm việc hết hạn, hãy tải lại trang', 403);
}
function post() { if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Sai phương thức', 405); }

/* ---------- images ---------- */
function saveImage($data) {
    if (!is_string($data) || !preg_match('#^data:image/(jpeg|png|webp|gif);base64,#', $data)) fail('Ảnh không hợp lệ');
    $bin = base64_decode(substr($data, strpos($data, ',') + 1), true);
    if ($bin === false || strlen($bin) > 5 * 1024 * 1024) fail('Ảnh quá lớn hoặc bị lỗi');
    $info = @getimagesizefromstring($bin);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) $types[IMAGETYPE_WEBP] = 'webp';
    if (!$info || !isset($types[$info[2]])) fail('File tải lên không phải ảnh');
    if ($info[0] * $info[1] > 40000000) fail('Ảnh quá lớn');
    if (function_exists('imagecreatefromstring') && ($im = @imagecreatefromstring($bin))) {
        $w = imagesx($im); $h = imagesy($im); $s = min($w, $h); $sz = min(480, $s);
        $dst = imagecreatetruecolor($sz, $sz);
        imagecopyresampled($dst, $im, 0, 0, (int) (($w - $s) / 2), (int) (($h - $s) / 2), $sz, $sz, $s, $s);
        $name = rid(8) . '.jpg';
        imagejpeg($dst, UP_DIR . '/' . $name, 85);
        imagedestroy($im); imagedestroy($dst);
    } else {
        $name = rid(8) . '.' . $types[$info[2]];
        file_put_contents(UP_DIR . '/' . $name, $bin);
    }
    return 'uploads/' . $name;
}
function delUpload($url) {
    if (!is_string($url) || strpos($url, 'uploads/') !== 0) return;
    $f = UP_DIR . '/' . basename($url);
    if (is_file($f)) @unlink($f);
}

/* ---------- helpers ---------- */
function findIdx($list, $id) { foreach ($list as $i => $x) if ($x['id'] === $id) return $i; return -1; }
function meIdx($d, $th) { if (!$th) return -1; foreach ($d['players'] as $i => $p) if (hash_equals($p['th'], $th)) return $i; return -1; }
function gidClaimedBy($d, $gid, $exceptIdx = -1) {
    foreach ($d['players'] as $i => $p) if ($i !== $exceptIdx && !empty($p['gid']) && $p['gid'] === $gid) return $p['name'];
    return null;
}
function nameTaken($d, $name, $exceptIdx = -1) {
    foreach ($d['players'] as $i => $p) if ($i !== $exceptIdx && lower($p['name']) === lower($name)) return true;
    return false;
}
function removePlayer(&$d, $i) {
    $p = $d['players'][$i];
    if (!empty($p['own'])) delUpload($p['img']);
    array_splice($d['players'], $i, 1);
    $d['bag'] = array_values(array_diff($d['bag'], [$p['id']]));
}
function addToBag(&$d, $id) { if ($d['settings']['fair'] && $d['bag'] && !in_array($id, $d['bag'], true)) $d['bag'][] = $id; }

function pub($d, $th) {
    global $CSRF;
    $ok = []; $me = null; $claimed = [];
    foreach ($d['players'] as $p) {
        if ($p['status'] === 'ok') $ok[] = ['id' => $p['id'], 'name' => $p['name'], 'img' => $p['img']];
        if ($th && hash_equals($p['th'], $th)) $me = ['id' => $p['id'], 'name' => $p['name'], 'img' => $p['img'], 'status' => $p['status']];
        if (!empty($p['gid'])) $claimed[$p['gid']] = $p['name'];
    }
    $free = [];
    foreach ($d['gallery'] as $g) if (!isset($claimed[$g['id']])) $free[] = ['id' => $g['id'], 'url' => $g['url']];
    $s = $d['settings'];
    $o = ['ok' => true, 'rev' => $d['rev'], 'now' => ms(), 'title' => $d['title'],
        'settings' => ['dur' => $s['dur'], 'fair' => $s['fair'], 'confetti' => $s['confetti'], 'selfSpin' => $s['selfSpin'], 'mode' => $s['mode']],
        'players' => $ok, 'prizes' => $d['prizes'], 'spin' => $d['spin'], 'bag' => $d['bag'],
        'history' => array_slice($d['history'], 0, 60), 'gallery' => $free, 'me' => $me];
    if (admin()) {
        $all = []; $gal = [];
        foreach ($d['players'] as $p) $all[] = ['id' => $p['id'], 'name' => $p['name'], 'img' => $p['img'], 'status' => $p['status'], 'joined' => $p['joined']];
        foreach ($d['gallery'] as $g) $gal[] = ['id' => $g['id'], 'url' => $g['url'], 'by' => isset($claimed[$g['id']]) ? $claimed[$g['id']] : null];
        $o['history'] = array_slice($d['history'], 0, 300);
        $o['admin'] = ['csrf' => $CSRF, 'players' => $all, 'gallery' => $gal, 'settings' => $s,
            'weakPass' => in_array(ADMIN_PASS, ['doimatkhau', 'admin', 'admin123', '123456', '12345678'], true)];
    }
    return $o;
}

/* ---------- router ---------- */
ensureDirs();
$a = isset($_GET['a']) ? $_GET['a'] : 'state';
$tok = isset($_SERVER['HTTP_X_TOKEN']) ? (string) $_SERVER['HTTP_X_TOKEN'] : '';
$th = preg_match('/^[a-f0-9]{32}$/', $tok) ? hash('sha256', $tok) : '';
if ((int) (isset($_SERVER['CONTENT_LENGTH']) ? $_SERVER['CONTENT_LENGTH'] : 0) > 8 * 1024 * 1024) fail('Dữ liệu quá lớn');
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = [];

switch ($a) {

case 'state':
    if (!empty($_GET['rev'])) {
        $r = @file_get_contents(REV_FILE);
        if ($r !== false && trim($r) === (string) (int) $_GET['rev']) out(['ok' => true, 'same' => true, 'now' => ms()]);
    }
    out(pub(readState(), $th));

case 'join':
    post();
    $name = cleanName(isset($in['name']) ? $in['name'] : '');
    if ($name === '') fail('Hãy nhập tên của bạn');
    $gid = isset($in['gid']) ? (string) $in['gid'] : '';
    $img = isset($in['image']) ? $in['image'] : '';
    if ($gid === '' && !$img) fail('Hãy chọn hoặc tải ảnh của bạn');
    $url = $img ? saveImage($img) : '';
    $newTok = rid(16);
    list($d, $res) = mutate(function (&$d) use ($name, $gid, $url, $th, $tok, $newTok) {
        $i = meIdx($d, $th);
        if ($i >= 0 && $d['players'][$i]['status'] === 'ok') throw new Fail('Bạn đã được duyệt rồi');
        if ($i < 0 && count($d['players']) >= MAX_PLAYERS) throw new Fail('Phòng đã đầy');
        if (nameTaken($d, $name, $i)) throw new Fail('Tên này đã có người dùng, thêm ký tự để phân biệt nhé');
        $imgUrl = $url;
        if ($gid !== '') {
            $g = findIdx($d['gallery'], $gid);
            if ($g < 0) throw new Fail('Ảnh không còn tồn tại, hãy chọn ảnh khác');
            if (gidClaimedBy($d, $gid, $i) !== null) throw new Fail('Ảnh này vừa có người chọn, hãy chọn ảnh khác');
            $imgUrl = $d['gallery'][$g]['url'];
        }
        $auto = !empty($d['settings']['autoApprove']);
        if ($i >= 0) {
            $p = &$d['players'][$i];
            if (!empty($p['own']) && $p['img'] !== $imgUrl) delUpload($p['img']);
            $p['name'] = $name; $p['img'] = $imgUrl; $p['gid'] = $gid; $p['own'] = $url !== '';
            if ($auto) { $p['status'] = 'ok'; addToBag($d, $p['id']); }
            return $tok;
        }
        $id = rid(4);
        $d['players'][] = ['id' => $id, 'name' => $name, 'img' => $imgUrl, 'gid' => $gid, 'own' => $url !== '',
            'th' => hash('sha256', $newTok), 'status' => $auto ? 'ok' : 'pending', 'joined' => time()];
        if ($auto) addToBag($d, $id);
        return $newTok;
    });
    out(['ok' => true, 'token' => $res, 'state' => pub($d, hash('sha256', $res))]);

case 'leave':
    post();
    list($d) = mutate(function (&$d) use ($th) { $i = meIdx($d, $th); if ($i >= 0) removePlayer($d, $i); });
    out(['ok' => true]);

case 'pick':
    post();
    $target = isset($in['targetId']) ? (string) $in['targetId'] : '';
    $isAdm = !empty($_SERVER["HTTP_X_CSRF"]) && admin(); // trang người chơi không gửi CSRF → luôn xử lý như người chơi
    if ($isAdm) needAdmin();
    list($d) = mutate(function (&$d) use ($target, $th, $isAdm) {
        $sp = $d['spin'];
        if (!$sp || $sp['prize']['a'] !== 'pick') throw new Fail('Lượt này không cần chọn người');
        if (!empty($sp['targetId'])) throw new Fail('Đã chọn người rồi');
        $i = meIdx($d, $th);
        if (!$isAdm && ($i < 0 || $d['players'][$i]['id'] !== $sp['pid'])) throw new Fail('Chỉ người trúng mới được chọn');
        $t = findIdx($d['players'], $target);
        if ($t < 0 || $d['players'][$t]['status'] !== 'ok' || $target === $sp['pid']) throw new Fail('Người được chọn không hợp lệ');
        $d['spin']['target'] = $d['players'][$t]['name'];
        $d['spin']['targetId'] = $target;
        foreach ($d['history'] as &$h) if ($h['sid'] === $sp['id']) { $h['target'] = $d['spin']['target']; $h['targetId'] = $target; break; }
    });
    out(['ok' => true, 'state' => pub($d, $th)]);

/* ----- admin ----- */
case 'login':
    post();
    $pass = isset($in['pass']) ? (string) $in['pass'] : '';
    if (!hash_equals((string) ADMIN_PASS, $pass)) { sleep(1); fail('Sai mật khẩu', 401); }
    startSess();
    session_regenerate_id(true);
    $_SESSION['adm'] = 1;
    $_SESSION['csrf'] = rid(16);
    session_write_close();
    out(['ok' => true]);

case 'logout':
    if (!empty($_COOKIE['vqnadm'])) { startSess(); $_SESSION = []; session_destroy(); }
    setcookie('vqnadm', '', time() - 3600, '/');
    out(['ok' => true]);

case 'approve':
case 'approveAll':
    post(); needAdmin();
    $id = isset($in['id']) ? (string) $in['id'] : '';
    list($d) = mutate(function (&$d) use ($id, $a) {
        foreach ($d['players'] as &$p) if ($p['status'] === 'pending' && ($a === 'approveAll' || $p['id'] === $id)) { $p['status'] = 'ok'; addToBag($d, $p['id']); }
    });
    out(pub($d, $th));

case 'remove':
    post(); needAdmin();
    $id = isset($in['id']) ? (string) $in['id'] : '';
    list($d) = mutate(function (&$d) use ($id) { $i = findIdx($d['players'], $id); if ($i >= 0) removePlayer($d, $i); });
    out(pub($d, $th));

case 'addPlayer':
    post(); needAdmin();
    $name = cleanName(isset($in['name']) ? $in['name'] : '');
    if ($name === '') fail('Nhập tên người chơi');
    $gid = isset($in['gid']) ? (string) $in['gid'] : '';
    $url = !empty($in['image']) ? saveImage($in['image']) : '';
    list($d) = mutate(function (&$d) use ($name, $gid, $url) {
        if (count($d['players']) >= MAX_PLAYERS) throw new Fail('Phòng đã đầy');
        if (nameTaken($d, $name)) throw new Fail('Tên đã tồn tại');
        $img = $url;
        if ($gid !== '') {
            $g = findIdx($d['gallery'], $gid);
            if ($g < 0 || gidClaimedBy($d, $gid) !== null) throw new Fail('Ảnh không còn trống');
            $img = $d['gallery'][$g]['url'];
        }
        $id = rid(4);
        $d['players'][] = ['id' => $id, 'name' => $name, 'img' => $img, 'gid' => $gid, 'own' => $url !== '',
            'th' => hash('sha256', rid(16)), 'status' => 'ok', 'joined' => time()];
        addToBag($d, $id);
    });
    out(pub($d, $th));

case 'galleryAdd':
    post(); needAdmin();
    $url = saveImage(isset($in['image']) ? $in['image'] : '');
    list($d) = mutate(function (&$d) use ($url) {
        if (count($d['gallery']) >= MAX_GALLERY) { delUpload($url); throw new Fail('Kho ảnh đã đầy'); }
        $d['gallery'][] = ['id' => rid(4), 'url' => $url];
    });
    out(['ok' => true]);

case 'galleryDel':
    post(); needAdmin();
    $id = isset($in['id']) ? (string) $in['id'] : '';
    list($d) = mutate(function (&$d) use ($id) {
        $i = findIdx($d['gallery'], $id);
        if ($i < 0) return;
        if (gidClaimedBy($d, $id) !== null) throw new Fail('Ảnh đang có người dùng, hãy xóa người chơi đó trước');
        delUpload($d['gallery'][$i]['url']);
        array_splice($d['gallery'], $i, 1);
    });
    out(pub($d, $th));

case 'savePrizes':
    post(); needAdmin();
    $list = isset($in['prizes']) && is_array($in['prizes']) ? array_slice($in['prizes'], 0, 60) : [];
    $clean = [];
    foreach ($list as $z) {
        if (!is_array($z)) continue;
        $t = cut(trim(isset($z['t']) ? $z['t'] : ''), 40);
        if ($t === '') continue;
        $zid = isset($z['id']) && preg_match('/^[a-z0-9]{1,20}$/', $z['id']) ? $z['id'] : rid(4);
        $act = isset($z['a']) && in_array($z['a'], ['', 'pick', 'again', 'prev'], true) ? $z['a'] : '';
        $clean[] = ['id' => $zid, 'e' => cut(trim(isset($z['e']) ? $z['e'] : ''), 8) ?: '🎉', 't' => $t,
            'd' => cut(trim(isset($z['d']) ? $z['d'] : ''), 120), 'w' => max(0, min(100, (int) (isset($z['w']) ? $z['w'] : 1))), 'a' => $act];
    }
    if (!$clean) fail('Cần ít nhất 1 mục thưởng');
    list($d) = mutate(function (&$d) use ($clean) { $d['prizes'] = $clean; });
    out(pub($d, $th));

case 'resetPrizes':
    post(); needAdmin();
    list($d) = mutate(function (&$d) { $d['prizes'] = defaultPrizes(); });
    out(pub($d, $th));

case 'saveSettings':
    post(); needAdmin();
    list($d) = mutate(function (&$d) use ($in) {
        if (isset($in['title'])) $d['title'] = cut(trim($in['title']), 40) ?: 'VÒNG QUAY NHẬU';
        $s = &$d['settings'];
        foreach (['autoApprove', 'fair', 'confetti', 'selfSpin'] as $k) if (isset($in[$k])) $s[$k] = (bool) $in[$k];
        if (isset($in['dur'])) $s['dur'] = max(2, min(12, round((float) $in['dur'] * 2) / 2));
        if (isset($in['mode']) && in_array($in['mode'], ['random', 'others', 'self'], true)) $s['mode'] = $in['mode'];
        if (!$s['fair']) $d['bag'] = [];
    });
    out(pub($d, $th));

case 'spin':
    post();
    $isAdm = !empty($_SERVER["HTTP_X_CSRF"]) && admin(); // trang người chơi không gửi CSRF → luôn xử lý như người chơi
    if ($isAdm) needAdmin(); elseif (!$th) fail('Bạn chưa tham gia phòng', 401);
    list($d) = mutate(function (&$d) use ($isAdm, $th) {
        $now = ms();
        $self = null;
        if (!$isAdm) {
            if (empty($d['settings']['selfSpin'])) throw new Fail('Admin đang tắt chế độ tự quay');
            $i = meIdx($d, $th);
            if ($i < 0 || $d['players'][$i]['status'] !== 'ok') throw new Fail('Bạn chưa được duyệt');
            $self = $d['players'][$i]['id'];
            $h0 = $d['history'] ? $d['history'][0] : null;
            if ($h0 && isset($h0['byId']) && $h0['byId'] === $self && (!isset($h0['a']) || $h0['a'] !== 'again')) throw new Fail('Bạn vừa quay rồi, nhường người khác nhé 😄');
        }
        if ($d['spin'] && $now < $d['spin']['at'] + $d['spin']['dur']) throw new Fail('Đang quay, chờ chút...');
        $ok = [];
        foreach ($d['players'] as $p) if ($p['status'] === 'ok') $ok[$p['id']] = $p;
        if (!$ok) throw new Fail('Chưa có người chơi nào được duyệt');
        $zs = array_values(array_filter($d['prizes'], function ($z) { return $z['w'] > 0; }));
        if (!$zs) throw new Fail('Chưa có mục thưởng nào');
        $mode = $d['settings']['mode'];
        $last = $d['history'] ? $d['history'][0]['pid'] : null;
        $isSelf = $self !== null && $mode === 'self';
        if ($isSelf) {
            $pid = $self;
            $d['bag'] = array_values(array_diff($d['bag'], [$self]));
        } else {
            // chế độ "loại người quay": người bấm quay không nằm trong danh sách random
            $ids = array_keys($ok);
            if ($self !== null && $mode === 'others') {
                $ids = array_values(array_diff($ids, [$self]));
                if (!$ids) throw new Fail('Cần ít nhất 2 người chơi để quay cho người khác');
            }
            if ($d['settings']['fair']) {
                $d['bag'] = array_values(array_filter($d['bag'], function ($i) use ($ok) { return isset($ok[$i]); }));
                $cand = array_values(array_intersect($d['bag'], $ids));
                if (!$cand) {
                    $d['bag'] = array_keys($ok); shuffle($d['bag']);
                    if (count($d['bag']) > 1 && $d['bag'][0] === $last) $d['bag'][] = array_shift($d['bag']);
                    $cand = array_values(array_intersect($d['bag'], $ids));
                }
                $pid = $cand[0];
                $d['bag'] = array_values(array_diff($d['bag'], [$pid]));
            } else {
                $pool = count($ids) > 1 ? array_values(array_diff($ids, [$last])) : $ids;
                $pid = $pool[random_int(0, count($pool) - 1)];
            }
        }
        $byName = $self !== null ? $ok[$self]['name'] : 'Admin';
        $sum = 0; foreach ($zs as $z) $sum += $z['w'];
        $r = random_int(1, $sum); $prize = $zs[0];
        foreach ($zs as $z) { $r -= $z['w']; if ($r <= 0) { $prize = $z; break; } }
        $p = $ok[$pid];
        $sp = ['id' => rid(5), 'pid' => $pid, 'pname' => $p['name'], 'pimg' => $p['img'],
            'prize' => ['e' => $prize['e'], 't' => $prize['t'], 'd' => $prize['d'], 'a' => $prize['a']],
            'at' => $now + 1500, 'dur' => (int) ($d['settings']['dur'] * 1000), 'target' => null, 'targetId' => null, 'self' => $isSelf, 'by' => $byName];
        if ($prize['a'] === 'prev' && $d['history'] && $d['history'][0]['pid'] !== $pid) {
            $sp['target'] = $d['history'][0]['name']; $sp['targetId'] = $d['history'][0]['pid'];
        }
        $d['spin'] = $sp;
        array_unshift($d['history'], ['sid' => $sp['id'], 'pid' => $pid, 'name' => $p['name'], 'img' => $p['img'],
            'e' => $prize['e'], 't' => $prize['t'], 'a' => $prize['a'], 'self' => $isSelf, 'by' => $byName, 'byId' => $self, 'target' => $sp['target'], 'targetId' => $sp['targetId'], 'ts' => time()]);
        $d['history'] = array_slice($d['history'], 0, 500);
    });
    out(pub($d, $th));

case 'resetBag':
    post(); needAdmin();
    list($d) = mutate(function (&$d) { $d['bag'] = []; });
    out(pub($d, $th));

case 'delHistory':
    post(); needAdmin();
    $sid = isset($in['sid']) ? (string) $in['sid'] : '';
    list($d) = mutate(function (&$d) use ($sid) {
        $d['history'] = array_values(array_filter($d['history'], function ($h) use ($sid) { return $h['sid'] !== $sid; }));
        if ($d['spin'] && $d['spin']['id'] === $sid) $d['spin'] = null;
    });
    out(pub($d, $th));

case 'editPlayer':
    post(); needAdmin();
    $id = isset($in['id']) ? (string) $in['id'] : '';
    $name = cleanName(isset($in['name']) ? $in['name'] : '');
    if ($name === '') fail('Tên không được để trống');
    $gid = isset($in['gid']) ? (string) $in['gid'] : '';
    $url = !empty($in['image']) ? saveImage($in['image']) : '';
    list($d) = mutate(function (&$d) use ($id, $name, $gid, $url) {
        $i = findIdx($d['players'], $id);
        if ($i < 0) { if ($url) delUpload($url); throw new Fail('Không tìm thấy người chơi'); }
        if (nameTaken($d, $name, $i)) { if ($url) delUpload($url); throw new Fail('Tên này đã có người dùng'); }
        $p = &$d['players'][$i];
        $img = null;
        if ($gid !== '') {
            $g = findIdx($d['gallery'], $gid);
            if ($g < 0 || gidClaimedBy($d, $gid, $i) !== null) throw new Fail('Ảnh trong kho không còn trống');
            $img = $d['gallery'][$g]['url'];
        } elseif ($url) $img = $url;
        if ($img !== null && $img !== $p['img']) {
            if (!empty($p['own'])) delUpload($p['img']);
            $p['img'] = $img; $p['gid'] = $gid; $p['own'] = $url !== '';
        }
        $p['name'] = $name;
        foreach ($d['history'] as &$h) {
            if ($h['pid'] === $id) { $h['name'] = $p['name']; $h['img'] = $p['img']; }
            if (!empty($h['targetId']) && $h['targetId'] === $id) $h['target'] = $p['name'];
        }
        unset($h);
        if ($d['spin'] && $d['spin']['pid'] === $id) { $d['spin']['pname'] = $p['name']; $d['spin']['pimg'] = $p['img']; }
        if ($d['spin'] && !empty($d['spin']['targetId']) && $d['spin']['targetId'] === $id) $d['spin']['target'] = $p['name'];
    });
    out(pub($d, $th));

case 'clearHistory':
    post(); needAdmin();
    list($d) = mutate(function (&$d) { $d['history'] = []; $d['spin'] = null; $d['bag'] = []; });
    out(pub($d, $th));

case 'resetPlayers':
    post(); needAdmin();
    list($d) = mutate(function (&$d) {
        foreach ($d['players'] as $p) if (!empty($p['own'])) delUpload($p['img']);
        $d['players'] = []; $d['bag'] = []; $d['history'] = []; $d['spin'] = null;
    });
    out(pub($d, $th));

default:
    fail('Không rõ yêu cầu', 404);
}
