<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

/**
 * RequireOpenApiEnumClassStringRule の fixture 用 enum でないクラス。class-string 参照先として違反になることを再現する。
 */
final class FixtureOpenApiNonEnumVocabulary
{
    public const string Standard = 'standard';
}
