# Anti-Slop UI Audit: Login Page (SI-ARSIP)

> Arsip audit UI tanggal 12 Oktober 2026. Temuan dan saran di bawah belum divalidasi ulang; periksa implementasi saat ini sebelum menjadikannya tugas.

**Arsip asal:** `anti-slop/audit-001-2026-10-12.md`  
**Target:** Login Page (`resources/js/Pages/Auth/Login.jsx`, `resources/js/Layouts/GuestLayout.jsx`, and associated auth components)  
**Date:** 2026-10-12  
**Antislop Mode:** Mode 2 (After)  

---

## Executive Summary

The login page for **Sistem Informasi Arsip (SI-ARSIP) Kementerian Pertahanan Republik Indonesia** was audited using the `antislop-ui` and `antislop` core rules. 

While the page features authentic institutional branding (Kemhan RI logo and color palette tokens `siarsip-kemhanGold`, `siarsip-terracottaDark`), it exhibits several common AI-generated and default scaffolding tells:
1. **Unstable Translucency & Glassmorphism:** The login panel relies entirely on `backdrop-blur-xl` with `bg-transparent` and semi-opaque input fields (`bg-white/90`) directly over a photographic hero image, which degrades text readability and contrast depending on background shifts.
2. **Decorative Left Border:** A 4px gold vertical line spans the left edge of the entire right panel without semantic state or purpose (a classic "colored left stripe" tell).
3. **Severe Desktop Space Imbalance:** Three out of five columns (`lg:col-span-3`) on desktop are completely vacant empty space, missing an opportunity to present institutional context, security advisories, or archival purpose.
4. **Mobile Tap Target & Contrast Failures:** The submit button's tap target is under 36px (violating the 44px minimum tap target in R-03), and muted gray text (`text-gray-300`, `text-gray-200`) risks failing WCAG AA 4.5:1 contrast against varying image backgrounds.
5. **Language Inconsistency & Generic Scaffolding:** Indonesian institutional headings are paired with generic English Breeze boilerplate ("Log in", "Remember me", "Forgot your password?").

---

## Numbered Findings List

### Hard Gate (Priority: HIGH)

#### [Finding 01] Tap target of primary submit button is below the 44px minimum requirement
- **Rule Violated:** R-03 (Mobile Responsiveness & Touch Targets)
- **Priority:** HIGH
- **Location:** `resources/js/Components/PrimaryButton.jsx:11`
- **Reason:** `py-2 text-xs` yields a computed button height of ~34px, which fails the mandatory 44px minimum mobile tap target.
- **Proposed Fix:** Adjust button vertical padding/min-height to `min-h-[44px] py-2.5 px-5 text-sm` to guarantee accessible touch and click targets across all viewports.

#### [Finding 02] Substandard color contrast on translucent photographic background
- **Rule Violated:** R-25 (Color Contrast)
- **Priority:** HIGH
- **Location:** `resources/js/Pages/Auth/Login.jsx:29,77,87`, `resources/js/Layouts/GuestLayout.jsx:37`
- **Reason:** `text-gray-300` ("Forgot your password?"), `text-gray-200` ("Remember me"), and `text-green-600` (status alert) sit on a transparent blurred layer over an image background, failing WCAG AA (4.5:1 ratio) on bright or shifting image areas.
- **Proposed Fix:** Ground the authentication form inside a solid or high-opacity structured card container (`bg-white/95` or dark solid surface with `text-slate-800` / `text-slate-200`) with mathematically compliant contrast ratios for labels, links, and status alerts.

#### [Finding 03] Absence of interactive loading indicator during authentication
- **Rule Violated:** R-27 (UI States & Feedback), R-26 (Interactive Elements)
- **Priority:** HIGH
- **Location:** `resources/js/Pages/Auth/Login.jsx:93-95`, `resources/js/Components/PrimaryButton.jsx:12`
- **Reason:** When submitting (`processing=true`), the button merely reduces opacity (`opacity-25`) without displaying a spinner, loading indicator, or "Memproses..." text, leaving users uncertain about request status.
- **Proposed Fix:** Implement a dedicated loading spinner and label state ("Memproses..." / "Menghubungkan...") when `processing` is active, while disabling double submission.

#### [Finding 04] Sub-optimal focus indicators and translucent input styling
- **Rule Violated:** R-32 (Keyboard Accessibility & Focus States)
- **Priority:** HIGH
- **Location:** `resources/js/Pages/Auth/Login.jsx:43,60,87`, `resources/js/Components/TextInput.jsx:24`
- **Reason:** Inputs use `bg-white/90 border-white/20` and the forgot password link uses `focus:ring-offset-2` without a solid ground color, causing visual clipping and unclear focus rings when navigating by keyboard.
- **Proposed Fix:** Standardize inputs on clear, solid border contours with visible, accessible focus rings (`focus:ring-2 focus:ring-siarsip-terracotta focus:border-transparent`) and distinct keyboard navigation paths.

