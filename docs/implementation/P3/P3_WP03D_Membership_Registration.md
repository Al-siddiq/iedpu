# WP03-D — Existing member registration

Owner accepted WP03-C and directed continuation. Foundation: REG-001–012, schema §§7.1–7.4, 7.9, 7.11–7.14, 8.1–8.3, ENG-012/013/014/024/029. P2 and data-governance production holds remain.

## Delivered
- /registration self-service (no account created or required), /enumerator/register assisted (current authenticated MFA session; exact active branch grant). Both are development-only and additionally require explicit IEDPU_ENABLE_DEVELOPMENT_REGISTRATION=1. Use fictitious data on the existing iedpu_dev database. Do not expose the development server.
- Form defined from the single effective active approved form and notice; rules enforced server-side against stable field catalogue, active lookup IDs, structural confirmation, required values, date and canonical phone/email. Only effective approved branches; recheck scope/coverage/version within the audited transaction. Form and notice IDs from the rendered form must match. No offline submissions or private caches.
- Member record is pending verification and inactive membership, no official membership number, no Shield account or office assignment. Store channel, enumerator (assisted only), branch, immutable snapshot and form/notice versions. Initial branch assignment recorded; recorder is nullable only to support unauthenticated self submission (schema clarification). Receipt exposes internal registration reference only.
- Separate notice acknowledgement and optional consent, exact version/purpose; professional data rejected without explicit consent. Contact data is not marked verified. Declared office is snapshot information only. Photograph remains pending approved upload policy.
- Registration reference sequence is configurable in existing table; explicit development seeder uses DEV-REG-000001 series (not official member number); locked counter, unique constraint, no resetting. Idempotency extensions request_digest/payload_digest protect retry from duplicate persistence. Identical new-key submissions may create separate pending records flagged for review, never automatic merge/verified identity. Matching name/shared contact creates open duplicate cases; no candidate identities returned. Bound candidate fanout; high-count cases require assisted review. P4 owns verification/duplicate resolution.
- All writes including acknowledgement, optional consent, branch assignment, counter and audit commit together. No new permissions needed. P4 queue will consume member_registrations.branch_id + pending status; no reviewer data endpoint or verification introduced here.

## Local setup (Windows CMD)
1. Pull feature/p3-membership-intake.
2. php spark migrate
3. php spark db:seed P3RegistrationReferenceSeeder
4. Add IEDPU_ENABLE_DEVELOPMENT_REGISTRATION=1 to local .env; keep CI_ENVIRONMENT=development and existing iedpu_dev. Do not commit .env. Restart Spark if needed.
5. Ensure WP03-C has a reviewed, approved, active form and notice and an active recognised branch with current approved geography.
6. Open /registration. Assisted: sign in as separately verified, allocated enumerator with MFA and open /enumerator/register.
7. php spark iedpu:p2-audit-verify

## Manual acceptance
- Disabled/production route denied; configuration unavailable if approved version pair absent. Missing required field, unchecked confirmation/acknowledgement, unexpected inactive field, invalid dates/contact/lookup, stale form and notice, uncovered branch: denied without records.
- Submit fictitious self registration; receipt reference, member inactive/pending, no membership number/login. Confirm branch, version snapshots, notice acknowledgement and initial branch assignment.
- Omit optional professional fields: succeeds. Attempt professional fields without consent: denied. Explicit consent with approved purpose records consent and fields; no automatic contact verification.
- Repeat same request key and payload: same reference, no duplicate record; change payload with same key: denied. Separate key/matching name or contact: pending duplicate-review case, no automatic merge.
- Assisted registration by current allocated account: correct actor/channel. Attempt other branch, revoked/expired allocation, missing MFA: denied.
- Confirm sequence monotonic and chain verifies. Check mobile/keyboard and offline failure; no data stored client-side outside current page. PHP/database/browser acceptance pending; JS syntax checked.
- Before production deployment obtain formal approvals, data governance and lawful basis, provider/identity and privacy controls, abuse controls and P4 verification release; development toggle not a production switch.
