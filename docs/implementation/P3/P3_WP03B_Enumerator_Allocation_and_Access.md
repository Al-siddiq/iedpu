# P3-WP03-B — Enumerator allocation and access

Owner tested and accepted the WP03-A geographical administration increment on 6 December 2026 and directed continuation. P2 formal acceptance/live account delivery gates remain separate.

## Design and delivered scope
SRS ENUM-001–007, schema §6.2–6.5, §7.4, P0 ENG-007/008/009/024 and P3 plan WP03-B. Existing Shield accounts and portal role assignments are reused; no new enumerator master table or parallel authentication. No hardcoded role ID or role name in permission decisions. Release-controlled permission catalogue adds enumerators.manage (Committee allocation) and members.register (assisted registration only). The owner-approved local admin role gains enumerators.manage through the existing controlled CLI. No roles.assign, verification, generic approval or finance permission is added.

- /administration/enumerators: authenticated MFA, global enumerators.manage, local development only. Administrator creates named role profiles with an exact single members.register permission. Other existing roles may qualify only if their bundle matches exactly, active and assignable without protected/second approval.
- Allocate an existing active, possession-verified Shield account (email or phone) to a recognised, active branch in currently effective project coverage. No self-assignment, overlapping permission-bearing role or overlapping enumerator allocation; explicit start/end Nigeria time stored UTC. Assignment scope branch, zone derived from branch, mandatory expiry. Suspended/revoked/expired grants fail closed. Suspend/revoke with reason and chained audit; no deletion; revoke suspended assignment before issuing a replacement.
- /enumerator/workspace and /api/v1/enumerator/assignment show only the signed-in account's eligible branch(es), never other accounts, member records or registration data. Current authenticated MFA required; expired/revoked sessions may be denied entirely, which is expected.
- EnumeratorManager::canRegister is the WP03-D branch-specific authorization service. WP03-D must invoke it within its audited mutation after current Shield/MFA checks; actor is derived from session and registration channel/branch/form version persisted then. No public registration or verification route enabled here.
- New login accounts remain subject to the existing approved invitation/possession-verification workflow. The UI links to that separate workspace; it does not create accounts or bypass maker/checker. Existing P2 delivery/production provisioning gates remain; this increment does not make invitation delivery available on iedpu_dev. A separately verified account is needed to exercise positive allocation; the administrator cannot allocate themselves.

## Local setup
`php spark db:seed P3EnumeratorPermissionSeeder` (idempotent, catalogue only)
`php spark iedpu:p3-organisation-admin-provision --phone +2348000000000 --confirm-owner-authorised yes`
Sign out/in; open /administration/enumerators. Existing iedpu_dev, account and persistent role preserved. No new migration.

## Manual acceptance
1. Verify permission seeder and role grant; audit verify.
2. Create named profile branch_enumerator; duplicate role code denied. Confirm exactly members.register and no verification/approval.
3. Allocate a separate existing verified account to an eligible branch for a defined period. Attempt self, unknown/unverified or inactive account, inactive/uncovered branch, mismatched role, invalid/expired dates, overlapping allocations; deny without persistence.
4. Sign in as allocated account, complete MFA (enrol if needed), view /enumerator/workspace. Only own branch visible. Direct administration route denied unless independently authorised.
5. Suspend then revoke allocation; next protected request no branch access; expiry likewise. Confirm history and audit preserved. No live registration endpoint yet.
6. On a scheduled valid allocation, before start no access; after start eligible; after expiry no access. Deactivate branch or remove coverage (after required branch deactivation); no new operations.
7. Verify audit integrity and negative authorization/CSRF checks; responsive layout.
8. WP03-D will verify cross-branch assisted submission denial and prevent self-approval in conjunction with P4 verification.

JS syntax check completed; PHP/database/browser manual acceptance pending. WP03-C is next after this development increment; invitation/production readiness remains a separately tracked P2 dependency.