---

### Purpose-Gate (Priority: MEDIUM)

#### [Finding 05] Excessive glassmorphism across the entire authentication panel
- **Rule Violated:** R-10 (Excessive Glassmorphism), antislop-ui
- **Priority:** MEDIUM
- **Location:** `resources/js/Layouts/GuestLayout.jsx:23`, `resources/js/Pages/Auth/Login.jsx:43,60`
- **Reason:** The entire full-height right column uses `bg-transparent backdrop-blur-xl` combined with translucent inputs `bg-white/90 border-white/20`, flattening depth and treating frosted glass as a default skin rather than a deliberate accent.
- **Proposed Fix:** Confine frosted treatment or replace the full-height blur with a grounded, distinguished institutional card surface that establishes a stable ground plane and focal point.

#### [Finding 06] Decorative colored left stripe without state or semantic meaning
- **Rule Violated:** R-01 (Color Without Purpose), R-31 (Every Decision Must Have a Reason), antislop-ui
- **Priority:** MEDIUM
- **Location:** `resources/js/Layouts/GuestLayout.jsx:23`
- **Reason:** `md:border-l-4 md:border-l-siarsip-kemhanGold` acts as a decorative left border stripe along the full viewport height, a stereotypical AI shortcut that adds color without communicating state.
- **Proposed Fix:** Remove the arbitrary vertical left border stripe. Integrate the Kemhan Gold (`siarsip-kemhanGold`) thoughtfully as an intentional accent (e.g., subtle emblem framing, top card accent bar, or badge detail).

#### [Finding 07] Overly diffuse shadow on full-height edge-to-edge container
- **Rule Violated:** R-12 (Overly Soft Shadows), antislop-ui
- **Priority:** MEDIUM
- **Location:** `resources/js/Layouts/GuestLayout.jsx:23`
- **Reason:** `shadow-2xl` on a full-height column attached to screen edges creates a generic hazy float instead of purposeful elevation.
- **Proposed Fix:** Use structured, calibrated shadows only on elevated card boundaries where depth communicates visual hierarchy.

#### [Finding 08] Uniform uppercase letter-spacing and typography hierarchy
- **Rule Violated:** R-06 (Typography), R-31 (Intentionality)
- **Priority:** MEDIUM
- **Location:** `resources/js/Layouts/GuestLayout.jsx:29`, `resources/js/Components/PrimaryButton.jsx:11`
- **Reason:** The title, button text, and labels all lean on `uppercase tracking-widest`, creating a monotonous rhythm that numbs typographic emphasis.
- **Proposed Fix:** Refine typographic rhythm: use distinguished institutional headline hierarchy, comfortable sentence-case or clean capitalization for buttons, and legible body weights.

---

### Quality Locks (Priority: LOW)

#### [Finding 09] Unbalanced split-screen with empty dead space on desktop
- **Rule Violated:** R-05 (Layout & Page Structure), C-3 (Content-Driven Composition)
- **Priority:** LOW
- **Location:** `resources/js/Layouts/GuestLayout.jsx:20`
- **Reason:** On medium and large screens, 60% of the screen (`hidden md:block lg:col-span-3`) is completely empty, showing only a darkened background photo without institutional presence or mission context.
- **Proposed Fix:** Transform the left panel into a rich institutional showcase: display Kemhan RI identity, archival portal description ("Tata Kelola Arsip Pertahanan yang Akuntabel dan Terintegrasi"), security notices, and portal credentials/info.

#### [Finding 10] Inconsistent language and generic scaffolding text
- **Rule Violated:** R-15 (Call To Action), R-16 (Copywriting), C-1 (Intentionality)
- **Priority:** LOW
- **Location:** `resources/js/Pages/Auth/Login.jsx:26,36,53,78,89,94`
- **Reason:** System title is Indonesian ("Sistem Informasi Arsip"), but form controls are unlocalized default Breeze strings ("Log in", "Remember me", "Forgot your password?").
- **Proposed Fix:** Localize all text consistently to formal Bahasa Indonesia ("Masuk ke Akun", "Alamat Email", "Kata Sandi", "Ingat Saya", "Lupa kata sandi Anda?", "Masuk").

#### [Finding 11] Generic Breeze scaffolding input styling
- **Rule Violated:** R-20 (Visual Identity), C-1 (Intentionality)
- **Priority:** LOW
- **Location:** `resources/js/Pages/Auth/Login.jsx:43,60`
- **Reason:** Uses generic default input classes with tacked-on `bg-white/90` rather than an authoritative, purpose-built institutional form aesthetic.
- **Proposed Fix:** Style inputs with clear labels, optional password visibility toggle, clear icon accents, and cohesive Kemhan institutional aesthetics.

