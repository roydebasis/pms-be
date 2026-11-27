<?php

namespace Tests\Feature\Fixtures;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Context;

class CaptureContextJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public static ?int $organizationId = null;

    public function handle(): void
    {
        $value = Context::getHidden('active_organization_id');

        self::$organizationId = $value === null ? null : (int) $value;
    }
}
