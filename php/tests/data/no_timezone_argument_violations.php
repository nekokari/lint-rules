<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon as SupportCarbon;

Carbon::parse('2026-01-01 00:00:00', 'UTC');
Carbon::parse(time: '2026-01-01 00:00:00', timezone: 'UTC');
new Carbon('2026-01-01 00:00:00', 'UTC');
new Carbon(timezone: 'UTC');
CarbonImmutable::parse('2026-01-01 00:00:00', 'UTC');
SupportCarbon::parse('2026-01-01 00:00:00', 'UTC');
