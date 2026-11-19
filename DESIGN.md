---
name: Control Tower WFM
colors:
  surface: '#f8f9ff'
  surface-dim: '#cbdbf5'
  surface-bright: '#f8f9ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#eff4ff'
  surface-container: '#e5eeff'
  surface-container-high: '#dce9ff'
  surface-container-highest: '#d3e4fe'
  on-surface: '#0b1c30'
  on-surface-variant: '#45464d'
  inverse-surface: '#213145'
  inverse-on-surface: '#eaf1ff'
  outline: '#76777d'
  outline-variant: '#c6c6cd'
  surface-tint: '#565e74'
  primary: '#000000'
  on-primary: '#ffffff'
  primary-container: '#131b2e'
  on-primary-container: '#7c839b'
  inverse-primary: '#bec6e0'
  secondary: '#006398'
  on-secondary: '#ffffff'
  secondary-container: '#5bb8fe'
  on-secondary-container: '#00476e'
  tertiary: '#000000'
  on-tertiary: '#ffffff'
  tertiary-container: '#00201d'
  on-tertiary-container: '#0c9488'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#dae2fd'
  primary-fixed-dim: '#bec6e0'
  on-primary-fixed: '#131b2e'
  on-primary-fixed-variant: '#3f465c'
  secondary-fixed: '#cce5ff'
  secondary-fixed-dim: '#93ccff'
  on-secondary-fixed: '#001d31'
  on-secondary-fixed-variant: '#004b73'
  tertiary-fixed: '#89f5e7'
  tertiary-fixed-dim: '#6bd8cb'
  on-tertiary-fixed: '#00201d'
  on-tertiary-fixed-variant: '#005049'
  background: '#f8f9ff'
  on-background: '#0b1c30'
  surface-variant: '#d3e4fe'
typography:
  display-kpi:
    fontFamily: Hanken Grotesk
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.03em
  kpi-val:
    fontFamily: Hanken Grotesk
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 28px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Hanken Grotesk
    fontSize: 20px
    fontWeight: '700'
    lineHeight: 26px
    letterSpacing: -0.015em
  headline-lg-mobile:
    fontFamily: Hanken Grotesk
    fontSize: 18px
    fontWeight: '700'
    lineHeight: 24px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Hanken Grotesk
    fontSize: 15px
    fontWeight: '600'
    lineHeight: 20px
    letterSpacing: -0.01em
  body-base:
    fontFamily: Work Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-dense:
    fontFamily: Work Sans
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
  label-caps:
    fontFamily: Hanken Grotesk
    fontSize: 10px
    fontWeight: '700'
    lineHeight: 14px
    letterSpacing: 0.08em
  data-mono:
    fontFamily: Work Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: -0.01em
rounded:
  sm: 0.125rem
  DEFAULT: 0.25rem
  md: 0.375rem
  lg: 0.5rem
  xl: 0.75rem
  full: 9999px
spacing:
  gutter: 0.75rem
  gutter-lg: 1rem
  margin: 1rem
  margin-lg: 1.5rem
  space-xs: 0.25rem
  space-sm: 0.375rem
  space-md: 0.5rem
  space-lg: 0.75rem
  space-xl: 1rem
  space-2xl: 1.5rem
  space-3xl: 2rem
---

------

## Brand & Style

The visual identity embodies the operational rigor, precision, and information density required by high-volume Workforce Management and contact center operations.

Designed for supervisor control towers, real-time workforce monitoring, scheduling, adherence analysis, queue monitoring, and operational planning, the UI prioritizes clarity and speed of interpretation over decorative presentation.

The system should feel like a professional operational instrument: dense enough to expose relevant information, but disciplined enough to remain readable during extended working sessions.

### Design Style: Modern Operational Density

The visual style rejects consumer-oriented decoration—such as excessive gradients, glass effects, oversized rounded corners, and decorative shadows—in favor of structural geometry, high-density information layouts, and precise 1-pixel boundaries.

