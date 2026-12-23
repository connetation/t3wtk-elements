.. include:: /Includes.rst.txt

.. _developer-guide:

================
Developer Guide
================

.. _adding-content-element:

Adding a new content element
=============================

Use the scaffold CLI — it generates every required file and patches all
registration files automatically.

Local (Node.js installed on host), from :file:`vendor/connetation/t3wtk-elements`::

   npm run make-element

This works out of the box wherever the package is installed, since the
script (:file:`bin/make-element.mjs`) ships inside ``connetation/t3wtk-elements``
itself.

Optional: a DDEV host command
-------------------------------

.. important::

   Unlike ``npm run make-element``, the ``ddev make-element`` shortcut is
   **not** part of the ``connetation/t3wtk-elements`` package — it is a project-level
   DDEV host command that must exist in *your own* project's
   :file:`.ddev/commands/host/make-element`. Installing ``connetation/t3wtk-elements``
   via Composer into a fresh project does not give you this command; you
   need to add the script yourself before ``ddev make-element`` will
   work.

To add it:

#. Create the file :file:`.ddev/commands/host/make-element` at the root
   of your TYPO3 project (create the ``host`` directory too if it
   doesn't exist yet — note this is a project-level DDEV directory, not
   part of ``connetation/t3wtk-elements``).
#. Paste in the following script:

   .. code-block:: bash

      #!/usr/bin/env bash
      ## Description: Scaffold a new content element in connetation/t3wtk-elements
      ## Usage: make-element ["Element Name"]
      ## Example: ddev make-element
      ## Example: ddev make-element "Hero Banner"

      set -euo pipefail

      ARGS="$*"
      if [ -n "$ARGS" ]; then
          ddev exec bash -c "cd /var/www/html/vendor/connetation/t3wtk-elements && node bin/make-element.mjs '$ARGS'"
      else
          ddev exec bash -c "cd /var/www/html/vendor/connetation/t3wtk-elements && node bin/make-element.mjs"
      fi

#. Make it executable — DDEV silently ignores host commands that aren't::

      chmod +x .ddev/commands/host/make-element

#. Restart DDEV so it picks up the new command::

      ddev restart

   (``ddev restart`` is only needed the first time you add a new host
   command; editing an existing one afterwards does not require a
   restart.)

``/var/www/html`` is DDEV's default in-container path for the project
root, so this script works unmodified on any standard DDEV setup. If your
project customises the web container's document/project root, adjust that
path accordingly.

Once that host command is in place, you can run::

   ddev make-element

Or pass the element name directly to skip the first prompt::

   ddev make-element "Hero Banner"

The host command itself is a thin wrapper that opens an interactive
terminal inside the web container (``ddev exec -it``) and runs
``node bin/make-element.mjs`` from :file:`vendor/connetation/t3wtk-elements`, so
readline prompts work correctly; running plain ``ddev exec`` without
``-it`` would hang waiting for input.

Either way you invoke it, the scaffold CLI asks three questions:

1. **Element name** — e.g. ``Hero Banner``, ``Testimonial``, ``Pricing Table``
2. **Type** — Simple (FlexForm settings only) or With inline child records
   (like Accordion / Cards)
3. **CE group** — the group in the "New Content Element" wizard: Content,
   Hero & Header, Marketing, Sliders & Galleries, Interactive, or core's
   "Typical page content" (``default``). Stored as ``group`` in the TCA
   select item; there is no page TSconfig wizard configuration.
4. **CType prefix** — ``conn_`` (default), ``conn_bs_`` only if the element
   renders a Bootstrap component, ``conn_swiper_`` for Swiper sliders. The
   prefix is independent of the group.
5. **Needs JavaScript?** — default *no*: most elements are CSS-only. Only with
   *yes* the scaffold creates a TypeScript component, its ``build.mjs`` entry and
   the ``<f:asset.script>`` in the template.

What gets generated
--------------------

.. list-table::
   :header-rows: 1
   :widths: 60 40

   * - File
     - Purpose
   * - ``Configuration/FlexForms/<Name>.xml``
     - Display settings form
   * - ``Configuration/TypoScript/ContentElements/<Name>.typoscript``
     - Frontend rendering setup
   * - ``Configuration/TCA/tx_conn_t3wtk_elements_domain_model_<name>_item.php``
     - Child record TCA (with-items only)
   * - ``Classes/DataProcessing/<Name>ItemsProcessor.php``
     - DB query + FlexForm resolver (with-items only)
   * - ``Resources/Private/Templates/ContentElements/<Name>.html``
     - Main Fluid template
   * - ``Resources/Private/Partials/<Name>/Item.html``
     - Item partial (with-items only)
   * - ``Resources/Private/Components/<Name>/index.scss``
     - SCSS entry point
   * - ``Resources/Private/Components/<Name>/_<name>.scss``
     - SCSS component
   * - ``Resources/Private/Components/<Name>/<name>.ts``
     - TypeScript component (only if it needs JavaScript)
   * - ``Resources/Public/Icons/<name>-ce.svg``
     - Icon placeholder (replace with real SVG)
   * - ``Resources/Private/Templates/Backend/Preview/<Name>.html``
     - Page module preview listing the item titles (with-items only), see
       :ref:`page-module-previews`

