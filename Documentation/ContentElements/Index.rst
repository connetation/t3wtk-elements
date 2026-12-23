.. include:: /Includes.rst.txt

.. _content-elements-catalog:

=========================
Content Elements Catalog
=========================

Every content element shipped by ``connetation/t3wtk-elements``, with what it's for,
what it's technically built on, and its key configurable settings
(available as FlexForm fields in the backend "Display" tab of each
element, unless noted otherwise).

.. _ce-focus-point:

Images: crop or focus point
---------------------------

Photo fields have crops per screen size (Desktop, Tablet, Phone) and, from
``connetation/t3wtk-base`` 3.6, an :guilabel:`Image fitting` switch per
image: *Crop* (draw the section per screen size, as before) or *Focus
point* (mark the most important point and choose a shape per screen size;
on save the sections are cut around the point). Both end up as normal
crops, so every element with crops per screen size uses them – including
backgrounds (Parallax Slider, Appearance tab) and sitepackage overrides of
the templates. Where an element trims the image once more to its own box
(e.g. Hero Slider), the focus point stays in view (from t3wtk-base 3.6.2).
Shapes are preselected per element: Card Group 16:9, the
sliders' Phone 3:4. Only the Map illustration has no switch (crop only): the
map is framed around its pins, so the pin is the focus point. Details and
the site setting ``images.defaultMode``: see the t3wtk-base manual, *Crop
or focus point*.

----

Text & Content
================

.. _ce-text-column:

Text (Columns)
-----------------

:CType: ``conn_text_column``

Plain text split into multiple CSS columns from tablet width up — a
lightweight alternative to a single-column text block for longer copy.
Built with plain CSS multi-column layout (``column-count``), no
JavaScript. No FlexForm — just uses the standard header and bodytext
(RTE) fields.

.. _ce-text-icon:

Text Icon
-----------

:CType: ``conn_text_icon``

Header, subheader and body text paired with an icon from Bootstrap Icons
or Font Awesome — a compact building block for feature callouts that
don't need a full grid. Icon selection is a dedicated backend field
(``Classes/Form/Element/IconPreviewSelectElement.php``) with a live icon
preview, not a plain text input. Key settings: icon library
(bootstrap-icons/font-awesome/ionicons), icon position (top/left/right),
shape (circle/square/hexagon/none), size, colors.

.. _ce-quote:

Quote
-------

:CType: ``conn_quote``

Standalone pull-quote with optional author attribution — author name and
role are direct fields, the quote text itself is the bodytext field. Pure
CSS styling (no JS). Key settings: style (simple/mark/sketch/minimal),
text size, alignment, accent/text colors.

.. _ce-alert:

Alert / Notice Banner
------------------------

:CType: ``conn_alert``

Dismissible Bootstrap alert banner for announcements — can render inline
in the page flow or as a fixed/edge banner. Built directly on Bootstrap
5's alert component. Key settings: style (info/success/warning/danger/
custom), position (static/fixed-top/fixed-bottom/edge-left/edge-right),
dismissible + remember-dismiss (via ``localStorage``), icon, button
shape/color.

.. _ce-cta-banner:

CTA Banner
-------------

:CType: ``conn_cta_banner``

Call to action: eyebrow, headline and text (core header/subheader/bodytext
fields) plus up to three buttons, each with label, link and style (the button
styles of the RTE; empty = primary / outline / link). Layouts: centered,
split (text left, buttons right) and with image (core image field, left or
right; without an image it falls back to centered). Box: accent colour
(filled, buttons inverted), light tint, custom colour (background and text
colour with opacity; outline and link buttons follow the text colour), or
none — then the Appearance-tab background provides a full-width band.
Border radius: the shared options (theme, none, small, medium, large, pill),
applied to the box or, without a box, to the image. Settings are validated by
``CtaBannerSettingsProcessor``. No JavaScript. Image display: *Fill the
area* (default – the image fills its half and is cut to fit) or *Show whole
image* (nothing is cut; from 768 px the image column takes the shape of the
image – a portrait gets a narrower column – and text and image are centred
vertically).

----

Bootstrap Components
=======================

.. _ce-bs-accordion:

Bootstrap Accordion
-----------------------

:CType: ``conn_bs_accordion``

Collapsible content panels using Bootstrap 5's accordion component —
each panel is an inline child record (title + rich-text body), reorderable
in the backend. Key settings: always-open (multiple panels expandable at
once) vs. classic single-open accordion, flush style, "use as FAQ" (adds
FAQPage structured data for SEO).

