<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E3D1D">
    <link rel="manifest" href="<?= esc(base_url('manifest.webmanifest'), 'attr') ?>">
    <link rel="icon" href="<?= esc(base_url('favicon.ico'), 'attr') ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= esc(base_url('assets/icons/favicon-32.png'), 'attr') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= esc(base_url('assets/icons/favicon-16.png'), 'attr') ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= esc(base_url('assets/icons/favicon-48.png'), 'attr') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= esc(base_url('assets/icons/apple-touch-icon.png'), 'attr') ?>">
    <meta name="description" content="IEDPU Northern Zone membership and administration portal — membership information and secure account access.">
    <title>IEDPU Northern Zone | Digital Portal</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/bootstrap.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/app-theme.css'), 'attr') ?>">
</head>
<body>
<?php
$registrationAvailable=\App\Modules\Membership\RegistrationIntake::enabled();
$publicItems=[
 ['path'=>'/','label'=>'Home','short'=>'Home','icon'=>'house-door'],
 ['path'=>'app','label'=>'My workspace','short'=>'Workspace','icon'=>'person-circle'],
 ['path'=>'constitution/2015','label'=>'Constitution','short'=>'Constitution','icon'=>'book'],
 ['path'=>'invitation/activate','label'=>'Activate account','short'=>'Activate','icon'=>'person-check'],
];
if($registrationAvailable)array_splice($publicItems,2,0,[['path'=>'registration','label'=>'Member registration','short'=>'Register','icon'=>'person-plus']]);
$serviceCards=[
 ['path'=>'app','label'=>'My workspace','icon'=>'person-circle','tone'=>'tone-red','description'=>'Sign in securely to access your authorised portal services.','action'=>'Open workspace'],
 ['path'=>$registrationAvailable?'registration':null,'label'=>'Membership registration','icon'=>'person-plus','tone'=>'tone-teal','description'=>$registrationAvailable?'Submit an existing-member registration for branch review.':'Membership registration is not currently open.','action'=>'Register'],
 ['path'=>'constitution/2015','label'=>'IEDPU Constitution','icon'=>'book','tone'=>'tone-navy','description'=>'Read the source-derived 2015 constitutional reference.','action'=>'Read Constitution'],
 ['path'=>'invitation/activate','label'=>'Activate account','icon'=>'shield-check','tone'=>'tone-gold','description'=>'Use an authorised account invitation to activate access.','action'=>'Activate account'],
];
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div id="app" v-cloak data-base-url="<?= esc($portalBaseUrl, 'attr') ?>">
    <div class="portal-layout">
        <header class="portal-topbar">
            <a class="brand" href="<?= esc(site_url('/'), 'attr') ?>">
                <span class="brand-mark"><img src="<?= esc(base_url('assets/IEDPU.png'), 'attr') ?>" alt="" width="47" height="47"></span>
                <span class="brand-name"><strong>IEDPU</strong><small>Northern Zone · Digital Portal</small></span>
            </a>
            <div class="topbar-actions">
                <button type="button" class="connection-chip" :class="connectionClass"
                    :disabled="checking" @click="refreshHealth" :aria-label="'Check connection. ' + connectionLabel"
                    :title="connectionLabel">
                    <span class="status-dot" aria-hidden="true"></span><span class="connection-label">{{ connectionLabel }}</span>
                </button>
                <a class="btn btn-primary btn-sm public-sign-in" href="<?= esc(site_url('app'), 'attr') ?>">Sign in</a>
            </div>
        </header>

        <div class="portal-body">
            <aside class="portal-sidebar" aria-label="Portal navigation">
                <div class="sidebar-heading">EXPLORE THE PORTAL</div>
                <nav aria-label="Main navigation">
                    <?php foreach($publicItems as $item): ?>
                    <a href="<?= esc(site_url($item['path']), 'attr') ?>" class="nav-entry<?= $item['path']==='/'?' active':'' ?>"<?= $item['path']==='/'?' aria-current="page"':'' ?>>
                        <span class="nav-symbol"><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'], 'attr') ?>"></use></svg></span><span><?= esc($item['label']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </nav>
                <div class="sidebar-notice">
                    <span class="notice-icon" aria-hidden="true"><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#info-circle"></use></svg></span>
                    <div><p>Sign in to access the services assigned to your account.</p><p><a href="<?= esc(site_url('constitution/2015'), 'attr') ?>">Read the 2015 Constitution</a> (source-derived reading copy).</p></div>
                </div>
            </aside>

            <main id="main-content" class="portal-main" tabindex="-1">
                <div class="main-inner">
                    <div class="breadcrumb-line" aria-label="Current location">
                        <span>IEDPU Northern Zone</span><span aria-hidden="true">/</span><strong>Public home</strong>
                    </div>

                    
                        <section class="hero-panel" aria-labelledby="home-heading">
                            <div class="hero-copy">
                                <span class="eyebrow">THE NORTHERN ZONE · ONE CONNECTED COMMUNITY</span>
                                <h1 id="home-heading">A simpler way to serve our members.</h1>
                                <p>A digital home for membership information, branch coordination and accountable administration — designed for the people who use it every day.</p>
                                <div class="hero-actions">
                                    <a class="btn btn-light btn-lg" href="<?= esc(site_url('app'), 'attr') ?>">Open my workspace <svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#arrow-right"></use></svg></a>
                                    <?php if($registrationAvailable): ?><a class="hero-text-link" href="<?= esc(site_url('registration'), 'attr') ?>">Register as an existing member <svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#arrow-right"></use></svg></a><?php endif; ?>
                                    <a class="hero-text-link" href="<?= esc(base_url('constitution/2015'), 'attr') ?>">Read the 2015 Constitution <svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#book"></use></svg></a>
                                </div>
                            </div>
                            <div class="hero-art" aria-hidden="true">
                                <div class="art-circle art-circle-one"></div><div class="art-circle art-circle-two"></div>
                                <div class="art-tile"><span class="art-icon" aria-hidden="true"><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#people-fill"></use></svg></span><span>People first</span><strong>One community</strong></div>
                                <div class="art-tile art-tile-secondary"><span class="art-icon" aria-hidden="true"><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#shield-check"></use></svg></span><span>Clear records</span><strong>Trusted service</strong></div>
                            </div>
                        </section>

                        <div class="section-intro">
                            <div><span class="eyebrow eyebrow-dark">BUILT FOR EVERY RESPONSIBILITY</span><h2>One portal. Clear spaces for everyone.</h2></div>
                            <p>Access information and available portal services.</p>
                        </div>
                        <div class="preview-grid">
                            <?php foreach($serviceCards as $item): ?>
                            <?php if($item['path']!==null): ?><a class="preview-card" href="<?= esc(site_url($item['path']), 'attr') ?>"><?php else: ?><div class="preview-card service-unavailable"><?php endif; ?>
                                <span class="preview-icon <?= esc($item['tone'], 'attr') ?>"><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'], 'attr') ?>"></use></svg></span>
                                <strong><?= esc($item['label']) ?></strong><span class="preview-description"><?= esc($item['description']) ?></span>
                                <span class="preview-arrow"><?= esc($item['path']!==null?$item['action']:'Not currently available') ?></span>
                            <?php if($item['path']!==null): ?></a><?php else: ?></div><?php endif; ?>
                            <?php endforeach; ?>
                        </div>

                        <div class="info-strip" role="note"><span class="info-strip-icon" aria-hidden="true"><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#info-circle"></use></svg></span><p><strong>Membership and account access.</strong> Registration is subject to branch verification. An account invitation is separate from membership registration.</p></div>
                    
                    <footer class="portal-footer"><span>© {{ year }} IEDPU Northern Zone · Digital Portal</span><span>Built for clarity, accessibility and accountability</span></footer>
                </div>
            </main>
        </div>

        <nav class="mobile-bottom-nav" aria-label="Mobile portal navigation">
            <?php foreach($publicItems as $item): ?><a href="<?= esc(site_url($item['path']), 'attr') ?>"<?= $item['path']==='/'?' aria-current="page" class="active"':'' ?>><span class="mobile-nav-symbol"><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'], 'attr') ?>"></use></svg></span><span><?= esc($item['short']) ?></span></a><?php endforeach; ?>
        </nav>
    </div>
