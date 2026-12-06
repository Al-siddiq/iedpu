# UI-WP03 — Committee workspace integration

Date: 6 December 2026. Owner accepted UI-WP02 and authorised UI-WP03. Follow the owner-approved P3 UI Realignment and Brand Decision; no production activation.

## Implementation

The protected directory, geography, official offices, enumerator administration, registration configuration, invitations and account security now render through the shared workspace layout and the effective navigation service. Branch management already uses this layout and remains unchanged. Directory navigation selects Committee or branch according to effective scope; personal account security uses the application surface. Presentation does not authorise requests: existing controllers, business APIs, scopes, MFA, CSRF, session and audit checks remain authoritative.

The common green palette, white-backed logo, desktop sidebar, mobile bottom navigation, feedback, forms, panels and responsive record cards replace the legacy standalone layouts. Original page scripts and form hooks are retained; record labels derive from the table headers after dynamically rendered rows. No public homepage redesign, database migrations, seeds, permission changes, or service-worker changes.

Invitation request and decision reasons start empty. The existing approvals.view entitlement can display pending requests without decision controls; approvals.decide remains required for decisions. The local token UI and automatic preview request are limited to the existing development/local/disposable database gate and the requesting permission; the API additionally enforces ownership and token state. Normal issue feedback describes queueing, not guaranteed delivery. The local preview security gate and delivery service remain unchanged. Development-only operational warnings remain where accurate.

## Manual acceptance (ENG-018)

- Sign in and complete MFA using the existing authorised account; check the Committee navigation and all pages the account is authorised to use. Verify active navigation, logo, sign-out, connection indicator and desktop sidebar.
- Open directory tabs, paginate, and inspect scoped records. Check that a branch-scoped directory uses branch navigation if an authorised scoped account already exists.
- Verify zone, state/FCT and coverage forms, bulk import preview, branch dropdowns, office catalogue and term actions, enumerator profiles and allocation history, privacy/form version views and field rules. Use development records only.
- Check responsive record cards and form controls at mobile widths; verify labels, focus, keyboard access, More navigation and no page-level overflow.
- Test invitation role-specific views only where already authorised; confirm local preview is absent on the permanent development database and actual approval rules are unchanged. Do not send real invitations as an acceptance test.
- Check account password visibility controls and validation. A real password change invalidates sessions; do so only if intentionally desired.
- Confirm unauthorised direct routes still refuse access; verify audit integrity with the existing command. No new data setup is required for this UI work.

Static review: original functional DOM IDs retained, shared data attributes escaped in an allowlist, changed JS syntax checked with Node. PHP lint, browser and authorised runtime acceptance must be performed in the owner's XAMPP installation; no PHP runtime available in the editing environment. UI-WP04 remains separate.
