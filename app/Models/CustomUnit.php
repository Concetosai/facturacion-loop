<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CustomUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;
use Override;

#[Fillable([
    'code',
    'name',
])]
final class CustomUnit extends Model
{
    /** @use HasFactory<CustomUnitFactory> */
    use HasFactory;

    use Searchable;

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $primaryKey = 'code';

    #[Override]
    protected $keyType = 'string';

    /**
     * @return HasMany<TariffClassification, $this>
     */
    public function tariffClassifications(): HasMany
    {
        return $this->hasMany(TariffClassification::class, 'custom_unit_code', 'code');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->code,
            'code' => $this->code,
            'name' => $this->name ?? '',
        ];
    }

    public function getScoutKey(): string
    {
        return $this->code;
    }

    public function getScoutKeyName(): string
    {
        return 'code';
    }
}
