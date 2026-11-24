<?php require "includes/bootstrap.php";
require "includes/layout.php";
if (user()) {
    redirect("dashboard.php");
}
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $s = $db->prepare("SELECT * FROM users WHERE email=?");
    $s->execute([trim(strtolower($_POST["email"] ?? ""))]);
    $u = $s->fetch(PDO::FETCH_ASSOC);
    if ($u && password_verify($_POST["password"] ?? "", $u["password"])) {
        session_regenerate_id(true);
        $_SESSION["user"] = [
            "id" => $u["id"],
            "name" => $u["name"],
            "role" => $u["role"],
            "session_version" => $u["session_version"],
        ];
        if (!empty($_POST["remember_me"])) {
            if (!empty($_COOKIE["app_remember"])) {
                $removeToken = $db->prepare(
                    "DELETE FROM remember_tokens WHERE token_hash=?",
                );
                $removeToken->execute([
                    hash("sha256", (string) $_COOKIE["app_remember"]),
                ]);
            }
            $token = bin2hex(random_bytes(32));
            $expires = time() + 30 * 24 * 60 * 60;
            $saveToken = $db->prepare(
                "INSERT INTO remember_tokens(user_id,token_hash,expires_at) VALUES(?,?,datetime('now','+30 days'))",
            );
            $saveToken->execute([$u["id"], hash("sha256", $token)]);
            set_remember_cookie($token, $expires);
        } else {
            if (!empty($_COOKIE["app_remember"])) {
                $removeToken = $db->prepare(
                    "DELETE FROM remember_tokens WHERE token_hash=?",
                );
                $removeToken->execute([
                    hash("sha256", (string) $_COOKIE["app_remember"]),
                ]);
            }
            clear_remember_cookie();
        }
        redirect("dashboard.php");
    }
    $error = "E-mail ou senha inválidos.";
}
top("Entrar");
?><section class="login card"><h1>Acessar painel</h1><p>Entre com sua conta de administrador ou subcontrato.</p><?php if (
    $error
): ?><div class="error"><?= h(
    $error,
) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="password" required autocomplete="current-password"></label><label class="remember-option"><input type="checkbox" name="remember_me" value="1"> Manter conectado neste dispositivo por 30 dias</label><button>Entrar</button></form><a class="forgot-link" href="forgot-password.php">Esqueceu sua senha?</a></section><?php bottom(); ?>