* **Tonal Discipline:** A deep slate command structure anchors the navigation, while the primary workspace uses a neutral cool-white canvas optimized for extended operational sessions.
* **Information Density:** Space is used intentionally. Tables, schedules, filters, and operational panels should expose substantial information without creating visual clutter.
* **Operational Semantic Accents:** Functional colors communicate operational state, compliance, warnings, active interactions, and exceptions without dominating the interface.
* **Action Clarity:** Primary actions must be visually distinct from secondary and destructive actions.
* **Structural Hierarchy:** Borders, spacing, typography, and alignment establish hierarchy before shadows or decorative effects.
* **Data First:** Visualizations and components exist to improve operational understanding, not to decorate the interface.

The design must never feel like a marketing site or consumer dashboard.

---

## Colors

The color system establishes a strict hierarchy between structural navigation, interactive actions, operational states, and critical exceptions.

### Structural Framework

* **Primary Navy (`#0f172a`):** Definitive structural anchor. Used for the main sidebar, primary actions, authoritative headers, selected navigation states, and major command surfaces.
* **Sub-Navy (`#1e293b`):** Used for nested navigation groups, dark surfaces, secondary command areas, and sidebar hover/expanded states.
* **Neutral Canvas (`#f8fafc`):** Primary application workspace.
* **Card / Table Surface (`#ffffff`):** Opaque surface reserved for content containers, telemetry panels, forms, tables, and dialogs.
* **Soft Surface (`#f1f5f9`):** Secondary surface for table headers, grouped controls, selected neutral states, and visual separation.
* **Hairline Border (`#e2e8f0`):** Default structural boundary.
* **Strong Border (`#cbd5e1`):** Used where stronger separation is required.

### Semantic Interactive Tokens

* **Primary Action (`#0f172a`):** Standard primary actions such as save, create, apply, or confirm.
* **Operational Action (`#0284c7`):** Live operational actions, active queue controls, real-time interactions, and selected interactive states.
* **Tertiary Accent (`#0d9488`):** Secondary operational emphasis, supervisor overrides, positive operational annotations, and contextual highlights.

### Operational State Colors

Operational state and compliance state are separate concepts and must not be conflated.

#### Operational State

* **Active / In Call (`#0284c7`):** Agent currently engaged in an active interaction.
* **Available (`#10b981`):** Agent available for assignment or normal operational activity.
* **Break / Auxiliary (`#f59e0b`):** Scheduled break, lunch, auxiliary activity, or temporary pause.
* **Offline (`#64748b`):** Agent disconnected, offline, or unavailable.
* **Exception / Critical (`#f43f5e`):** Operational exception requiring attention.

#### Compliance / Adherence State

* **Adherent (`#10b981`):** Current state is aligned with the expected schedule or operational target.
* **Warning (`#f59e0b`):** Deviation approaching a defined threshold.
* **Non-Adherent (`#f43f5e`):** Significant deviation from expected schedule or target.
* **Unknown / Not Evaluated (`#64748b`):** Insufficient information to determine adherence.

Status colors must never be the only mechanism used to communicate state. Pair color with text, iconography, position, or another visual indicator.

---

## Typography

The typographical pairing combines the structural precision of Hanken Grotesk with the high-legibility utilitarian characteristics of Work Sans.

### Typographic Hierarchy & Application

* **Hanken Grotesk:** Used for page titles, section headings, navigation labels, KPI values, major metrics, and structural landmarks.
* **Work Sans:** Used for operational data, tables, forms, filters, descriptions, logs, and general application content.
* **Data & Metric Displays:** Numerical operational information such as KPIs, AHT, ASA, percentages, counts, timestamps, intervals, and identifiers must use `font-variant-numeric: tabular-nums`.
* **Metadata Framing:** Technical labels and column headings may use `label-caps` with uppercase casing and controlled tracking.
* **Readability Constraint:** 10px typography is reserved for metadata, technical labels, and compact table headers. It must not be used for primary readable content.
* **Minimum Operational Text:** Standard operational content should normally use 12px or larger, with 14px as the default body size.

