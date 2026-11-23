<?php
function top(string $title): void
{
    $u = user(); ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(
    $title,
) ?> | Controle de Fotos</title><link rel="icon" type="image/png" href="image.png"><link rel="apple-touch-icon" href="image.png"><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(
    __DIR__ . "/../assets/css/style.css",
) ?>"></head><body>
<header class="bar"><div class="brand">● <span>CONTROLE</span><small>FOTOS & SOLICITAÇÕES</small></div><?php if (
    $u
): ?><nav><a href="dashboard.php">Dashboard</a><?php if (
    $u["role"] === "admin"
): ?><a href="new.php">Nova solicitação</a><a href="subcontractors.php">Subcontratos</a><?php endif; ?><span class="who"><?= h(
    $u["name"],
) ?></span><a class="logout" href="logout.php">Sair</a></nav><?php endif; ?></header>
<main class="container"><?php if (
    isset($_SESSION["flash"])
): ?><div class="notice"><?= h($_SESSION["flash"]) ?></div><?php unset(
    $_SESSION["flash"],
);endif; ?>
<?php
}
function bottom(): void
{
    ?><footer>Controle interno • Fotos de solicitações e checagens</footer></main><script src="assets/js/app.js?v=<?= filemtime(
        __DIR__ . "/../assets/js/app.js",
    ) ?>"></script></body></html><?php
}
