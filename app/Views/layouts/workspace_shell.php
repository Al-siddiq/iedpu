<?php
/** Trusted server-rendered layout; callers authorise route and supply only permitted navigation. */
$items=$navigation??[];
?>
<!doctype html>
<html lang="en" data-base-url="<?= esc(base_url(), 'attr') ?>"<?php foreach (['data-allowed','data-can-request','data-can-approve','data-user-id','data-local-preview','data-channel'] as $key): if (isset($htmlData[$key])): ?> <?= $key ?>="<?= esc($htmlData[$key], 'attr') ?>"<?php endif; endforeach; ?>>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0E3D1D">
<title><?= esc($title) ?> | IEDPU Northern Zone</title>
<link rel="icon" href="<?= esc(base_url('favicon.ico'), 'attr') ?>">
<link rel="manifest" href="<?= esc(base_url('manifest.webmanifest'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/bootstrap.min.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/app-theme.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/workspace-shell.css'), 'attr') ?>">
<?php foreach(($styles??[]) as $style): ?><link rel="stylesheet" href="<?= esc(base_url($style), 'attr') ?>"><?php endforeach; ?>
<script type="module" src="<?= esc(base_url('assets/js/core/workspace-shell.js'), 'attr') ?>"></script>
<?php foreach(($scripts??[]) as $script): ?><script type="module" src="<?= esc(base_url($script), 'attr') ?>"></script><?php endforeach; ?>
</head>
<body class="iedpu-workspace">
<a class="skip-link" href="#workspace-main">Skip to content</a>
<header class="workspace-topbar">
 <a class="workspace-brand" href="<?= esc(site_url('/'), 'attr') ?>">
  <span class="workspace-logo"><img src="<?= esc(base_url('assets/IEDPU.png'), 'attr') ?>" alt="" width="48" height="48"></span>
  <span><strong>IEDPU</strong><small>Northern Zone · <?= esc($workspaceLabel) ?></small></span>
 </a>
 <div class="workspace-top-actions">
  <button type="button" class="workspace-connection" id="workspace-connection" aria-live="polite">Checking connection</button>
  <button type="button" class="workspace-signout" id="workspace-signout">Sign out</button>
 </div>
</header>
<div class="workspace-frame">
 <aside class="workspace-sidebar">
  <h2><?= esc($workspaceLabel) ?></h2>
  <nav aria-label="Workspace navigation">
   <?php foreach($items as $item): ?>
    <a href="<?= esc(site_url($item['path']), 'attr') ?>" class="workspace-nav-link<?= $item['path']===$activePath?' is-current':'' ?>"<?= $item['path']===$activePath?' aria-current="page"':'' ?>>
     <svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'], 'attr') ?>"></use></svg><span><?= esc($item['label']) ?></span>
    </a>
   <?php endforeach; ?>
  </nav>
 </aside>
 <main id="workspace-main" class="workspace-main" tabindex="-1">
  <div class="workspace-inner">
   <p class="workspace-breadcrumb"><?= esc($workspaceLabel) ?> / <strong><?= esc($title) ?></strong></p>
   <div id="workspace-feedback" role="status" aria-live="polite" hidden></div>
   <div class="workspace-content"><?= $content ?></div>
   <footer class="workspace-footer">IEDPU Northern Zone · Membership and administration portal</footer>
  </div>
 </main>
</div>
<nav class="workspace-bottom-nav" aria-label="Mobile workspace navigation">
 <?php foreach(array_slice($items,0,3) as $item): ?>
  <a href="<?= esc(site_url($item['path']), 'attr') ?>"<?= $item['path']===$activePath?' aria-current="page"':'' ?>><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'], 'attr') ?>"></use></svg><span><?= esc($item['short']??$item['label']) ?></span></a>
 <?php endforeach; ?>
 <button type="button" id="workspace-more" aria-controls="workspace-more-panel" aria-expanded="false"><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#list', 'attr') ?>"></use></svg>More</button>
</nav>
<section id="workspace-more-panel" class="workspace-more-panel" hidden aria-label="More workspace destinations">
 <div class="workspace-more-heading"><h2>More</h2><button id="workspace-more-close" type="button">Close</button></div>
 <nav aria-label="All workspace destinations">
  <?php foreach($items as $item): ?><a href="<?= esc(site_url($item['path']), 'attr') ?>"<?= $item['path']===$activePath?' aria-current="page"':'' ?>><?= esc($item['label']) ?></a><?php endforeach; ?>
 </nav>
</section>
</body></html>
