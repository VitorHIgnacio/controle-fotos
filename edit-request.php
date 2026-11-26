<?php
require "includes/bootstrap.php";
require "includes/layout.php";
must_admin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit("Solicitação não encontrada.");
}
$request = get_request($db, $id);
$subcontractors = $db
    ->query(
        "SELECT id,name,email FROM users WHERE role='subcontractor' ORDER BY name",
    )
    ->fetchAll(PDO::FETCH_ASSOC);
$savedLocations = get_request_locations($db);
$photoQuery = $db->prepare(
    "SELECT id,original_name,category FROM photos WHERE request_id=? ORDER BY id",
);
$photoQuery->execute([$id]);
$photos = $photoQuery->fetchAll(PDO::FETCH_ASSOC);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $locationInput = $_POST["location"] ?? "";
    $titleInput = $_POST["title"] ?? "";
    $reportInput = $_POST["report"] ?? "";
    $typeInput = $_POST["type"] ?? "";
    $location = is_string($locationInput) ? trim($locationInput) : "";
    $title = is_string($titleInput) ? trim($titleInput) : "";
    $report = is_string($reportInput) ? trim($reportInput) : "";
    $type = is_string($typeInput) ? $typeInput : "";
    $subcontractorId = filter_var(
        $_POST["subcontractor_id"] ?? null,
        FILTER_VALIDATE_INT,
    );
    $subcontractor = null;
    foreach ($subcontractors as $candidate) {
        if ((int) $candidate["id"] === (int) $subcontractorId) {
            $subcontractor = $candidate;
            break;
        }
    }
    $deletePhotoInput = $_POST["delete_photos"] ?? [];
    $deletePhotoIds = [];
    if (is_array($deletePhotoInput)) {
        foreach ($deletePhotoInput as $photoId) {
            if (
                !is_string($photoId) ||
                !ctype_digit($photoId) ||
                (int) $photoId < 1
            ) {
                $deletePhotoIds = [];
                $error =
                    "Seleção de fotos inválida. Atualize a página e tente novamente.";
                break;
            }
            $deletePhotoIds[] = (int) $photoId;
        }
    } elseif ($deletePhotoInput !== "") {
        $error =
            "Seleção de fotos inválida. Atualize a página e tente novamente.";
    }
    $deletePhotoIds = array_values(array_unique($deletePhotoIds));
    $photosToDelete = [];
    $placeholders = "";

    if (
        !$error &&
        (!$location ||
            !$title ||
            !$report ||
            mb_strlen($location) > 200 ||
            mb_strlen($title) > 200 ||
            !$subcontractor)
    ) {
        $error = "Preencha todos os campos e selecione um subcontrato válido.";
    } elseif (!$error && !in_array($type, ["client", "inspection"], true)) {
        $error = "Selecione uma categoria válida.";
    } elseif (!$error) {
        try {
            if ($deletePhotoIds) {
                $placeholders = implode(
                    ",",
                    array_fill(0, count($deletePhotoIds), "?"),
                );
                $findPhotos = $db->prepare(
                    "SELECT id,stored_name,thumbnail_name FROM photos WHERE request_id=? AND id IN (" .
                        $placeholders .
                        ")",
                );
                $findPhotos->execute([$id, ...$deletePhotoIds]);
                $photosToDelete = $findPhotos->fetchAll(PDO::FETCH_ASSOC);
                if (count($photosToDelete) !== count($deletePhotoIds)) {
                    throw new RuntimeException(
                        "Uma ou mais fotos selecionadas não pertencem a esta solicitação.",
                    );
                }
            }

            $reassigned =
                (int) $request["subcontractor_id"] !==
                (int) $subcontractor["id"];
            $categoryChanged = $request["type"] !== $type;

            $db->beginTransaction();
            try {
                $update = $db->prepare(
                    "UPDATE requests SET subcontractor_id=?,location=?,title=?,report=?,type=? WHERE id=?",
                );
                $update->execute([
                    $subcontractor["id"],
                    $location,
                    $title,
                    $report,
                    $type,
                    $id,
                ]);
                save_photos($db, $id, "request");
                if ($deletePhotoIds) {
                    $delete = $db->prepare(
                        "DELETE FROM photos WHERE request_id=? AND id IN (" .
                            $placeholders .
                            ")",
                    );
                    $delete->execute([$id, ...$deletePhotoIds]);
                    if ($delete->rowCount() !== count($deletePhotoIds)) {
                        throw new RuntimeException(
                            "Não foi possível remover todas as fotos selecionadas.",
                        );
                    }
                }
                $db->commit();
            } catch (Throwable $exception) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $exception;
            }

            if ($reassigned || $categoryChanged) {
                $db->prepare(
                    "DELETE FROM request_alert_deliveries WHERE request_id=?",
                )->execute([$id]);
            }
            foreach ($photosToDelete as $photo) {
                @unlink(ROOT . "/storage/uploads/" . $photo["stored_name"]);
                if ($photo["thumbnail_name"]) {
                    @unlink(
                        ROOT . "/storage/uploads/" . $photo["thumbnail_name"],
                    );
                }
            }
            $emailSent = true;
            if ($reassigned) {
                $emailSent = send_request_notification(
                    $subcontractor["email"],
                    $subcontractor["name"],
                    $location,
                    $title,
                    $report,
                    $type,
                    user()["name"] ?? "",
                    $id,
                );
            }

            $message = "Solicitação atualizada.";
            if ($deletePhotoIds) {
                $message .= " Fotos selecionadas removidas.";
            }
            if ($reassigned && !$emailSent) {
                $message .=
                    " Não foi possível enviar o aviso ao novo subcontrato. Verifique a configuração SMTP e os logs do PHP.";
            } elseif ($reassigned) {
                $message .= " O novo subcontrato foi avisado por e-mail.";
            }
            flash($message);
            redirect("request.php?id=" . $id);
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}