</div>
<noscript><div class="no-script-warning">JavaScript is required for interactive portal features. Please enable JavaScript and reload.</div></noscript>
<div id="frontend-error" class="frontend-error" role="alert" hidden>
    The portal could not start. Please reload the page or contact support.
</div>
<section id="pwa-notice" class="pwa-notice" hidden aria-label="Portal installation and updates">
    <p id="pwa-message" role="status"></p>
    <button id="pwa-install" type="button" class="btn btn-primary btn-sm" hidden><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#download"></use></svg> Install portal</button>
    <button id="pwa-update" type="button" class="btn btn-primary btn-sm" hidden><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#arrow-clockwise"></use></svg> Refresh to update</button>
    <button id="pwa-dismiss" type="button" class="btn btn-outline-secondary btn-sm"><svg class="bi" aria-hidden="true" focusable="false"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg'), 'attr') ?>#x-lg"></use></svg> Dismiss</button>
</section>
<script defer src="<?= esc(base_url('assets/js/vendor/dexie.min.js'), 'attr') ?>"></script>
<script defer src="<?= esc(base_url('assets/js/vendor/vue.global.prod.js'), 'attr') ?>"></script>
<script defer type="module" src="<?= esc(base_url('assets/js/core/app.js'), 'attr') ?>"></script>
<script type="module" src="<?= esc(base_url('assets/js/core/pwa.js'), 'attr') ?>"></script>
</body>
</html>
