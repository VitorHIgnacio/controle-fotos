<?php require "includes/bootstrap.php";
require "includes/layout.php";
if (
    (int) $db
        ->query("SELECT COUNT(*) FROM users WHERE role='admin'")
        ->fetchColumn() > 0
) {
    http_response_code(404);
    exit("Configuração já realizada.");
}
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $pw = $_POST["password"] ?? "";
    if (
        !$name ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($pw) < 12
    ) {
        $error =
            "Informe nome, e-mail válido e senha com pelo menos 12 caracteres.";
    } else {
        $s = $db->prepare(
            'INSERT INTO users(name,email,password,role) VALUES(?,?,?,"admin")',
        );
        $s->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        flash("Administrador criado. Faça login.");
        redirect("index.php");
    }
}
top("Configuração inicial");
?><section class="login card"><h1>Criar administrador</h1><p>Esta página só funciona antes da criação da primeira conta.</p><?php if (
    $error
): ?><div class="error"><?= h(
    $error,
) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><label>Nome<input name="name" required></label><label>E-mail<input type="email" name="email" required></label><label>Senha (mín. 12 caracteres)<input type="password" name="password" minlength="12" required></label><button>Criar conta</button></form></section><?php bottom(); ?>
