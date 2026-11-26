<?php require "includes/bootstrap.php";
require "includes/layout.php";
must_login();
$id = (int) ($_GET["id"] ?? 0);
$r = get_request($db, $id);
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $action = $_POST["action"] ?? "";
    try {
        if (
            in_array($action, ["approve", "reject", "reopen"], true) &&
            user()["role"] !== "admin"
        ) {
            http_response_code(403);
            exit("Apenas o administrador pode revisar solicitações.");
        }
        if ($action === "complete" && user()["role"] !== "subcontractor") {
            http_response_code(403);
            exit(
                "Somente o subcontrato responsável pode enviar fotos de execução."
            );
        }
        if ($action === "delete_request") {
            if (user()["role"] !== "admin") {
                http_response_code(403);
                exit("Acesso negado");
            }
            $photoQuery = $db->prepare(
                "SELECT stored_name,thumbnail_name FROM photos WHERE request_id=?",
            );
            $photoQuery->execute([$id]);
            $storedPhotos = $photoQuery->fetchAll(PDO::FETCH_ASSOC);
            $db->beginTransaction();
            $deleteRequest = $db->prepare("DELETE FROM requests WHERE id=?");
            $deleteRequest->execute([$id]);
            if ($deleteRequest->rowCount() !== 1) {
                $db->rollBack();
                throw new RuntimeException("A solicitação não foi encontrada.");
            }
            $db->commit();
            foreach ($storedPhotos as $storedPhoto) {
                @unlink(
                    ROOT . "/storage/uploads/" . $storedPhoto["stored_name"],
                );
                if ($storedPhoto["thumbnail_name"]) {
                    @unlink(
                        ROOT .
                            "/storage/uploads/" .
                            $storedPhoto["thumbnail_name"],
                    );
                }
            }
            flash("Solicitação removida.");
            redirect("dashboard.php");
        }
        if ($action === "send_message") {
            $message = trim($_POST["message"] ?? "");
            if ($message === "" || mb_strlen($message) > 2000) {
                throw new RuntimeException(
                    "Escreva uma mensagem de até 2.000 caracteres.",
                );
            }
            $saveMessage = $db->prepare(
                "INSERT INTO request_messages(request_id,user_id,sender_name,body) VALUES(?,?,?,?)",
            );
            $saveMessage->execute([
                $id,
                user()["id"],
                user()["name"],
                $message,
            ]);
            redirect("request.php?id=" . $id . "#chat");
        }
        if (
            $action === "complete" &&
            $r["status"] === "pending" &&
            user()["role"] === "subcontractor" &&
            ($r["review_status"] ?? "pending") !== "approved"
        ) {
            $note = trim($_POST["completion_note"] ?? "");
            if (!$note) {
                throw new RuntimeException(
                    "Informe uma descrição da conclusão.",
                );
            }
            if (empty($_FILES["photos"]["name"][0])) {
                throw new RuntimeException(
                    "Envie as fotos do depois para concluir a solicitação.",
                );
            }
            $s = $db->prepare(
                "UPDATE requests SET status='done',completion_note=?,completed_at=datetime('now'),review_status='pending',review_note=NULL,approved_at=NULL,approved_by_name=NULL,rejected_by_name=NULL WHERE id=? AND subcontractor_id=? AND status='pending' AND review_status<>'approved'",
            );
            $db->beginTransaction();
            try {
                $s->execute([$note, $id, user()["id"]]);
                if ($s->rowCount() !== 1) {
                    throw new RuntimeException("A solicitação foi atualizada. Recarregue a página e tente novamente.");
                }
                save_photos($db, $id, "execution");
                record_request_activity($db, $r, "completed", user()["name"]);
                $db->commit();
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }
            $db->prepare(
                "DELETE FROM request_alert_deliveries WHERE request_id=?",
            )->execute([$id]);
            foreach (get_admins($db) as $admin) {
                send_review_notification(
                    $admin["email"],
                    $admin["name"],
                    $r["location"],
                    $r["title"],
                    $id,
                    "completed",
                );
            }
            flash(
                "Correção enviada. Aguardando aprovação.",
            );
            redirect("request.php?id=" . $id);
        }
        if (
            $action === "reopen" &&
            user()["role"] === "admin" &&
            ($r["review_status"] ?? "pending") === "approved"
        ) {
            $s = $db->prepare(
                "UPDATE requests SET status='pending',completed_at=NULL,completion_note=NULL,review_status='pending',review_note=NULL,approved_at=NULL,approved_by_name=NULL,rejected_by_name=NULL WHERE id=? AND review_status='approved'",
            );
            $s->execute([$id]);
            if ($s->rowCount() !== 1) {
                throw new RuntimeException(
                    "A solicitação já foi atualizada. Recarregue a página e tente novamente.",
                );
            }
            $db->prepare(
                "DELETE FROM request_alert_deliveries WHERE request_id=?",
            )->execute([$id]);
            flash(
                "Solicitação reaberta para correção. O subcontrato pode enviar a conclusão e as fotos novamente.",
            );
            redirect("request.php?id=" . $id);
        }
        if (
            $action === "approve" &&
            user()["role"] === "admin" &&
            ($r["review_status"] ?? "pending") !== "approved"
        ) {
            $s = $db->prepare(
                "UPDATE requests SET review_status='approved',review_note=NULL,approved_at=datetime('now'),approved_by_name=?,rejected_by_name=NULL WHERE id=?",
            );
            $adminName = user()["name"];
            $db->beginTransaction();
            try {
                $s->execute([$adminName, $id]);
                record_request_activity($db, $r, "approved", $adminName);
                $db->commit();
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }
            send_review_notification(
                $r["subcontractor_email"],
                $r["subcontractor"],
                $r["location"],
                $r["title"],
                $id,
                "approved",
                "Aprovado por " . $adminName,
            );
            flash("Solicitação aprovada. Ela ficará disponível no histórico.");
            redirect("request.php?id=" . $id);
        }
        if (
            $action === "reject" &&
            user()["role"] === "admin" &&
            ($r["review_status"] ?? "pending") !== "approved"
        ) {
            $note = trim($_POST["review_note"] ?? "");
            if (!$note) {
                throw new RuntimeException("Informe o motivo da reprovação.");
            }
            $s = $db->prepare(
                "UPDATE requests SET status='pending',completed_at=NULL,completion_note=NULL,review_status='rejected',review_note=?,approved_at=NULL,approved_by_name=NULL,rejected_by_name=? WHERE id=?",
            );
            $adminName = user()["name"];
            $db->beginTransaction();
            try {
                $s->execute([$note, $adminName, $id]);
                record_request_activity($db, $r, "rejected", $adminName);
                $db->commit();
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }
            $db->prepare(
                "DELETE FROM request_alert_deliveries WHERE request_id=?",
            )->execute([$id]);
            send_review_notification(
                $r["subcontractor_email"],
                $r["subcontractor"],
                $r["location"],
                $r["title"],
                $id,
                "rejected",
                "Reprovado por " . $adminName . ". Motivo: " . $note,
            );
            flash("Solicitação reprovada e devolvida para correção.");
            redirect("request.php?id=" . $id);
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$s = $db->prepare(
    "SELECT id,original_name,category FROM photos WHERE request_id=? ORDER BY id",
);
$s->execute([$id]);
$allPhotos = $s->fetchAll(PDO::FETCH_ASSOC);
$requestPhotos = array_filter(
    $allPhotos,
    fn($photo) => $photo["category"] === "request",
);
$executionPhotos = array_filter(
    $allPhotos,
    fn($photo) => $photo["category"] === "execution",
);
$legacyPhotos = array_filter(
    $allPhotos,
    fn($photo) => $photo["category"] === "legacy",
);
$photoGroups = [
    [
        "title" => "Fotos da solicitação · enviadas pelo administrador",
        "photos" => $requestPhotos,
    ],
    [
        "title" => "Fotos da execução · enviadas pelo subcontrato",
        "photos" => $executionPhotos,
    ],
    [
        "title" => "Fotos anteriores",
        "photos" => $legacyPhotos,
    ],
];
$messageQuery = $db->prepare(
    "SELECT id,user_id,sender_name,body,created_at FROM request_messages WHERE request_id=? ORDER BY id",
);
$messageQuery->execute([$id]);
$messages = $messageQuery->fetchAll(PDO::FETCH_ASSOC);
$reviewStatus = $r["review_status"] ?? "pending";
$reviewLabel =
    [
        "pending" => $r["status"] === "done" ? "● Aguardando aprovação" : "● Pendente",
        "approved" => "● Aprovada",
        "rejected" => "● Reprovada · pendente urgente",
    ][$reviewStatus] ?? "● Aguardando revisão";
$reviewClass =
    [
        "pending" => "pending",
        "approved" => "done",
        "rejected" => "rejected",
    ][$reviewStatus] ?? "pending";
top("Solicitação");
?>
<div class="heading">
  <div>
    <a class="muted-link" href="dashboard.php">← Voltar ao dashboard</a>
    <h1><?= h($r["location"]) ?></h1>
    <p><?= h($r["title"]) ?></p>
  </div>
  <div class="row">
    <span class="badge <?= $reviewClass ?>"><?= $reviewLabel ?></span>
    <span class="badge <?= $reviewStatus === "rejected" ||
    $r["type"] === "client"
        ? "urgent"
        : "normal" ?>">
      <?= $reviewStatus === "rejected"
          ? "⚠ Corrigir com urgência"
          : ($r["type"] === "client"
              ? "⚠ Urgente · Cliente"
              : "Normal · Checagem") ?>
    </span>
    <?php if (user()["role"] === "admin"): ?>
      <a class="button secondary" href="edit-request.php?id=<?= $id ?>">Editar solicitação</a>
    <?php endif; ?>
  </div>
</div>
<?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
<?php if ($reviewStatus === "rejected"): ?>
  <div class="error request-rejection-alert" role="alert">
    <strong>⚠ Solicitação reprovada — correção necessária</strong>
    <p><?= format_message_text($r["review_note"]) ?></p>
  </div>
<?php endif; ?>

<div class="columns">
  <section class="card pad">
    <h2>Relatório</h2>
    <div class="report"><?= format_message_text($r["report"]) ?></div>
    <div class="details">
      <div><span>Subcontrato</span><strong><?= h(
          $r["subcontractor"],
      ) ?></strong></div>
      <div><span>Criada em</span><strong><?= h(
          $r["created_at"],
      ) ?></strong></div>
      <?php if (
          $r["completed_at"]
      ): ?><div><span>Concluída em</span><strong><?= h(
    $r["completed_at"],
) ?></strong></div><?php endif; ?>
      <?php if (
          $r["approved_at"]
      ): ?><div><span>Aprovada em</span><strong><?= h(
    $r["approved_at"],
) ?></strong></div><?php endif; ?>
      <?php if (
          $r["approved_by_name"]
      ): ?><div><span>Aprovada por</span><strong><?= h(
    $r["approved_by_name"],
) ?></strong></div><?php endif; ?>
      <?php if (
          $r["rejected_by_name"]
      ): ?><div><span>Reprovada por</span><strong><?= h(
    $r["rejected_by_name"],
) ?></strong></div><?php endif; ?>
    </div>

    <?php if ($r["status"] === "done"): ?>
      <div class="<?= $reviewStatus === "approved" ? "success" : "notice" ?>">
        <strong><?= $reviewStatus === "approved"
            ? "✓ Solicitação aprovada"
            : "Aguardando aprovação" ?></strong>
        <div class="formatted-copy"><?= format_message_text(
            $r["completion_note"],
        ) ?></div>
        <?php if ($reviewStatus === "approved"): ?>
          <small>Esta solicitação e seus anexos ficam disponíveis no histórico.</small>
        <?php else: ?>
          <small>Esta solicitação e seus anexos ficam disponíveis no histórico após a aprovação.</small>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (
        user()["role"] === "subcontractor" &&
        $r["status"] === "pending" &&
        $reviewStatus !== "approved"
    ): ?>
      <h2>Marcar como concluída</h2>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <input type="hidden" name="action" value="complete">
        <label>Descrição do que foi feito<textarea name="completion_note" rows="4" required placeholder="Ex.: Piso esfregado, fotos de confirmação anexadas..."></textarea></label>
        <small class="format-hint">Você pode colar mensagens com parágrafos, listas, *negrito*, _itálico_ e ~tachado~.</small>
        <label>Fotos do depois (obrigatórias)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
        <small class="format-hint">Você pode selecionar mais fotos depois; elas serão adicionadas à lista. Use × na miniatura para remover antes de concluir.</small>
        <button>✓ Concluir solicitação</button>
      </form>
    <?php endif; ?>
  </section>

  <section class="card pad">
    <h2>Fotos anexadas (<?= count($allPhotos) ?>)</h2>
    <?= render_photo_groups($photoGroups) ?>
    <?php if (!$allPhotos): ?>
      <p>Nenhuma foto anexada. O administrador pode incluir fotos de referência ao criar a solicitação.</p>
    <?php endif; ?>
  </section>
</div>

<?php if (user()["role"] === "admin"): ?>
  <section class="card pad review-actions">
    <div>
      <div class="eyebrow">REVISÃO DO ADMINISTRADOR</div>
      <h2>Aprovar ou reprovar esta solicitação</h2>
        <?php if ($r["status"] !== "done" && $reviewStatus !== "approved"): ?>
          <p>Você pode aprovar ou reprovar esta solicitação. Após a aprovação, ela ficará disponível no histórico.</p>
      <?php elseif ($reviewStatus === "approved"): ?>
        <p>Aprovada por <?= h(
            $r["approved_by_name"] ?: user()["name"],
        ) ?>. Ela permanece disponível no histórico.</p>
      <?php else: ?>
        <p>Revise a descrição e as fotos do depois antes de decidir.</p>
      <?php endif; ?>
    </div>
    <?php if ($reviewStatus === "approved"): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <input type="hidden" name="action" value="reopen">
        <button class="secondary" type="submit" onclick="return confirm('Reabrir esta solicitação aprovada para correção? A descrição da conclusão será limpa e o subcontrato poderá enviar a correção novamente.');">Reabrir para correção</button>
      </form>
    <?php else: ?>
    <form method="post" class="review-action-buttons">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <label>Motivo da reprovação
        <textarea name="review_note" rows="3" required></textarea>
      </label>
      <div class="review-decision-buttons">
        <button type="submit" name="action" value="approve" formnovalidate onclick="return confirm('Aprovar esta solicitação? Ela ficará disponível no histórico.');">✓ Aprovar solicitação</button>
        <button class="danger" type="submit" name="action" value="reject">✕ Reprovar solicitação</button>
      </div>
    </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if (user()["role"] === "admin"): ?>
  <form method="post" class="delete-request-form" onsubmit="return confirm('Tem certeza que deseja apagar esta solicitação, suas fotos e mensagens? Esta ação não pode ser desfeita.');">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <input type="hidden" name="action" value="delete_request">
    <button class="danger" type="submit">Apagar solicitação</button>
  </form>
<?php endif; ?>

<section class="card chat-card" id="chat">
  <div class="chat-heading">
    <div><div class="eyebrow">CONVERSA DA SOLICITAÇÃO</div><h2>Chat</h2></div>
    <span><?= count($messages) ?> mensagens</span>
  </div>
  <div class="chat-messages">
    <?php if (
        !$messages
    ): ?><p class="chat-empty">Ainda não há mensagens. Use o chat para conversar sobre esta solicitação.</p><?php endif; ?>
    <?php foreach ($messages as $message): ?>
      <?php $isMine = (int) $message["user_id"] === (int) user()["id"]; ?>
      <article class="chat-message <?= $isMine ? "mine" : "theirs" ?>">
        <div class="chat-avatar" aria-hidden="true"><?= h(
            user_initials($message["sender_name"]),
        ) ?></div>
        <div class="chat-bubble">
          <div class="chat-meta"><strong><?= h(
              $message["sender_name"],
          ) ?></strong><time><?= h($message["created_at"]) ?></time></div>
          <p><?= format_message_text($message["body"]) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <form method="post" class="chat-form">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <input type="hidden" name="action" value="send_message">
    <label for="chat-message">Escreva sua mensagem</label>
    <div class="chat-compose">
      <textarea id="chat-message" name="message" rows="2" maxlength="2000" required placeholder="Digite aqui..."></textarea>
      <button type="submit">Enviar</button>
    </div>
  </form>
</section>
<?php bottom(); ?>
