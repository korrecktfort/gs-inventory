# GS Inventory Theme — Agent Instructions

WordPress theme for Gamestorm Berlin e.V.'s equipment inventory system. Tracks `item` (equipment), `loaner` (borrowers), `loan` (transactions), and `loan_item` (line items linking a loan to items+quantity) as custom post types, with ACF for custom fields.

## Problem-Solving Approach

- Prefer theme-sided fixes over backend/server/WordPress-core changes. We don't overwrite core files, server config, or database state to work around a bug if a template/PHP-side fix will do.
- Keep it simple — don't add extensive null checks. If data might not exist, just wrap the code that uses it in `if ( $data ) { ... }` and let it skip silently rather than adding `isset()`/`empty()`/type-check chains.
- Even when a bug's root cause is partly environmental/infra (server config, `.htaccess`, DB state), still implement the fix on the theme side if one is possible, rather than patching the environment — note the environmental factor in a comment instead of "fixing" it there.
- Don't spend extra turns re-verifying every fix end-to-end (curl loops, browser automation, repeated `docker exec`) unless the user asks for it or the change is genuinely high-risk/multi-file. There's no automated test suite here — review the diff once, state the fix, and move on.
- Don't introduce a build step, bundler, or package manager (npm/composer/webpack). JS/CSS stay plain, hand-written files loaded directly by WordPress.
- No OOP — the whole theme is plain procedural functions prefixed `gs_`. Don't introduce classes, interfaces, autoloaders, or singletons for new features; add another `gs_` function instead.
- No custom DB tables (`dbDelta`, raw `CREATE TABLE`). Model new data as CPTs, taxonomies, or post meta/ACF fields on existing post types, even if a normalized table would feel cleaner.
- No new REST API routes (`register_rest_route()`). Frontend/JS talks to the backend via `admin-ajax.php` + `wp_ajax_*`/`wp_ajax_nopriv_*`, matching every existing AJAX handler.
- Don't add caching (transients, object cache) by default. It's only used today for the login rate limiter and a one-off admin report — add it for a new feature only if there's a demonstrated performance problem, not preemptively.
- Prefer extending the existing CPTs/taxonomies (`item`, `loaner`, `loan`, `loan_item`, `item_tag`, `item_condition`, `storage_locations`) with fields or terms over registering a new CPT/taxonomy for a small variation.

## Local Dev Environment (Docker)

- Compose project lives one level up from this theme folder, at `wp-content/themes/gs-inventory/../../../` (i.e. `gs-inventory-theme-dev/docker-compose.yml` + `Dockerfile`), outside the VS Code workspace root — use absolute paths to reach it.
- Containers: `wp_theme_dev_site` (WordPress/Apache, built from the local `Dockerfile` — adds WP-CLI + dev OPcache settings on top of `wordpress:latest`), `wp_theme_dev_db` (MySQL), `wp_theme_dev_pma` (phpMyAdmin).
- Site URL: `http://localhost:8080`.
- **The theme/plugins/uploads folders ARE bind-mounted** (`./wp-content/themes`, `./wp-content/plugins`, `./wp-content/uploads` from the compose file's directory) — local edits are picked up live, no `docker cp` needed. (If a future session finds edits aren't showing up, suspect the container's bind mount source has drifted from the workspace path — check with `docker inspect <container> --format '{{json .Mounts}}'` before assuming the container is misconfigured from scratch.)
- OPcache is tuned for dev (`opcache.validate_timestamps=1`, `opcache.revalidate_freq=0` in the Dockerfile) — PHP changes apply on next request, no `apachectl graceful` needed.
- WP-CLI (`wp`) is installed in the image. Run one-off admin tasks directly instead of writing throwaway PHP scripts: `docker exec wp_theme_dev_site wp --path=/var/www/html --allow-root <command>` (e.g. `user list`, `option get siteurl`).

## Known Gotcha: Empty `.htaccess`

WordPress's mod_rewrite block in `.htaccess` can end up with only the `# BEGIN/END WordPress` markers and no actual rules inside, causing Apache to 404 every pretty-permalink URL except `/`. If pages 404 unexpectedly (especially right after login redirects), check `.htaccess` on the container and re-save via wp-admin → Settings → Permalinks, or restore the standard mod_rewrite block manually.

## Conventions

- Theme functions are prefixed `gs_` (e.g. `gs_can_manage_inventory()`, `gs_get_item_availability_pill_text()`).
- ACF fields are read/written via `get_field()`/`update_field()` with a `get_post_meta()`/`update_post_meta()` fallback when ACF isn't active.
- ACF field GROUPS are the one exception to "no backend/DB-only config": they're registered in PHP via `acf_add_local_field_group()` in `inc/acf-fields.php` (hooked on `acf/init`), not edited through wp-admin. This makes them version-controlled and auto-set-up the moment ACF is active, with no DB import/export step. When adding/changing a field, edit `inc/acf-fields.php` directly rather than using the Custom Fields admin UI.
- Always pass the post ID explicitly to `get_field( 'field_name', $post_id )` rather than relying on the global post context — makes call sites self-documenting and avoids bugs inside loops/callbacks where `$post` may not match the intended item.
- `get_template_part()` calls and template-parts/`$args` should pass post IDs (e.g. `item_id`, `loan_id`), not pre-fetched field values — the template part fetches the field data itself via that ID. Keeps call sites thin and avoids stale/duplicate field reads when a part is reused across different contexts.
- AJAX actions require both a nonce (`check_ajax_referer()` / `wp_verify_nonce()`) and `gs_can_manage_inventory()` (logged in + `edit_posts`).
- Protected frontend pages check `is_user_logged_in()` and, if false, render `template-parts/ui/login-mask.php` instead of the page content. That template builds the post-login redirect from `scheme + HTTP_HOST + REQUEST_URI` directly — don't rebuild it via `home_url($request_path)`, which double-prepends any path prefix `home_url()` carries.
- Server-side loan logic lives in `inc/loans/` (`loan-create-handler.php`, `loan-return-handler.php`, `loan-queries.php`); template markup lives in `template-parts/`, grouped by domain (`items/`, `loaners/`, `loans/`, `ui/`).
- Coding style follows WordPress Coding Standards (tabs, Yoda conditions, DocBlocks) in most of `functions.php` and `inc/`; some newer files use PSR-style brace/spacing — match the surrounding file's style rather than reformatting wholesale.
- New JS lives in `assets/js/` as a standalone vanilla file, enqueued individually by handle/path in `enqueue_style()`'s `$scripts` array in `functions.php` (cache-busted via `gs_asset_version()`). No bundling — one file per concern, loaded directly.

## Completeness Checks

Multi-file patterns that are easy to half-finish. When a task matches one of these, go through the listed places explicitly before considering the task done — don't stop at the first file that "looks like" the change.

### Adding a new `item` data field

Touches four places — update all of them, not just the ACF definition:

1. `inc/acf-fields.php` — register the field on the `item` group.
2. `template-parts/items/form-item.php` + `inc/items/item-create-handler.php` — add the form input and save it in `gs_handle_create_item()`.
3. `template-parts/items/item-preview.php` — surface it in the data table so it shows up on the item detail view.
4. `inc/items/item-csv-export.php` — add an entry to `gs_get_items_csv_field_definitions()` so it's exportable (skip this one only for image/gallery-type fields, which can't be represented as CSV values).

