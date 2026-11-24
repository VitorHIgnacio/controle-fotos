<?php require "includes/bootstrap.php";
require "includes/layout.php";
must_login();
$admin = user()["role"] === "admin";
$where = [];
$args = [];
$showHistory =
    ($_GET["status"] ?? "") === "done" ||
    ($_GET["review_status"] ?? "") === "approved";
if (!$admin) {
    $where[] = "r.subcontractor_id=?";
    $args[] = user()["id"];
} elseif (
    !empty($_GET["subcontractor"]) &&
    ctype_digit($_GET["subcontractor"])
) {
    $where[] = "r.subcontractor_id=?";
    $args[] = (int) $_GET["subcontractor"];
}
if (!$showHistory) {
    $where[] = "r.status='pending' AND r.review_status<>'approved'";
}
if (in_array($_GET["status"] ?? "", ["pending", "done"], true)) {
    $where[] = "r.status=?";
    $args[] = $_GET["status"];
}
if (
    in_array(
        $_GET["review_status"] ?? "",
        ["pending", "approved", "rejected"],
        true,
    )
) {
    $where[] = "r.review_status=?";
    $args[] = $_GET["review_status"];
}
if (in_array($_GET["type"] ?? "", ["client", "inspection"], true)) {
    $where[] = "r.type=?";
    $args[] = $_GET["type"];
}
$sql = "FROM requests r JOIN users u ON u.id=r.subcontractor_id";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$s = $db->prepare(
    "SELECT r.*,u.name AS subcontractor,(SELECT COUNT(*) FROM photos p WHERE p.request_id=r.id) photo_count " .
        $sql .
        ' ORDER BY CASE WHEN r.review_status="rejected" THEN 0 WHEN r.review_status="pending" THEN 1 ELSE 2 END, CASE WHEN r.type="client" THEN 0 ELSE 1 END, r.created_at DESC',
);
$s->execute($args);
$rows = $s->fetchAll(PDO::FETCH_ASSOC);
$pending = count(
    array_filter($rows, fn($r) => $r["review_status"] === "pending"),
);
$approved = count(
    array_filter($rows, fn($r) => $r["review_status"] === "approved"),
);
$rejected = count(
    array_filter($rows, fn($r) => $r["review_status"] === "rejected"),
);
$urgent = count(
    array_filter(
        $rows,
        fn($r) => $r["status"] === "pending" &&
            $r["review_status"] !== "approved" &&
            ($r["type"] === "client" || $r["review_status"] === "rejected"),
    ),
);
$subs = $admin
    ? $db
        ->query(
            "SELECT id,name FROM users WHERE role='subcontractor' ORDER BY name",
        )
        ->fetchAll(PDO::FETCH_ASSOC)
    : [];
top("Dashboard");
?><div class="heading"><div><div class="eyebrow">PAINEL OPERACIONAL</div><h1>Solicitações e checagens</h1><p><?= $admin
    ? "Visão geral de todos os subcontratos."
    : "Acompanhe somente as solicitações do seu subcontrato." ?></p></div><?php if (
    $admin
): ?><a class="button" href="new.php">+ Nova solicitação</a><?php endif; ?></div>
<div class="stats"><div class="stat"><span>Total exibido</span><strong><?= count(
    $rows,
) ?></strong></div><div class="stat red"><span>⏳ Pendentes</span><strong><?= $pending ?></strong></div><div class="stat green"><span>✓ Aprovadas</span><strong><?= $approved ?></strong></div><div class="stat rejected-stat"><span>✕ Reprovadas</span><strong><?= $rejected ?></strong></div><div class="stat orange"><span>⚠️ Pendentes urgentes</span><strong><?= $urgent ?></strong></div></div>
<form class="filters card" method="get"><?php if (
    $admin
): ?><label>Subcontrato<select name="subcontractor"><option value="">Todos</option><?php foreach (
    $subs
    as $sub
): ?><option value="<?= $sub["id"] ?>" <?= ($_GET["subcontractor"] ?? "") ==
$sub["id"]
    ? "selected"
    : "" ?>><?= h(
    $sub["name"],
) ?></option><?php endforeach; ?></select></label><?php endif; ?><label>Status<select name="status"><option value="">Todos</option><option value="pending" <?= ($_GET[
    "status"
] ??
    "") ===
"pending"
    ? "selected"
    : "" ?>>Pendentes</option><option value="done" <?= ($_GET["status"] ??
    "") ===
"done"
    ? "selected"
    : "" ?>>Concluídas</option></select></label><label>Revisão<select name="review_status"><option value="">Todas</option><option value="pending" <?= ($_GET[
    "review_status"
] ??
    "") ===
"pending"
    ? "selected"
    : "" ?>>Pendentes</option><option value="approved" <?= ($_GET[
    "review_status"
] ??
    "") ===
"approved"
    ? "selected"
    : "" ?>>Aprovadas</option><option value="rejected" <?= ($_GET[
    "review_status"
] ??
    "") ===
"rejected"
    ? "selected"
    : "" ?>>Reprovadas</option></select></label><label>Categoria<select name="type"><option value="">Todas</option><option value="client" <?= ($_GET[
    "type"
] ??
    "") ===
"client"
    ? "selected"
    : "" ?>>Pedido do cliente • urgente</option><option value="inspection" <?= ($_GET[
    "type"
] ??
    "") ===
"inspection"
    ? "selected"
    : "" ?>>Checagem • normal</option></select></label><button>Filtrar</button><a class="muted-link" href="dashboard.php">Limpar</a></form>
<div class="section-title"><h2>Solicitações</h2><span><?= count(
    $rows,
) ?> registros</span></div><div class="grid"><?php
 foreach ($rows as $r): ?><a class="request card<?= $r["review_status"] ===
"rejected"
    ? " rejected-request"
    : "" ?>" href="request.php?id=<?= $r[
    "id"
] ?>"><div class="row"><span class="badge <?= $r["status"] === "done"
    ? (($r["review_status"] ?? "pending") === "approved"
        ? "done"
        : (($r["review_status"] ?? "pending") === "rejected"
            ? "rejected"
            : "pending"))
    : "pending" ?>"><?= ($r["review_status"] ?? "pending") === "approved"
    ? "● Aprovada"
    : (($r["review_status"] ?? "pending") === "rejected"
        ? "● Reprovada · pendente urgente"
        : ($r["status"] === "done"
            ? "● Aguardando aprovação"
            : "● Pendente")) ?></span><span class="badge <?= $r[
    "review_status"
] === "rejected"
    ? "urgent"
    : ($r["type"] === "client"
        ? "urgent"
        : "normal") ?>"><?= $r["review_status"] === "rejected"
    ? "⚠ Corrigir com urgência"
    : ($r["type"] === "client"
        ? "⚠ Urgente · Cliente"
        : "Normal · Checagem") ?></span></div><h3><?= h(
    $r["location"],
) ?></h3><div class="subtitle"><?= h($r["title"]) ?></div><p><?= h(
    mb_strimwidth($r["report"], 0, 130, "…"),
) ?></p><div class="meta"><span><?= h(
    $r["subcontractor"],
) ?></span><span>📷 <?= $r["photo_count"] ?> · <?= h(
     substr($r["created_at"], 0, 10),
 ) ?></span></div></a><?php endforeach;
 if (
     !$rows
 ): ?><div class="empty card">Nenhuma solicitação encontrada com esses filtros.</div><?php endif;
 ?></div><?php bottom(); ?>
