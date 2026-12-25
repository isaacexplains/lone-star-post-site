<?php
// Lone Star TV watch tracker: daily stats.
// Protected by a long random key passed as ?key=... (the key lives only in
// this file's source, which the web server executes and never serves as
// text, and in Isaac's local records). Usage:
//   lstv-stats.php?key=KEY                 stats for today (Liberia time, UTC)
//   lstv-stats.php?key=KEY&date=2026-12-10 stats for that day
//   lstv-stats.php?key=KEY&date=test       the test-event file

define('LSTV_STATS_KEY', '0d5070c16b58093ccd44082c20dd59158deb7b43');

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals(LSTV_STATS_KEY, $key)) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo "Forbidden\n";
    exit;
}

$date = isset($_GET['date']) ? (string) $_GET['date'] : gmdate('Y-m-d');
if ($date !== 'test' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    header('Content-Type: text/plain');
    echo "Bad date\n";
    exit;
}

function lstv_data_dir() {
    $parent = dirname(__DIR__) . '/lstv-data';
    if (is_dir($parent)) { return $parent; }
    return __DIR__ . '/lstv-data';
}

$dir = lstv_data_dir();
$file = ($date === 'test') ? ($dir . '/events-test.jsonl')
                           : ($dir . '/events-' . $date . '.jsonl');

$sessions = array(); // sid => list of events, in arrival order
if (is_file($file)) {
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $e = json_decode($line, true);
            if (!is_array($e) || !isset($e['sid']) || !isset($e['t']) || !isset($e['ev'])) { continue; }
            $sessions[$e['sid']][] = $e;
        }
    }
}

// Watch time: walk each session in order. While a session is in the playing
// state, every gap between two events counts, capped at 75 seconds per gap
// (heartbeats arrive every 30 seconds, so a longer gap means the tab died
// or the browser was closed without an end event).
$CAP = 75;
$totalSec = 0;
$watchingSessions = 0;
$playEvents = 0;
$titleSec = array();

foreach ($sessions as $sid => $events) {
    $playing = false;
    $lastT = null;
    $curTitle = '';
    $sawPlay = false;
    foreach ($events as $e) {
        $t = (int) $e['t'];
        if ($playing && $lastT !== null) {
            $gap = $t - $lastT;
            if ($gap > 0) {
                if ($gap > $CAP) { $gap = $CAP; }
                $totalSec += $gap;
                if ($curTitle !== '') {
                    if (!isset($titleSec[$curTitle])) { $titleSec[$curTitle] = 0; }
                    $titleSec[$curTitle] += $gap;
                }
            }
        }
        switch ($e['ev']) {
            case 'video':
                if (isset($e['title']) && $e['title'] !== '') { $curTitle = (string) $e['title']; }
                break;
            case 'play':
                $playing = true;
                $sawPlay = true;
                $playEvents++;
                if (isset($e['title']) && $e['title'] !== '') { $curTitle = (string) $e['title']; }
                break;
            case 'pause':
            case 'end':
                $playing = false;
                break;
        }
        $lastT = $t;
    }
    if ($sawPlay) { $watchingSessions++; }
}

$viewers = count($sessions);
$totalMin = $totalSec / 60.0;
$avgMin = $viewers > 0 ? $totalMin / $viewers : 0;

arsort($titleSec);

header('Content-Type: text/plain');
echo "Lone Star TV watch stats\n";
echo "date: " . $date . "\n";
echo "storage: " . $dir . "\n";
echo "viewers: " . $viewers . "\n";
echo "watching_sessions: " . $watchingSessions . "\n";
echo "play_events: " . $playEvents . "\n";
echo "total_watch_minutes: " . number_format($totalMin, 1) . "\n";
echo "average_minutes_per_viewer: " . number_format($avgMin, 1) . "\n";
echo "top_titles:\n";
$n = 0;
foreach ($titleSec as $title => $sec) {
    if ($n >= 10) { break; }
    echo "- " . $title . ": " . number_format($sec / 60.0, 1) . " min\n";
    $n++;
}
if ($n === 0) { echo "- none\n"; }
