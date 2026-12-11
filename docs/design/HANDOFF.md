# Century 21 Big Sky: website build handoff for Claude Code

Build target: WordPress staging at century21-big-sky.1wp.site (xCloud, Fluent Forms and FluentCRM installed). Build the theme from this spec and the design canvas. SEO, AEO and GEO structure below is required, not optional.

## Audience and direction

- Most visitors are out of state (about 88% of identifiable US visitors in GA4). They are deciding whether and where to move, not yet shopping a specific house.
- Lead with local knowledge, keep listings second. The site should feel like a high-end guide to northwest Montana: full-bleed photography, generous white space, editorial layouts, numbered chapters, captions, honest answers.
- The current MLS search stays, as a supporting feature (Homes nav item and listing strips).

## Franchise rules (from the CENTURY 21 Masterbrand Guidelines, 6.29.18)

- Logo is the supplied CENTURY 21 Wordmark + "Big Sky Real Estate" DBA lockup only. Never retype it. Clear space of 0.5 × the Wordmark cap height. Minimum 140px wide on screen.
- The Seal (C21 mark) is secondary. Never lock it up with the Wordmark. Use it for the favicon and social avatar.
- Colors are limited to the brand palette. No other hues, no gradients except the dark photo scrim.
- Footer must carry "Each office is independently owned and operated," the Equal Housing Opportunity logo and the REALTOR® mark.

## Tokens (CSS custom properties)

```css
:root {
  --gold: #beaf87;        /* Relentless Gold, primary. Never small text on white */
  --gold-dark: #a19276;   /* Dark Gold. Large text, hover, numerals */
  --ink: #252526;         /* Obsessed Grey, primary. All text, dark sections */
  --grey: #808285;        /* Medium Grey. Hairlines, icons, text 24px+ only */
  --grey-light: #e6e7e8;  /* Light Grey. Alternate sections */
  --white: #ffffff;
  --ink-muted: rgba(37,37,38,.72);
  --on-dark-muted: rgba(255,255,255,.74);
  --scrim: linear-gradient(to top, rgba(37,37,38,.88), rgba(37,37,38,.25) 55%, rgba(37,37,38,.45));

  --font-display: Typold, Montserrat, Arial, sans-serif;
  --font-display-extended: "Typold Extended", Montserrat, Arial, sans-serif;
  --font-condensed: "Barlow Semi Condensed", "Arial Narrow", Arial, sans-serif;
  --font-body: Oakes, "Oakes Grotesk", Arial, Helvetica, sans-serif;

  --space-1: 4px; --space-2: 8px; --space-3: 12px; --space-4: 16px; --space-5: 24px;
  --space-6: 32px; --space-7: 48px; --space-8: 64px; --space-9: 96px; --space-10: 144px;
  --container: 1280px; --measure: 68ch; --radius-sm: 2px;
}
```

Fonts: Typold and Oakes are licensed C21 faces. Until licensed webfont files are supplied, load Montserrat and Barlow Semi Condensed from Google Fonts (self-host them for performance) and let body fall back to Arial, the guideline's approved alternate.

## Type scale

| Style | Font | Size / line | Notes |
| --- | --- | --- | --- |
| display-xl | display-extended 500 | 84/88, mobile 44/48 | Uppercase, +.04em. One per page (hero) |
| display-lg | display-extended 500 | 56–64/62–68 | Uppercase. Agent and community titles |
| heading-1 | display 400 | 44/52, mobile 32/40 | Sentence case section heads |
| heading-2 | display 400 | 30–34/38–42 | Question-style H2s on guide pages |
| heading-3 | display 500 | 21/28 | Card titles, names |
| eyebrow | condensed 500 | 13/16 | Uppercase, .2em tracking, optional 48×2px gold rule above |
| stat | condensed 400 | 56–64 | Gold on ink |
| body-lg / body | body 400 | 20/32, 17/28 | Max 68ch |

## Components

Square corners everywhere, except inputs at 2px. Buttons are 48px min height, uppercase condensed, .16em tracking: primary is gold with an ink label, dark is ink, outline, and ghost-light for use over photos. Use one gold button per view. Reusable CSS is in the design system's `components/bundle.css` (`c21-` classes): SiteHeader, Button, SectionIntro, CommunityCard (4:5 or 4:3 photo), AgentCard (4:5 headshot), GuideCard (numbered row), StatBand, LeadForm, SiteFooter.

## Pages designed

1. **Homepage.** Utility bar with both office phones. The hero is a full-bleed photo with a scrim, a transparent header and white lockup, a display headline and two CTAs. Then: 01 Why we built this (intro) · 02 Relocation guide (photo + six numbered chapters) · 03 Communities (Polson feature card plus a 2×2 grid, the other nine towns listed) · stat band (30+ years, 2 offices, 12 agents, 14 communities) · 04 Agents (4 cards) · 05 Homes for sale (category buttons + 3 listings) · 06 Plan your move (dark split with lead form) · 07 FAQ · footer.
2. **Agent profile** (template, shown for Ric Smith). Breadcrumb, then a 4:5 headshot beside name, role, intro, contact grid and two CTAs. Then a facts band (years, specialties, areas), About, "Ask [agent]" with three Q&As in the agent's voice, their listings, Google reviews (pulled live, never written), a contact form routed to that agent, and more agents from the same office.
3. **Community guide** (template, shown for Polson). Hero with the town name, breadcrumb, a 40 to 60 word "at a glance" answer beside a facts table, sidebar contents plus an article with question H2s, photo pairs with captions, a seasons grid, a dated market stat band with its source, a land/wells/reservation section, homes for sale, local agents, FAQ, nearby communities.

## SEO / AEO / GEO requirements

- One H1 per page. H2s phrased as the questions people search ("Is Polson a good place to live?").
- Every community and guide page opens with a 40 to 60 word direct answer, then supporting detail.
- Schema (JSON-LD): `RealEstateAgent` and `LocalBusiness` for each office (NAP matches the Google Business Profiles exactly), `Person` for each agent, `Place` for each community, `FAQPage` on any FAQ block, `BreadcrumbList` sitewide, `Article` with `dateModified` on guides.
- Dated facts carry their source and month ("Source: MLS, Jan 2027") so AI answers can cite them.
- Descriptive alt text naming the place on every photo. Captions under editorial photos.
- Clean URLs: `/move-to-montana/`, `/move-to-montana/wells-septic-water-rights/`, `/communities/polson/`, `/agents/ric-smith/`.
- Internal links: every community links to its agents, its listings, two nearby communities and the relevant guide chapters.
- Core Web Vitals: AVIF/WebP with `srcset`, lazy-load below the fold, preload the hero image and the two webfonts, no layout shift from the header.

## Forms and leads

- Sitewide "Plan your move" form (Fluent Forms): name, email, moving from, timeline, plus two checkboxes. "Connect me with a local agent" routes to the office, or to the agent when the form is on their page. "Send me the monthly Montana living letter" adds the contact to a FluentCRM list.
- Track form submissions as conversion events in GA4.

## Content still needed (bracketed in the designs)

Agent titles, offices, bios and headshots · community facts (population, elevation, drive times, median price with month and source) · Polson at-a-glance wording · reservation and land answer from the office · listing data from the MLS feed · Google reviews · vector logo files (SVG) and licensed Typold/Oakes webfonts, if available.

## Links

- Design system: https://claude.ai/artifact/HUo5M9MoxmqPHZKUZFNPV9
- Page designs: https://claude.ai/artifact/PktmhNV1msXkJsHjkwJUno
