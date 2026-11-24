<?php // Execute somente via CLI (cron diário).
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit();
}
require __DIR__ . "/includes/bootstrap.php";
$sentAlerts = send_overdue_request_alerts($db);
echo "Alertas de atraso enviados: " . $sentAlerts . PHP_EOL;
