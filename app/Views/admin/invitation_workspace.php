<div class="committee-module">
<div class="heading">
    <div><h1>Invitation management</h1>
      <p>Submit an invitation request, approve it with a different officer, then issue the invitation.</p></div>
    <span class="secure-label">Secure session · MFA verified</span>
  </div>
  <div id="notice" class="notice" role="status" aria-live="polite">Loading your invitation workspace…</div>

  <?php if ($canRequest): ?>
  <section class="panel" id="request-panel">
    <div class="panel-heading"><div><h2>Submit an invitation request</h2>
      <p>Select the pre-created account that should receive an invitation.</p></div><span class="step">01</span></div>
    <form id="request-form">
      <label for="candidate">Invitation recipient</label>
      <select id="candidate" name="candidate" required><option value="">Loading eligible accounts…</option></select>
      <label for="request-reason">Reason for invitation</label>
      <textarea id="request-reason" name="reason" minlength="10" maxlength="500" required></textarea>
      <button class="primary" type="submit">Submit invitation request</button>
    </form>
  </section>
  <?php endif; ?>

  <?php if ($canApprove || $canView): ?>
  <section class="panel" id="approval-panel">
    <div class="panel-heading"><div><h2>Pending invitation requests</h2>
      <p>Approval requires a different authorised officer from the requesting officer.</p></div><span class="step">02</span></div>
    <div id="pending-list" class="record-list"><p class="empty">Loading requests…</p></div>
  </section>
  <?php endif; ?>

  <?php if ($canRequest): ?>
  <section class="panel" id="my-requests-panel">
    <div class="panel-heading"><div><h2>My invitation requests</h2>
      <p>Once another authorised officer approves, return here to issue the invitation.</p></div><span class="step">03</span></div>
    <div id="my-requests-list" class="record-list"><p class="empty">Loading your requests…</p></div>
  </section>
  <?php endif; ?>

  <?php if ($localPreview): ?>
  <section class="panel local-panel">
    <h2>Activate the invitation without sending email</h2>
    <p>Disposable database only. Use reserved test recipient addresses. After the requesting officer issues an approved invitation, use the local preview button to obtain its activation token. The preview itself does not send email or SMS.</p>
    <a class="secondary" href="<?= esc(site_url('invitation/activate'), 'attr') ?>">Open invitation activation page</a>
    <p class="small">Keep this workflow on <code>iedpu_disposable_invitation</code>. Do not use it with the permanent development account database.</p>
  </section>
  <?php endif; ?>
</div>
