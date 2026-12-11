# Century 21 Big Sky

The design system for **Century 21 Big Sky Real Estate** (Polson and Plains, Montana), built by Hill Media Group from the CENTURY 21 Masterbrand Guidelines (June 29, 2018), the CENTURY 21 Collateral Guidelines (May 8, 2018) and the office's own logo files.

It has two jobs: keep every page inside the franchise standards Century 21 requires of its offices, and make the website feel like a high-end guide to living in northwest Montana instead of a listings portal.

## Who the site is for

Most visitors come from outside Montana. Google Analytics for the current site shows about 88% of identifiable US visitors are out of state. They are weighing a move, not yet shopping a specific house. They want to know what life is like in Polson, Plains, Hot Springs or Ronan, what a well and septic system means, how winter really goes, and who to trust locally.

So every page leads with **local knowledge first, listings second**. The agents are presented as the local authorities who help people make the move.

## Design principles

The franchise principles, applied to the web:

- **Smart, simple, sophisticated.** Reduce and refine. Quality over quantity.
- **Negative space is positive space.** White is the dominant color on every page. Sections breathe (`space-9`, `space-10`).
- **Not all information is equally important.** One headline, one idea, one action per section. Hierarchy comes from scale and contrast, not decoration.
- **Photography carries the emotion.** Full-bleed Montana landscapes and real interiors do the selling. Type stays quiet and confident.
- **Gold is earned.** Relentless Gold marks the brand and the action. It is never wallpaper behind body text.

What makes it feel like a guide, not a portal: editorial layouts (large photo, short headline, a real paragraph), chapter numbering, captions under photos, big honest numbers, and pages that answer questions before they ask for a lead.

## Franchise standards (required)

These come straight from the Masterbrand Guidelines. Do not change them for the website.

### The Wordmark and DBA

- The primary identifier is the **CENTURY 21 Wordmark locked up with the DBA** ("Big Sky Real Estate"). Use the supplied lockup files in Assets → Logos as they are. Do not retype, re-space or rebuild it.
- The Wordmark is locked up **with the DBA only**, never with the Seal, unless a Century 21 template specifies it.
- **Clear space:** at least 0.5 × the Wordmark's cap height on every side. Nothing enters it.
- **Minimum size:** 1 inch wide in print. On screen, never below 140px wide (desktop header uses 200 to 240px).
- The ® sits at the specified scale in the supplied file. Do not remove or resize it.
- Approved colorways: Obsessed Grey on white or Light Grey, Relentless Gold on white or Obsessed Grey, white on Obsessed Grey, Medium Grey or Dark Gold.

### The Seal

- A **secondary** asset: a seal of approval, not the logo. Minimum size 0.25 inch (on screen, 24px tall). Clear space 0.5 × its width.
- Never lock it up with the Wordmark or DBA.
- Only the top crop and bottom crop shown in the guidelines are allowed as cropped "Seal as art." A cropped Seal needs no ®.
- Do not watermark it with transparency, place text or logos over it, rotate it, give the "C" and "21" different colors, or fill it with an off-palette color.

### Color

| Token | Name | Values | Role |
| --- | --- | --- | --- |
| `gold` | Relentless Gold | #BEAF87 · PMS 2324 C · C14 M18 Y44 K0 | Primary |
| `ink` | Obsessed Grey | #252526 · PMS Black 7 · K90 | Primary |
| `gold-dark` | Dark Gold | #A19276 · C26 M28 Y54 K0 | Secondary |
| `grey` | Medium Grey | #808285 · K60 | Secondary |
| `grey-light` | Light Grey | #E6E7E8 · K10 | Secondary |

White is the ground. No other hues. `ink-muted`, `on-dark-muted` and `scrim` are opacities of brand colors, used only for text hierarchy and photo overlays.

**Contrast rules:** body text is always `ink` on white or Light Grey, or white on `ink`. Gold text only on `ink` (7.0:1). Dark Gold and Medium Grey text only at 24px and up. Gold buttons carry `ink` labels.

### Typography

| Role | Brand face | Web stack | Use |
| --- | --- | --- | --- |
| Headlines | Typold / Typold Extended | `--font-display`, `--font-display-extended` | Extended Medium for uppercase heroes and titles; Typold Regular for sentence-case section heads |
| Numbers, taglines, legal | Barlow Semi Condensed | `--font-condensed` | Eyebrows, stats, prices, captions |
| Body | Oakes | `--font-body` | All running copy. Arial Regular is the guideline's approved alternate |

