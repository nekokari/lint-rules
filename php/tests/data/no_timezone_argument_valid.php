<?php

declare(strict_types=1);

use Carbon\Carbon;

Carbon::parse('2026-01-01 00:00:00');
Carbon::parse('2026-01-01 00:00:00')->shiftTimezone('UTC');
Carbon::parse(time: '2026-01-01 00:00:00');
$parse = Carbon::parse(...);
new Carbon('2026-01-01 00:00:00');
new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('UTC'));
Carbon::createFromFormat('Y-m-d', '2026-01-01', 'UTC');