.. _ce-bs-tabs:

Bootstrap Tabs
-----------------

:CType: ``conn_bs_tabs``

Switchable content panels using Bootstrap 5's tabs component, each tab an
inline child record. Key settings: style (tabs/pills), justified
(equal-width tabs), fade transition, rounded corners.

.. _ce-bs-card-group:

Bootstrap Card Group
------------------------

:CType: ``conn_bs_card_group``

Responsive grid of Bootstrap cards with optional images, badges and
links — a general-purpose "services/features as cards" element. Key
settings: columns (1-4), style (default/flat/shadow), accent bar.

.. _ce-subpage-cards:

Subpage Cards
-------------

:CType: ``conn_subpage_cards``

Card grid built from page records — one card per page, rendered with the
Card Group markup and styles. Pages to show: subpages of the current page
(default), subpages of the pages selected in the element, or exactly the
selected pages (in selection order). The card title is the page title;
teaser, link and image come from the new **Card** tab in the page
properties and fall back to the page abstract, the page itself and the
first image of the page's *Resources* tab. Key settings: columns (1-4),
style (default/shadow/flat), accent bar, card border color/radius
(override the theme's card tokens), title heading level, alignments,
image/placeholder/teaser/link toggles, teaser crop length, link label,
order (page tree/selection, title, newest, last updated), max items and
"include pages hidden in menus".

.. _ce-bs-carousel:

Bootstrap Carousel
----------------------

:CType: ``conn_bs_carousel``

Bootstrap 5 image carousel with optional captions, controls and
autoplay — the "native Bootstrap" alternative to the Swiper-based
sliders below, useful when you specifically want Bootstrap's own
JS/markup rather than pulling in Swiper. Key settings: aspect ratio,
autoplay + interval, fade vs. slide transition, indicators, lightbox
on click, dark variant.

.. _ce-bs-feature-grid:

Feature Grid
---------------

:CType: ``conn_feature_grid``

Icon-and-text feature grid, also supporting a numbered-steps variant and
a horizontal layout — each item is a child record with icon, title, body
and optional link. Key settings: columns (2-4), variant
(default/horizontal/steps), icon style (soft/solid/none), accent bar.

.. _ce-bs-process:

Process / Steps
-------------------

:CType: ``conn_process``

Numbered step-by-step process (e.g. "How we work"), connected by a
configurable connector line. Key settings: numbered on/off, connector
style (solid/dashed/dotted/none) and color, marker colors, max items
per row before wrapping.

.. _ce-bs-stats:

Stats / Counters
--------------------

:CType: ``conn_stats``

Animated counter grid for key metrics (uses a count-up-on-scroll JS
animation). Each stat is a child record with value, optional
prefix/suffix, label and description. Key settings: columns, layout
(default/row), animation duration, accent bar.

.. _ce-bs-logo-wall:

Logo Wall
------------

:CType: ``conn_logo_wall``

Grid or continuously-scrolling marquee strip of partner/client logos —
entirely image-driven (each item is just alt text, link and an image).
Key settings: layout (grid/marquee), marquee direction and speed,
grayscale filter, columns.

.. _ce-bs-testimonials:

Testimonials
----------------

:CType: ``conn_testimonials``

Customer reviews in grid or carousel (Swiper-powered) layout with star
ratings. Each testimonial is a child record: quote, author name/role,
rating (1-5), optional photo. Key settings: layout (grid/carousel),
columns, autoplay + delay, show rating stars, accent bar.

.. _ce-bs-pricing:

Pricing Table
-----------------

:CType: ``conn_bs_pricing``

Pricing tiers with feature lists and CTA buttons, with a "featured"
highlight option for the tier you want to draw attention to. Each tier
is a child record: name, tagline, currency, amount, period, feature
list (newline-separated), CTA label/link, optional badge text. Key
settings: columns (2-4), style (default/flat/shadow), accent bar.

.. _ce-comparison-table:

Comparison Table
-----------------

:CType: ``conn_comparison_table``

Features × packages matrix as a real ``<table>``. Tab *Columns*: number of
columns (2–4), per column a title, a subline (e.g. the price) and an optional
button (label + link), plus a highlighted column with an optional badge
("Recommended"). Tab *Rows*: child records
(``tx_conn_t3wtk_elements_domain_model_comparison_row``) of type *Feature*
(label, optional note, one value per column) or *Group heading* (starts a
new section, rendered as its own ``<tbody>``). Values: ``yes`` → ✓,
``no`` → ✗ (with screen-reader text), any other text is shown as is, empty
→ –. Display: title of the feature column, sticky header row, striped rows,
button style (default: filled in the highlighted column, outline in the
others).

When the table is wider than its column it scrolls sideways: the feature
column stays pinned, the right edge fades and a one-time nudge hints at the
swipe. The sticky header row only applies while the table fits (a scrolling
wrapper cannot stick to the page); it sits below a fixed or sticky navbar.
Needs ``overflow-x: clip`` on ``main#main-content`` (t3wtk-base 3.3.0) —
a site package that sets ``overflow: hidden`` on an ancestor disables it.

.. _ce-bs-timeline:

Timeline
-----------

:CType: ``conn_timeline``

A vertical (or horizontal, depending on layout) dated timeline for
company history, roadmaps, or changelogs — each entry is a child record
with a date, title and body. Key settings: layout, line style
(solid/dashed/dotted), track alignment (left/center/right), sort order
(date ascending/descending), whether to show the item date, and a
"changelog" position preset.

.. _ce-bs-before-after:

Before / After Image Slider
-------------------------------

:CType: ``conn_before_after``

Drag-to-compare image slider — for redesign or renovation showcases.
Entirely image-driven (before image, after image, draggable handle).
Direct tt_content fields (not FlexForm): before/after labels, starting
handle position (0-100), direction (left-right/top-bottom), handle icon
and colors.

----

Sliders (Swiper.js)
======================

Four elements share the same underlying slide/child-record table
(``tx_conn_t3wtk_elements_domain_model_slide_item``) and are all built on the
`Swiper <https://swiperjs.com/>`__ JavaScript library — they differ in
layout/navigation style, not in their underlying data model.

.. _ce-swiper-hero-slider:

Hero Slider
--------------

:CType: ``conn_swiper_hero_slider``

Full-width image slider with text overlay and CTA button — the classic
"hero banner slider." Each slide: title, subtitle, body, image, link,
plus optional per-slide text animation and positioning. Key settings:
autoplay + delay, fade vs. slide effect, height, navigation/pagination
visibility.

**Image size:** 3840 × 1200 px is a good size for the default height (50 % of
the window). The slider delivers at most 3840 px (4K); smaller screens get
smaller versions of the same upload, so nobody loads more than needed. A
1920 px image is enlarged on every wider screen and looks soft there.

**What is visible:** the slide is as wide as the window and its height follows
the window height, so the image is trimmed differently on every screen. Of a
3840 × 1200 px image at the default height:

==================  ==============  ======================
Window              Slide           Image height visible
==================  ==============  ======================
2560 × 1080 px      2560 × 540 px   68 %
3440 × 1440 px      3440 × 720 px   67 %
3840 × 2160 px      3840 × 1080 px  90 %
5120 × 1440 px      5120 × 720 px   45 %
==================  ==============  ======================

Keep the important part within about 45 % of the image height and set the
focus point on it (:ref:`ce-focus-point`): it then stays in view on every
screen. Without a focus point the image is trimmed evenly around its centre.

.. _ce-swiper-slider:

Card Slider
--------------

:CType: ``conn_swiper_slider``

Responsive card slider with a configurable number of slides visible per
view — for showcasing multiple items side by side rather than one
full-width hero at a time. Key settings: slides per view, loop, autoplay
+ delay, navigation/pagination visibility.

.. _ce-swiper-parallax-slider:

Parallax Slider
-------------------

:CType: ``conn_swiper_parallax_slider``

Full-height slider with a depth parallax effect on images and text as
slides transition (Swiper's parallax module). Key settings: height
(medium/large/fullscreen), autoplay + delay, navigation/pagination
visibility.

.. _ce-swiper-thumbs-slider:

Thumbnails Slider
---------------------

:CType: ``conn_swiper_thumbs_slider``

Full-height image slider with an interactive thumbnail strip for direct
navigation (Swiper's thumbs module, two synced Swiper instances). Key
settings: height, thumbnails per view, autoplay + delay, lightbox on
click.

----

GSAP-Animated
================

Three elements are explicitly built around `GSAP <https://gsap.com/>`__'s
Flip plugin (smoothly animating layout changes) rather than Swiper —
used where the effect is a transform/morph rather than a sliding
carousel.

.. _ce-card-stack:

Card Stack
-------------

:CType: ``conn_card_stack``

GSAP-animated stacked deck of cards with prev/next navigation — cards
animate in a stacked, layered transition rather than sliding. Key
settings: autoplay + delay, nav position, text alignment/position.

.. _ce-shift-carousel:

Shift Carousel
----------------

:CType: ``conn_shift_carousel``

Filterable grid of cards (each with title, subtitle, category, body,
link) that re-flows with a GSAP Flip animation when a category filter is
applied — the layout change itself is animated, not just the content.
Key settings: columns, autoplay + delay, nav position, text
alignment/position.

.. _ce-lightbox-gallery:

Lightbox Gallery
---------------

:CType: ``conn_lightbox_gallery``

Image grid with a GSAP Flip animation that expands a clicked image into
a lightbox view — entirely image-driven. Key settings: columns, gap,
image fit (cover/contain), border style/radius, caption position,
"caption in lightbox only."

----

Galleries & Media
====================

.. _ce-mosaic-gallery:

Mosaic Gallery
------------------

:CType: ``conn_mosaic_gallery``

Image gallery with masonry, grid or "metro" mosaic layouts, lightbox,
hover effects and configurable columns — entirely image-driven. Key
settings: layout type (grid/masonry/metro/justified), columns, gallery
height, hover effect (zoom/dim/none), caption style and position,
lightbox on click.

.. _ce-video-hero:

Video Hero
-------------

:CType: ``conn_video_hero``

Full-width video hero — self-hosted, YouTube or Vimeo — as either a
muted background loop or a click-to-play video. Media and poster are FAL
image/file fields. Key settings: mode (background loop/click-to-play),
object-fit (cover/contain), overlay darkness, height, CTA
caption/label/link.

.. _ce-map:

Map & Location
------------------

:CType: ``conn_map``

An address/phone/email panel next to a map — illustrative-only by
default (a decorative grid pattern, or a static illustration image), or
a real keyless Google Maps iframe embed. The distinctive part: **this
element doesn't use its own header/bodytext fields for the address at
all** — it pulls ``settings.contact.address.*`` from site-wide TypoScript
settings, so the same address renders consistently everywhere the
element is used across a site. Key settings: provider (static/google),
zoom, panel position, grid color, privacy mode (loads the Google iframe
only after consent).

.. _ce-map-locations:

Locations and opening hours
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

**Address source** (Location tab) switches the element from the single
address of the site settings (default) to **Location** records
(``tx_conn_t3wtk_elements_domain_model_location``), hand-picked or all
records of a storage folder, like the Person records of :ref:`ce-people`.

A Location has a name (shown on tabs and pins), address, phone, email, an
optional directions link (empty = a Google Maps directions link is
generated), optional coordinates and, on the *Opening hours* tab:

- **Regular opening hours**: one row per time slot with the weekdays it
  applies to. Two rows with the same days give a lunch break
  (08:00–12:00, 13:00–17:00). Days without a row are shown as closed.
- **Special opening hours**: a date or date range that is closed or has its
  own hours, with a note for visitors ("Christmas"). They replace the
  regular hours on those days and disappear once they are over.
- **Note on opening hours**, shown below the table.

In the frontend several locations get tabs in the info panel; the panel
shows address, contact, the week (consecutive days with the same hours in
one row) with today highlighted, upcoming special
opening hours and an *Open now* / *Closed now* badge. Today, the badge and
past special hours are worked out in the browser (pages are cached), in the
site's PHP time zone (``date_default_timezone_get()``).

**Pins** (Illustrative provider): the *Pins on the map* field shows the
illustration (Media tab, default crop) or the placeholder grid with one pin
per selected location. Editors select a location and click on the map, or
drag a pin; arrow keys move the selected pin (Shift = larger steps), Delete
removes it; *Enlarge* opens a large view for precise placing. Positions are
stored in percent (``settings.pins``, JSON ``{"<uid>": [x, y]}``) of the
default crop (art direction is off for the illustration then). Clicking a
pin selects the location.

**Pin for the single address**: with *Address source* "Site settings" the
same field shows one pin, *Address* (``{"contact": [x, y]}``); the map is then
laid out like the location maps (cropped around the pin).

**Map per location**: a Location can have its own *Map image* (tab *Map*,
e.g. a street map section) with one pin, set with the same picker
(``map_pin``, ``{"self": [x, y]}``). While that location is selected, its
map is shown instead of the element's illustration (the *overview*);
locations without their own map show the overview.

Layout: map and info panel sit side by side from 992 px. There the map takes
the panel's height; the image is scaled as large as possible (up to filling
the map) while all its pins stay visible, and moved so the pins are
centered. If the pins are far apart (overview of distant branches), the
remaining band is filled with a blurred copy of the image. Stacked (below
992 px) the whole image is shown at its own aspect ratio. With *Space between
map and info panel* "None", map and panel form one unit (no border or
rounded corners where they meet). A new image or new locations show up in the pin field
after saving.

**Google Maps**: the keyless embed shows one place, so the map follows the
selected tab.

**Structured data** (Info Panel tab, off by default): adds the locations as
``LocalBusiness`` JSON-LD with address, coordinates,
``openingHoursSpecification`` and ``specialOpeningHoursSpecification``.
Switch it on in one element per location only (e.g. on the contact page).

Location records are not translatable (like Person records); day names and
labels come from the language files.

----

Layout: Grid containers
=========================

Containers (``b13/container``) that place other content elements next to
each other. All of them render a Bootstrap ``row`` with ``col-*`` columns.

.. _ce-grid:

1 / 2 / 3 / 4 Columns
------------------------

:CType: ``conn_grid_1col``, ``conn_grid_2col``, ``conn_grid_3col``, ``conn_grid_4col``

The 2-, 3- and 4-column grids share a "Grid layout" palette in the General
tab:

- **Column ratio** (2 columns only): 6/6, 7/5, 5/7, 8/4, 4/8, 9/3, 3/9
- **Gutter**: Bootstrap ``g-0`` to ``g-5`` (default 4)
- **Vertical alignment**: stretch (equal height, default), top, center, bottom
- **Columns side by side from**: ``sm``, ``md`` (default) or ``lg``; below
  that width the columns stack
- **Reverse order on mobile** (2 columns only): when stacked, column 2 is
  shown above column 1

A live diagram under the palette shows the result while editing, with a
desktop/mobile toggle and the resulting classes. In the page module the
2-column grid is drawn at its ratio. The defaults render the same markup as
before these options existed (``row g-4``, ``col-md-*``).

Frontend classes are built by ``GridLayoutProcessor`` and available in the
templates as ``{grid.row}`` and ``{grid.columns.N}``. Sitepackages that
override :file:`Grid2Col.html`, :file:`Grid3Col.html` or :file:`Grid4Col.html`
need to use these variables for the options to take effect.

.. note::

   "Narrow + Wide" (``conn_grid_4_8``) and "Wide + Narrow"
   (``conn_grid_8_4``) are deprecated: they no longer appear in the new
   content element wizard but still render. The upgrade wizard
   ``connElementsConsolidateTwoColumnGrids`` converts them to
   ``conn_grid_2col`` with ratio 4/8 or 8/4, see :ref:`upgrade-3-3`.

----

Specialty
============

These two elements are closer to small bespoke applications than simple
display components — they bring their own child-record data model, list
UI (search/filter), and considerably more Fluid/JS than the rest of the
package.

.. _ce-people:

People
---------

:CType: ``conn_people``

Renders standalone Person records (a project-wide address-book table,
not tied to a specific content element) — either hand-picked by UID or
an entire page's worth of records — as team cards, contact cards,
flippable cards, "reveal" cards, or a single visit card. Because Person
selection is itself a FlexForm field (not a database relation), an
instance with nothing selected renders empty by default — at least one
person must be picked, or a folder selected, for anything to show. Key
settings: source (manual selection/whole folder), style (7 card
variants), columns, image side, show role/bio/border/shadow, per-style
accent colors.

.. _ce-dashboard:

Service Dashboard
---------------------

:CType: ``conn_dashboard``

Interactive project/service overview: search box, status filter,
category filter, grid/compact/list view toggle, and status/tag badges
per item — each project is a child record with title, description,
status, category, tags, URL and image. Categories are a separate child
table, filterable independently. Key settings: default view
(grid/compact/list), columns, card variant, which controls to show
(search/filter/stats), stats and tags display style.

.. _ce-wiki:

Wiki
-------

:CType: ``conn_wiki``

A small knowledge base embedded as a content element: a sidebar of
pages grouped by category, full-text search, tag filtering, and each
page built from ordered content "blocks" (text or code, with syntax
language). Unlike every other element here, the actual content (pages,
categories, tags, blocks) lives in its own dedicated tables pointed to
by a single ``tx_conn_t3wtk_elements_wiki_id`` field on the content element —
not inline child records directly on ``tt_content`` — so one wiki
"directory" record can in principle be reused, and the backend also
ships a dedicated Wiki administration module
(``Classes/Controller/WikiModuleController.php``) for managing pages
outside of this content element's own record. Key settings: show
search, show category filter, show tag filter.