**Fifth place, taxonomies only:** if the new field is a taxonomy meant to be filterable/searchable in an item list (item overview, loan item picker), also update the `taxonomies` arg passed to `template-parts/ui/filter-tags.php` from `template-parts/items/item-list.php` / `template-parts/loans/item-list.php`, plus the matching `data-item-filter-terms` term-building loop in each of those list templates. `filter-tags.php` also special-cases the facet's display label per taxonomy (see `storage_locations`/`item_condition` checks) — add a similar case for a new taxonomy if its raw taxonomy name isn't a good label. This is a judgment call, not mandatory for every field (e.g. `acquisition_method` and `notes` were deliberately left out of these filters).

### Restructuring an existing `item` field's UI (no new data)

When a change only moves/reskins how an existing field is edited or displayed (e.g. reordering `form-item.php` sections, swapping an input widget), the four-place list above doesn't apply since no new data is introduced — but still verify the field's `name`/meta key was not renamed, so `item-create-handler.php`, `item-update-handler.php`, and `item-csv-export.php` keep reading/writing the same key without changes.

### Auditing that every `item` field is visible/editable where it should be

Periodically (or after touching `form-item.php`, `item-preview.php`, or `item-update-handler.php`), cross-check the actual field list in `inc/acf-fields.php`'s `item` group against these four surfaces, rather than assuming the last field you touched is the only one that matters:

1. **Create Item** (`template-parts/items/form-item.php`) — every field has an input, and `inc/items/item-create-handler.php` saves it. This file's field order is the canonical sequence — see below.
2. **Item modal, edit mode** (`template-parts/items/item-preview.php`, `$is_modal` true) — every editable field has both a view-mode element (`data-item-field="X"`) and an edit-mode element (`data-item-edit-field="X"`), and `inc/items/item-update-handler.php` reads/diffs/saves it.
3. **Single item / item preview, view mode** (same `item-preview.php`, non-modal contexts: single, archive, loan item list) — every field that should be visible to a non-editing viewer is rendered in the data table.
4. **CSV export** (`inc/items/item-csv-export.php`) — the field appears in `gs_get_items_csv_field_definitions()` (skip only image/gallery fields, which aren't representable as CSV values).

**Field order consistency:** `form-item.php`'s section/row order is the canonical field sequence. When fields get reordered/regrouped there, mirror the same relative order in `item-preview.php`'s data rows and in `gs_get_items_csv_field_definitions()`'s array order (which also drives the default CSV column order and the export checkbox list on `page-item-overview.php`, since both iterate that array directly) — don't leave the other surfaces in their old order.

A field intentionally absent from one of these (e.g. `images`/`receipts` aren't in the edit-mode diff, `notes`/`acquisition_method` aren't in the taxonomy filters) is fine — the point is to catch an *accidental* gap, not to force every field into every surface.

### (Add new checklists here as other post types/taxonomies grow similar multi-file patterns — e.g. a future `loaner` or `loan` field that touches its own create-handler, preview template, and export.)

