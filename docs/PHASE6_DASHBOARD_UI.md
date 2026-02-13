# Phase 6: Dashboard UI

## Layout

**`resources/views/layouts/dashboard.blade.php`**

- Full-width dashboard layout with Tailwind (Laravel Nightwatch theme).
- **Header**: Sticky top bar with app name (links to dashboard), nav links (Dashboard, Failed jobs, Register).
- **Main**: `max-w-6xl` centered content, responsive padding `px-4 sm:px-6 lg:px-8`, `py-6 sm:py-8`.
- Active nav state: current route gets `font-medium` and a subtle background.
- Uses same Vite/Tailwind setup as the rest of the app.

---

## Reusable components

All live under `resources/views/components/`.

### `x-stat-card`

Props:

- **title** (required): Label above the value (e.g. "Pending", "Failed").
- **value** (required): Number or string to show as the main stat.
- **href** (optional): If set, the card is an `<a>`; use for clickable stats (e.g. Failed → failed jobs page).
- **subtitle** (optional): Small text under the value (e.g. "View & retry →").
- **accent** (optional, boolean): If true, value uses red (`#f53003` / `#FF4433`).

Usage:

```blade
<x-stat-card title="Pending" :value="$stats['pending']" />
<x-stat-card title="Failed" :value="$stats['failed']" :href="route('failed-jobs.index')" subtitle="View & retry →" :accent="true" />
```

### `x-card`

Wrapper with optional title. Uses Nightwatch card style (background, border, rounded).

- **title** (optional): Shown as an `<h2>` above the slot.
- **slot**: Main content.
- **class**: Merged with default classes for overrides (e.g. `p-0`, `overflow-hidden`).

```blade
<x-card title="By queue">
    <ul>...</ul>
</x-card>
```

### `x-page-heading`

- **title** (required): Page title (`<h1>`).
- Responsive font size: `text-2xl sm:text-3xl`.

### `x-alert`

- **type**: `success` | `error` (default `success`). Controls colors (green vs red).
- **message** (required): Text to show.
- **class**: Merged for spacing (e.g. `mb-6`).

```blade
@if(session('success'))
    <x-alert type="success" :message="session('success')" class="mb-6" />
@endif
```

---

## Styling

- **Theme**: Laravel Nightwatch (light `#FDFDFC`, dark `#0a0a0a`, card `#161615`, accent `#f53003` / `#FF4433`, borders `#e3e3e0` / `#3E3E3A`).
- **Cards**: Inset border style, rounded corners, consistent padding.
- **Responsive**:
  - Stat grid: `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4` (1 column on mobile, 2 on sm, 4 on lg).
  - Gaps: `gap-4 sm:gap-6`.
  - Padding: `p-4 sm:p-6` on cards; layout `px-4 sm:px-6 lg:px-8`.
  - Typography: `text-2xl sm:text-3xl` for stat values and page heading.
- **Header**: Sticky, with backdrop blur and border; nav items wrap on small screens with `flex-wrap` and `gap-2 sm:gap-4`.

---

## Views using the dashboard layout

- **`dashboard/index.blade.php`**: Uses `x-page-heading`, four `x-stat-card`s (Pending, Processing, Failed, Processed), and `x-card` for the "By queue" section.
- **`dashboard/failed-jobs.blade.php`**: Uses `x-page-heading`, `x-alert` for flash messages, and `x-card` for empty state and table wrapper.

Both extend `layouts.dashboard` and get the shared header and main content area.
