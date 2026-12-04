<?php

declare(strict_types=1);

namespace App\Services\Pac\Contracts;

use App\Data\Pac\PacCancelRequest;
use App\Data\Pac\PacCancelResult;
use App\Data\Pac\PacStampRequest;
use App\Data\Pac\PacStampResult;
use App\Data\Pac\PacStatus;

interface PacServiceInterface
{
    public function stamp(PacStampRequest $request): PacStampResult;

    public function recoverStamped(PacStampRequest $request): PacStampResult;

    public function cancel(PacCancelRequest $request): PacCancelResult;

    public function queryStatus(string $uuid): PacStatus;
}
