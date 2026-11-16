---
name: laravel-inertia-vue-crud
description: Laravel Inertia/Vue CRUD, uploads, blank-page fixes.
version: 1.0.0
author: hermes-agent
license: MIT
metadata:
  hermes:
    tags: [laravel, inertia, vue, crud, file-upload, xampp, e2e-testing]
    related_skills: [printable-business-documents, laravel-authorization]
---

# Laravel + Inertia + Vue 3 CRUD Forms & Uploads

## When to Use
Editing Create/Edit pages, attachment features, or when the user reports "tombol tidak berfungsi", "aksi edit hilang", or "websitenya hancur" in a Laravel + Inertia.js + Vue 3 app (Tailwind, Vite, Ziggy, MySQL, often XAMPP sub-directory). User communicates in Indonesian — answer in Indonesian and keep UI labels Indonesian. **Standing UI convention: action buttons always show a short visible label (icon + text like Preview / Edit / Hapus) plus a `title` tooltip — never icon-only; size the table column to fit the labels.

## Procedure
1. **Scout before writing fields.** `php artisan route:list` (endpoint + verb), `php artisan tinker --execute="echo implode(', ', \Illuminate\Support\Facades\Schema::getColumnListing('table_name'));"` for the column source of truth, and read the *Create* page for the same resource — mirror its exact form shape in Edit.
2. **Match every form/table field to a real DB column.** Drop inputs with no column — the user will call this out ("sesuaikan isi tabel menurut contextnya"). Relation data (e.g. per-row attachments) arrives as eager-loaded props for display only; never nest it inside the form's item rows.
3. **Uploads = top-level `form.attachments` array** `{ file, document_type, description, item_index }` + `form.post(url, { forceFormData: true })`; existing files tracked separately with a `removed_attachment_ids` list. Full pattern: `references/attachment-upload.md`.
4. **Full rewrite over iterative patching** on a Vue file that has already churned: delete + `write_file` one clean `<script setup>`. Two `<script setup>` blocks fail the Vite build; `patch` old_strings containing literal `\n` escapes refuse (escape drift) — pass real newlines only.
5. **Verify past the build.** Vite does NOT fail on identifiers used only in templates — a missing icon/helper import or a deleted `submit` function still builds green and crashes/renders blank at runtime. Audit every template identifier (icons, helpers, `@click` handlers) against the imports before claiming a page works; then load it in a browser or fetch its `data-page` JSON.
6. **Self-test the save flow, then restore data.** Python `requests` e2e (login + multipart `_method=PUT` + nested `items[0][...]`/`attachments[0][file]` keys) per `references/e2e-verification.md`; after tests restore sample rows (`php artisan db:seed --class=...` — check the seeder re-creates — or tinker updates) and remove test uploads (DB rows + physical files).
7. **Company logo upload uses `{CODE}.{ext}` naming** — store as `company_logos/{CODE}.{ext}` (e.g., `NMS.png`) so re-upload overwrites cleanly without orphan files. In `uploadLogo()` and `update()`, build filename from `$company->code` + original extension: `$extension = $file->getClientOriginalExtension(); $filename = $company->code . '.' . strtolower($extension); $path = $file->storeAs('company_logos', $filename, 'public');` This replaces the random hash that `store()` generates.
8. **Inertia `useForm` has no `.delete()` helper** — for delete endpoints (e.g., logo removal), use direct `fetch()` with CSRF token:
   ```javascript
   fetch(`/companies/${id}/logo`, {
       method: 'DELETE',
       headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
   })
   ```
   Controller returns JSON; frontend clears state on success.
9. **Logo preview URL resolution** — DB stores relative path (`company_logos/NMS.png`). Frontend helper prepends `/storage/`: `getLogoUrl = (c) => c.logo_path ? (c.logo_path.startsWith('http') || c.logo_path.startsWith('/storage') ? c.logo_path : '/storage/' + c.logo_path) : null`. Works for both upload and existing records.
10. **After Vite build, browser cache serves old JS bundle** — a `Method Not Allowed` on a route that exists in `route:list` usually means the browser is running the previous build. User must hard refresh (`Ctrl+Shift+R` / `Cmd+Shift+R`) or disable cache in DevTools. Build alone does not invalidate client cache.
11. **Refer to `references/company-logo-upload.md`** for the complete company logo upload/delete pattern including controller, frontend, and pitfalls.

