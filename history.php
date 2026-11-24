<?php
require "includes/bootstrap.php";
require "includes/layout.php";
must_login();

$admin = user()["role"] === "admin";
$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim(mb_substr($searchInput, 0, 100)) : "";
$pageInput = $_GET["page"] ?? "1";
$page =
    is_string($pageInput) && ctype_digit($pageInput)
        ? max(1, (int) $pageInput)
        : 1;
$perPage = 30;
$where = ["(r.status='done' OR r.review_status='approved')"];
$parameters = [];
if (!$admin) {
    $where[] = "r.subcontractor_id=?";
    $parameters[] = (int) user()["id"];
}
if ($search !== "") {
    $literalSearch = strtr($search, ["!" => "!!", "%" => "!%", "_" => "!_"]);
    $where[] =
        "(r.location LIKE ? ESCAPE '!' OR r.title LIKE ? ESCAPE '!' OR r.report LIKE ? ESCAPE '!' OR COALESCE(r.completion_note,'') LIKE ? ESCAPE '!' OR COALESCE(r.review_note,'') LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!')";
    $pattern = "%" . $literalSearch . "%";
    array_push(
        $parameters,
        $pattern,
        $pattern,
        $pattern,
        $pattern,
        $pattern,
        $pattern,
    );
}
$whereSql = implode(" AND ", $where);
$count = $db->prepare(
    "SELECT COUNT(*) FROM requests r JOIN users u ON u.id=r.subcontractor_id WHERE " .
        $whereSql,
);
$count->execute($parameters);
$total = (int) $count->fetchColumn();
$pageCount = max(1, (int) ceil($total / $perPage));
$page = min($page, $pageCount);
$offset = ($page - 1) * $perPage;
$requests = $db->prepare(
    "SELECT r.*,u.name AS subcontractor,(SELECT COUNT(*) FROM photos p WHERE p.request_id=r.id) AS photo_count FROM requests r JOIN users u ON u.id=r.subcontractor_id WHERE " .
        $whereSql .
        " ORDER BY COALESCE(r.approved_at,r.completed_at,r.created_at) DESC,r.id DESC LIMIT ? OFFSET ?",
);
foreach ($parameters as $index => $parameter) {
    $requests->bindValue(
        $index + 1,
        $parameter,
        is_int($parameter) ? PDO::PARAM_INT : PDO::PARAM_STR,
    );
}
$requests->bindValue(count($parameters) + 1, $perPage, PDO::PARAM_INT);
$requests->bindValue(count($parameters) + 2, $offset, PDO::PARAM_INT);
$requests->execute();
$rows = $requests->fetchAll(PDO::FETCH_ASSOC);
$firstResult = $total > 0 ? $offset + 1 : 0;
$lastResult = min($offset + $perPage, $total);
top("Histórico");
?>
<div class="heading">
  <div>
    <div class="eyebrow">ARQUIVO DE SOLICITAÇÕES</div>
    <h1>Histórico</h1>
    <p>Solicitações concluídas ou aprovadas permanecem aqui com suas fotos e mensagens.</p>
  </div>
</div>

<form class="filters card history-search" method="get">
  <label for="history-query">Buscar no histórico
    <input id="history-query" type="search" name="q" value="<?= h(
        $search,
    ) ?>" maxlength="100" placeholder="Local, assunto, descrição ou subcontrato">
  </label>
  <button type="submit">Buscar</button>
  <?php if ($search !== ""): ?>
    <a class="muted-link" href="history.php">Limpar busca</a>
  <?php endif; ?>
</form>

<div class="section-title history-section-title">
  <h2>Solicitações concluídas</h2>
  <span><?= $firstResult ?>–<?= $lastResult ?> de <?= $total ?></span>
</div>

<?php if ($rows): ?>
  <div class="grid">
    <?php foreach ($rows as $request):

        $approved = $request["review_status"] === "approved";
        $badgeClass = $approved ? "done" : "pending";
        $badgeLabel = $approved
            ? "✓ Aprovada"
            : "✓ Concluída · aguardando aprovação";
        $date =
            $request["approved_at"] ?:
            ($request["completed_at"] ?:
            $request["created_at"]);
        ?>
      <a class="request card" href="request.php?id=<?= (int) $request["id"] ?>">
        <div class="row">
          <span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
          <span class="badge <?= $request["type"] === "client"
              ? "urgent"
              : "normal" ?>"><?= $request["type"] === "client"
    ? "Pedido do cliente"
    : "Checagem" ?></span>
        </div>
        <h3><?= h($request["location"]) ?></h3>
        <div class="subtitle"><?= h($request["title"]) ?></div>
        <p><?= h(mb_strimwidth($request["report"], 0, 130, "…")) ?></p>
        <div class="meta">
          <span><?= h($request["subcontractor"]) ?></span>
          <span>📷 <?= (int) $request["photo_count"] ?> · <?= h($date) ?></span>
        </div>
      </a>
    <?php
    endforeach; ?>
  </div>
<?php else: ?>
  <div class="empty card">
    <?= $search !== ""
        ? "Nenhuma solicitação encontrada. Tente outros termos."
        : "Ainda não há solicitações concluídas ou aprovadas no histórico." ?>
  </div>
<?php endif; ?>

<?php if ($pageCount > 1): ?>
  <nav class="history-pagination" aria-label="Paginação do histórico">
    <?php if ($page > 1): ?>
      <a class="button secondary" href="history.php?q=<?= rawurlencode(
          $search,
      ) ?>&amp;page=<?= $page - 1 ?>">← Anterior</a>
    <?php endif; ?>
    <span>Página <?= $page ?> de <?= $pageCount ?></span>
    <?php if ($page < $pageCount): ?>
      <a class="button secondary" href="history.php?q=<?= rawurlencode(
          $search,
      ) ?>&amp;page=<?= $page + 1 ?>">Próxima →</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
<?php bottom(); ?>
