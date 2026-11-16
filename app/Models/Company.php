<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Company extends Model
{
    /** Expose an absolute logo URL so the browser never has to guess the base path. */
    protected $appends = ['logo_url'];

    protected $fillable = [
        'code',
        'name',
        'type',
        'address',
        'phone',
        'email',
        'npwp',
        'logo_path',
        'default_receiver_name',
        'default_receiver_title',
    ];

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        $disk = Storage::disk('public');
        $url = $disk->url($this->logo_path);

        // Cache-bust: the filename is stable ({CODE}.{ext}), so browsers would
        // otherwise keep showing the previous image after a re-upload.
        if ($disk->exists($this->logo_path)) {
            $url .= '?v='.$disk->lastModified($this->logo_path);
        }

        return $url;
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(InvoiceReceipt::class);
    }
}
