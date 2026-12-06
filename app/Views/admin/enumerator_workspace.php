<div class="registration-module">
<h1>My assigned branch</h1>
<p class="intro">View your current authorised branch allocation and help existing members submit registration for branch verification.</p>
<div id="notice" role="status" aria-live="polite">Checking access…</div>
<section class="panel" aria-labelledby="allocation-heading">
 <h2 id="allocation-heading">Current allocation</h2>
 <ul id="branches" class="allocation-list"></ul>
 <p id="allocation-empty" hidden>No active allocation is available. Contact the authorised administrator if you believe this is incorrect.</p>
 <?php if (\App\Modules\Membership\RegistrationIntake::enabled()): ?>
 <a id="start-registration" class="btn btn-primary" href="<?= esc(site_url('enumerator/register'), 'attr') ?>" hidden>Start assisted registration</a>
 <?php else: ?><p>Registration is currently unavailable.</p><?php endif; ?>
</section>
<section class="panel"><h2>Enumerator responsibilities</h2><ul>
<li>Register existing IEDPU members for your authorised branch only.</li>
<li>Show the approved privacy notice and obtain the member's acknowledgement.</li>
<li>Record optional professional information only with the member's voluntary consent.</li>
<li>Give the member the submission reference. Verification remains a separate branch process.</li></ul></section>
</div>
