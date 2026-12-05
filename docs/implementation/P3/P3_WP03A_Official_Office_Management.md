# P3-WP03-A — Official offices and term history

Status: implemented at source level; local manual acceptance pending.

Reuses existing P2 official_office_catalog and official_office_assignments tables; no migration or seeds. Global offices.manage and active verified Shield session with MFA required. Development environment only; the owner-authorised local iedpu_dev database may be used for development data. No production activation. National office types are reference-only. Office codes and levels are immutable; no office records or terms are deleted. Name-only current appointments require reference and date, active project zone and (where applicable) an approved active branch. Transactions serialize audit and term changes; overlapping terms blocked. Closing an existing term preserves the holder, reference, start date and record ID. Member linking, national appointments, future scheduled appointments, live production data and general role provisioning are not enabled. No accounts or role mappings created.

## Manual acceptance

1. Pull feature/p3-membership-intake; use the existing local iedpu_dev DB (or a disposable DB) with P2/P3 migrations and an MFA-authenticated account with existing global offices.manage. Do not bypass permission checks.
2. Open /administration/offices. Create office types for zone and branch; edit titles; attempt changing code/level by direct API (deny).
3. Create a national reference type; attempt recording a national holder (deny).
4. Record a synthetic name-only holder for an active approved branch; inspect member_id NULL and verify no user/role assignment created.
5. Attempt off-project or mismatched branch/zone identifiers, inactive branch, invalid dates, duplicate overlapping terms and missing reference (deny).
6. Close the term with a reason and valid date. Confirm history remains visible; add a nonoverlapping successor starting the following date. Attempt modifying a closed term (deny).
7. Verify pagination, mobile layout, escaped holder names, CSRF rejection, revoked session and unprivileged denial; attempt direct API access outside development (deny).
8. Run php spark iedpu:p2-audit-verify and compare persisted term actions with the audit chain.

PHP lint, database/browser verification and owner acceptance remain pending. Formal P2 acceptance and live registration/privacy gates remain unchanged. Next: WP03-B enumerator allocation.

## Local development provisioning clarification — 5 December 2026

Owner directs use of existing iedpu_dev and existing verified MFA-enabled account, with no expiry. Run `php spark iedpu:p3-organisation-admin-provision --phone +2348000000000 --confirm-owner-authorised` against local iedpu_dev. The command creates a normal Committee Organisation Administrator role with six existing directory/branch/office permissions, global assignment and NULL expiry, using the standard relational tables and atomic audit service. No password, identifier, MFA or existing grant is replaced. This is local-only initial provisioning, not formal Committee Super Administrator/technical bootstrap or production approval. No authority to assign roles or perform financial or technical actions is granted. No organisation master data is inserted; zone and geographic records must be entered through an authorised workflow.
