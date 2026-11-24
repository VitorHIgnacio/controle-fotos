<?php
require "includes/bootstrap.php";
require "includes/layout.php";

if (user()) {
    redirect("dashboard.php");
}

$notice = "";
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $email = strtolower(trim($_POST["email"] ?? ""));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Informe um endereço de e-mail válido.";
    } else {
        $ip = (string) ($_SERVER["REMOTE_ADDR"] ?? "unknown");
        $ipHash = hash("sha256", $ip);
        $db->prepare(
            "DELETE FROM password_reset_limits WHERE window_started_at < datetime('now','-1 day')",
        )->execute();
        $limit = $db->prepare(
            "INSERT INTO password_reset_limits(ip_hash,window_started_at,attempts) VALUES(?,datetime('now'),1) ON CONFLICT(ip_hash) DO UPDATE SET attempts=CASE WHEN window_started_at<=datetime('now','-1 hour') THEN 1 ELSE attempts+1 END,window_started_at=CASE WHEN window_started_at<=datetime('now','-1 hour') THEN datetime('now') ELSE window_started_at END",
        );
        $limit->execute([$ipHash]);
        $attemptsQuery = $db->prepare(
            "SELECT attempts FROM password_reset_limits WHERE ip_hash=?",
        );
        $attemptsQuery->execute([$ipHash]);
        $allowedByIp = (int) $attemptsQuery->fetchColumn() <= 10;

        if ($allowedByIp) {
            $findUser = $db->prepare(
                "SELECT id,name,email FROM users WHERE email=?",
            );
            $findUser->execute([$email]);
            $account = $findUser->fetch(PDO::FETCH_ASSOC);

            if ($account) {
                $existingReset = $db->prepare(
                    "SELECT requested_at > datetime('now','-60 seconds') FROM password_resets WHERE user_id=?",
                );
                $existingReset->execute([$account["id"]]);
                $cooldownActive = (bool) $existingReset->fetchColumn();

                if (!$cooldownActive) {
                    $code = (string) random_int(100000, 999999);
                    $saveReset = $db->prepare(
                        "INSERT INTO password_resets(user_id,code_hash,expires_at,requested_at,attempts) VALUES(?,?,datetime('now','+15 minutes'),datetime('now'),0) ON CONFLICT(user_id) DO UPDATE SET code_hash=excluded.code_hash,expires_at=excluded.expires_at,requested_at=excluded.requested_at,attempts=0",
                    );
                    $saveReset->execute([
                        $account["id"],
                        password_hash($code, PASSWORD_DEFAULT),
                    ]);
                    $body =
                        "Olá, " .
                        $account["name"] .
                        ".\n\n" .
                        "Use este código para redefinir sua senha: " .
                        $code .
                        "\n\n" .
                        "O código expira em 15 minutos e só pode ser usado uma vez. " .
                        "Se você não solicitou a redefinição, ignore este e-mail.\n";
                    send_application_email(
                        $account["email"],
                        "Código para redefinir sua senha",
                        $body,
                    );
                }
            }
        }

        $notice =
            "Se o e-mail estiver cadastrado, enviaremos um código de recuperação. " .
            "Confira a caixa de spam; se não receber, fale com o administrador.";
    }
}

top("Recuperar senha");
?>
<section class="login card">
  <h1>Esqueceu sua senha?</h1>
  <p>Informe o e-mail da sua conta. Se estiver cadastrado, enviaremos um código para criar uma nova senha.</p>
  <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="notice"><?= h(
    $notice,
) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <label>E-mail da conta<input type="email" name="email" required autocomplete="email" value="<?= h(
        $_POST["email"] ?? "",
    ) ?>"></label>
    <button type="submit">Enviar código</button>
  </form>
  <a class="forgot-link" href="index.php">← Voltar para entrar</a>
</section>
<?php bottom(); ?>
