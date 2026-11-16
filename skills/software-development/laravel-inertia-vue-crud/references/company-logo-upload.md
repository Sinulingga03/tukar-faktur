# Company Logo Upload Pattern (Laravel + Inertia + Vue)

This pattern covers uploading, previewing, and deleting company logos in a
Laravel + Inertia.js + Vue 3 app (Tailwind, Vite, Ziggy).

## DB & Storage

- **Table:** `companies` — column `logo_path` stores relative path
  (e.g., `company_logos/NMS.png`)
- **Disk:** `public`
- **Path pattern:** `company_logos/{CODE}.{ext}` (e.g., `company_logos/NMS.png`)
  — using the company **code** as the filename enables clean overwrite without
  orphan files.

## Backend (CompanyController)

### `uploadLogo(Request $request, Company $company)`

```php
public function uploadLogo(Request $request, Company $company)
{
    $request->validate([
        'logo' => 'required|image|max:2048|mimes:jpeg,jpg,png,svg',
    ]);

    // Delete old logo if exists
    if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
        Storage::disk('public')->delete($company->logo_path);
    }

    // Use company code as filename with original extension
    $extension = $request->file('logo')->getClientOriginalExtension();
    $filename  = $company->code . '.' . strtolower($extension);
    $path      = $request->file('logo')->storeAs('company_logos', $filename, 'public');

    $company->update(['logo_path' => $path]);

    return response()->json([
        'success' => true,
        'logo_url' => Storage::url($path),
        'message' => 'Logo berhasil diupload',
    ]);
}
```

### `deleteLogo(Company $company)`

```php
public function deleteLogo(Company $company)
{
    if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
        Storage::disk('public')->delete($company->logo_path);
    }

    $company->update(['logo_path' => null]);

    return response()->json([
        'success' => true,
        'message' => 'Logo berhasil dihapus',
    ]);
}
```

## Frontend (Companies/Index.vue)

### `logoForm` — Inertia form for upload

```javascript
const logoForm = useForm({
    logo: null, // single File object
});
```

### Upload handler

```javascript
const uploadLogo = () => {
    if (!editingCompany.value || !logoForm.logo) return;

    logoUploading.value = true;
    logoForm.post(`/companies/${editingCompany.value.id}/logo`, {
        onSuccess: () => {
            logoUploading.value = false;
            logoForm.reset();
        },
        onError: () => {
            logoUploading.value = false;
        },
    });
};
```

### Delete handler (direct fetch — Inertia has no `.delete()` for this case)

```javascript
const deleteLogo = () => {
    if (!editingCompany.value) return;

    if (!confirm('Hapus logo perusahaan ini?')) return;

    logoUploading.value = true;
    const url = `/companies/${editingCompany.value.id}/logo`;
    fetch(url, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'Accept': 'application/json',
        },
    })
    .then(res => res.json())
    .then(() => {
        logoUploading.value = false;
        // Inertia page will re-fetch company data; logo preview updates automatically
    })
    .catch(() => {
        logoUploading.value = false;
    });
};
```

### `getLogoUrl` helper

```javascript
const getLogoUrl = (company) => {
    if (!company.logo_path) return null;
    if (company.logo_path.startsWith('http') || company.logo_path.startsWith('/storage')) {
        return company.logo_path;
    }
    return `/storage/${company.logo_path}`;
};
```

### Template snippet (inside edit modal)

```html
<!-- Logo Preview -->
<div class="relative w-24 h-24 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
    <template v-if="getLogoUrl(editingCompany)">
        <img :src="getLogoUrl(editingCompany)" :alt="editingCompany.name + ' logo'" class="w-full h-full object-cover" />
    </template>
    <template v-else>
        <div class="w-full h-full rounded bg-slate-900 text-white flex flex-col items-center justify-center font-black">
            <span class="text-lg tracking-tighter">{{ editingCompany.code }}</span>
            <span class="text-[9px] text-sky-400 font-bold uppercase">{{ editingCompany.type }}</span>
        </div>
    </template>
</div>

<!-- File input (hidden trigger) -->
<input
    type="file"
    @change="logoForm.logo = $event.target.files[0]"
    accept="image/jpeg,image/png,image/svg+xml"
    class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs hidden" />

<!-- Upload button -->
<button
    type="button"
    @click="uploadLogo"
    :disabled="logoUploading || !logoForm.logo"
    class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-xs font-semibold transition-colors">
    <Upload class="w-3.5 h-3.5" />
    <span>Upload Logo</span>
</button>

<!-- Delete button (only shows when logo exists) -->
<template v-if="editingCompany.logo_path">
    <button
        type="button"
        @click="deleteLogo"
        :disabled="logoUploading"
        class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:bg-rose-400 text-white text-xs font-semibold transition-colors">
        <Trash2 class="w-3.5 h-3.5" />
        <span>Hapus</span>
    </button>
</template>
```

## Pitfalls & Gotchas

1. **Naming matters: `{CODE}.{ext}`** — Always build the filename from
   `$company->code` + original extension. `store()` generates a random hash that
   makes overwrite unpredictable; `storeAs('company_logos', '{code}.{ext}')`
   guarantees re-upload overwrites the same file.

2. **`$request->hasFile('logo')` IS TRUE** — unlike nested `attachments[]`,
   a top-level file passes `hasFile`. But always gate inside the same `if`
   block that also does the delete-of-old-logo, so a re-upload without a file
   doesn't leave a stale logo_path.

3. **Browser cache after Vite build** — A `Method Not Allowed` on a route that
   exists in `route:list` usually means the browser is running the previous
   build's JS bundle. User must hard refresh (`Ctrl+Shift-R` / `Cmd+Shift-R`)
   or disable cache in DevTools. Build alone does not invalidate client cache.

4. **DELETE endpoint needs direct `fetch()`** — Inertia's `useForm` has no
   `.delete()` helper for company logo removal. Use the native `fetch()` pattern
   with CSRF token as shown above.

5. **URL resolution must handle both absolute and relative paths** —
   `getLogoUrl` checks if the stored path already starts with `http` or `/storage`
   before prepending `/storage/`. This works for both newly-uploaded logos and
   records that already had a full path.

6. **Delete must remove the physical file AND clear the DB path** — the
   controller does both `Storage::delete()` and `$company->update(['logo_path' =>
   null])`. Omitting either leaves an orphan file or a broken preview.

## Related

- `laravel-inertia-vue-crud` — overall CRUD patterns, attachment uploads
- `printable-business-documents` — A4 print layout, table column-width rules
