# P3-WP03-A — Official offices and term history

Status: implemented at source level; local manual acceptance pending.

Reuses existing P2 official_office_catalog and official_office_assignments tables; no migration or seeds. Global offices.manage and active verified Shield session with MFA required. Development environment and iedpu_disposable-prefixed database only; use synthetic data. National office types are reference-only. Office codes and levels are immutable; no office records or terms are deleted. Name-only current appointments require reference and date, active project zone and (where applicable) an approved active branch. Transactions serialize audit and term changes; overlapping terms blocked. Closing an existing term preserves the holder, reference, start date and record ID. Member linking, national appointments, future scheduled appointments, real data and role provisioning are not enabled. No accounts or role mappings created.

## Manual acceptance

1. Pull feature/p3-membership-intake; use a disposable DB with P2/P3 migrations and a synthetic MFA-authenticated account with existing global offices.manage. Do not bypass permission checks.
2. Open /administration/offices. Create office types for zone and branch; edit titles; attempt changing code/level by direct API (deny).
3. Create a national reference type; attempt recording a national holder (deny).
4. Record a synthetic name-only holder for an active approved branch; inspect member_id NULL and verify no user/role assignment created.
5. Attempt off-project or mismatched branch/zone identifiers, inactive branch, invalid dates, duplicate overlapping terms and missing reference (deny).
6. Close the term with a reason and valid date. Confirm history remains visible; add a nonoverlapping successor starting the following date. Attempt modifying a closed term (deny).
7. Verify pagination, mobile layout, escaped holder names, CSRF rejection, revoked session and unprivileged denial; attempt direct API access outside development (deny).
8. Run php spark iedpu:p2-audit-verify and compare persisted term actions with the audit chain.

PHP lint, database/browser verification and owner acceptance remain pending. Formal P2 acceptance and live registration/privacy gates remain unchanged. Next: WP03-B enumerator allocation.
