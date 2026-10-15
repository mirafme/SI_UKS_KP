---
name: Kafila Health Care Console
colors:
  surface: '#f7faf6'
  surface-dim: '#d8dbd7'
  surface-bright: '#f7faf6'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f1f4f0'
  surface-container: '#ecefeb'
  surface-container-high: '#e6e9e5'
  surface-container-highest: '#e0e3df'
  on-surface: '#181c1a'
  on-surface-variant: '#414847'
  inverse-surface: '#2d312f'
  inverse-on-surface: '#eef2ee'
  outline: '#717977'
  outline-variant: '#c1c8c6'
  surface-tint: '#456460'
  primary: '#0e2f2b'
  on-primary: '#ffffff'
  primary-container: '#264541'
  on-primary-container: '#91b2ac'
  inverse-primary: '#accdc8'
  secondary: '#516353'
  on-secondary: '#ffffff'
  secondary-container: '#d4e8d4'
  on-secondary-container: '#576959'
  tertiary: '#222d1b'
  on-tertiary: '#ffffff'
  tertiary-container: '#384330'
  on-tertiary-container: '#a3b097'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#c7e9e3'
  primary-fixed-dim: '#accdc8'
  on-primary-fixed: '#00201d'
  on-primary-fixed-variant: '#2d4c48'
  secondary-fixed: '#d4e8d4'
  secondary-fixed-dim: '#b8ccb8'
  on-secondary-fixed: '#0f1f13'
  on-secondary-fixed-variant: '#3a4b3c'
  tertiary-fixed: '#dae7cc'
  tertiary-fixed-dim: '#becbb1'
  on-tertiary-fixed: '#141e0e'
  on-tertiary-fixed-variant: '#3f4a36'
  background: '#f7faf6'
  on-background: '#181c1a'
  surface-variant: '#e0e3df'
typography:
  headline-xl:
    fontFamily: Plus Jakarta Sans
    fontSize: 2rem
    fontWeight: '700'
    lineHeight: 2.5rem
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 1.5rem
    fontWeight: '600'
    lineHeight: 2rem
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 1.25rem
    fontWeight: '600'
    lineHeight: 1.75rem
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 1.125rem
    fontWeight: '600'
    lineHeight: 1.5rem
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 1rem
    fontWeight: '400'
    lineHeight: 1.5rem
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 0.875rem
    fontWeight: '400'
    lineHeight: 1.375rem
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 0.75rem
    fontWeight: '400'
    lineHeight: 1.125rem
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 0.875rem
    fontWeight: '600'
    lineHeight: 1.25rem
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 0.75rem
    fontWeight: '500'
    lineHeight: 1rem
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 0.6875rem
    fontWeight: '500'
    lineHeight: 0.875rem
  code-md:
    fontFamily: JetBrains Mono
    fontSize: 0.875rem
    fontWeight: '500'
    lineHeight: 1.25rem
  code-sm:
    fontFamily: JetBrains Mono
    fontSize: 0.75rem
    fontWeight: '500'
    lineHeight: 1rem
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  margin: 1.75rem
  space-2xs: 0.25rem
  space-xs: 0.375rem
  space-sm: 0.5rem
  space-md: 0.75rem
  space-lg: 1rem
  space-xl: 1.5rem
  space-2xl: 2rem
  space-3xl: 2.5rem
---

## Brand & Style
This design system establishes a clinical, orderly, and calming internal operations environment tailored specifically for the school health clinic (Unit Kesehatan Sekolah / UKS) staff at Kafila IIS. 

The aesthetic synthesizes modern medical minimalism with soothing organic accents. The environment leverages deep pine greens, pale sage washes, and warm alabaster surfaces to communicate institutional hygiene, patient care calmness, and operational precision. The interface must never feel sterile or anxiety-inducing; instead, it projects steady reassurance, rapid diagnostic triage efficiency, and effortless student record administration. 

Primary characteristics:
- **Calm Utility:** Clean modular workspaces, abundant breathing room, and whisper-quiet dividers that reduce clinical cognitive overload.
- **Academic Clinical Balance:** Soft sage surfaces paired with strong, grounded dark spruce greens that convey clinical authority without clinical coldness.
- **High Legibility & Accountability:** Instant clarity for patient statuses, triage states, and student identifiers (NISN/vital metrics).

## Colors
The palette is built strictly around purposeful healthcare tones that prevent eye fatigue during long desk and triage shifts.