**Font licensing is unconfirmed.** Typold and Oakes are commercial faces. Until the office or Century 21 corporate supplies licensed webfont files (check 21Online), the site falls back to Montserrat for Typold (a stand-in, not a brand face) and Arial for Oakes (the approved alternate). Barlow Semi Condensed is free on Google Fonts and is a brand face. When licensed files arrive, add them to `fonts/` and the stacks pick them up first.

### Patterns

Two brand patterns may be used as complementary elements: the **Seal pattern** (rows of the Seal, never flipped or rotated, cropped only on the horizontal axis) and the **Wordmark pattern** (the letters of CENTURY 21 in a grid, letters never clipped vertically). Approved pairs: gold on white, gold on Dark Gold, gold on Obsessed Grey, Medium Grey on Obsessed Grey. On the web, use a pattern at most once per page, as a band in a dark section or the footer, never behind text.

## Visual foundations

**Layout.** 12-column grid in a 1280px container, 32px gutters (16px on mobile). Photography bleeds edge to edge. Text columns hold a 68-character measure. Square corners everywhere (`radius-0`); only form inputs take `radius-sm`.

**Section rhythm.** Alternate white sections with one Obsessed Grey "chapter" section and at most one Light Grey section per page. Section padding `space-9` desktop, `space-8` mobile.

**Photography.** Real northwest Montana: Flathead Lake, the Mission Mountains, Clark Fork River, small-town main streets, snow, docks, ranch land, interiors with daylight. Natural color, no heavy filters, no stock-looking families pointing at houses. Agent headshots are color, natural light, shoulders up, consistent crop (4:5). Every photo gets descriptive alt text naming the place ("Flathead Lake from Polson Bay at sunset"). Text over a photo always sits on a bottom-up `scrim` gradient.

**Rules and borders.** 1px hairlines in Light Grey separate items. A short 48px gold rule may sit above an eyebrow. No drop shadows except `shadow-lift` on a panel floating over a photo.

**Motion.** Subtle only: photos fade and rise 16px on scroll, 400ms ease-out. No parallax on text, no carousels that auto-advance.

**Iconography.** Thin line icons (1.5px stroke, square caps) in `ink` or `grey`, 20 to 24px. Use them sparingly for facts (bed, bath, acres, distance, elevation). No emoji, no filled icon sets.

## Content fundamentals

**Voice.** Local, plain and confident, like a neighbor who has sold land here for 30 years. Short sentences. Specific over general ("45 minutes to Glacier Park International" beats "convenient to the airport"). No hype words (stunning, nestled, dream home). Never promise outcomes.

**Write for the person moving here.** Answer the real questions: cost of living, winters, water rights, wells and septic, zoning and covenants, schools, health care, internet, commute, what to expect from a rural property inspection.

**Structure for search and AI answers.** Each community and guide page opens with a 40 to 60 word direct answer, uses question-style H2s ("Is Polson a good place to live?"), includes a facts table (population, elevation, distance to Kalispell and Missoula, school district), and closes with an FAQ block. The build marks these up with schema (RealEstateAgent, Place, FAQPage, BreadcrumbList).

**Required lines.** Footer carries "Each office is independently owned and operated," the Equal Housing Opportunity logo and REALTOR® mark, and both office addresses and phone numbers.

## Components

Each component in this system has a live preview and guidelines. Shared CSS lives in `components/bundle.css` with `c21-` class names; the build can copy it directly. Components: Button, SiteHeader, SectionIntro, CommunityCard, AgentCard, GuideCard, StatBand, LeadForm, SiteFooter.

## Do and don't

- **Do** let one great photo fill the screen. **Don't** tile ten small ones.
- **Do** use gold for the single most important action in a view. **Don't** set paragraphs in gold or on gold.
- **Do** use the supplied lockup files. **Don't** type "Century 21" in a font as a logo.
- **Do** write captions and real alt text. **Don't** use generic stock photos of other states.
- **Don't** use gradients, glassmorphism, rounded "app" cards, emoji or left-border accent cards.