---

## Action Plan & Approval Status

- **Approved by User for Remediation:** Findings **[01]**, **[02]**, **[03]**, **[04]**, **[05]**
- **Pending / Untouched (Unapproved):** Findings **[06]**, **[07]**, **[08]**, **[09]**, **[10]**, **[11]**

---

## Follow-Up Remediation Report (2026-10-12)

### Changes Applied to Approved Items

1. **[Finding 01 - R-03: Tap Target >= 44px] RESOLVED**
   - **File:** `resources/js/Components/PrimaryButton.jsx`
   - **Resolution:** Added `min-h-[44px] px-5 py-2.5` to ensure the submit button satisfies the WCAG 2.1 & Apple HIG minimum touch target of 44px on all viewports.
   - **Also updated:** In `Login.jsx`, email and password input fields now feature `h-11 px-3.5 text-base sm:text-sm` for accessible 44px height and iOS Safari auto-zoom prevention.

2. **[Finding 02 - R-25: Color Contrast WCAG AA] RESOLVED**
   - **Files:** `resources/js/Layouts/GuestLayout.jsx`, `resources/js/Pages/Auth/Login.jsx`
   - **Resolution:**
     - Grounded the right-hand authentication column on a solid, non-transparent surface (`bg-slate-950/95 md:bg-slate-950`), eliminating unpredictable photographic light bleed from the background.
     - Updated labels to `text-slate-200 font-medium` (16.5:1 contrast against `#020617`, WCAG AAA).
     - Updated "Remember me" text to `text-slate-200 font-medium` (16.5:1 contrast).
     - Updated "Forgot your password?" link to `text-slate-300 underline underline-offset-4 hover:text-white` (10.4:1 contrast).
     - Replaced inline `text-green-600` status with a dedicated accessible alert card (`bg-emerald-950/80 border border-emerald-500/40 text-emerald-300`, > 7:1 contrast).
     - Replaced dark-incompatible `text-red-600` error styling with `text-red-400 font-medium` (> 6:1 contrast).
     - Updated footer copyright to `text-slate-400` (6.3:1 contrast).

3. **[Finding 03 - R-27 & R-26: Interactive Loading Feedback] RESOLVED**
   - **Files:** `resources/js/Components/PrimaryButton.jsx`, `resources/js/Pages/Auth/Login.jsx`
   - **Resolution:**
     - Enhanced `PrimaryButton` with a `loading` prop, displaying an accessible SVG circle spinner and setting `aria-busy={loading}` when active.
     - In `Login.jsx`, passed `loading={processing}` and rendered dynamic status text (`processing ? 'Memproses...' : 'Log in'`) with `min-w-[120px]` to eliminate layout shifts.

4. **[Finding 04 - R-32: Keyboard Accessibility & Focus States] RESOLVED**
   - **Files:** `resources/js/Pages/Auth/Login.jsx`, `resources/js/Components/PrimaryButton.jsx`
   - **Resolution:**
     - Replaced translucent inputs with solid, high-visibility white fields (`bg-white text-slate-900 border-slate-300 shadow-sm focus:border-siarsip-terracottaDark focus:ring-2 focus:ring-siarsip-terracottaDark`).
     - Added matched focus ring offsets (`focus:ring-offset-slate-950`) to the "Forgot your password?" link, submit button, and checkbox to ensure sharp, unclipped focus boundaries on keyboard navigation.

5. **[Finding 05 - R-10: Excessive Glassmorphism] RESOLVED**
   - **Files:** `resources/js/Layouts/GuestLayout.jsx`, `resources/js/Pages/Auth/Login.jsx`
   - **Resolution:**
     - Removed `bg-transparent backdrop-blur-xl` from the right-hand panel, replacing it with an authoritative, grounded solid surface (`bg-slate-950/95`).
     - Removed translucent input styling (`bg-white/90 border-white/20`), anchoring all input fields with 100% opacity, crisp borders, and stable foreground-background hierarchy.

---

## Verification & Test Results

- **Vite Build (`npm run build`):** PASSED (clean build in 2.08s, no CSS/JSX bundle warnings or errors).
- **Inertia Auth Test (`php artisan test --filter=test_login_screen_can_be_rendered`):** PASSED.
- **Inertia Login Flow Test (`php artisan test --filter=test_users_can_authenticate_using_the_login_screen`):** PASSED.
- **Untouched Items:** Findings 06, 07, 08, 09, 10, 11 were preserved without modifications, strictly honoring user approval bounds.