### Primary & Action Hues
- **Primary Deep Spruce (`#264541`):** Applied to primary actions, key active navigation nodes, critical header typographic moments, and high-emphasis indicators.
- **Primary Hover (`#1C3432`):** Darkened spruce tone for active interactive states and focused button fills.
- **Primary Text (`#FFFFFF`):** High-contrast crisp white applied to primary solid elements.

### Secondary, Accent & Background Hues
- **Base Background (`#F6F9F5`):** Off-white canvas with a delicate cool herbal cast.
- **Card Surface (`#FFFFFF`):** Pure elevated white for clinical records, patient cards, and data groupings.
- **Soft Panel (`#EDF2EA`):** Neutral container fill for side navigation, filter trays, and sub-surface blocks.
- **Secondary Sage (`#B4C7B4`):** Active tabs, subtle highlights, and calming visual anchors.
- **Light Sage Accent (`#C3D0B6`):** Secondary chips, hover states, and structural highlights.
- **Panel Accent (`#E3EDE0`):** Soft active state indicator within sidebars and table header washes.

### Text & Border System
- **Text Primary (`#1F2E2B`):** Deep charcoal-teal offering WCAG AAA contrast for names, diagnoses, and logs.
- **Text Secondary (`#6F746C`):** Muted clinical gray-green for metadata, labels, and timestamps.
- **Border Stroke (`#E2E8E0`):** Subtle hairline definition for structural dividers and inactive input borders.

### Healthcare Triage Status Semantics
- **Di UKS (In Clinic):** Surface `#E1EDEA` with text/badge `#264541`. Represents active bed rest or ongoing clinical examination.
- **Di Kamar (Dormitory Rest):** Surface `#F7EEDD` with text/badge `#8A6D1F`. Denotes students resting in student dorms/rooms.
- **Dirujuk (Referred to Hospital):** Surface `#F6E3DE` with text/badge `#9B3B2A`. Represents external clinic or hospital dispatch.
- **Belum Terverifikasi (Pending Verification):** Transparent surface with dashed border `1.5px dashed #D97706`, text `#B45309`, and an amber pulse status dot (`#F59E0B`).

## Typography
The typography strategy enforces a crisp division between communicative administrative text and technical student records:

1. **Plus Jakarta Sans:** Drives overall human-centered UI readability. With balanced geometric shapes and open apertures, it allows medical staff to process student complaints, medical histories, and triage updates without fatigue.
2. **JetBrains Mono:** Dedicated exclusively to numeric and identification tokens—including NISN (Nomor Induk Siswa Nasional), medicine bar codes, temperature/blood pressure measurements, and medical record timestamps. This avoids glyph misinterpretation (such as mistaking `0` for `O` or `1` for `l`).

All headings adopt weight `600` or `700` in `#1F2E2B`. Body text defaults to weight `400` in `#1F2E2B`, while secondary notations scale back to `#6F746C`.

## Layout & Spacing
The layout follows a responsive, fluid grid modeled after internal desktop dashboards with persistent sidebar navigation.

### Structural Shell
- **App Shell Structure:** A fixed left sidebar (`260px` default width) with soft background `#EDF2EA` and subtle hairline border `#E2E8E0`, paired with a main content area dynamically spanning the remaining canvas over `#F6F9F5`.
- **Desktop Grid:** 12-column layout with `1.5rem` gutters (`gutter`) and `1.75rem` outer canvas padding (`margin`).
- **Tablet / Laptop Adaptive:** Collapsible sidebar (collapses to `72px` icon-only mode) with `1rem` gutters and `1.25rem` screen margins.
- **Mobile Adaptive:** Sidebar transitions into a drawer; multi-column stats stacks into single or dual cards.

### Spacing Rhythm
Component padding uses a consistent 4px/8px incremental scale:
- `space-xs` (6px) and `space-sm` (8px): Used for chip insets, table density paddings, and button vertical paddings.
- `space-md` (12px) and `space-lg` (16px): Input field paddings, list item separation, and inner card segment margins.
- `space-xl` (24px) and `space-2xl` (32px): Primary card padding, grid module separation, and section headers.

## Elevation & Depth
This design system avoids loud, artificial skeuomorphism or harsh dropped shadows, aligning with the calm, clean, low-stress ethos seen in modern dashboard architecture.

