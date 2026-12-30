<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiEnumClassStringRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiEnumClassStringRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiEnumClassStringRule>
 */
final class RequireOpenApiEnumClassStringRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiEnumClassStringRule(self::createReflectionProvider());
    }

    public function test_enumでないクラスのclass_string参照と文字列リテラルを検知する(): void
    {
        $nonEnumClass = 'Tests\\Unit\\PHPStan\\data\\app\\Services\\FixtureOpenApiNonEnumVocabulary';
        $nonEnumMessage = 'OpenApi\Attributes\Schema の enum の class-string 参照先('.$nonEnumClass
            .')は enum である必要があります。enum でないクラスは参照できないため、enum 定義を参照してください。';
        $literalMessage = 'OpenApi\Attributes\Property の enum には BackedEnum を参照する形式を指定してください。'
            .'`SomeEnum::class` または `[SomeEnum::Case->value]` の形式を使用し、文字列リテラルや変数は使わないでください。';
        $literalSchemaMessage = 'OpenApi\Attributes\Schema の enum には BackedEnum を参照する形式を指定してください。'
            .'`SomeEnum::class` または `[SomeEnum::Case->value]` の形式を使用し、文字列リテラルや変数は使わないでください。';

        $this->analyse([
            __DIR__.'/data/app/Services/FixtureOpenApiEnumClassString.php',
        ], [
            [$nonEnumMessage, 30],
            [$literalMessage, 46],
            [$literalMessage, 54],
            [$literalSchemaMessage, 62],
        ]);
    }
}