## Pitfalls
- **`$request->hasFile('attachments')` is FALSE for nested multipart arrays.** Vue serializes uploads as `attachments[0][file]`; `hasFile` only inspects top-level entries (each is an array, not a file), so the save block silently never runs and uploads vanish with zero errors. Gate with `foreach ((array) $request->file('attachments', []) as $idx => $fileInput)` and unwrap `$fileInput['file']`. Apply the fix in BOTH store() and update() when found — the bug usually exists in all upload paths of an app.
- **Company logo upload uses `{CODE}.{ext}` naming** — store as `company_logos/{CODE}.{ext}` (e.g., `NMS.png`) so re-upload overwrites cleanly without orphan files. In `uploadLogo()` and `update()`, build filename from `$company->code` + original extension: `$extension = $file->getClientOriginalExtension(); $filename = $company->code . '.' . strtolower($extension); $path = $file->storeAs('company_logos', $filename, 'public');` This replaces the random hash that `store()` generates.
- **Inertia `useForm` has no `.delete()` helper** — for delete endpoints (e.g., logo removal), use direct `fetch()` with CSRF token:
  ```javascript
  fetch(`/companies/${id}/logo`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
  })
  ```
  Controller returns JSON; frontend clears state on success.
- **Logo preview URL resolution** — DB stores relative path (`company_logos/NMS.png`). Frontend helper prepends `/storage/`: `getLogoUrl = (c) => c.logo_path ? (c.logo_path.startsWith('http') || c.logo_path.startsWith('/storage') ? c.logo_path : '/storage/' + c.logo_path) : null`. Works for both upload and existing records.
- **After Vite build, browser cache serves old JS bundle** — a `Method Not Allowed` on a route that exists in `route:list` usually means the browser is running the previous build. User must hard refresh (`Ctrl+Shift+R` / `Cmd+Shift+R`) or disable cache in DevTools. Build alone does not invalidate client cache.
- **Vue SFC root element cannot be `<form>`** — Vue single-file components only allow one root element. If the Create/Edit page wraps the entire form in `<form>`, Vite fails with "Element is missing end tag" at a misleading line. Replace with `<div class="space-y-8">` and add `@click="submit"` on the submit button calling `form.post(route('receipts.store'), { forceFormData: true })` (or `.put` for update). Inertia form submissions work via AJAX regardless of the root element type.
- **Common Vite build errors in Vue SFCs** (check these first when build fails with vague line numbers):
  1. Extra `</div>` after `</style>` — stray closing tag outside `<template>` corrupts the SFC. Search for content after `</style>` and delete it.
  2. Missing closing `</div>` for a wrapper opened near line 300+ — walk the template section with a depth counter (Python), not grep, to find the actual unclosed tag.
  3. Duplicate `</div>` before `</AppLayout>` — two closing tags for one opener. Remove the extra.
  4. `colspan` mismatch — total row `colspan` must equal the number of *data* columns (exclude no-print action columns). If header has 9 data cols + 1 action col, total row needs `colspan="8"` label + `colspan="1"` amount.
