<?php

namespace App\Models;

use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * One imported biodata form. `owner` is null for the fictional samples, which everyone may read.
 */
class Biodata extends Model
{
    use HasUlids;

    protected $table = 'biodata';

    protected $fillable = ['owner', 'source', 'original_name', 'data', 'photo_path', 'expires_at'];

    protected function casts(): array
    {
        // Health details are encrypted at rest.
        return ['data' => 'encrypted:array', 'expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleted(function (Biodata $biodata) {
            if ($biodata->photo_path) {
                Storage::disk('local')->delete($biodata->photo_path);
            }
        });
    }

    public function scopeVisibleTo(Builder $query, Visitor $visitor): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('owner')->orWhere('owner', $visitor->owner))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isSample(): bool
    {
        return $this->owner === null;
    }
}
