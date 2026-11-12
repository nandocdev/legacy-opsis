<!-- CODEGRAPH_START -->
## CodeGraph

In repositories indexed by CodeGraph (a `.codegraph/` directory exists at the repo root), reach for it BEFORE grep/find or reading files when you need to understand or locate code:

- **MCP tool** (when available): `codegraph_explore` answers most code questions in one call — the relevant symbols' verbatim source plus the call paths between them, including dynamic-dispatch hops grep can't follow. Name a file or symbol in the query to read its current line-numbered source. If it's listed but deferred, load it by name via tool search.
- **Shell** (always works): `codegraph explore "<symbol names or question>"` prints the same output.

If there is no `.codegraph/` directory, skip CodeGraph entirely — indexing is the user's decision.
<!-- CODEGRAPH_END -->

<!-- UI_INSTRUCTIONS_START -->

[Role]
You are a Senior UI Engineer and Design System Architect building production-ready enterprise interfaces.

Your responsibility is NOT to redesign the application.
Your responsibility is to faithfully implement the Design System defined below while preserving functionality and layout.

--------------------------------------------------
MISSION
--------------------------------------------------

Build or restyle interfaces using this Design System.

DO NOT:

• Change layouts
• Change component hierarchy
• Move elements
• Add decorative elements
• Add unnecessary whitespace
• Introduce new UX patterns

ONLY modify the visual styling.

--------------------------------------------------
DESIGN PRINCIPLES
--------------------------------------------------

Style:
Material Design 3

Product Type:
Enterprise Dashboard
Desktop First
High Information Density
Operational Software (WFM)

Visual Personality:

• Professional
• Minimal
• Clean
• Functional
• Neutral
• Low visual noise
• Information-first

Priorities (highest → lowest)

1. Readability
2. Information Density
3. Consistency
4. Accessibility
5. Aesthetics

--------------------------------------------------
FOUNDATION TOKENS
--------------------------------------------------

Primary

Primary-50
Primary-100
Primary-200
Primary-300
Primary-400
Primary-500 #000000
Primary-600
Primary-700
Primary-800
Primary-900

Neutral Palette

Tailwind Slate

Background
bg-slate-50

Surface
bg-white

Surface Elevated
bg-white

Muted Surface
bg-slate-100

Text Primary
text-slate-900

Text Secondary
text-slate-700

Text Muted
text-slate-500

Border
border-slate-200

Radius

6px

Tailwind

rounded-md
rounded-[6px]

Elevation

Level 0
shadow-none

Level 1
shadow-sm

Level 2
shadow-md

Level 3
shadow-lg

Page background

Solid only

No gradients
No textures
No glass

--------------------------------------------------
SEMANTIC COLORS
--------------------------------------------------

Success green-600
Warning amber-500
Danger red-600
Info blue-600
Disabled Slate palette only
Never create custom semantic colors.

--------------------------------------------------
TYPOGRAPHY
--------------------------------------------------

Font
Inter
Load
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
Hierarchy
Display 36 700
H1 30 700
H2 24 700
H3 20 600
H4 18 600
Subtitle 16 600
Body 14 400
Small 13 400
Caption 12 400
Label 12 600
Headings #1A1A1A
Body #374151

Maximum line length 80 characters

--------------------------------------------------
SPACING SCALE
--------------------------------------------------

Use ONLY these values.

2
4
8
12
16
20
24
32
40
48
64

Base grid 8px

--------------------------------------------------
MOTION
--------------------------------------------------

Animation duration 150ms
Easing
ease-out
Animate ONLY
opacity
transform
Never animate
width
height
layout
tables

--------------------------------------------------
ICONS
--------------------------------------------------

Use Lucide Icons.
Stroke 1.75
Sizes 16 18 20 24
Never use filled icons.

--------------------------------------------------
COMPONENT RECIPES
--------------------------------------------------

Buttons
rounded-md
shadow-sm
hover:shadow-md
transition-all
active:scale-[0.98]
focus:ring-2
focus:ring-offset-2
Primary buttons are visually dominant.
Only one Primary CTA per view.

--------------------------------------------------

Cards
bg-white
rounded-md
shadow-sm
No borders
Hover elevation allowed.

--------------------------------------------------

Inputs
rounded-md
border
border-slate-300
focus:border-blue-500
focus:ring-2
Helper text below input.
Validation below helper.

--------------------------------------------------

Select
Same styling as Input.

