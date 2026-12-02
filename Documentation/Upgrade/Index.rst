.. include:: /Includes.rst.txt

.. _upgrade:

=========
Upgrading
=========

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
