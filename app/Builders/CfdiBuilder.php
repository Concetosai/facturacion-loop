<?php

declare(strict_types=1);

namespace App\Builders;

use App\Enums\CfdiStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModelClass of \App\Models\Cfdi
 *
 * @extends Builder<TModelClass>
 */
final class CfdiBuilder extends Builder
{
    public function whereDraft(): static
    {
        return $this->where('status', CfdiStatus::Draft);
    }

    public function wherePending(): static
    {
        return $this->where('status', CfdiStatus::Pending);
    }

    public function whereStamped(): static
    {
        return $this->where('status', CfdiStatus::Stamped);
    }

    public function whereFailed(): static
    {
        return $this->where('status', CfdiStatus::Failed);
    }
}
