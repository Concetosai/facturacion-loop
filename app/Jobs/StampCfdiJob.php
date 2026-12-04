<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Cfdi\MarkCfdiFailedAction;
use App\Actions\Cfdi\StampCfdiAction;
use App\Models\Cfdi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

#[Backoff(30)]
#[Tries(3)]
final class StampCfdiJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Cfdi $cfdi,
    ) {}

    public function handle(StampCfdiAction $action): void
    {
        $action->execute($this->cfdi);
    }

    public function failed(Throwable $e): void
    {
        resolve(MarkCfdiFailedAction::class)->execute($this->cfdi, $e->getMessage());
    }
}
