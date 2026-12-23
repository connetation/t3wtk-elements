.. include:: /Includes.rst.txt

.. _upgrade:

=========
Upgrading
=========

.. _upgrade-3-9-1:

To 3.9.1
========

Update together with ``connetation/t3wtk-base`` 3.6.2. No data migration and
no template changes; flush caches.

- **Focus point stays in view.** Elements that trim an image to their own box
  (e.g. Hero Slider) now keep the focus point visible, also with the shape
  *Original*; before, they always trimmed around the centre. Images that
  already have a focus point can therefore show a different section. Images
  in Crop mode or without a point are unchanged.
- **Mosaic Gallery, People, Carousel:** stylesheets adapted to it. A
  sitepackage rule that sets ``object-position`` on an image still wins over
  the focus point.
- **Logo Wall, marquee:** no more gap at the end of a round when fewer logos
  are set than fit across the wall (e.g. 10 per screen with 8 logos, or the
  fixed width on wide screens). The logos are repeated as often as needed;
  the speed stays the same.

.. _upgrade-3-9:

To 3.9.0
========

Requires ``connetation/t3wtk-base`` 3.6.0 (new fields on
``sys_file_reference``). No data migration and no template changes; existing
images and sites render as before.

Steps
-----

#. Update both packages and flush caches.
#. Apply the database changes (System > Maintenance > Analyze Database
   Structure, or ``vendor/bin/typo3 extension:setup``).

Changes
-------

- **Focus point.** Every photo field with crops per screen size gets the
  :guilabel:`Image fitting` switch of t3wtk-base 3.6: a point plus a shape
  per screen size, turned into normal crops on save. Templates need no
  change – sitepackage overrides work as they are. Card Group preselects
  16:9; where a template cuts to a fixed shape (Card Group, Card Slider) and
  an image has a point but no crop of its own, the cut is placed around the
  point. See :ref:`ce-focus-point`.
- **Map illustration:** crop only, no switch
  (``CropVariants::addToField(…, imageFitting: false)``).
- **Recommended with t3wtk-base 3.6: size limit for image originals.** Very
  large originals (e.g. 15000 px, 50 MB) make the first render of every cut
  slow and can break crops (ImageMagick runs out of resources and the image
  is scaled into the crop's shape, distorted). Set the extension setting
  ``imageMaxOriginalSize`` of t3wtk-base (e.g. 6000) and run
  ``vendor/bin/typo3 conn:images:limit-originals --dry-run`` to see existing
  files; without ``--dry-run`` it overwrites them, keep a backup.

.. _upgrade-3-8-1:

To 3.8.1
========

- **CTA Banner:** stylesheet rebuilt with the shared design tokens (radius,
  colours, shadows, dark mode, reduced motion), which 3.8.0 was missing.
  Nothing to do besides updating and flushing caches.

.. _upgrade-3-8:

To 3.8.0
========

- **CTA Banner: Image display "Show whole image".** New option for the
  image layout: the image is not cut, its column takes the image's shape
  (``conn-cta-banner--image-whole``, ``--conn-cta-image-fr``). Default stays
  *Fill the area*, so existing banners are unchanged.

.. _upgrade-3-5:

To 3.5.0
========

New database tables for Location records (opening hours, special opening
hours). Existing Map & Location elements keep their address from the site
settings and render as before.

Steps
-----

#. Update the package and flush caches.
#. Apply the database changes (System > Maintenance > Analyze Database
   Structure, or ``vendor/bin/typo3 extension:setup``).

Changes
-------

- **Map & Location: locations and opening hours.** New *Address source*
  "Locations" with Location records (address, structured opening hours,
  special opening hours, optional own map image with a pin), tabs for
  several locations, *Open now* badge, pins on the illustration set with a
  pin picker in the backend (with a large view), Google
  Maps following the selected location and optional ``LocalBusiness``
  JSON-LD. See :ref:`ce-map-locations`.
- Map & Location: map and info panel now sit side by side from 992 px
  (``col-lg-7`` / ``col-lg-5``, before: from 768 px, ``col-md-*``); below,
  they are stacked.
- ``Partials/ContactInfo/Panel.html`` takes an optional ``hours`` argument
  (pre-rendered opening hours). Sitepackages overriding this partial should
  output it in place of ``settings.contact.officeHours`` to show opening
  hours of Location records.
- The Google Maps embed falls back to zoom 15 when the element has no zoom
  value stored (previously an empty ``z=`` was sent).

.. _upgrade-3-4-1:

To 3.4.1
========

No database schema changes.

Steps
-----

#. Update the package and flush caches.
#. Run the upgrade wizard *Remove stale element settings*
   (``connElementsCleanStaleFlexFormValues``, only listed if needed)::

      vendor/bin/typo3 upgrade:run connElementsCleanStaleFlexFormValues

Changes
-------

- Element settings saved with an earlier version of an element's
  configuration can keep values that the element no longer has. If such a
  value exists twice (e.g. ``settings.backgroundColor`` in two former sheets
  of People), the backend preview fails with *Given id "settings.…" is
  ambiguous since the field exists in multiple sheets*. The wizard removes
  these leftover values from all t3wtk element settings; values the editor
  can still see and change are kept. It is repeatable and is listed again
  whenever a later change leaves values behind.

.. _upgrade-3-4:

To 3.4.0
========

Requires ``connetation/t3wtk-base`` 3.4.0 (``CropVariants``). No database
schema changes.

Steps
-----

#. Update the packages (``composer update connetation/t3wtk-base connetation/t3wtk-elements``).
#. Flush caches.
#. Run the upgrade wizard ``connElementsSlideCropVariants`` (only listed if
   Hero / Slider / Thumbs slider images have crops of the former variants):
   ``vendor/bin/typo3 upgrade:run connElementsSlideCropVariants``.

