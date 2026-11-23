<?php require "includes/bootstrap.php";
must_login();
$s = $db->prepare(
    "SELECT p.*,r.subcontractor_id FROM photos p JOIN requests r ON r.id=p.request_id WHERE p.id=?",
);
$s->execute([(int) ($_GET["id"] ?? 0)]);
$p = $s->fetch(PDO::FETCH_ASSOC);
if (!$p || !can_access($p)) {
    http_response_code(404);
    exit();
}
$useThumbnail = !empty($_GET["thumbnail"]) && !empty($p["thumbnail_name"]);
$path = ROOT .
    "/storage/uploads/" .
    ($useThumbnail ? $p["thumbnail_name"] : $p["stored_name"]);
if (!is_file($path)) {
    http_response_code(404);
    exit();
}
header("Content-Type: " . ($useThumbnail ? "image/webp" : $p["mime"]));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");
readfile($path);
