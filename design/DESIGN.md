# LEARNING ATLAS — DESIGN CONTRACT

## Identity
Learning Atlas treats learning as an institutional archive: indexed, authored, scheduled, and reviewed. It is not a SaaS dashboard.

## Tokens
- Ink: #101828
- Paper: #EEF1F5
- Plate: #FFFFFF
- Cobalt: #1D3FFF
- Saffron: #D99A2B
- Cyan: #0E7C8C
- Rule: rgba(16,24,40,.16)
- Display: Manrope 800
- Body: Source Sans 3 400/600
- Radius: 2–4px for Atlas surfaces
- Shadow: none by default; depth comes from rules, offset, contrast, and imagery

## Composition rules
1. One dominant composition per screen. Do not stack identical cards.
2. Catalog uses month spine + indexed rows.
3. Detail uses cover bleed + reading column + action rail.
4. Schedule uses chronological rail, date folios, and open rows.
5. Requests use queue rows and status stamps.
6. Assessments use document sheets and deliberate disclosure.
7. HRD uses table-first operations layouts.
8. Empty states explain cause and next action. No fake data.
9. Emoji are forbidden. Use inline SVG or existing generated training covers.
10. Forms preserve field names, actions, CSRF, validation, and route contracts.

## Component contract
- Primary action: ink fill; hover cobalt.
- Secondary action: white plate + ink rule.
- Status: square stamped label; color remains semantic.
- Tabs: underline, never pill navigation.
- Panel: flat white plate, 1px rule, optional 2px ink top rule.
- Training cover: deterministic existing generated cover; no new schema field.
- Data table: real table on HRD screens; horizontal overflow on narrow screens.
- Drawer: Flowbite mobile sidebar.
- Dropdown: Flowbite action/profile/filter menus.
- Accordion: Flowbite disclosure for long assessment sections.

## Motion contract
- GSAP entrance: opacity + translate/clip only, 420–620ms.
- Row stagger: 45–60ms, max 6 items.
- Progress draw: 700–900ms.
- ScrollTrigger: section reveal only; no continuous scroll hijack.
- Reduced motion: content visible, no animated transform.

## Screen families
- Learner catalog: archive index.
- Learner detail: editorial reading page.
- Learner schedule: agenda rail.
- Learner requests: work queue.
- Learner evaluation/post-test: assessment sheet.
- Supervisor: team review ledger.
- HRD catalog: operations index.
- HRD dashboard: metric + trend console.
- HRD participants/materials: dense operations table and resource sheet.

## QA checklist
- No repeated generic card grid as primary composition.
- No emoji icons.
- No hidden content when JS is unavailable.
- Focus-visible on every control.
- Mobile drawer opens/closes.
- Dropdowns remain keyboard reachable.
- Existing form actions and named routes unchanged.
