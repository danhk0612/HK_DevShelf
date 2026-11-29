# DevShelf design system

Operate 모드. 낮에는 밝은 작업실, 밤에는 어두운 편집기 옆에서 오래 쓰는 관리 도구. 왼쪽 탐색 → 중앙 자료 목록 → 선택 서랍에서 순서를 정리하는 흐름을 우선한다. 별도 대시보드와 장식 통계는 없다.

- Light: background #f5f7f9, surface #ffffff, sidebar #eaf0f2, text #172b36, muted #536773, border #cbd5dc, accent #176b69, selected #e1f0ed, danger #ad303b.
- Dark: background #111c24, surface #182731, sidebar #14222b, text #e7eef3, muted #b0c0cc, border #425763, accent #8ad7ce, selected #25423f, danger #ffb0b8.
- System font stack: -apple-system, BlinkMacSystemFont, Segoe UI, Noto Sans KR, Malgun Gothic, sans-serif. No external fonts. Body 16px/1.6; controls 14px; title 26px; code monospace.
- Spacing 4/8/12/16/24/32. Borders 1px; radius 6px controls, 10px panels; no card shadows. Focus 3px solid accent with offset 3px.
- Desktop sidebar 232px. Main content responsive with 32px padding. Search and filters above list. Page size 20. Cards are an optional thumbnail-oriented view of the same state.
- Images 640×360 WebP contain on neutral canvas; rows 72×44, cards 16:9. Missing image gets a type-specific Lucide icon. Icons 18–22px, 1.75 stroke.
- Row title opens detail dialog; original link is a true anchor. Keep summary restrained and metadata readable. Detail includes origin/provenance, rendered Markdown, dates and explicit AI setting.
- Edit/selection/collection dialogs have labels, native dialog focus trap, Escape and focus restoration. Unsaved edits require confirmation. Destructive actions require confirmation.
- Mobile <=760px navigation collapses with a named menu button. Rows wrap metadata, dialogs become full-width. Minimum interactive height 40px; touch controls 44px.
- Selection persists across filters/pages/views. The footer shows total selected and hidden count. Selection drawer has keyboard-operable reorder buttons and removal. No drag-only interaction.
- Every field has a visible label. Loading uses aria-busy, errors use role=alert with recovery, completion uses aria-live. Empty library invites adding a first resource; empty search offers reset.
- Persist locale, theme and view locally. Korean is default. Dates use Intl. Prefer reduced motion; no entry animation.
- Exclude gradients, glow, glass, nested cards, badge clutter, oversized titles, fake data and dead buttons. WCAG 2.2 AA is a target; actual tested scope is in docs/VALIDATION.md.
