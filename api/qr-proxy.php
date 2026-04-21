<?php
$data = $_GET['data'] ?? '';
if (empty($data)) {
    http_response_code(400);
    exit;
}

$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&format=png&data=' . urlencode($data);

$ctx = stream_context_create([
    'http' => [
        'timeout' => 10,
        'header' => "User-Agent: SafeCore-LMS/1.0\r\n"
    ]
]);

$imageData = @file_get_contents($qrUrl, false, $ctx);

if ($imageData === false) {
    http_response_code(502);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header('Access-Control-Allow-Origin: *');
echo $imageData;
