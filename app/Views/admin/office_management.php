<!doctype html>
<html lang="en" data-base-url="<?= esc(base_url(), 'attr') ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Official Offices | IEDPU</title><link rel="stylesheet" href="<?= esc(base_url('assets/css/branch-management.css'), 'attr') ?>">
<script type="module" src="<?= esc(base_url('assets/js/pages/office-management.js'), 'attr') ?>"></script></head>
<body><header><a href="<?= esc(base_url(), 'attr') ?>">IEDPU Northern Zone</a><span>Organisation administration</span></header>
<main><p class="eyebrow">P3 · WP03-A</p><h1>Official offices and terms</h1>
<p class="intro">Record constitutional offices and the people who hold them. These records do not create login accounts or grant portal permissions. Development records only.</p>
<div id="notice" role="status" aria-live="polite">Loading…</div>
<section class="panel"><h2 id="office-heading">Add office type</h2><form id="office-form"><input type="hidden" name="id"><div class="grid">
<label>Office code<input name="office_code" required maxlength="80"></label>
<label>Office title<input name="office_name" required maxlength="150"></label>
<label>Organisational level<select name="organisational_level" required><option value="zone">Zone</option><option value="branch">Branch</option><option value="national">National (reference only)</option></select></label>
<label>Constitution reference<input name="source_section" maxlength="80"></label>
<label class="wide">Description<textarea name="description" maxlength="5000"></textarea></label>
<label class="wide">Reason<textarea name="reason" required maxlength="500"></textarea></label></div>
<div class="actions"><button type="submit" class="primary">Save office</button><button type="reset">Clear</button></div></form></section>
<section class="panel"><h2>Record current holder</h2><form id="term-form"><div class="grid">
<label>Official office<select name="office_id" required></select></label><label>Zone<select name="zone_id" required></select></label>
<label>Branch (branch offices only)<select name="branch_id"></select></label><label>Holder's name<input name="holder_name_snapshot" maxlength="180" required></label>
<label>Term start<input type="date" name="term_start_date" required></label><label>Expected end (optional)<input type="date" name="term_end_date"></label>
<label>Appointment method<input name="appointment_method" maxlength="30"></label><label>Appointment reference<input name="appointment_reference" maxlength="150" required></label>
<label class="wide">Reason<textarea name="reason" maxlength="500" required></textarea></label></div><button type="submit" class="primary">Record term</button></form></section>
<section class="panel"><h2>Office catalogue</h2><div class="table-wrap"><table><thead><tr><th>Office</th><th>Level</th><th>Status</th><th>Actions</th></tr></thead><tbody id="offices"></tbody></table></div></section>
<section class="panel"><h2 id="history-heading">Term history</h2><div class="table-wrap"><table><thead><tr><th>Holder</th><th>Location</th><th>Dates</th><th>Status</th><th>Action</th></tr></thead><tbody id="terms"></tbody></table></div>
<div class="actions"><button id="previous" disabled>Previous</button><button id="next" disabled>Next</button></div></section>
<section class="panel" id="close-panel" hidden><h2>Close selected term</h2><form id="close-form"><input type="hidden" name="id"><div class="grid">
<label>Closing date<input type="date" name="term_end_date" required></label><label>Closing status<select name="assignment_status"><option value="completed">Completed</option><option value="vacated">Vacated</option><option value="revoked">Revoked</option></select></label>
<label class="wide">Reason<textarea name="reason" maxlength="500" required></textarea></label></div><button type="submit" class="primary">Close term</button></form></section>
</main></body></html>