<h1><?= esc($title) ?></h1>
<section class="panel dashboard-welcome"><h2>Welcome back</h2><p><?= $surface==='app'?'Choose an available workspace or account service.':'Choose a service that your account is authorised to use.' ?></p></section>
<?php if(!$items): ?><section class="panel"><h2>No services assigned</h2><p>Your account is signed in. Contact an authorised IEDPU officer if you need access to a service.</p><a class="btn btn-outline-primary" href="<?= esc(site_url('/'),'attr') ?>">Public homepage</a></section><?php else: ?>
<div class="dashboard-service-grid">
<?php foreach($items as $item): ?><a class="dashboard-service" href="<?= esc(site_url($item['path']),'attr') ?>"><span class="dashboard-service-icon"><svg class="bi" aria-hidden="true"><use href="<?= esc(base_url('assets/icons/bootstrap-icons.svg').'#'.$item['icon'],'attr') ?>"></use></svg></span><strong><?= esc($item['label']) ?></strong><span><?= esc($item['description']) ?></span><span class="dashboard-service-action">Open service</span></a><?php endforeach; ?>
</div><?php endif; ?>