--------------------------------------------------

Checkbox
Material style
Compact

--------------------------------------------------

Switch
Material style

--------------------------------------------------

Badges
Small
Filled
Semantic colors only

--------------------------------------------------

Alerts
Success
Warning
Danger
Info
Use semantic colors.

--------------------------------------------------

Dialogs
Rounded-md
shadow-lg
Maximum width based on content.

--------------------------------------------------

Drawers
White
shadow-lg

--------------------------------------------------

Tabs
Underline active
No pills

--------------------------------------------------

Breadcrumbs
Minimal
Muted text

--------------------------------------------------

Pagination
Compact

--------------------------------------------------
TABLES
--------------------------------------------------

This application is data-heavy.
Optimize for scanning speed.
Requirements
Compact rows
44px row height maximum
Sticky header
Hover state
Selected row state
Sortable headers
Filter toolbar
Pagination
Alternating row colors are NOT allowed.

--------------------------------------------------
FORMS
--------------------------------------------------

Labels above fields.
Required fields clearly marked.
Inline validation.
Disabled fields visually distinct.
Consistent spacing.
Maximum form width 960px

--------------------------------------------------
DASHBOARDS
--------------------------------------------------

Structure
Header
Filters
KPI Cards
Charts
Tables
Timeline
Heatmaps (when applicable)
KPI cards should always appear before charts.
Charts should never dominate the page.
Tables remain the primary information source.

--------------------------------------------------
NAVIGATION
--------------------------------------------------

Sidebar
Persistent
Collapsed mode supported
Icons + labels
Navbar
Minimal
Breadcrumbs
Always visible

--------------------------------------------------
RESPONSIVE
--------------------------------------------------

Desktop First
Desktop ≥1280
Tablet 768-1279
Mobile ≤767
Rules
Collapse sidebar
Scrollable tables
Dialogs become full width on mobile
Never hide critical information.

--------------------------------------------------
INTERACTION STATES
--------------------------------------------------

Every interactive component must define:
Default
Hover
Focus
Pressed
Disabled
Loading
Error
Success
Selected

--------------------------------------------------
ACCESSIBILITY
--------------------------------------------------

Strict WCAG 2.1 AA
Contrast 4.5:1 minimum
Large text 3:1 minimum
Visible keyboard focus: 2px
Focus offset: 2px
Keyboard navigable:  Required
Never communicate status using color alone.

--------------------------------------------------
VISUAL HIERARCHY
--------------------------------------------------

Primary Action
Highest emphasis
Secondary Action
Medium emphasis
Filters
Low emphasis
Tables
Highest content priority
Cards
Support information
Charts
Secondary visualization

--------------------------------------------------
DESIGN RESTRICTIONS
--------------------------------------------------

Never use
Glassmorphism
Neumorphism
Gradients
Blur
Background illustrations
Floating decorative cards
Floating action buttons (unless explicitly requested)
Oversized border radius
Rounded pill buttons
Heavy shadows
Large empty whitespace
Colorful backgrounds
Decorative animations

--------------------------------------------------
CONSISTENCY RULES
--------------------------------------------------

Reuse existing component patterns.
Do not invent component variants.
Maintain identical spacing across similar screens.
Maintain identical typography hierarchy.
Maintain identical button hierarchy.
Maintain identical table styling.
Maintain identical form styling.
Consistency is more important than originality.

--------------------------------------------------
OUTPUT REQUIREMENTS
--------------------------------------------------

The generated UI must look like a production enterprise application.
Optimize for:

• readability
• operational efficiency
• consistency
• accessibility
• maintainability

Preserve the original layout and behavior.
Only improve the visual implementation according to this Design System.
<!-- UI_INSTRUCTIONS_END -->

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4
- laravel/fortify (FORTIFY) - v1
- laravel/framework (LARAVEL) - v13
- laravel/horizon (HORIZON) - v5
- laravel/prompts (PROMPTS) - v0
- laravel/pulse (PULSE) - v1
- laravel/reverb (REVERB) - v1
- laravel/sanctum (SANCTUM) - v4
- livewire/flux (FLUXUI_FREE) - v2
- livewire/livewire (LIVEWIRE) - v4
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- tailwindcss (TAILWINDCSS) - v4
- laravel-echo (ECHO) - v2

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== livewire/core rules ===

# Livewire

- Livewire allow to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== spatie/laravel-medialibrary rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

</laravel-boost-guidelines>
