---
name: ui-design
description: >
  Design, generate, refactor, and improve Laravel Livewire views using the
  project's root DESIGN.md as the authoritative visual design system.
  Follow existing architectural conventions, reusable components, and
  Livewire interaction patterns. Use whenever creating or modifying UI.
---

# UI Design

Generate production-ready Laravel Livewire interfaces following the project's visual identity, interaction patterns, and architectural conventions.

## Core Principles

1. **DESIGN.md is the source of truth.** Never invent a new visual identity or introduce arbitrary design decisions.
2. **Consistency over creativity.** New views must feel like part of the same application.
3. **Functionality over decoration.** Every interactive element must have a meaningful behavior.
4. **Reuse before creating.** Inspect existing components, layouts, widgets, and patterns before implementing new ones.
5. **Separation of concerns.** Keep presentation logic in the UI and business logic in Application Actions.
6. **First Make it Work, Then Make it Right, Follow Practice.**

## Workflow

### 1. Read the Design System

1. Locate and read `DESIGN.md` in the project root.
2. Treat it as the authoritative source for visual design decisions.
3. Extract colors, typography, spacing, layouts, components, interaction patterns, responsive behavior, and accessibility rules.

**Mandatory:** If `DESIGN.md` does not exist or cannot be read, stop before implementing the UI and ask the user how to proceed.

### 2. Discover Project Conventions

Inspect the project to identify its actual architecture and implementation patterns.

Use the following discovery priority:

1. Existing Livewire components and Blade views.
2. Shared Blade components and layouts.
3. Existing Actions, Queries, DTOs, and Policies.
4. Routes and middleware.
5. Existing Tailwind, Alpine.js, and Livewire conventions.
6. Project documentation, if available.

Documentation such as `architecture.md`, `conventions.md`, and `VIEWS_INVENTORY.md` is optional.

**Important:**
- Never assume these documents exist.
- Never stop the workflow simply because optional documentation is missing.
- Never invent conventions based on missing documentation.
- Derive conventions from actual source code.
- If a convention cannot be established, prefer standard Laravel and Livewire practices while minimizing changes.

### 3. Understand the Target View

Identify the module, component, route, purpose, available data, and expected interactions.

Inspect related implementations before creating new functionality.

Do not invent business rules, data fields, permissions, or application capabilities.

### 4. Define and Implement the Interface

Design the interface using `DESIGN.md` and the patterns discovered in the project.

Prioritize existing components and reusable resources.

Keep presentation, application logic, and persistence responsibilities separated.

### 5. Verify the Implementation

Review the generated interface, bindings, interactions, responsive behavior, accessibility, and design consistency.

Run relevant tests and checks when available.

Report anything that could not be verified.

### 6. Completion Report

Summarize:
- Views and components created or modified.
- Design decisions applied.
- Existing components and application use cases reused.
- Interactions implemented.
- Verification performed.
- Missing dependencies or unresolved requirements.

## Design Quality Checklist

Before completing the task, verify:

- [ ] `DESIGN.md` was read and followed.
- [ ] The view serves its intended business purpose.
- [ ] The visual hierarchy is clear.
- [ ] Colors and typography follow the design system.
- [ ] Existing components were reused where appropriate.
- [ ] Layout and spacing are consistent.
- [ ] All interactive elements have meaningful behavior.
- [ ] Livewire bindings reference existing properties and methods.
- [ ] No business logic was introduced into Blade.
- [ ] Loading and feedback states are implemented.
- [ ] Responsive behavior was considered.
- [ ] Accessibility requirements were respected.
- [ ] No unnecessary dependencies were introduced.
- [ ] Relevant tests or checks were executed.

## Completion Report

When finished, provide a concise report containing:

1. **Implemented:** Views and components created or modified.
2. **Design:** Relevant design decisions derived from `DESIGN.md`.
3. **Interactions:** Livewire actions and UI behaviors implemented.
4. **Architecture:** Existing Actions, Queries, and reusable components integrated.
5. **Verification:** Tests and checks executed, including their results.
6. **Pending:** Missing dependencies, unresolved requirements, or limitations.

## Important Rules

- Never ignore `DESIGN.md` in favor of personal design preferences.
- Never redesign unrelated parts of the application.
- Never create placeholder functionality that appears operational.
- Never invent data to populate production interfaces.
- Never duplicate existing components unnecessarily.
- Never sacrifice application architecture for visual convenience.
- Prefer minimal, focused changes over unnecessary refactoring.

**Expected Result:** A functional, responsive, accessible, and production-ready Livewire interface that feels native to the application and remains consistent with its established design system.