Do not use monospace typography as a general requirement for numerical data. Prefer tabular numerals within the primary UI fonts.

---

## Layout & Spacing

The layout implements a dense modular grid optimized for workforce operations, scheduling, monitoring, and data-heavy administration.

### Layout Philosophy

* **Control Architecture:** Global structure uses a persistent 224px fixed command sidebar on desktop with a fluid operational workspace.
* **Collapsed Navigation:** Sidebar collapses to approximately 64px while preserving recognizable icons, active states, and tooltips.
* **Mobile Navigation:** Sidebar becomes an off-canvas drawer.
* **Modular Dashboard Grid:** KPI and operational panels use flexible 4–6 column desktop layouts depending on content count and available width.
* **Information Density:** Table rows generally remain between 32px and 36px when compact mode is appropriate.
* **Consistent Rhythm:** Spacing follows a compact scale based primarily on 4px increments with practical intermediate values.

### Spacing Scale

```text
4px   — micro spacing
6px   — compact spacing
8px   — control spacing
12px  — standard compact spacing
16px  — component spacing
24px  — section spacing
32px  — major layout spacing
```

### Adaptive Breakpoints

* **Mobile (< 768px):**

  * Sidebar becomes an off-canvas drawer.
  * Tables use contained horizontal scrolling.
  * Filters move into drawers or stacked layouts.
  * Forms become single-column.
  * KPI grids use 1–2 columns.

* **Tablet (768px–1024px):**

  * Sidebar may collapse.
  * KPI grids use 2–3 columns.
  * Dense tables remain horizontally scrollable where required.
  * Filters may wrap into multiple rows.

* **Desktop (≥ 1024px):**

  * Expanded sidebar.
  * Flexible 4–6 column KPI layout.
  * Sticky table headers where appropriate.
  * Side-by-side operational panels.
  * Schedule and timeline views use the available horizontal space.

---

## Elevation & Depth

Visual hierarchy is maintained primarily through structural containment, precise borders, surface contrast, and spacing.

### Elevation Principles

* **Borders over Shadows:** Structural hierarchy should be established using borders and surfaces before shadows.
* **Decorative Shadows Prohibited:** Do not use large or atmospheric shadows for visual decoration.
* **Hairline Perimeter Model:** Standard structural elements use 1px borders.
* **Surface Elevation Hierarchy:**

  * **Level 0 — Canvas:** `#f8fafc`
  * **Level 1 — Content Container:** `#ffffff` with 1px border.
  * **Level 2 — Popover / Dropdown / Filter Panel:** `#ffffff` with 1px border and subtle shadow.
  * **Level 3 — Modal / Drawer:** `#ffffff` with 1px border and controlled shadow over a `rgba(15, 23, 42, 0.6)` backdrop.

### KPI Semantic Indicators

Critical KPI cards may use a 2px inset left accent to communicate operational state.

Example:

* Emerald → healthy/adherent
* Amber → warning
* Rose → critical/non-adherent
* Blue → active/live

Do not rely exclusively on the accent color to communicate the state.

---

## Shapes

The geometric signature of the system is sharp, disciplined, and architectural.

Soft, organic, oversized, or decorative shapes are prohibited.

### Geometry Specifications

* **Base Geometry (`4px`):** Buttons, input fields, filters, badges, table shells, and segmented controls.
* **Structural Modules (`6px`):** Dashboard panels, KPI cards, telemetry widgets, dialogs, drawers, and major content containers.
* **Universal Structural Cap:** No structural component may exceed `6px` border radius.
* **Pill Exception:** `rounded-full` is reserved for small status indicators, avatars, circular controls, and compact operational indicators.

---

## Components

### Buttons

* **Primary:** Solid `#0f172a`, white text, 4px radius.
* **Operational / Live:** Solid `#0284c7`, white text, 4px radius.
* **Secondary / Outline:** White background, `1px #cbd5e1` border, navy text.
* **Ghost:** Transparent background, slate text, subtle hover background.
* **Destructive:** Rose/red semantic treatment.
* **Disabled:** Reduced contrast and interaction affordance.

