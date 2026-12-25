<?php
// Lone Star TV watch tracker: event endpoint.
// Receives small JSON events from radio.html (session start, play, pause,
// video change, heartbeat, session end) and appends one JSON line per event
// to a per-day file. No IP addresses or user agents are stored; a viewer is
// identified only by a random session ID the browser generates per visit.

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '{"ok":0,"error":"method"}';
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) === 0 || strlen($raw) > 4096) {
    http_response_code(400);
    echo '{"ok":0,"error":"size"}';
    exit;
}

$d = json_decode($raw, true);
if (!is_array($d)) {
    http_response_code(400);
    echo '{"ok":0,"error":"json"}';
    exit;
}

$allowed = array('start', 'play', 'pause', 'video', 'hb', 'end');
$ev = isset($d['ev']) ? (string) $d['ev'] : '';
if (!in_array($ev, $allowed, true)) {
    http_response_code(400);
    echo '{"ok":0,"error":"event"}';
    exit;
}

$sid = isset($d['sid']) ? preg_replace('/[^A-Za-z0-9\-]/', '', (string) $d['sid']) : '';
if (strlen($sid) < 8 || strlen($sid) > 64) {
    http_response_code(400);
    echo '{"ok":0,"error":"sid"}';
    exit;
}

$vid   = isset($d['vid'])   ? substr((string) $d['vid'], 0, 80) : '';
$title = isset($d['title']) ? substr((string) $d['title'], 0, 200) : '';
$isTest = !empty($d['test']);

// Storage: prefer a folder above the web-served root so event files can
// never be downloaded. Fall back to a folder inside the site root that is
// protected by a deny-all .htaccess written on first use.
function lstv_data_dir() {
    $parent = dirname(__DIR__) . '/lstv-data';
    if (!is_dir($parent)) { @mkdir($parent, 0775, true); }
    if (is_dir($parent) && is_writable($parent)) { return $parent; }
    $local = __DIR__ . '/lstv-data';
    if (!is_dir($local)) { @mkdir($local, 0775, true); }
    $ht = $local . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Require all denied\nDeny from all\n");
    }
    return $local;
}

$dir = lstv_data_dir();
// Days are counted in Liberia time, which is UTC.
$file = $isTest ? ($dir . '/events-test.jsonl')
                : ($dir . '/events-' . gmdate('Y-m-d') . '.jsonl');

$rec = array(
    't'     => time(),
    'sid'   => $sid,
    'ev'    => $ev,
    'vid'   => $vid,
    'title' => $title,
);

$ok = @file_put_contents($file, json_encode($rec) . "\n", FILE_APPEND | LOCK_EX);
if ($ok === false) {
    http_response_code(500);
    echo '{"ok":0,"error":"write"}';
    exit;
}

echo '{"ok":1,"file":"' . basename($file) . '"}';
