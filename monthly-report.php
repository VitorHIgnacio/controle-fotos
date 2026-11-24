<?php
require "includes/bootstrap.php";
require "includes/layout.php";
must_login();

$admin = user()["role"] === "admin";
$monthInput = $_GET["month"] ?? date("Y-m");
$month = is_string($monthInput) ? $monthInput : "";
if (!preg_match("/\A\d{4}-(0[1-9]|1[0-2])\z/", $month)) {
    http_response_code(400);
    exit("Mês inválido. Use o formato AAAA-MM.");
}
$start = DateTimeImmutable::createFromFormat(
    "!Y-m-d",
    $month . "-01",
    new DateTimeZone("UTC"),
);
if (!$start || $start->format("Y-m") !== $month) {
    http_response_code(400);
    exit("Mês inválido.");
}
$startAt = $start->format("Y-m-d H:i:s");
$endAt = $start->modify("+1 month")->format("Y-m-d H:i:s");

$where = "occurred_at>=? AND occurred_at<?";
$parameters = [$startAt, $endAt];
if (!$admin) {
    $where .= " AND subcontractor_id=?";
    $parameters[] = (int) user()["id"];
}
$aggregate = $db->prepare(
    "SELECT COUNT(DISTINCT CASE WHEN event_type='completed' THEN request_id END) AS completed_count,SUM(CASE WHEN event_type='approved' THEN 1 ELSE 0 END) AS approved_count,SUM(CASE WHEN event_type='rejected' THEN 1 ELSE 0 END) AS rejected_count FROM request_activity WHERE " .
        $where,
);
$aggregate->execute($parameters);
$totals = $aggregate->fetch(PDO::FETCH_ASSOC) ?: [];
$completedCount = (int) ($totals["completed_count"] ?? 0);
$approvedCount = (int) ($totals["approved_count"] ?? 0);
$rejectedCount = (int) ($totals["rejected_count"] ?? 0);
$decisionCount = $approvedCount + $rejectedCount;
$approvalRate =
    $decisionCount > 0
        ? round(($approvedCount / $decisionCount) * 100, 1)
        : null;

$openWhere = "status='pending' AND review_status<>'approved'";
$openParameters = [];
if (!$admin) {
    $openWhere .= " AND subcontractor_id=?";
    $openParameters[] = (int) user()["id"];
}
$openQuery = $db->prepare(
    "SELECT COUNT(*) AS open_count,SUM(CASE WHEN created_at<=datetime('now','-3 days') THEN 1 ELSE 0 END) AS overdue_count FROM requests WHERE " .
        $openWhere,
);
$openQuery->execute($openParameters);
$openTotals = $openQuery->fetch(PDO::FETCH_ASSOC) ?: [];
$openCount = (int) ($openTotals["open_count"] ?? 0);
$overdueCount = (int) ($openTotals["overdue_count"] ?? 0);

$grouped = [];
if ($admin) {
    $bySubcontractor = $db->prepare(
        "SELECT u.id AS subcontractor_id,u.name AS subcontractor_name,COALESCE(a.completed_count,0) AS completed_count,COALESCE(a.approved_count,0) AS approved_count,COALESCE(a.rejected_count,0) AS rejected_count,COALESCE(o.open_count,0) AS open_count,COALESCE(o.overdue_count,0) AS overdue_count FROM users u LEFT JOIN (SELECT subcontractor_id,COUNT(DISTINCT CASE WHEN event_type='completed' THEN request_id END) AS completed_count,SUM(CASE WHEN event_type='approved' THEN 1 ELSE 0 END) AS approved_count,SUM(CASE WHEN event_type='rejected' THEN 1 ELSE 0 END) AS rejected_count FROM request_activity WHERE occurred_at>=? AND occurred_at<? GROUP BY subcontractor_id) a ON a.subcontractor_id=u.id LEFT JOIN (SELECT subcontractor_id,COUNT(*) AS open_count,SUM(CASE WHEN created_at<=datetime('now','-3 days') THEN 1 ELSE 0 END) AS overdue_count FROM requests WHERE status='pending' AND review_status<>'approved' GROUP BY subcontractor_id) o ON o.subcontractor_id=u.id WHERE u.role='subcontractor' AND (a.subcontractor_id IS NOT NULL OR COALESCE(o.open_count,0)>0) ORDER BY u.name COLLATE NOCASE",
    );
    $bySubcontractor->execute([$startAt, $endAt]);
    $grouped = $bySubcontractor->fetchAll(PDO::FETCH_ASSOC);
}

$monthNames = [
    1 => "janeiro",
    2 => "fevereiro",
    3 => "março",
    4 => "abril",
    5 => "maio",
    6 => "junho",
    7 => "julho",
    8 => "agosto",
    9 => "setembro",
    10 => "outubro",
    11 => "novembro",
    12 => "dezembro",
];
$monthLabel =
    $monthNames[(int) $start->format("n")] . " de " . $start->format("Y");