What gets patched automatically
--------------------------------

:file:`Configuration/Icons.php`, :file:`build.mjs`, :file:`ext_tables.sql`,
:file:`Configuration/page.tsconfig` (with-items only),
:file:`Configuration/TCA/Overrides/tt_content.php`,
:file:`Resources/Private/Language/locallang_be.xlf`,
:file:`Configuration/TypoScript/setup.typoscript`.

All patches are idempotent — re-running the script on an existing element
name is safe.

.. _after-scaffold:

After running the scaffold
----------------------------

These steps must be done **in order** — skipping or reordering them
causes an "Unknown column" SQL error when saving the element in the
backend.

#. **Build assets** — ``npm run build`` locally, or via DDEV as above.
#. **Flush TYPO3 caches** — Admin Tools > Maintenance > Flush all caches,
   so TYPO3 picks up the new TCA and SQL definitions.
#. **Apply database schema** *(with-items elements only)* — Admin Tools >
   Maintenance > Analyze Database Structure > apply changes. Skipping
   this step leaves the new column missing from the database, causing a
   ``SQL error: Unknown column '...' in 'INSERT INTO'`` when saving.
#. **Verify** — the element should now appear in the "New Content
   Element" wizard under the chosen group.

Customising the generated element
-----------------------------------

- **FlexForm** — edit ``Configuration/FlexForms/<Name>.xml`` to add or
  change display settings.
- **Child record fields** — extend
  ``Configuration/TCA/tx_conn_t3wtk_elements_domain_model_<name>_item.php`` and
  ``ext_tables.sql``, then re-run database analysis.
- **Data Processor** — extend ``resolveSettings()`` and the ``$rows``
  enrichment in the generated processor.
- **Template** — edit the Fluid template and partial freely.
- **SCSS** — edit ``_<name>.scss``; uses ``var(--conn-*)`` design tokens
  for consistent theming.
- **TypeScript** — edit ``<name>.ts``; the ``registry.register()`` call
  at the bottom wires it to the DOM.
- **Icon** — replace ``Resources/Public/Icons/<name>-ce.svg`` with your
  SVG (16×16 viewBox recommended).
- **Crop / focus point** — give a photo field crop variants in
  ``Configuration/TCA/Overrides/zz_crop_variants.php``
  (``CropVariants::addToField($table, $field, $ratios, $selectedRatios)``)
  and render it with ``conn:responsiveImage`` or ``conn:backgroundVariants``;
  the :guilabel:`Image fitting` switch comes with it (see
  :ref:`ce-focus-point`). ``$selectedRatios`` preselects the shapes, e.g.
  ``['default' => '16:9']``. For an image positioned otherwise (e.g. by
  JavaScript) pass ``imageFitting: false``: crop editor only. Do not set
  ``object-position`` on an ``object-fit: cover`` image, it would override
  the focus point; with ``object-fit: contain`` set it to ``center``.

.. _page-module-previews:

Page module previews
=====================

Every element whose content core cannot show by itself has a preview in the
page module (Web > Page): thumbnails, item titles, values and the key
settings, so editors see what is inside without opening the record.

- Templates: :file:`Resources/Private/Templates/Backend/Preview/<Name>.html`
- Registration: :file:`Configuration/page.tsconfig`
  (``mod.web_layout.tt_content.preview.<CType> = EXT:...``)
- Styles: :file:`Resources/Public/Css/page-layout-preview.css`, loaded in the
  backend via ``$GLOBALS['TYPO3_CONF_VARS']['BE']['stylesheets']``

The templates are rendered by core's ``FluidBasedContentPreviewRenderer`` and
get one variable, ``{record}``: the resolved record, including inline child
records (``{record.tx_conn_t3wtk_elements_<name>_items}``), file references
and FlexForm values (``{record.<field>.settings.<name>}``). No PHP is needed;
the one exception is ``PeopleInFolderViewHelper``, which loads the persons of
a folder for :ref:`ce-people`.

.. warning::

   Core catches exceptions from a preview template, but not PHP errors
   (``\Error``), for example when an object is output as a string. Such an
   error breaks the **whole** page module, not just the one element. Only
   output scalar values, loop over relations and file fields (they are
   collections even with ``maxitems`` 1), and test every template in the
   page module.

A project can replace any preview with its own template by setting the same
page TSconfig key in its sitepackage.