$values = [];
foreach (["location", "title", "report", "type"] as $field) {
    $postedValue = $_POST[$field] ?? null;
    $values[$field] = is_string($postedValue) ? $postedValue : $request[$field];
}
$postedSubcontractorId = $_POST["subcontractor_id"] ?? null;
$values["subcontractor_id"] = is_string($postedSubcontractorId)
    ? $postedSubcontractorId
    : $request["subcontractor_id"];

top("Editar solicitação");
?>
<div class="heading">
  <div>
    <a class="muted-link" href="request.php?id=<?= $id ?>">← Voltar à solicitação</a>
    <div class="eyebrow">ADMINISTRAÇÃO</div>
    <h1>Editar solicitação</h1>
    <p>Atualize os dados e gerencie as fotos desta solicitação. O histórico de conversa será preservado.</p>
  </div>
</div>
<section class="card pad form-wide">
  <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <div class="two">
      <label>Subcontrato responsável
        <select name="subcontractor_id" required>
          <option value="">Selecione</option>
          <?php foreach ($subcontractors as $subcontractor): ?>
            <option value="<?= (int) $subcontractor["id"] ?>" <?= (int) $values[
    "subcontractor_id"
] === (int) $subcontractor["id"]
    ? "selected"
    : "" ?>>
              <?= h($subcontractor["name"]) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Categoria
        <select name="type" required>
          <option value="client" <?= $values["type"] === "client"
              ? "selected"
              : "" ?>>Pedido do cliente (urgente)</option>
          <option value="inspection" <?= $values["type"] === "inspection"
              ? "selected"
              : "" ?>>Foto de checagem (normal)</option>
        </select>
      </label>
    </div>
    <label>Nome do local (título)
      <div class="location-autocomplete">
        <input name="location" aria-autocomplete="list" aria-controls="location-suggestions" aria-expanded="false" aria-describedby="saved-locations-help" required maxlength="200" placeholder="Digite para buscar locais anteriores" value="<?= h(
            $values["location"],
        ) ?>">
        <div class="location-suggestions" id="location-suggestions" role="listbox" hidden></div>
      </div>
    </label>
    <datalist id="saved-locations" hidden>
      <?php foreach ($savedLocations as $savedLocation): ?>
        <option value="<?= h($savedLocation) ?>"></option>
      <?php endforeach; ?>
    </datalist>
    <small class="format-hint" id="saved-locations-help">Digite o início de um local usado anteriormente. Se houver uma única sugestão, pressione Tab para completar.</small>
    <label>Subtítulo / assunto
      <input name="title" required maxlength="200" value="<?= h(
          $values["title"],
      ) ?>">
    </label>
    <label>Relatório / descrição
      <textarea name="report" rows="8" required><?= h(
          $values["report"],
      ) ?></textarea>
    </label>
    <small class="format-hint">Parágrafos, listas, citações e formatação WhatsApp continuam disponíveis.</small>
    <div class="edit-request-photos" aria-labelledby="edit-photos-title">
      <div class="edit-photos-heading">
        <div>
          <div class="eyebrow">ANEXOS</div>
          <h2 id="edit-photos-title">Fotos da solicitação</h2>
        </div>
        <span><?= count($photos) ?> <?= count($photos) === 1
     ? "foto"
     : "fotos" ?></span>
      </div>
      <?php if ($photos): ?>
        <div class="edit-photos-grid">
          <?php
          $categoryLabels = [
              "request" => "Referência",
              "execution" => "Execução",
              "legacy" => "Anexo antigo",
          ];
          foreach ($photos as $photo):
              $categoryLabel =
                  $categoryLabels[$photo["category"]] ?? "Anexo"; ?>
            <article class="edit-photo-card">
              <a class="edit-photo-preview" href="photo.php?id=<?= (int) $photo[
                  "id"
              ] ?>">
                <img src="photo.php?id=<?= (int) $photo[
                    "id"
                ] ?>&amp;thumbnail=1" alt="">
              </a>
              <span class="edit-photo-name" title="<?= h(
                  $photo["original_name"],
              ) ?>"><?= h($photo["original_name"]) ?></span>
              <span class="edit-photo-category"><?= h($categoryLabel) ?></span>
              <label class="edit-photo-delete">
                <input type="checkbox" name="delete_photos[]" value="<?= (int) $photo[
                    "id"
                ] ?>">
                <span>Remover foto</span>
              </label>
            </article>
          <?php
          endforeach;
          ?>
        </div>
      <?php else: ?>
        <p class="edit-photos-empty">Ainda não há fotos anexadas.</p>
      <?php endif; ?>
      <label class="edit-photo-upload">Adicionar fotos de referência
        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
      </label>
      <small class="format-hint">As novas fotos serão adicionadas sem substituir as imagens existentes. Para apagar, marque as fotos e salve as alterações.</small>
    </div>
    <div class="row">
      <button type="submit">Salvar alterações</button>
      <a class="button secondary" href="request.php?id=<?= $id ?>">Cancelar</a>
    </div>
  </form>
</section>
<?php bottom(); ?>
