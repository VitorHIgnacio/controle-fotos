<?php
require "includes/bootstrap.php";
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
if (!user()) {
    http_response_code(401);
    exit;
}

$userId = user()["id"];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $latestId = (int) ($_POST["latest_id"] ?? 0);
    $markRead = $db->prepare(
        "UPDATE request_notifications SET read_at=CURRENT_TIMESTAMP WHERE user_id=? AND id<=? AND read_at IS NULL",
    );
    $markRead->execute([$userId, $latestId]);
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET, POST");
    http_response_code(405);
    exit;
}

$query = $db->prepare(
    "SELECT n.id,n.request_id,n.event_type,n.read_at,r.title,r.location
     FROM request_notifications n JOIN requests r ON r.id=n.request_id
     WHERE n.user_id=? ORDER BY n.id DESC LIMIT 30",
);
$query->execute([$userId]);
$messages = [
    "assigned" => "Você tem uma nova solicitação.",
    "completed" => "Você tem uma solicitação para aprovar.",
    "approved" => "Sua solicitação foi aprovada.",
];
$items = [];
foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $items[] = [
        "id" => (int) $row["id"],
        "requestId" => (int) $row["request_id"],
        "message" => $messages[$row["event_type"]],
        "title" => $row["title"],
        "location" => $row["location"],
        "unread" => $row["read_at"] === null,
    ];
}
echo json_encode($items, JSON_INVALID_UTF8_SUBSTITUTE);
