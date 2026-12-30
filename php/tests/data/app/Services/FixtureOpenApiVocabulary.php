<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

/**
 * RequireOpenApiEnumClassStringRule の fixture 用 enum。PSR-4 で ReflectionProvider から解決できるように独立ファイルにする。
 */
enum FixtureOpenApiVocabulary: string
{
    case Standard = 'standard';
    case Extended = 'extended';
}