### Elevation Levels
- **Level 0 (Flat Canvas & Panels):** `#F6F9F5` base background and `#EDF2EA` side navigation. Visual separation is accomplished via `#E2E8E0` hairline borders rather than drop shadows.
- **Level 1 (Card & Modular Units):** `#FFFFFF` surfaces featuring a microscopic ambient tint: `box-shadow: 0 1px 3px 0 rgba(38, 69, 65, 0.04), 0 1px 2px -1px rgba(38, 69, 65, 0.03);` bordered with `1px solid #E2E8E0`.
- **Level 2 (Popovers, Select Flyouts & Active Cards):** `box-shadow: 0 10px 15px -3px rgba(38, 69, 65, 0.06), 0 4px 6px -4px rgba(38, 69, 65, 0.04);` bordered with `1px solid #E2E8E0`.
- **Level 3 (Modal Dialogs & Emergency Triage Drawers):** `box-shadow: 0 20px 25px -5px rgba(31, 46, 43, 0.12), 0 8px 10px -6px rgba(31, 46, 43, 0.08);` with backdrop overlay `rgba(31, 46, 43, 0.40)` with `4px` backdrop blur.

## Shapes
The shape language incorporates friendly, humanized corners without sacrificing professional rigor:

- **Cards & Data Modules:** Standardized to `16px` (`rounded-2xl` / `1rem`), generating a gentle, contemporary silhouette that frames clinical content cleanly.
- **Form Controls & Action Triggers:** Standardized to `10px` (`rounded-md` / `0.625rem`) across input elements, selects, date pickers, and interactive button targets.
- **Status Badges & Avatar Indicators:** Pill-shaped (`9999px` full roundness), allowing status markers to read instantly as categorical tags rather than interactive cards or inputs.

## Components

### Buttons
- **Primary Button:** Height `42px`, background `#264541`, text `#FFFFFF`, border-radius `10px`, typography `label-lg`. Hover: `#1C3432`. Focus: ring `3px solid rgba(38, 69, 65, 0.25)`.
- **Secondary Button:** Height `42px`, background `#EDF2EA`, text `#1F2E2B`, border `1px solid #E2E8E0`, border-radius `10px`. Hover: `#E3EDE0`.
- **Ghost/Icon Button:** Height `36px` to `40px`, background transparent, color `#6F746C`, hover background `#EDF2EA`, hover color `#1F2E2B`.

### Status Badges & Chips
Status chips are pill-shaped (`border-radius: 9999px`), padding `4px 12px`, with `JetBrains Mono` or `Plus Jakarta Sans` medium typography (`font-size: 0.75rem`).
- **Di UKS:** Surface `#E1EDEA`, text `#264541`, inner `6px` dot indicator `#264541`.
- **Di Kamar:** Surface `#F7EEDD`, text `#8A6D1F`, inner `6px` dot indicator `#8A6D1F`.
- **Dirujuk:** Surface `#F6E3DE`, text `#9B3B2A`, inner `6px` dot indicator `#9B3B2A`.
- **Belum Terverifikasi:** Surface transparent, border `1.5px dashed #D97706`, text `#B45309`, with a pulsing amber dot `#F59E0B`.

### Form Inputs & Search Fields
- **Container:** Height `42px`, background `#FFFFFF`, border `1px solid #E2E8E0`, border-radius `10px`, padding `0 14px`.
- **Text & Placeholder:** Input text `#1F2E2B`, placeholder `#6F746C`.
- **Focus State:** Border `#264541`, outline none, box-shadow `0 0 0 3px rgba(38, 69, 65, 0.12)`.
- **Search Variant:** Includes leading search icon in `#6F746C` with optional trailing keyboard shortcut badge (`⌘K` in `#EDF2EA` pill container).

### Patient & Medical Record Cards
- Background `#FFFFFF`, border `1px solid #E2E8E0`, border-radius `16px`, padding `20px` to `24px`.
- Header row combines student name (`headline-sm`, `#1F2E2B`), class/dorm badge, and the semantic status chip.
- Data field values like NISN and vital signs (e.g., `38.2°C`, `110/75 mmHg`) rendered in `JetBrains Mono` (`code-md`).

### Tables & Student Logs
- **Header:** Background `#EDF2EA`, text `#6F746C`, uppercase `label-sm`, letter spacing `0.05em`, border bottom `1px solid #E2E8E0`.
- **Row:** Height `52px`, background `#FFFFFF`, border bottom `1px solid #F0F4EF`. Hover state transitions background smoothly to `#F6F9F5`.
- **Code Column:** NISN numbers aligned with monospaced tabular numerals.

### Selection Controls (Checkboxes & Radios)
- **Checkboxes:** Size `18px × 18px`, border `1.5px solid #C3D0B6`, radius `4px`. Checked state: background `#264541`, border `#264541`, checkmark `#FFFFFF`.
- **Radio Buttons:** Size `18px × 18px`, border `1.5px solid #C3D0B6`, circular. Checked state: border `#264541`, inner dot `#264541`.