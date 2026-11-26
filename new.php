<?php require "includes/bootstrap.php";
require "includes/layout.php";
must_admin();
$error = "";
$subs = $db
    ->query(
        "SELECT id,name,email FROM users WHERE role='subcontractor' ORDER BY name",
    )
    ->fetchAll(PDO::FETCH_ASSOC);
$savedLocations = get_request_locations($db);
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf();
    $sub = (int) ($_POST["subcontractor_id"] ?? 0);
    $location = trim($_POST["location"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $report = trim($_POST["report"] ?? "");
    $type = $_POST["type"] ?? "";
    $valid = in_array($sub, array_column($subs, "id"), false);
    if (
        !$valid ||
        !$location ||
        !$title ||
        !$report ||
        !in_array($type, ["client", "inspection"], true)
    ) {
        $error = "Preencha todos os campos corretamente.";
    } else {
        try {
            $db->beginTransaction();
            $s = $db->prepare(
                "INSERT INTO requests(subcontractor_id,location,title,report,type) VALUES(?,?,?,?,?)",
            );
            $s->execute([$sub, $location, $title, $report, $type]);
            $id = (int) $db->lastInsertId();
            save_photos($db, $id, "request");
            $db->commit();
            $subcontractor = null;
            foreach ($subs as $candidate) {
                if ((int) $candidate["id"] === $sub) {
                    $subcontractor = $candidate;
                    break;
                }
            }
            $mailSent = $subcontractor
                ? send_request_notification(
                    $subcontractor["email"],
                    $subcontractor["name"],
                    $location,
                    $title,
                    $report,
                    $type,
                    user()["name"] ?? "",
                    $id,
                )
                : false;
            flash(
                $mailSent
                    ? "Solicitação cadastrada e entregue ao servidor de e-mail."
                    : "Solicitação cadastrada, mas o aviso não foi enviado. Verifique a configuração SMTP e os logs do PHP.",
            );
            redirect("request.php?id=" . $id);
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}
top("Nova solicitação");
?><div class="heading"><div><div class="eyebrow">ADMINISTRAÇÃO</div><h1>Nova solicitação</h1><p>Fotos de cliente são urgentes; checagens são normais.</p></div></div><section class="card pad form-wide"><?php if (
    $error
): ?><div class="error"><?= h(
    $error,
) ?></div><?php endif; ?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= csrf() ?>"><div class="two"><label>Subcontrato responsável<select name="subcontractor_id" required><option value="">Selecione</option><?php foreach (
    $subs
    as $s
): ?><option value="<?= $s["id"] ?>"><?= h(
    $s["name"],
) ?></option><?php endforeach; ?></select></label><label>Categoria<select name="type" required><option value="client">Pedido do cliente (urgente)</option><option value="inspection">Foto de checagem (normal)</option></select></label></div><label>Nome do local (título)<div class="location-autocomplete"><input name="location" aria-autocomplete="list" aria-controls="location-suggestions" aria-expanded="false" aria-describedby="saved-locations-help" required placeholder="Ex.: Burtons Framingham"><div class="location-suggestions" id="location-suggestions" role="listbox" hidden></div></div></label><datalist id="saved-locations" hidden><?php foreach (
    $savedLocations
    as $savedLocation
): ?><option value="<?= h($savedLocation) ?>"></option><?php endforeach; ?></datalist><small class="format-hint" id="saved-locations-help">Digite o início de um local usado anteriormente. Se houver uma única sugestão, pressione Tab para completar.</small><label>Subtítulo / assunto<input name="title" required placeholder="Ex.: Detalhar piso do banheiro"></label><label>Relatório / descrição<textarea name="report" rows="6" required placeholder="Cole ou escreva a solicitação. Parágrafos e listas serão preservados."></textarea></label><small class="format-hint">Formatação WhatsApp: *negrito*, _itálico_, ~tachado~, linhas começando com • ou - e citações começando com &gt;.</small><label>Fotos de referência (adicione quantas precisar; o subcontrato também poderá visualizar)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label><small class="format-hint">Você pode selecionar mais fotos depois; elas serão adicionadas à lista. Use × na miniatura para remover antes de cadastrar.</small><button>Cadastrar solicitação</button></form></section><?php bottom(); ?>
