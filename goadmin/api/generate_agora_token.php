<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);



require_once __DIR__ . '/../../agora/AccessToken2.php';
require_once __DIR__ . '/../../agora/RtcTokenBuilder2.php';



// Set your Agora credentials
$appID = "d9776c2dc71e4beda6fc0bc897978d4c";
$appCertificate = "66ebff765bdf4a2fa9208e11370489c8";

// Get data from request (POST or GET)
$channelName = $_GET['channelName'] ?? null;
$uid = intval($_GET['uid'] ?? 0);
$roleParam = $_GET['role'] ?? 'publisher';

// Set default role
$role = $roleParam === 'subscriber' ? RtcTokenBuilder2::ROLE_SUBSCRIBER : RtcTokenBuilder2::ROLE_PUBLISHER;

// Token expiration time (in seconds)
$expireTimeInSeconds = 3600; // 1 hour
$currentTimestamp = time();
$privilegeExpiredTs = $currentTimestamp + $expireTimeInSeconds;

if (!$channelName) {
    echo json_encode([
        "error" => "Missing channelName"
    ]);
    exit;
}

// Build token
$token = RtcTokenBuilder2::buildTokenWithUid(
    $appID,
    $appCertificate,
    $channelName,
    $uid,
    $role,
    $privilegeExpiredTs
);

// Output JSON response
header('Content-Type: application/json');
echo json_encode([
    "token" => $token,
    "channelName" => $channelName,
    "uid" => $uid
]);
