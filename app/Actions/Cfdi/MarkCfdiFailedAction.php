<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Enums\CfdiStatus;
use App\Models\Cfdi;
use Illuminate\Support\Facades\DB;

final readonly class MarkCfdiFailedAction
{
    public function execute(Cfdi $cfdi, string $errorMessage): void
    {
        DB::transaction(function () use ($cfdi, $errorMessage): void {
            $cfdi->update([
                'status' => CfdiStatus::Failed,
                'error_message' => $errorMessage,
            ]);
        });
    }
}