- **Remove the visual separator between total label and amount.** Use `class="border border-l-0 ..."` on the amount `<td>` (instead of `border border-r-0` on label + `border border-l-0` on amount) so the vertical grid line between "TOTAL AKUMULASI TAGIHAN (RP) :" and "Rp 77.500.000" disappears, making them read as one continuous cell. The label cell keeps `border-r-0` (no right border), amount cell keeps left border from the table's outer border only.
- **Nominal column width must fit the largest expected value.** For Indonesian Rupiah with thousands separators (e.g., `Rp 77.500.000`), at 8.5pt font in A4, allocate at least 17% (view) / 19% (live edit) for the Nominal column. If the amount overflows the cell, increase this column and proportionally reduce others (typically Keterangan and Certificate) while keeping total at 100%.
- **No.DO placement: header-level in preview, not per-item.** `do_number` is stored on the receipt (header), not per item. In the print preview, display it in the vendor info section (same block as vendor name, PIC, phone) using `receiptData.do_number`. In the item table, the No.DO column `<td>` reads `receiptData.do_number` (same value repeated per row) — this is intentional because the DO covers all items in one receipt. Do not add a `do_number` field to `form.items`.
- **Vue SFC "Invalid end tag" / "Element is missing end tag" usually means extra closing `</div>` outside `<template>` or stray tag after `</style>`.** When the line number points at a valid tag, the real corruption is after `</style>` (e.g. a previous `sed -i` append placed HTML after the closing style). Diagnose: search for content after `</style>` in the file; delete it. For missing closing tags inside `<template>`, walk the template section line-by-line with a depth counter (Python) — grep cannot see nesting context.
- **Table `colspan` on total/summary rows must match the number of *data* columns (excluding action columns hidden in print).** If header has 9 data cols + 1 no-print action col, the total row needs `colspan="8"` for the label + `colspan="1"` for the value = 9. The no-print action `<td>` in the total row gets its own empty `<td v-if="isLiveEdit" class="no-print"></td>`.
- **Remove the visual separator between total label and amount.** Use `class="border border-l-0 ..."` on the amount `<td>` (instead of `border border-r-0` on label + `border border-l-0` on amount) so the vertical grid line between "TOTAL AKUMULASI TAGIHAN (RP) :" and "Rp 77.500.000" disappears, making them read as one continuous cell. The label cell keeps `border-r-0` (no right border), amount cell keeps left border from the table's outer border only.
- **Vue SFC div-balance debugging: use Python, not grep.** When Vite reports "Element is missing end tag" at a line that looks fine, the real unclosed tag is elsewhere. Walk every line of the template section (between `<template>` and `</template>`), maintain a depth counter, push open-tag line numbers onto a stack — remaining stack items after the walk are the actual unclosed divs. `grep -o '<div'` counts miss this because they ignore nesting context.
- **Edit-form item grid must mirror Create exactly.** When a Create page has N fields per item row (e.g. No.Invoice + Faktur Pajak + BAST + Nominal in row 1; Service Report + Certificate + Keterangan in row 2), the Edit page *must* have the same rows and fields — including Nominal. A form-item section missing Nominal silently submits `amount: 0` on every edit, overwriting real data with zero while building green with no error.
- **List-table shift/`undefined`/"Rp 0" = cell count mismatch.** A rewrite that inserts a new row layout without removing the old one leaves more `<td>`s than `<th>`s (columns render under wrong headers) and dead bindings like `item.top_value`/`item.total_nominal` (builds green, shows `undefined Day`, `Rp 0`). Fix by rewriting the whole `<tr>` so every `<th>` has exactly one `<td>` bound to a real prop; grep the body for `undefined` and duplicate empty-state rows after.
- **A visible button that "does nothing" is often covered by an invisible overlay.** Dropdown/panel markup toggled only via `opacity-0` (instead of `v-if`) stays mounted and keeps its high z-index, so it still captures pointer events over whatever sits beneath it. Diagnose with a hit-test — `document.elementFromPoint(cx, cy)` over the button center must return the button or its descendant — and fix by rendering the panel with `v-if="menuOpen"` (a `<transition>` wrapper keeps the animation) or adding `invisible pointer-events-none` when closed. Beware: `el.click()` from JS bypasses hit-testing, so the handler fires in tests while real user clicks hit the ghost overlay — for "tombol tidak berfungsi" reports, the elementFromPoint check is the verdict, not a dispatched click.
- **A4 print layout: table column widths must sum to exactly 100%.** With `table-fixed` and `w-[x%]` on every `<th>`, any total >100% overflows the page; any <100% leaves empty space. Before building, sum all `w-[..%]` values in the header row. For 9 data columns (No, No.Invoice, No.DO, Faktur Pajak, BAST, Service Report, Certificate, Keterangan, Nominal), a practical split that fits "Rp 77.500.000" at 8.5pt: No 4%, No.Invoice 11%, No.DO 9%, Faktur Pajak 11%, BAST 11%, Service Report 11%, Certificate 10%, Keterangan 12%, Nominal 17% = 96% (4% left for no-print Aksi column in live-edit mode = 100%). Add `@media print { @page { size: A4 portrait; margin: 8mm 10mm; } .a4-sheet { width: 210mm; padding: 10mm 12mm; } table { table-layout: fixed; font-size: 8.5pt; } }` so the browser respects the physical page.

## Related
- `printable-business-documents` — same app family: A4 print layout, document numbering, TOP calc, sub-dir URL rules.
- `laravel-authorization` — role gating these CRUD routes.
- `references/company-logo-upload.md` — company logo upload/delete pattern.
