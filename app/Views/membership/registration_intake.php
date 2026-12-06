<div class="registration-module">
<h1><?= $assisted?'Assisted registration':'Existing member registration' ?></h1>
<p class="intro"><?= $assisted?'Guide the member through the notice, details and review.':'Submit your existing membership details for review by your IEDPU branch.' ?> Registration does not verify membership or create a login account.</p>
<p class="registration-warning"><strong>Development only:</strong> use fictitious member details.</p>
<div id="notice" role="status" aria-live="polite">Loading approved form…</div>
<button type="button" id="retry-load" hidden>Retry loading form</button>
<noscript><p>JavaScript is required for secure registration. Enable it and reload.</p></noscript>
<form id="registration-form" autocomplete="off" novalidate hidden>
 <p id="form-title" class="registration-version"></p>
 <ol class="registration-steps" aria-label="Registration progress">
  <li aria-current="step"><span>1</span> Privacy</li><li><span>2</span> Details</li><li><span>3</span> Optional</li><li><span>4</span> Review</li>
 </ol>
 <section class="panel registration-step" data-step="0" aria-labelledby="notice-title">
  <h2 id="notice-title" tabindex="-1"></h2><div id="notice-text" class="registration-notice-text"></div>
  <label class="registration-check"><input type="checkbox" id="acknowledged" required><span><?= $assisted?'I confirm that the member was shown this notice and acknowledged it.':'I acknowledge that I have read this privacy notice.' ?> (required)</span></label>
 </section>
 <section class="panel registration-step" data-step="1" aria-labelledby="details-heading" hidden>
  <h2 id="details-heading" tabindex="-1">Member details</h2><p>Fields marked * are required. <?= $assisted?'Only your currently authorised branch is available.':'Select your existing approved branch.' ?></p><div class="grid" id="basic-fields"></div>
 </section>
 <section class="panel registration-step" data-step="2" aria-labelledby="optional-heading" hidden>
  <h2 id="optional-heading" tabindex="-1">Optional professional information</h2>
  <div id="professional-panel" hidden><p id="consent-text" class="registration-notice-text"></p>
   <label class="registration-check"><input type="checkbox" id="professional-consent"><span><?= $assisted?'The member voluntarily agrees to this optional purpose.':'I voluntarily agree to this optional purpose.' ?></span></label>
   <p>Leaving this unchecked does not affect registration. Withdrawing this choice clears optional information entered on this page.</p>
   <div class="grid" id="professional-fields" hidden></div>
  </div><p id="professional-unavailable" hidden>No optional professional information is requested by this form.</p>
 </section>
 <section class="panel registration-step" data-step="3" aria-labelledby="review-heading" hidden>
  <h2 id="review-heading" tabindex="-1">Review registration</h2>
  <p>Check the details below before submitting for branch verification. Use Back to make corrections.</p>
  <dl id="review-fields" class="registration-review"></dl>
  <p id="review-consent"></p>
  <p>Submitting does not issue an official membership number or verified status.</p>
 </section>
 <div id="step-feedback" role="alert" hidden></div>
 <div class="registration-actions"><button type="button" id="back" hidden>Back</button><button type="button" id="next" class="primary">Continue</button><button type="submit" id="submit-registration" class="primary" hidden>Submit for branch verification</button></div>
</form>
<section class="panel registration-receipt" id="receipt" hidden aria-labelledby="receipt-heading">
 <h2 id="receipt-heading" tabindex="-1">Registration received</h2><p>Pending branch verification</p>
 <p>Submission reference</p><strong id="reference"></strong>
 <p><?= $assisted?'Give this reference to the member.':'Keep this reference for your records.' ?> The branch will review the submission. No official membership number or verified status has been issued.</p>
 <button id="another" type="button" class="primary">Start another registration</button>
</section>
</div>
