# Listing Page Reference: Tahoe Mountain Realty

Example: https://tmrrealestate.com/listing/8000-north-lake-boulevard-5-tahoe-vista-ca-96143/
Captured Dec 2026 by fetching the page through the staging server.

## How it's built
- WordPress with the Salient theme and WPBakery. Forms use Gravity Forms.
- Listings are a custom post type at `/listing/{address}/`, with an ACF Google Map. They are not an IDX iframe.
- The description block has the class `mls54`, which suggests the content comes from an MLS feed imported into the post type.
- RealScout is referenced once on the page, likely for search elsewhere on the site.
- SEO: Yoast, `index, follow`, a self-referencing canonical, and BreadcrumbList/WebPage schema. There is no RealEstateListing schema.

## Section order
1. **Full-width hero photo** with a dark overlay.
2. **Intro card** over the hero:
   - Community label ("Lake Tahoe")
   - H1 street address
   - City, state and ZIP
   - "Offered at $395,000"
   - A meta line: 3 Bed | 2.5 Bath | 1,788 Sq. Ft.
   - A down arrow
3. **Quick links bar** (anchor links): Property Details · Gallery · Location · Contact Agent.
4. **Property Details**, split into two columns:
   - Left: a Swiper photo slider with pagination.
   - Right:
     - H2 and H3 with the full address
     - Highlight boxes for Bed, Bath, Square Footage and County
     - A button group
     - The description, collapsed with "Read more"
5. **Gallery**: H2, then a grid of all photos (41) that open in a GLightbox lightbox, with an animation as each image appears.
6. **Location and Community**, split into two columns:
   - Left: a map with a marker.
   - Right: an H3 with the community name, a community intro, and a "View Community" button that links to the community page.
7. **Contact Us**:
   - H3 "Interested in this property? Contact our team…"
   - The form: First/Last name, Email, Phone, Comments, and a consent checkbox for call, email and text.
   - Agent card: headshot, name, email, phone, license number and "View Agent".
8. **Footer**: Explore menu, Contact (office address and phone), Newsletter signup.

## Style
- Luxury feel with a lot of white space and fade-in-from-bottom animations.
- Header is transparent over the hero, with a light-to-dark logo swap and the nav background #ded4c8.
- Fonts: Nexa (bold and light), Cormorant Garamond for the serif accents, Plus Jakarta Sans and Open Sans.
- Buttons are slightly rounded.

## How it maps to C21 Big Sky
- **Hero + intro card:** C21 fonts (Typold for the address, Barlow Semi Condensed for price and stats) and the Relentless Gold accent.
- **Quick links bar:** same anchor pattern.
- **Highlight boxes:** Bed / Bath / Sq Ft / Acres / County. Acres matters for Montana land.
- **Location block:** link to our community pages (Polson, Plains, etc.). This connects each listing to the pages we want to rank.
- **Contact block:** Fluent Forms lead form routed to the listing agent, plus the agent card from the `c21_agent` post type.
- **Robots:** listings stay `noindex, follow`, per the SEO decision. Tahoe Mountain Realty indexes theirs.
- **Build:** depends on the IDX provider. We need to know whether listings come through as WordPress posts (styled with our templates) or as provider-rendered pages (styled with CSS overrides).
