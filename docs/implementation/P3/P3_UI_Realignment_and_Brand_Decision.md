# P3 UI Realignment and Consolidation — Owner-approved plan and brand revision

**Decision date:** 6 December 2026  
**Branch:** feature/p3-membership-intake  
**Status:** Owner accepted the five-work-package plan with a mandatory revised brand palette. This record supersedes the red/navy/teal palette recommendation in SRS §4 and the P1 visual foundation for subsequent UI work; existing architecture, workflow and security requirements remain binding. No production activation is authorised.

## Brand direction (owner-approved)

Use the exact CSS root token values supplied by the owner in IEDPU_new_color.css. The official green logo drives the identity; deep forest green, pale green tint and restrained heritage gold replace red/navy/teal as decorative brand colours. Preserve the approved homepage composition, hero, card layout, responsive behaviour and logo; recolour those elements consistently with the new identity rather than redesigning the homepage.

| Token | Value | Use |
|---|---|---|
| --iedpu-green | #1F7A3A | Primary controls, links, active navigation |
| --iedpu-green-dark | #165C2B | Hover/pressed |
| --iedpu-green-deep | #0E3D1D | Navbar/sidebar/footer, dark hero |
| --iedpu-green-light | #3FA356 | Decorative highlights/progress |
| --iedpu-lime | #A9D86E | Text/icons on deep green only |
| --iedpu-green-tint | #EAF5E4 | Tinted surfaces |
| --iedpu-gold | #C69B54 | Restrained decorative heritage detail |
| --iedpu-gold-dark | #A67C3A | Decorative accent |
| --iedpu-bg | #F7FAF5 | Page backgrounds |
| --iedpu-surface | #FFFFFF | Cards and surfaces |
| --iedpu-text | #1B2B21 | Main text |
| --iedpu-muted | #5B6B60 | Secondary text |
| --iedpu-border | #DCE6DC | Decorative borders |
| --iedpu-success | #2E7D32 | Semantic success |
| --iedpu-warning | #B7791F | Semantic warning |
| --iedpu-danger | #B42318 | Semantic error |
| --iedpu-info | #0E7490 | Semantic information |
| --iedpu-focus | rgba(31, 122, 58, 0.30) | Supporting focus halo |

Bootstrap mapping: primary and primary-rgb (31, 122, 58), body color/background, border, links and hover map to the supplied root variables, color-scheme light. Explicitly map Bootstrap component-level button/nav/focus variables where root overrides alone are insufficient.

Use the owner's 60–30–10 guideline (mostly neutrals, green for structure/actions, small accent details). White logo circle on deep green or a white header; do not alter the image. Keep lime/gold decorative except lime on deep green. Computed contrast (relative luminance): primary/white 5.38:1, dark/white 8.08:1, deep/white 12.32:1, lime/deep 7.47:1, gold/white 2.56:1, muted/background 5.37:1. Warning/white 3.64:1 and light green/white 3.19:1: use dark text with tinted warning surfaces/icons, not as ordinary text on white. Thin decorative border and translucent focus halo alone may not be sufficient for controls; add a solid contrasting focus indicator and control boundary. Test final component combinations, not just palette pairs. Statuses require labelled text/icons; brand green is not a success state by itself.

## Five work packages

| WP | Deliverable |
|---|---|
| UI-WP01 | Shared theme, central tokens and responsive shell/components; local Bootstrap/Vue 3, no build chain; protect CSP |
| UI-WP02 | Preserve public homepage layout, apply green identity, retire preview links/copy; authenticated /app entry and effective permission-scoped navigation, sign-in/MFA/recovery continuity |
| UI-WP03 | Integrate working Committee modules into shared shell: directory, geography, branches, offices, enumerators, configuration, invitations/account security as authorised; real mobile cards/forms |
| UI-WP04 | Enumerator workspace and guided self/assisted registration; current form rules, consent, branch scope, review, receipt; no private client persistence |
| UI-WP05 | PWA cache version and safe allowlist, accessibility, mobile/desktop/manual regression, consolidated UI acceptance |

Five distinct foundation surfaces remain public, member, branch, Committee and technical; enumerator functions are permission-scoped. Existing protected routes and business APIs remain. Do not fake unimplemented functionality, expose unavailable links, weaken MFA/CSRF/CSP/audit or remove development-only intake and invitation gates. Remove implementation phase badges from functional screens; keep accurate narrowly scoped warnings where required. Technical/Committee access remains independent. No real member collection or production deployment implied.

## Acceptance

Preserved homepage composition, complete consistent green identity, official logo visible on all surfaces, no obsolete red/navy/teal brand treatments (semantic red/info retained), contrast/keyboard/focus/touch and mobile bottom navigation tested, appropriate desktop sidebar, authenticated entry and effective permissions, all P3 functions preserved, no private data cached, no phase labels in normal user interface, unimplemented functions accurately unavailable. Manual verification only per ENG-018; record actual results before acceptance. Phase 4 follows UI consolidation.
