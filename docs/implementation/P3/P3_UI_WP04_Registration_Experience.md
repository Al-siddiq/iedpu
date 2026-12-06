# UI-WP04 — Enumerator and membership registration experience

Date: 6 December 2026. Owner tested and accepted UI-WP03 and authorised UI-WP04. Implements the approved P3 UI Realignment and Brand Decision, REG-001–012, and accepted WP03-D intake behaviour.

## Delivered
- /enumerator/workspace uses the authorised shared workspace shell, current allocation cards, meaningful no-allocation state and a registration action only when the existing API reports a current allocation and the development intake gate is enabled.
- /enumerator/register uses the same authenticated shell and the existing session, MFA and scope enforcement. /registration uses a branded public registration layout without authenticated navigation or account requirements.
- Both channels share one guided form: approved privacy notice and required acknowledgement, details generated from the current active rules and eligible branch lookups, separate optional professional consent and fields, review and explicit submission. A single eligible assisted branch is preselected; it remains a normal submitted field. Back preserves entries in page memory; withdrawing consent clears and disables optional fields.
- Review displays labels (not lookup IDs) and acknowledgement/consent state; receipt displays only the submission reference and pending branch verification message. Successful submission clears entered personal data, review contents and in-memory pending payload.
- Existing request key and exact payload are reused after an uncertain outcome. Editing and Back are locked until retry succeeds; no private storage or offline queue. Definite initial validation denial allows correction. A later denial after an uncertain attempt retains the pending payload rather than silently allowing a second registration.
- Existing development-only gate, API, server validation, branch scope, duplicate detection, audit, privacy/version checks, member status and reference sequence remain unchanged. No database changes, seeders, or new permissions. Public homepage is unchanged.

## Manual acceptance (ENG-018)
Use existing development database and fictitious details. Existing active approved form/notice and eligible branch are required; do not enable production registration.
1. Open /registration; verify logo and responsive layout without authentication. Attempt to continue without notice acknowledgement.
2. Verify configured fields, required input validation, branch dropdown and Back navigation. Try optional consent unchecked, checked, then withdrawn; verify fields clear and remain omitted. Check review labels and consent summary.
3. Submit a fictitious registration; confirm pending receipt and reference, no official membership number/login; start another and verify no personal details carry over.
4. With an already authorised enumerator, open /enumerator/workspace and /enumerator/register. Verify allocation card, current branch-only options, assisted wording, review and receipt. With no current allocation, verify no start action and no eligible form submission.
5. Simulate a transient network failure during submission; restore connectivity and retry the same payload. Verify locked controls and one reference. Do not reload or start another submission while outcome is uncertain.
6. Check narrow mobile and desktop widths, keyboard focus, step validation, sign out, denied route and disabled intake gate. Verify existing audit chain.
7. Confirm no localStorage/sessionStorage or private offline cache use; PWA consolidation remains UI-WP05.

Static review and Node syntax checks passed for changed JavaScript. PHP CLI and browser/runtime acceptance are unavailable in the editing environment; owner XAMPP verification remains required. No production activation.
