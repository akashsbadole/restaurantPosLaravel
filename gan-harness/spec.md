# Design Brief: Simple White/Black + Blue UI

## Objective
Redesign the entire RestaurentIMP application frontend to a clean, user-friendly interface using a simple white and black color combination, with blue accents for buttons and links. The design should be minimal, accessible, and visually clear — prioritizing readability and usability over decorative effects.

## Design Requirements

### Color Palette
- **Background**: `#ffffff` (pure white)
- **Primary text**: `#1a1a1a` (near-black) for headings and important text
- **Secondary text**: `#333333` / `#52525b` for body text
- **Muted text**: `#888888` for placeholders and secondary information
- **Accent color**: `#0a84ff` (Apple/medium blue) for:
  - Primary buttons
  - Links and interactive text
  - Focus states
  - Active hover states
- **Border**: `#e5e5e9` for input borders, subtle separators
- **Hover blue**: `#0b6fc7` (darker shade) for button/links hover
- **Light background alt**: `#f5f5f7` for table stripes or hovered elements

### Typography
- **Font family**: System UI stack (`-apple-system, BlinkMacSystemFont, "Segoe UI", system-ui, sans-serif`)
- **Headings**: 24-32px, font-weight 600-700, color `#1a1a1a`
- **Body text**: 14-16px, line-height 1.5, color `#333333`
- **Small text**: 12-13px, color `#888888`
- **Consistent scale** across all components

### Component Specifications

#### Buttons
- **Primary**: White (`#fff`) text on `#0a84ff` blue background, rounded corners (8px), padding 10px 16px, font-weight 500, no shadow or minimal
- **Secondary**: Blue border (`#0a84ff` 2px) on white background, same rounding/padding, hover fills with blue
- **Ghost**: Blue text on white, no border, underline on hover
- **Small**: Minimal padding (8px 12px), compact appearance
- **Disabled**: Opacity 0.5, not interactive

#### Links
- **Default**: `#0a84ff` color, no underline on desktop, underline on mobile or hover
- **Hover**: `#0b6fc7` (darker blue), may add underline
- **Active/visited**: Consistent blue, no outline

#### Forms & Inputs
- **Background**: `#ffffff` (white)
- **Border**: `#e5e5e9` 1px solid
- **Focus**: `#0a84ff` 2px solid border or 4px ring, `outline: none`
- **Placeholder**: `#888888` color, fade 50%
- **Rounded corners**: 8px (md)
- **Height**: 44-48px consistent
- **Text color**: `#1a1a1a` input value
- **Small inputs**: 36px height, smaller padding

#### Navigations
- **Header/top nav**: White background, links in blue, active link highlighted
- **Sidebar**: White, blue active indicator
- **Dropdowns**: White background, blue text items, hover: `#f5f5f7`
- **Breadcrumbs**: Separated with `/`, active page in blue

#### Tables
- **Background**: White rows
- **Header row**: Either blue background with white text, or white with blue text
- **Alternate rows**: `#f5f5f7` very light gray for readability
- **Hover row**: `#f5f5f7` on hover
- **Focused cell**: Blue ring focus
- **Text**: `#1a1a1a` data, `#52525b` secondary

#### Modals & Overlays
- **Background**: Semi-transparent black (`rgba(0,0,0,0.5)`) or white with padding
- **Content box**: White `#ffffff`, max-width 500-600px, rounded 12px
- **Close button**: White with blue icon (`#0a84ff`), 44px hit area
- **Form inside modal**: Same input styles as main form

#### Alerts/Notifications
- **Success**: White background, subtle green possible but keep consistent blue accent
- **Error**: White background, keep text `#1a1a1a` with maybe muted state
- **Info**: Blue accent color `#0a84ff` for icon/text

#### Badges/Labels
- **Style**: White background with blue text `#0a84ff`, or blue background with white text
- **Rounded**: small corners (4px)
- **Padding**: 4px 8px minimum

#### Icons
- **Regular**: `#888888` (muted gray)
- **Active/interactive**: `#0a84ff` (blue)
- **On white/surfaces**: consistent coloring

#### Focus States
- **Outline**: `#0a84ff` 2px solid or `0 0 0 4px #0a84ff`
- **No invisible outlines** that break keyboard navigation
- **Clear visual** indication of focused element

### Layout & Spacing
- **Base unit**: 4px increment system
- **Consistent margins/paddings**: use scale 4-8-12-16-20
- **Max width**: 600-700px for forms, full width for data tables
- **Grid**: 12-column system or simple vertical stacks
- **Spacing between components**: consistent 16px or 24px

### Responsive Behavior
- **Mobile-first**: single-column stack on <640px
- **Table-hover**: swipe-friendly on touch
- **Dropdowns**: full-width on mobile, proper positioning
- **Buttons**: appropriate tap targets 44px minimum

### Accessibility
- **Color contrast**: minimum 4.5:1 for normal text, 3:1 for large text
- **Focus visible**: always visible focus indicator (blue ring)
- **Hover focus**: :focus-visible where possible
- **Disabled state**: opacity 0.5 + not-cursor

### Design Principles
1. **Clarity over decoration**: every element should have a clear purpose
2. **Consistency**: same colors, same shapes, same interactions everywhere
3. **Hierarchy**: clear visual hierarchy guiding user through tasks
4. **Simplicity**: minimum number of colors, shapes, interaction patterns
5. **Accessibility**: design works for all users, including keyboard-only and screen readers

## What NOT to do
- No glassmorphism, gradients, or depth effects
- No decorative shadows or neon colors
- No complex animations that distract from task completion
- No more than 3-4 colors in the entire scheme
- No text over busy backgrounds

## Success Criteria
- Interface feels modern and professional
- All interactive elements clearly indicate they're interactive
- Readable in both bright and dim lighting
- Keyboard navigation works perfectly
- Feels "simple" — user can understand the UI instantly