<?php

namespace App\Models;

use App\Support\Transliteration;
use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'address', 'phone', 'email'])]
class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use HasFactory;

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Store institution email addresses in lowercase.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : Str::lower(trim($value)),
            set: fn (?string $value): ?string => $value === null ? null : Str::lower(trim($value)),
        );
    }

    /**
     * Store institution text in canonical Latin script and display per locale.
     *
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
