<?php
require "includes/bootstrap.php";
require "includes/layout.php";

if (user()) {
    redirect("dashboard.php");
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $email = strtolower(trim($_POST["email"] ?? ""));
    $code = trim($_POST["code"] ?? "");
    $password = $_POST["password"] ?? "";
    $passwordConfirmation = $_POST["password_confirmation"] ?? "";

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match("/\A\d{6}\z/", $code)
    ) {
        $error =
            "E-mail ou código inválido ou expirado. Solicite um novo código.";
    } elseif (strlen($password) < 12) {
        $error = "A nova senha precisa ter pelo menos 12 caracteres.";
    } elseif (!hash_equals($password, $passwordConfirmation)) {
        $error = "As senhas não coincidem.";
    } else {
        $findReset = $db->prepare(
            "SELECT u.id,pr.code_hash,pr.expires_at,pr.attempts FROM users u JOIN password_resets pr ON pr.user_id=u.id WHERE u.email=?",
        );
        $findReset->execute([$email]);
        $reset = $findReset->fetch(PDO::FETCH_ASSOC);

        if (
            !$reset ||
            $reset["expires_at"] <= gmdate("Y-m-d H:i:s") ||
            (int) $reset["attempts"] >= 5
        ) {
            $error =
                "E-mail ou código inválido ou expirado. Solicite um novo código.";
        } elseif (!password_verify($code, $reset["code_hash"])) {
            $incrementAttempts = $db->prepare(
                "UPDATE password_resets SET attempts=attempts+1 WHERE user_id=?",
            );
            $incrementAttempts->execute([$reset["id"]]);
            $error =
                "E-mail ou código inválido ou expirado. Confira o código ou solicite um novo.";
        } else {
            $db->beginTransaction();
            try {
                $deleteReset = $db->prepare(
                    "DELETE FROM password_resets WHERE user_id=? AND code_hash=? AND expires_at>datetime('now') AND attempts<5",
                );
                $deleteReset->execute([$reset["id"], $reset["code_hash"]]);
                if ($deleteReset->rowCount() !== 1) {
                    $db->rollBack();
                    $error =
                        "E-mail ou código inválido ou expirado. Solicite um novo código.";
                } else {
                    $updatePassword = $db->prepare(
                        "UPDATE users SET password=?,session_version=session_version+1 WHERE id=?",
                    );
                    $updatePassword->execute([
                        password_hash($password, PASSWORD_DEFAULT),
                        $reset["id"],
                    ]);
                    $deleteRememberTokens = $db->prepare(
                        "DELETE FROM remember_tokens WHERE user_id=?",
                    );
                    $deleteRememberTokens->execute([$reset["id"]]);
                    $db->commit();
                    clear_remember_cookie();
                    flash("Senha redefinida. Entre com sua nova senha.");
                    redirect("index.php");
                }
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }
        }
    }
}

top("Criar nova senha");
?>
<section class="login card">
  <h1>Criar nova senha</h1>
  <p>Use o código enviado por e-mail. Ele é válido por 15 minutos.</p>
  <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <label>E-mail da conta<input type="email" name="email" required autocomplete="email" value="<?= h(
        $_POST["email"] ?? "",
    ) ?>"></label>
    <label>Código de 6 dígitos<input type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" value="<?= h(
        $_POST["code"] ?? "",
    ) ?>"></label>
    <label>Nova senha<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
    <label>Confirme a nova senha<input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password"></label>
    <button type="submit">Redefinir senha</button>
  </form>
  <a class="forgot-link" href="forgot-password.php">Solicitar outro código</a>
</section>
<?php bottom(); ?>
