<!doctype html>
<html lang="en" data-base-url="<?= esc(base_url(), 'attr') ?>" data-channel="self">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0E3D1D">
<title>Membership registration | IEDPU Northern Zone</title>
<link rel="icon" href="<?= esc(base_url('favicon.ico'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/bootstrap.min.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/app-theme.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('assets/css/workspace-shell.css'), 'attr') ?>">
<script type="module" src="<?= esc(base_url('assets/js/pages/registration-intake.js'), 'attr') ?>"></script>
</head>
<body class="iedpu-workspace public-registration">
<a class="skip-link" href="#workspace-main">Skip to registration</a>
<header class="workspace-topbar"><a class="workspace-brand" href="<?= esc(site_url('/'), 'attr') ?>"><span class="workspace-logo"><img src="<?= esc(base_url('assets/IEDPU.png'), 'attr') ?>" alt="" width="48" height="48"></span><span><strong>IEDPU</strong><small>Northern Zone · Membership</small></span></a><a class="registration-home" href="<?= esc(site_url('/'), 'attr') ?>">Home</a></header>
<main id="workspace-main" tabindex="-1" class="workspace-content registration-public-main">
<p class="workspace-breadcrumb">Membership / Registration</p>
<?= view('membership/registration_intake', ['assisted'=>false]) ?>
<footer class="workspace-footer">IEDPU Northern Zone · Membership and administration portal</footer>
</main>
</body></html>
