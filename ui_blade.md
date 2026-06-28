# UI & Blade Template Reference

## Layout Hierarchy

| Layout | Path | Purpose |
|--------|------|---------|
| Admin App | `resources/views/layouts/admin/app.blade.php` | Main admin dashboard layout (47.7 KB) |
| Vendor App | `resources/views/layouts/vendor/app.blade.php` | Restaurant vendor dashboard layout |
| Landing | `resources/views/layouts/landing/app.blade.php` | Customer-facing frontend layout |
| Blank | `resources/views/layouts/blank.blade.php` | Minimal layout, no sidebar (full-page content) |
| App | `resources/views/layouts/app.blade.php` | Simple Bootstrap navbar layout |
| Installer | `resources/views/layouts/installer.blade.php` | Setup/installation wizard layout |

---

## Admin Layout Partials

Path: `resources/views/layouts/admin/partials/`

| File | Size | What it contains |
|------|------|-----------------|
| `_header.blade.php` | 14.3 KB | Logo, global search (Ctrl+K), language selector, message/order notification badges, user dropdown (profile, settings, logout) |
| `_sidebar.blade.php` | 132.8 KB | Full vertical navigation — 43+ sections, collapsible submenus, badge counters, module permission checks, search |
| `_footer.blade.php` | 1.9 KB | Basic footer |
| `_front-settings.blade.php` | 12.5 KB | Dev/demo mode toggle, builder popover config |

## Vendor Layout Partials

Path: `resources/views/layouts/vendor/partials/`
- `_header.blade.php`
- `_sidebar.blade.php`
- `_footer.blade.php`
- `_front-settings.blade.php`

---

## Theme & CSS Stack

| Library | File | Purpose |
|---------|------|---------|
| Bootstrap 4.5.3 | `public/assets/admin/css/bootstrap.min.css` | Grid, base components |
| SB Admin 2 | `public/assets/admin/css/sb-admin-2.min.css` | Premium dashboard theme on top of Bootstrap |
| Custom Theme | `public/assets/admin/css/theme.minc619.css` | Project-specific theme overrides |
| Custom CSS | `public/assets/admin/css/custom.css` | General customizations |
| Style | `public/assets/admin/css/style.css` | Additional styles |
| TIO Icons | `public/assets/admin/vendor/icon-set/style.css` | Icon library (used as `tio-*` classes) |

### Additional UI Libraries

| Library | Purpose |
|---------|---------|
| Select2 | Styled dropdowns |
| DateRangePicker | Date range selection |
| Croppie | Image cropping |
| EmojiOneArea | Emoji picker |
| Owl Carousel | Image/content sliders |
| Lightbox | Image gallery overlay |
| Toastr | Toast notifications |
| Tags Input | Tag-style input fields |
| IntlTelInput | International phone number input |

### JavaScript Dependencies

- jQuery
- Bootstrap JS
- Moment.js
- Chart.js
- Select2 JS
- DateRangePicker JS
- HS Core components (sidebar toggle, unfold menus, etc.)

---

## Color Scheme

| Element | Color |
|---------|-------|
| Sidebar background | `#334257` (dark blue-gray) |
| Body | White / light gray |
| Status badges | Bootstrap: `info`, `success`, `danger`, `warning` |

- Dark mode supported
- RTL/LTR bidirectional layout supported

---

## Admin Sidebar Navigation Sections

Path: `resources/views/layouts/admin/partials/_sidebar.blade.php`

1. Dashboard
2. Point of Sale (POS) — module conditional
3. Order Management (expandable)
   - All, Scheduled, Pending, Accepted, Processing, Picked Up, Handover, Delivered, Failed, Canceled, Refund Requests, Refunded
4. Campaign Management
5. Product Management
6. Category Management
7. Cuisine Management
8. Addon Management
9. Attribute Management
10. Banner Management
11. Advertisement Management
12. Customer Management
13. Delivery Man Management
14. Messages
15. Business Settings (with subsections)
16. System Settings
17. Reports
18. Wallet Management
19. Zone Management
20. Subscription Management
21. Vehicle Management
22. Vendor Management

**Sidebar features:**
- Search box to filter menu items
- Badge counters showing real-time order counts per status
- Module permission checks — items hidden if module not enabled
- Collapsible submenus with JS toggle
- Mini-collapse mode for narrow screens

---

## View File Scale

| Category | Count |
|----------|-------|
| Total blade files | 798 |
| Admin views (`admin-views/`) | 457 |
| Vendor views (`vendor-views/`) | 99 |
| Email templates | 22 |
| Layout files (main) | 6 |
| Modules with own views | 2 (AI, Tax) |

---

## Admin Views Directory Structure

Path: `resources/views/admin-views/`

| Subdirectory | Key Files |
|-------------|-----------|
| `account/` | index, edit, view, partials/_table |
| `addon/` | index, edit, bulk-import, bulk-export |
| `advertisement/` | list, create, edit, details, request-list |
| `attribute/` | index, edit, bulk-import, bulk-export |
| `banner/` | index, edit, view, promotional_banner |
| `business-settings/` | 50+ files — email formats, 3rd party integrations, analytics tags |
| `campaign/` | Basic and item-specific campaign views |
| `category/` | index, partials |
| `coupon/` | Partials for coupon components |
| `customer/` | 10+ files — details, loyalty-point, wallet, report, subscriber |
| `delivery-man/` | index, view/, partials |
| `order/` | Full order lifecycle + subscription orders |
| `pos/` | POS system views |
| `product/` | CRUD views, variant management |
| `report/` | Multiple report type views |
| `subscription/` | Subscription config views |
| `system/` | System settings |
| `vendor/` | Vendor registration and management |
| `wallet/` | Wallet and bonus management |
| `zone/` | Zone management |

---

## Email Templates

Path: `resources/views/email-templates/`
- 22 blade files covering: order notifications, registration confirmations, password reset, payment confirmations, status updates

---

## Authentication Views

Path: `resources/views/auth/`
- `login.blade.php`
- `reset-password.blade.php`
- `verify-otp.blade.php`
- `custom-captcha.blade.php`

---

## Module Views

### AI Module
Path: `Modules/AI/resources/views/`
- `index.blade.php`
- `layouts/master.blade.php`

### Tax Module
Path: `Modules/TaxModule/Resources/views/`
- `tax/tax_list.blade.php`
- `tax/system_tax_setup.blade.php`
- `file-exports/tax_list_export.blade.php`

---

## Business Settings — Analytics Integrations

Path: `resources/views/admin-views/business-settings/`

Supported analytics/tracking platforms:
- Google Analytics
- Google Tag Manager
- Facebook Meta Pixel
- LinkedIn Insight
- Pinterest Tag
- Snapchat Tag
- TikTok Tag
- Twitter Pixel

---

## How Layouts Are Used

```
@extends('layouts.admin.app')       -- for admin panel pages
@extends('layouts.vendor.app')      -- for vendor/restaurant pages
@extends('layouts.landing.app')     -- for customer frontend pages
@extends('layouts.blank')           -- for full-page / no-sidebar pages
@extends('layouts.app')             -- for simple auth/navbar pages
```

Sections typically used:
```
@section('title', 'Page Title')
@section('content') ... @endsection
@section('script') ... @endsection
@section('style') ... @endsection
```
