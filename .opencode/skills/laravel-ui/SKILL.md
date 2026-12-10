---
name: uga-design
description: Use for any UI, UX, styling or frontend work in the UGA gymnastics academy system (Filament admin panel, /director-report portal, charts, PDF exports), including Arabic RTL and light/dark mode.
---

# UGA Management System: UI skill

## Project context
- Laravel 13, Filament v3.3, Livewire, Alpine.js, Tailwind CSS, MySQL 8.
- Code must run on PHP 8.3 (no PHP 8.4 syntax).
- Arabic UI, RTL, timezone `Africa/Cairo`.
- Two surfaces:
  - `/admin`: Filament panel for daily data entry. Dense, fast, keyboard friendly.
  - `/director-report`: read-only executive view. Calm, spacious, mobile first.
- Read `CLAUDE.md` and `phases.md` before changing anything. All 22 steps are done, so do not rebuild existing features.

## Hard rules
- Check `package.json` for the Tailwind version and follow it. Do not upgrade Tailwind or Filament.
- Do not change business logic, formulas or database schema during UI work.
- Use Filament components first; write custom Blade only when Filament cannot do it.
- The director portal never writes data, and shows only widgets enabled in `director_settings`. Enforce this on the server, including exports.

## Design direction
Clean, athletic, data first. No decorative gradients, no glassmorphism, no emoji icons. Use Heroicons.

## Color tokens
| Token | Light | Dark |
|---|---|---|
| background | `#F7F7FB` | `#0F0E17` |
| surface | `#FFFFFF` | `#191826` |
| border | `#E4E2EF` | `#2E2C42` |
| text | `#17152A` | `#F1F0F7` |
| text-muted | `#5B5870` | `#A8A5BC` |
| primary | `#6D28D9` | `#A78BFA` |
| on-primary | `#FFFFFF` | `#17152A` |
| accent | `#B45309` | `#FBBF24` |
| success | `#15803D` | `#4ADE80` |
| danger | `#B91C1C` | `#F87171` |
| warning | `#B45309` | `#FBBF24` |

### Filament
Set in the panel provider (`use Filament\Support\Colors\Color;`):

```php
->colors([
    'primary' => Color::hex('#6D28D9'),
    'gray'    => Color::Slate,
    'success' => Color::Green,
    'danger'  => Color::Red,
    'warning' => Color::Amber,
])
->font('Cairo')
->darkMode(true)
```

For surface and background tokens, use a custom Filament theme.

### Director portal
Define tokens as CSS variables on `:root`, override them under `.dark`, and map them in the Tailwind config. Never hardcode hex values in Blade.

## Light and dark mode
- Strategy: `dark` class on `<html>`.
- Three options: light, dark, system. Save the choice in `localStorage`.
- Apply the class in an inline script in `<head>` to avoid a flash.
- Every new view must be checked in both modes.
- Charts read colors from the CSS variables and redraw when the theme changes.
- PDF and print are always light.

## Arabic and RTL
- Font: Cairo. Body line height 1.7. No letter spacing on Arabic text.
- Use logical utilities: `ms-`, `me-`, `ps-`, `pe-`, `text-start`, `text-end`. Avoid `ml-`, `mr-`, `left-`, `right-`.
- Mirror directional icons (arrows, chevrons) only.
- Put phone numbers and codes in `dir="ltr"`.
- All strings go through `lang/ar`.
- Check that PDF exports shape and join Arabic letters correctly.

## Numbers and money
- Use `tabular-nums` and Western digits, with `ج.م` after amounts.
- Show negative values with a minus sign and the danger color, never color alone.

## Layout
- Spacing scale: 4, 8, 12, 16, 24, 32 px. Card radius 12px, input radius 8px.
- Stat cards: 1 column on mobile, 2 on tablet, 4 on desktop.
- Card order: label, value, change from previous month.
- Tables: sticky header, totals row, horizontal scroll inside the table only on mobile.
- Always design empty, loading and error states.

## Domain rules to display correctly
- `arrears = required_amount - (paid_amount + discount_amount)`
- `net_salary = base_salary + (bonus + other_additions) - (advances + cafeteria_deduction + absence_deduction + other_deductions)`
- `monthly_net = total_income - (operating_expenses + cafeteria_expenses + net_paid_salaries)`

## Before finishing
- Light and dark checked.
- RTL checked at 375px and 1440px.
- Visible focus states and text contrast of at least 4.5:1.
- `php artisan test` passes.