Changes
-------

- **Crop per screen size** (Desktop / Tablet / Phone, the ranges of "Visible
  on") on all photo fields that are shown cropped: Cards, Carousel, Flip
  card, Mosaic gallery, Shift carousel, Card stack, Timeline, Slider / Hero /
  Thumbs slider, CTA Banner image, Map illustration, Parallax background and
  (t3wtk-base) the Appearance-tab background. Fields whose shape the layout
  fixes only offer that shape (Cards: 16:9; Carousel, Flip card: their shape
  options). See the t3wtk-base documentation, section "Crop per screen
  size". Configured in :file:`Configuration/TCA/Overrides/zz_crop_variants.php`.
- Existing images render exactly as before until an editor crops a variant.
- **Hero / Slider / Thumbs slider:** the six former crop variants (xl, lg,
  md, sm, base) became three. The wizard moves the phone crop ("base") to
  Phone and the tablet crop ("md") to Tablet and removes the rest, so every
  crop stays editable. Phone still preselects 3:4. Until the wizard has run,
  the former xl/md/base crops are ignored on the website.
- Hero slider: a screen size without its own crop uses the next larger
  cropped variant instead of the uncropped image.

.. _upgrade-3-3:

To 3.3.0
========

No content changes are required for existing sites: grids render the same
markup as before, and the deprecated grids keep working until the upgrade
wizard has run. Project configuration that refers to the changed wizard
groups or the deprecated grids needs a manual check.

Requires ``connetation/t3wtk-base`` 3.3.0 or newer ("Visible on" setting,
sticky header of the Comparison Table); Composer updates it along with this
package.

Steps
-----

#. Update the packages (``composer update connetation/t3wtk-base connetation/t3wtk-elements``).
#. Flush caches, then apply the database schema
   (``vendor/bin/typo3 extension:setup`` or *Analyze Database Structure*).
   This adds the grid layout columns. Without it, saving a grid in the
   backend fails with "Unknown column".
#. Search the sitepackage for references to the deprecated grids::

      grep -rn "grid_4_8\|grid_8_4\|Grid4_8\|Grid8_4" <sitepackage>

   Update any hits (TypoScript on ``tt_content.conn_grid_4_8``, template
   overrides, CSS on ``.frame-type-conn_grid_4_8``, TSconfig allow lists)
   before the next step. No hits: nothing to do.
#. Run the upgrade wizard *Merge "Narrow + Wide" / "Wide + Narrow" grids into
   "2 Columns"* (``connElementsConsolidateTwoColumnGrids``)::

      vendor/bin/typo3 upgrade:run connElementsConsolidateTwoColumnGrids

   It converts ``conn_grid_4_8`` / ``conn_grid_8_4`` records to
   ``conn_grid_2col`` with ratio 4/8 or 8/4 and moves their content from
   colPos 230/231 and 240/241 to 200/201 (all languages, workspaces and
   deleted records). The frontend output stays the same, except the frame
   class ``frame-type-conn_grid_4_8`` / ``_8_4`` becomes
   ``frame-type-conn_grid_2col``. The wizard refuses to run until step 2 is
   done.
#. Search the sitepackage for the old wizard group keys (see below)::

      grep -rn "wizardItems\.conn\|conn_sliders\|conn_galleries\|conn_data" <sitepackage>

New content element wizard groups
---------------------------------

The groups are now defined only in TCA. The page TSconfig wizard
configuration (``mod.wizards.newContentElement.wizardItems.conn``,
``conn_bootstrap``, ``conn_swiper``, ``conn_grid``) was removed.

.. list-table::
   :header-rows: 1
   :widths: 30 70

   * - Group key
     - Elements
   * - ``conn_hero``
     - Hero slider, Video hero, Parallax slider
   * - ``conn_content``
     - Text column, Text icon, Quote, Alert, Card group, People, Process,
       Timeline, Map
   * - ``conn_marketing``
     - Pricing, Stats, Testimonials, Logo wall, Feature grid
   * - ``conn_media``
     - Swiper slider, Thumbs slider, Carousel, Card stack, Shift carousel,
       Lightbox gallery, Mosaic gallery, Before/after
   * - ``conn_interactive``
     - Accordion, Tabs, Flip card
   * - ``conn_layout``
     - Grid containers
   * - core ``menu``
     - Subpage cards

The former TCA group keys ``conn_sliders``, ``conn_galleries`` and
``conn_data`` no longer exist. Project TSconfig that hides or adds elements
via these keys or via the removed ``wizardItems.conn*`` groups has to be
updated; there is nothing in the database to migrate.

Other changes
-------------

- **New element: CTA Banner** (``conn_cta_banner``, wizard group Marketing),
  see :ref:`ce-cta-banner`. Run the schema update for its settings column.
- **New element: Comparison Table** (``conn_comparison_table``, wizard group
  Marketing), see :ref:`ce-comparison-table`. Run the schema update (new
  table ``tx_conn_t3wtk_elements_domain_model_comparison_row`` and two
  ``tt_content`` columns). Its sticky header row needs t3wtk-base 3.3.0.
- **Grid layout options** on the 2-, 3- and 4-column grids, see
  :ref:`ce-grid`.
- **Page module previews** for all elements, see
  :ref:`page-module-previews`. A project can override any of them via page
  TSconfig.
- **Scaffold** (``npm run make-element``): asks for the new groups and,
  separately, for the CType prefix; it no longer writes page TSconfig into
  :file:`ext_localconf.php` and generates a page module preview for
  elements with child records.
