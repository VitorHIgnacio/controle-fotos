<?php
function layout_icon(string $name): string
{
    $icons = [
        "dashboard" =>
            '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        "history" =>
            '<path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        "report" =>
            '<path d="M4 19V5"/><path d="M4 19h17"/><path d="m7 15 4-4 3 2 6-7"/><path d="M16 6h4v4"/>',
        "bell" =>
            '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        "new" => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        "team" =>
            '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        "help" =>
            '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.2 1.8c-1.1 1-1.8 1.3-1.8 2.7"/><path d="M12 17h.01"/>',
        "logout" =>
            '<path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
    ];
    $content = $icons[$name] ?? "";
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
        $content .
        "</svg>";
}

function top(string $title): void
{
    $u = user();
    $activePage = basename($_SERVER["PHP_SELF"] ?? "");
    ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(
    $title,
) ?> | Controle de Fotos</title><link rel="icon" type="image/png" href="image.png"><link rel="apple-touch-icon" href="image.png"><link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../assets/css/style.css") ?>"></head><body class="<?= $u ? "has-sidebar" : "auth-page" ?>">
  <div class="page-loader" id="page-loader" role="status" aria-live="polite" aria-label="Carregando Controle de Fotos" aria-hidden="true" hidden>
    <div class="page-loader-card">
      <div class="page-loader-brand">
        <span class="page-loader-mark" aria-hidden="true">C</span>
        <span><strong>CONTROLE</strong><small>FOTOS &amp; SOLICITAÇÕES</small></span>
      </div>
      <div class="loader-orbit" aria-hidden="true"><span></span><i></i></div>
      <p>Preparando seu ambiente</p>
      <div class="loader-track" aria-hidden="true"><span></span></div>
      <small class="loader-caption">CARREGANDO SOLICITAÇÕES</small>
    </div>
  </div>
<?php if ($u): ?>
  <header class="mobile-topbar">
    <a class="sidebar-brand mobile-brand" href="dashboard.php" aria-label="Controle de Fotos, início">
      <span class="brand-mark" aria-hidden="true">C</span>
      <span class="brand-copy"><strong>CONTROLE</strong><small>FOTOS & SOLICITAÇÕES</small></span>
    </a>
    <button class="sidebar-toggle" type="button" aria-label="Abrir menu" aria-controls="app-sidebar" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </header>
  <button class="sidebar-scrim" type="button" data-sidebar-close aria-label="Fechar menu"></button>
  <div class="app-frame">
    <aside class="app-sidebar" id="app-sidebar" aria-label="Navegação principal">
      <a class="sidebar-brand desktop-brand" href="dashboard.php" aria-label="Controle de Fotos, início">
        <span class="brand-mark" aria-hidden="true">C</span>
        <span class="brand-copy"><strong>CONTROLE</strong><small>FOTOS & SOLICITAÇÕES</small></span>
      </a>
      <div class="sidebar-section-label">MENU PRINCIPAL</div>
      <nav class="sidebar-nav">
        <a class="sidebar-link <?= $activePage === "dashboard.php"
            ? "is-active"
            : "" ?>" href="dashboard.php" <?= $activePage === "dashboard.php"
    ? 'aria-current="page"'
    : "" ?>>
          <?= layout_icon("dashboard") ?><span>Dashboard</span>
        </a>
        <a class="sidebar-link <?= $activePage === "history.php"
            ? "is-active"
            : "" ?>" href="history.php" <?= $activePage === "history.php"
    ? 'aria-current="page"'
    : "" ?>>
          <?= layout_icon("history") ?><span>Histórico</span>
        </a>
        <a class="sidebar-link <?= $activePage === "monthly-report.php"
            ? "is-active"
            : "" ?>" href="monthly-report.php" <?= $activePage ===
"monthly-report.php"
    ? 'aria-current="page"'
    : "" ?>>
          <?= layout_icon("report") ?><span>Relatório mensal</span>
        </a>
        <?php if ($u["role"] === "admin"): ?>
          <div class="sidebar-section-label sidebar-section-spaced">ADMINISTRAÇÃO</div>
          <a class="sidebar-link <?= $activePage === "new.php"
              ? "is-active"
              : "" ?>" href="new.php" <?= $activePage === "new.php"
    ? 'aria-current="page"'
    : "" ?>>
            <?= layout_icon("new") ?><span>Nova solicitação</span>
          </a>
          <a class="sidebar-link <?= $activePage === "subcontractors.php"
              ? "is-active"
              : "" ?>" href="subcontractors.php" <?= $activePage ===
"subcontractors.php"
    ? 'aria-current="page"'
    : "" ?>>
            <?= layout_icon("team") ?><span>Subcontratos</span>
          </a>
        <?php endif; ?>
        <div class="sidebar-section-label sidebar-section-spaced">SUPORTE</div>
        <a class="sidebar-link <?= $activePage === "help.php"
            ? "is-active"
            : "" ?>" href="help.php" <?= $activePage === "help.php"
    ? 'aria-current="page"'
    : "" ?>>
          <?= layout_icon("help") ?><span>Ajuda</span>
        </a>
      </nav>
      <div class="sidebar-bottom">
        <div class="sidebar-user">
          <span class="user-avatar" aria-hidden="true"><?= h(
              user_initials($u["name"]),
          ) ?></span>
          <span class="sidebar-user-copy"><strong><?= h(
              $u["name"],
          ) ?></strong><small><?= $u["role"] === "admin"
    ? "Administrador"
    : "Subcontratado" ?></small></span>
        </div>
        <a class="sidebar-link sidebar-logout" href="logout.php">
          <?= layout_icon("logout") ?><span>Sair da conta</span>
        </a>
      </div>
    </aside>
    <main class="app-main">
      <div class="container">
        <div class="notification-toolbar">
          <details class="notifications" data-csrf="<?= csrf() ?>">
            <summary>
              <?= layout_icon("bell") ?><span>Notificações</span>
              <span class="notification-dot" hidden><span class="notification-screen-reader">Novas notificações</span></span>
            </summary>
            <div class="notification-panel">
              <p class="notification-feedback" role="status">Carregando notificações…</p>
              <ul class="notification-list"></ul>
            </div>
          </details>
        </div>
<?php else: ?>
  <main class="container">
<?php endif; ?>
<?php if (isset($_SESSION["flash"])): ?><div class="notice"><?= h(
    $_SESSION["flash"],
) ?></div><?php unset($_SESSION["flash"]);endif; ?>
<?php
}
function bottom(): void
{
    if (
        user()
    ): ?></div><footer>Controle interno • Fotos de solicitações e checagens</footer></main></div><?php else: ?><footer>Controle interno • Fotos de solicitações e checagens</footer></main><?php endif; ?><script src="assets/js/app.js?v=<?= filemtime(
    __DIR__ . "/../assets/js/app.js",
) ?>"></script></body></html><?php
}
