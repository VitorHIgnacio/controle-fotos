<?php require "includes/bootstrap.php";
require "includes/layout.php";
must_admin();
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    if (($_POST["action"] ?? "") === "remove") {
        $subId = (int) ($_POST["subcontractor_id"] ?? 0);
        $check = $db->prepare(
            'SELECT id,name FROM users WHERE id=? AND role="subcontractor"',
        );
        $check->execute([$subId]);
        $subcontractor = $check->fetch(PDO::FETCH_ASSOC);
        if (!$subcontractor) {
            $error = "Subcontrato não encontrado.";
        } else {
            $requests = $db->prepare("SELECT id FROM requests WHERE subcontractor_id=?");
            $requests->execute([$subId]);
            foreach ($requests->fetchAll(PDO::FETCH_ASSOC) as $request) {
                $photos = $db->prepare(
                    "SELECT stored_name,thumbnail_name FROM photos WHERE request_id=?",
                );
                $photos->execute([(int) $request["id"]]);
                foreach ($photos->fetchAll(PDO::FETCH_ASSOC) as $photo) {
                    @unlink(ROOT . "/storage/uploads/" . $photo["stored_name"]);
                    if ($photo["thumbnail_name"]) {
                        @unlink(
                            ROOT .
                                "/storage/uploads/" .
                                $photo["thumbnail_name"],
                        );
                    }
                }
            }
            $deleteRequests = $db->prepare(
                "DELETE FROM requests WHERE subcontractor_id=?",
            );
            $deleteRequests->execute([$subId]);
            $delete = $db->prepare(
                'DELETE FROM users WHERE id=? AND role="subcontractor"',
            );
            $delete->execute([$subId]);
            flash("Subcontrato removido.");
            redirect("subcontractors.php");
        }
    }
    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $pw = $_POST["password"] ?? "";
    if (
        !$name ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($pw) < 12
    ) {
        $error = "Preencha os dados e use senha de pelo menos 12 caracteres.";
    } else {
        try {
            $s = $db->prepare(
                'INSERT INTO users(name,email,password,role) VALUES(?,?,?,"subcontractor")',
            );
            $s->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            flash("Subcontrato cadastrado.");
            redirect("subcontractors.php");
        } catch (PDOException $e) {
            $error = "E-mail já cadastrado.";
        }
    }
}
$rows = $db
    ->query(
        'SELECT u.id,u.name,u.email,COUNT(r.id) total FROM users u LEFT JOIN requests r ON r.subcontractor_id=u.id WHERE u.role="subcontractor" GROUP BY u.id ORDER BY u.name',
    )
    ->fetchAll(PDO::FETCH_ASSOC);
top("Subcontratos");
?><div class="heading"><div><div class="eyebrow">ADMINISTRAÇÃO</div><h1>Subcontratos</h1><p>Crie uma conta individual para cada equipe.</p></div></div><div class="columns"><section class="card pad"><h2>Cadastrar subcontrato</h2><?php if (
    $error
): ?><div class="error"><?= h(
    $error,
) ?></div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= csrf() ?>"><label>Nome do subcontrato<input name="name" required placeholder="Ex.: Equipe Romulo"></label><label>E-mail de acesso<input type="email" name="email" required></label><label>Senha inicial (mín. 12 caracteres)<input type="password" name="password" minlength="12" required></label><button>+ Criar subcontrato</button></form></section><section class="card pad"><h2>Contas cadastradas</h2><?php
foreach ($rows as $r): ?><div class="list-item"><div><strong><?= h(
    $r["name"],
) ?></strong><small><?= h(
    $r["email"],
) ?></small></div><div class="row"><a href="dashboard.php?subcontractor=<?= $r["id"] ?>"><?= $r[
    "total"
] ?> solicitações →</a><form method="post" onsubmit="return confirm('Remover este subcontrato e todas as solicitações vinculadas?');"><input type="hidden" name="csrf" value="<?= csrf() ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="subcontractor_id" value="<?= $r["id"] ?>"><button type="submit" class="danger">Remover</button></form></div></div><?php endforeach;
if (!$rows): ?><p>Nenhum subcontrato cadastrado.</p><?php endif;
?></section></div><?php bottom(); ?>
