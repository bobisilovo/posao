<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\GeoDistance;
use App\Support\Transliteration;
use Database\Factories\WorkSiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['institution_id', 'name', 'address', 'latitude', 'longitude', 'radius_meters', 'is_active'])]
class WorkSite extends Model
{
    /** @use HasFactory<WorkSiteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
            'institution_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<WorkSession, $this>
     */
    public function workSessions(): HasMany
    {
        return $this->hasMany(WorkSession::class);
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function distanceMetersFrom(float $latitude, float $longitude): ?float
    {
        if (! $this->hasLocation()) {
            return null;
        }

        return GeoDistance::meters(
            (float) $this->latitude,
            (float) $this->longitude,
            $latitude,
            $longitude,
        );
    }

    /**
     * Limit sites to records the actor is allowed to see or manage.
     *
     * @param  Builder<WorkSite>  $query
     * @return Builder<WorkSite>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return $query;
        }

        if (! $actor->role->isStaff() || $actor->institution_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('institution_id', $actor->institution_id);
    }

    /**
     * @param  Builder<WorkSite>  $query
     * @return Builder<WorkSite>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function displayName(): string
    {
        return Transliteration::forLocale($this->name);
    }

    /**
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): string => Transliteration::toLatin($value),
            set: fn (string $value): string => Transliteration::toLatin($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function address(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Transliteration::canonical($value),
            set: fn (?string $value): ?string => Transliteration::canonical($value),
        );
    }
}
