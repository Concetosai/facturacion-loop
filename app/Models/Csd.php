<?php

declare(strict_types=1);

namespace App\Models;

use App\Builders\CsdBuilder;
use App\Enums\CsdStatus;
use Database\Factories\CsdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property CsdStatus $status
 */
#[UseEloquentBuilder(CsdBuilder::class)]
#[Fillable([
    'no_certificado',
    'rfc',
    'fecha_inicio',
    'fecha_fin',
    'status',
    'key_path',
    'passphrase_encrypted',
    'cer_path',
])]
final class Csd extends Model
{
    /** @use HasFactory<CsdFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'status' => CsdStatus::class,
            'passphrase_encrypted' => 'encrypted',
        ];
    }
}