Standard sizing:

```text
Dense:   6px 12px
Regular: 8px 16px
```

Interaction states must include:

* hover;
* focus;
* active;
* disabled;
* loading.

Avoid excessive button sizes that reduce information density.

---

### Status Badges & Chips

Adherence badges:

* **Adherente:** `#ecfdf5` background, `#047857` text, `#a7f3d0` border.
* **No Adherente:** `#fff1f2` background, `#be123c` text, `#fecdd3` border.
* **En Pausa / Warning:** `#fffbeb` background, `#b45309` text, `#fde68a` border.
* **En Llamada / Active:** `#f0f9ff` background, `#0369a1` text, `#bae6fd` border.
* **Desconectado:** `#f1f5f9` background, `#475569` text, `#cbd5e1` border.

Badge specification:

```text
Height: 20px
Padding: 2px 8px
Font: 11px / 600
Radius: 3px
```

Use text and semantic meaning in addition to color.

---

### Data Tables

Tables are first-class components of the application.

* **Structural Wrap:** 1px bordered container with 4px radius.
* **Header Cells:** 32px height, `#f8fafc` background, 10–12px typography, uppercase only for compact metadata-oriented tables.
* **Data Cells:** 34px default compact height, 4px 10px padding, 12px typography.
* **Numerical Data:** Right aligned where appropriate with `tabular-nums`.
* **Hover:** Subtle `#f8fafc` highlight.
* **Selected Row:** Clear selected state using surface and border treatment.
* **Sticky Header:** Use for long operational tables.
* **Sorting:** Clearly indicate active sorting direction.
* **Filtering:** Provide visible active filter state.
* **Pagination:** Maintain compact controls.
* **Bulk Actions:** Appear only when rows are selected.

Table states must include:

```text
Default
Hover
Selected
Disabled
Loading
Empty
Error
```

---

### Inputs & Filters

* **Background:** `#ffffff`
* **Border:** `1px solid #cbd5e1`
* **Radius:** 4px
* **Height:** 32px compact / 36px regular
* **Padding:** 4px 10px
* **Font:** 12–14px
* **Text:** `#0f172a`

Focus state:

```text
border: #0284c7
box-shadow: 0 0 0 1px #0284c7
```

### Filter Bars

Filter bars are important operational components.

Use:

* date range;
* search;
* select;
* multi-select;
* status filters;
* queue/team filters;
* reset;
* apply when necessary.

Filters should remain visible on desktop when they are central to the workflow.

On mobile, filters may move into a drawer.

---

### KPI Cards

KPI cards are compact operational instruments, not decorative dashboard cards.

* **Background:** `#ffffff`
* **Border:** `1px solid #e2e8f0`
* **Radius:** 6px
* **Padding:** `12px 14px`

Structure:

```text
LABEL
Primary Metric
Delta / Context
```

Labels use compact uppercase metadata styling.

Primary values use:

```text
24px
700 weight
tabular numerals
```

KPI cards may include:

* current value;
* target;
* variance;
* trend;
* timestamp;
* status indicator.

Avoid excessive decorative charts inside KPI cards.

---

## Operational Alerts

Operational alerts communicate exceptions requiring attention.

They must support:

* Info
* Warning
* Critical
* Success

Example structure:

```text
STATUS
Alert title
Operational context
Timestamp / affected scope

[View]
```

Critical alerts should be visually prominent without covering the entire interface or producing excessive visual noise.

---

## Operational State vs Compliance State

These are separate dimensions.

An agent may simultaneously have:

```text
Operational state:
En llamada

Compliance state:
Adherente
```

or:

```text
Operational state:
En pausa

Compliance state:
No adherente
```

Do not encode both concepts into a single badge.

Use independent indicators where the domain requires both.

---

## Schedule Grid

Schedule grids are core WFM visualization components.

Use them when representing:

* agents × time;
* schedules;
* shifts;
* breaks;
* activities;
* absences;
* assignments.

Required cell states:

```text
Default
Hover
Selected
Multi-selected
Readonly
Locked
Modified
Conflict
```

Conflicts must be visually explicit.

Do not communicate conflicts only through color.

---

## Timeline

Use horizontal timelines for:

* shifts;
* activities;
* breaks;
* absences;
* events;
* operational intervals.

Timelines should support:

* time scale;
* current time indicator;
* hover details;
* selected interval;
* conflicts;
* contextual actions.

---

## Heatmaps

Use heatmaps when spatial comparison provides more value than individual charts.

Potential uses:

* staffing coverage;
* adherence;
* demand;
* occupancy;
* queue activity.

Heatmaps must provide legends and accessible textual interpretation.

---

## Data Visualization

Charts are secondary to operational data.

Prefer:

* tables;
* timelines;
* heatmaps;
* variance indicators;
* threshold indicators;
* compact trend charts.

Do not use a chart simply because available space exists.

Every visualization must answer a concrete operational question.

---

## Interaction Model

All interactive components must define:

```text
Default
Hover
Focus
Active
Selected
Disabled
Loading
Success
Error
```

Interaction states must remain consistent across the application.

### Row Interaction

Tables should differentiate:

```text
Hover
Selected
Focused
```

### Cell Interaction

Schedule and planning interfaces should differentiate:

```text
Hover
Selected
Multi-selected
Modified
Conflict
Locked
Readonly
```

---

## Empty, Loading & Error States

Every major screen must define:

### Loading

Use skeletons or compact loading indicators appropriate to the component.

### Empty

Explain what is missing and provide an appropriate next action.

### Error

Explain the problem in operational language and provide recovery when possible.

### Permission Denied

Clearly indicate that the user does not have permission to perform the operation.

### Success

Use concise confirmation through toast, inline feedback, or state transition.

---

## Responsive Behavior

The application is desktop-first but must remain usable on smaller screens.

Do not attempt to reproduce desktop information density exactly on mobile.

### Desktop

Full operational experience.

### Tablet

Prioritize content, allow horizontal table scrolling, collapse secondary navigation where necessary.

### Mobile

Prioritize:

* essential information;
* primary actions;
* filters;
* detail views;
* operational status.

Move secondary controls into drawers or contextual menus when appropriate.

---

## Accessibility

Accessibility is part of the design system.

Requirements:

* adequate contrast;
* visible focus states;
* semantic HTML;
* accessible labels;
* keyboard navigation;
* readable typography;
* sufficiently large interactive targets;
* status communicated through more than color;
* clear disabled states;
* meaningful empty/error messages.

Never depend solely on color to communicate operational state.

---

## Dark Mode

The initial product design is **Light Theme first**.

Do not create a complete dark-mode interface unless explicitly requested.

However, all semantic tokens should remain structured so that a future dark theme can be introduced without redesigning the component architecture.

---

## Design System Constraints

The following rules are mandatory:

* No structural radius greater than 6px.
* No decorative gradients.
* No excessive glassmorphism.
* No oversized cards.
* No decorative shadows.
* No excessive whitespace.
* No 10px typography for primary readable content.
* No color-only status communication.
* No inconsistent component styles between modules.
* No generic SaaS dashboard patterns disconnected from WFM workflows.
* No charts without an operational purpose.
* No interaction state represented only through color.
* No mixing operational status and compliance status into a single semantic dimension.
* No invented domain functionality when the repository already defines the actual behavior.

---

## Final Design Principle

The interface must feel like a professional Workforce Management control system used continuously by supervisors, planners, administrators, and operational teams.

Every design decision should answer:

> **Does this help the user understand the current operational situation, identify deviations, make a decision, or complete a task faster and with fewer errors?**

Prioritize:

**Productivity → Clarity → Consistency → Accessibility → Visual Refinement**

The visual language should communicate:

**Precision + Density + Time + State + Action**

The UI must remain visually disciplined even when displaying large quantities of operational information.