top("Relatório mensal");
?>
<div class="heading">
  <div>
    <div class="eyebrow">DESEMPENHO</div>
    <h1>Relatório mensal</h1>
    <p><?= $admin
        ? "Acompanhe os resultados de todos os subcontratos."
        : "Acompanhe seus pedidos concluídos e decisões de revisão." ?></p>
  </div>
</div>

<form class="filters card report-filter" method="get">
  <label for="report-month">Mês do relatório
    <input id="report-month" type="month" name="month" value="<?= h(
        $month,
    ) ?>" required>
  </label>
  <button type="submit">Ver relatório</button>
</form>

<div class="report-heading">
  <div>
    <div class="eyebrow">RESUMO DO PERÍODO</div>
    <h2><?= h($monthLabel) ?></h2>
  </div>
  <span><?= $admin ? "Todos os subcontratos" : h(user()["name"]) ?></span>
</div>

<div class="report-stats">
  <article class="report-stat report-completed">
    <span>Pedidos concluídos</span>
    <strong><?= $completedCount ?></strong>
    <small>Solicitações concluídas no período</small>
  </article>
  <article class="report-stat report-open">
    <span>Em aberto</span>
    <strong><?= $openCount ?></strong>
    <small>Solicitações aguardando conclusão</small>
  </article>
  <article class="report-stat report-overdue">
    <span>Em aberto há mais de 3 dias</span>
    <strong><?= $overdueCount ?></strong>
    <small>Precisam de acompanhamento</small>
  </article>
  <article class="report-stat report-approved">
    <span>Taxa de aprovação</span>
    <strong><?= $approvalRate === null
        ? "—"
        : h(number_format($approvalRate, 1, ",", ".") . "%") ?></strong>
    <small><?= $approvedCount ?> aprovadas de <?= $decisionCount ?> decisões</small>
    <?php if ($decisionCount > 0): ?>
      <div class="approval-meter" role="img" aria-label="Taxa de aprovação de <?= h(
          (string) $approvalRate,
      ) ?> por cento">
        <span style="width: <?= h((string) $approvalRate) ?>%"></span>
      </div>
    <?php endif; ?>
  </article>
  <article class="report-stat report-rejected">
    <span>Reprovações</span>
    <strong><?= $rejectedCount ?></strong>
    <small>Decisões de reprovação no período</small>
  </article>
</div>

<?php if ($admin): ?>
  <section class="card report-breakdown">
    <div class="report-breakdown-heading">
      <div>
        <div class="eyebrow">VISÃO POR EQUIPE</div>
        <h2>Resultados por subcontrato</h2>
      </div>
      <span><?= count($grouped) ?> equipes com atividade</span>
    </div>
    <?php if ($grouped): ?>
      <div class="report-table-wrap">
        <table class="report-table">
          <thead>
            <tr>
              <th scope="col">Subcontrato</th>
              <th scope="col">Concluídos</th>
              <th scope="col">Em aberto</th>
              <th scope="col">Abertos há +3 dias</th>
              <th scope="col">Aprovados</th>
              <th scope="col">Reprovados</th>
              <th scope="col">Taxa de aprovação</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($grouped as $row):

                $rowApproved = (int) $row["approved_count"];
                $rowRejected = (int) $row["rejected_count"];
                $rowDecisions = $rowApproved + $rowRejected;
                $rowRate =
                    $rowDecisions > 0
                        ? number_format(
                                ($rowApproved / $rowDecisions) * 100,
                                1,
                                ",",
                                ".",
                            ) . "%"
                        : "—";
                ?>
              <tr>
                <th scope="row"><?= h($row["subcontractor_name"]) ?></th>
                <td><?= (int) $row["completed_count"] ?></td>
                <td><?= (int) $row["open_count"] ?></td>
                <td><?= (int) $row["overdue_count"] ?></td>
                <td><?= $rowApproved ?></td>
                <td><?= $rowRejected ?></td>
                <td><?= h($rowRate) ?></td>
              </tr>
            <?php
            endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="report-empty">Nenhuma atividade registrada neste mês.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<p class="report-note">Os números de solicitações em aberto representam a situação atual e não mudam com o mês selecionado; contam pedidos não concluídos e não aprovados, e “há mais de 3 dias” significa criados há pelo menos 72 horas. A taxa é calculada como aprovações ÷ (aprovações + reprovações) no mês selecionado; um reenvio pode gerar mais de uma decisão. Conclusões contam solicitações únicas. A partir da ativação, as decisões ficam registradas no histórico; reprovações antigas não têm data no sistema e não podem ser reconstruídas.</p>
<?php bottom(); ?>
