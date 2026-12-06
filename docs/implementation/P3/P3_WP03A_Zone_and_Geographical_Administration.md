# P3-WP03-A — Zone and geographical administration (GEO-WP1–5)

Owner approved implementation plan on 6 December 2026: retain Business Blueprint §6.2, SRS §7.5, Database Schema §4.1–4.4, ENG-002/003/011/023. Existing development DB and persistent account are authorised for local development; no production activation.

## Implemented
- /administration/organisation: manage the zones, Nigerian state/FCT catalogue and separate dated coverage records; view-only with global organisation.view, writes with global organisation.manage and verified MFA session. No fixed zone IDs/names or mandatory seeds. Designation of the one project zone is an administrator-confirmed constitutional decision with reference; no automatic approval of another zone. North Zone/Northern Zone aliases are compared to prevent duplication.
- Optional reviewed CSV-style paste import, preview and confirm, all-or-nothing, maximum 37 rows. No automatic project coverage. Admin confirms approved coverage identity/reference; limit 19 state records and one FCT in active coverage. Nigeria-only references. No expansion or new command tier. The count limit is not proof of identity of approved states; the Committee must use the approved coverage reference.
- Coverage validity uses inclusive dates in Africa/Lagos; an expired record is unavailable even if its stored status is active. Existing branch history and status are retained; deactivate affected branches before immediate suspension/closure. Future intake must enforce GeographyManager::covered as well as branch status.
- Branch selection is filtered by zone and current approved coverage; save and activation recheck server-side inside audited transaction. State/FCT remains optional for incomplete inactive branch drafts. Branch office appointment also checks current coverage; closing historical terms remains possible.
- All changes audited atomically; no deletion. Existing zone, state and coverage tables reused; no migration. Stable zone/state codes, state type and coverage identity immutable.
- Existing persistent role updated by explicit owner-authorised local CLI, adding organisation.manage only to the exact previously provisioned role. No expiry, new login or role escalation beyond approved scope.

## Local commands
Pull branch; run:
`php spark iedpu:p3-organisation-admin-provision --phone +2348000000000 --confirm-owner-authorised yes`
Then sign out/in and open /administration/organisation. Use the existing iedpu_dev; do not enter real member data or treat local setup as a production approval.

## Manual acceptance
1. Add canonical Northern Zone with alias North Zone, scope, active status and constitutional reference. Reject duplicate alias/code; reject a second project designation.
2. Add state and FCT references; preview and confirm an optional reviewed import. Reject duplicate code/name, invalid type, second FCT and malformed batch atomically.
3. Create coverage with approved reference and effective date. Confirm dashboard counts, uncovered references and dates. Reject invalid date, duplicate zone/state and non-project zone.
4. Create a branch: state dropdown changes with zone and contains only eligible references. Try a forged uncovered/expired/suspended state at create and activation, deny. Activate only recognised branch with complete location/reference.
5. Try suspend coverage or deactivate zone/state with active dependent records, deny. Deactivate branch first (and close applicable office terms/coverage); then suspend; branch remains in history. Verify expiry is excluded on subsequent reads and new branch/office operations.
6. Confirm office appointments only for approved active branches with current coverage; close historical office terms normally.
7. Confirm global view-only cannot mutate, unprivileged/expired session and missing CSRF denied. Test mobile and keyboard.
8. Verify `php spark iedpu:p2-audit-verify`; inspect role links and NULL assignment expiry. No new migrations. Runtime acceptance pending. P2 release gates and live membership intake remain unchanged.
