<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TariffClassificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;
use Override;

#[Fillable([
    'code',
    'name',
    'custom_unit_code',
])]
final class TariffClassification extends Model
{
    /** @use HasFactory<TariffClassificationFactory> */
    use HasFactory;

    use Searchable;

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $primaryKey = 'code';

    #[Override]
    protected $keyType = 'string';

    /**
     * @return BelongsTo<CustomUnit, $this>
     */
    public function customUnit(): BelongsTo
    {
        return $this->belongsTo(CustomUnit::class, 'custom_unit_code', 'code');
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
            'custom_unit_code' => $this->custom_unit_code ?? '',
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
