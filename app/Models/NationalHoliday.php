<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NationalHoliday extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'name',
        'type',
        'is_joint_leave',
        'year',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'is_joint_leave' => 'boolean',
        'year' => 'integer',
    ];

    public function scopeForYear($query, int $year)
    {
        return $query->where('year', $year);
    }

    public function scopeOnDate($query, string $date)
    {
        return $query->where('date', $date);
    }

    public function scopeIsHoliday($query)
    {
        return $query->whereIn('type', ['national', 'religious', 'joint_leave']);
    }

    public static function isHoliday(string $date): bool
    {
        return static::where('date', $date)->exists();
    }

    public static function getHolidayDates(int $year): array
    {
        return static::forYear($year)->pluck('date')->map(fn ($d) => $d->format('Y-m-d'))->toArray();
    }
}