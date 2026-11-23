<?php // Execute somente via CLI (cron diário).
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit();
}
require __DIR__ . "/includes/bootstrap.php";
echo "Solicitações aprovadas removidas: " . cleanup($db) . PHP_EOL;
