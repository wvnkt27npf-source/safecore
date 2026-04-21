<?php
header('Content-Type: application/json');
header('Cache-Control: public, max-age=86400');

$sl = 'en';
$tl = 'hi';
$texts = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $texts = $input['texts'] ?? [];
    $sl = $input['sl'] ?? 'en';
    $tl = $input['tl'] ?? 'hi';
} else {
    $q = $_GET['q'] ?? '';
    $sl = $_GET['sl'] ?? 'en';
    $tl = $_GET['tl'] ?? 'hi';
    if ($q) $texts = [$q];
}

if (empty($texts) || $tl === 'en') {
    echo json_encode(['translations' => $texts]);
    exit;
}

$sl = preg_replace('/[^a-zA-Z\-]/', '', $sl);
$tl = preg_replace('/[^a-zA-Z\-]/', '', $tl);

if (count($texts) > 100) {
    $texts = array_slice($texts, 0, 100);
}

$texts = array_map(function($t) {
    return mb_substr(trim($t), 0, 500);
}, $texts);

$unique = array_values(array_unique(array_filter($texts, function($t) {
    return strlen(trim($t)) >= 2;
})));

$translated = [];

$mh = curl_multi_init();
$handles = [];

foreach ($unique as $text) {
    $text = trim($text);
    if (empty($text)) continue;

    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx'
         . '&sl=' . urlencode($sl)
         . '&tl=' . urlencode($tl)
         . '&dt=t'
         . '&q=' . urlencode($text);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    curl_multi_add_handle($mh, $ch);
    $handles[$text] = $ch;
}

if (!empty($handles)) {
    $running = 0;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh, 0.1);
    } while ($running > 0);

    foreach ($handles as $origText => $ch) {
        $response = curl_multi_getcontent($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            $result = '';
            if (is_array($data) && isset($data[0]) && is_array($data[0])) {
                foreach ($data[0] as $part) {
                    if (isset($part[0])) {
                        $result .= $part[0];
                    }
                }
            }
            $translated[$origText] = $result ?: $origText;
        } else {
            $translated[$origText] = $origText;
        }
    }
    curl_multi_close($mh);
}

$results = [];
foreach ($texts as $t) {
    $trimmed = trim($t);
    $results[] = $translated[$trimmed] ?? $t;
}

echo json_encode(['translations' => $results]);
