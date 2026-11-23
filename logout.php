<?php require "includes/bootstrap.php";
if (!empty($_COOKIE["app_remember"]) && preg_match('/\A[a-f0-9]{64}\z/D', $_COOKIE["app_remember"])) {
    $removeToken = $db->prepare(
        "DELETE FROM remember_tokens WHERE token_hash=?",
    );
    $removeToken->execute([hash("sha256", $_COOKIE["app_remember"])]);
}
clear_remember_cookie();
$_SESSION = [];
session_destroy();
redirect("index.php");
