<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Attribute>
 */
final readonly class RequireOpenApiRequestBodyRule implements Rule
{
    /**
     * @var list<string>
     */
    private const array OPERATION_ATTRIBUTES = [
        'OpenApi\\Attributes\\Post',
        'OpenApi\\Attributes\\Put',
        'OpenApi\\Attributes\\Patch',
    ];

    public function __construct(
        private string $dummyRequestBodyClass = 'App\\Documentation\\OpenApi\\Request\\DummyJsonRequestBody',
        private string $emptyRequestBodyClass = 'App\\Documentation\\OpenApi\\Request\\EmptyJsonRequestBody',
    ) {}

    public function getNodeType(): string
    {
        return Attribute::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $className = $scope->resolveName($node->name);
        $isOperation = in_array($className, self::OPERATION_ATTRIBUTES, true);
        if (! $isOperation) {
            return [];
        }

        $hasRequestBody = $this->hasRequestBodyArgument($node->args);
        if ($hasRequestBody) {
            return [];
        }

        $line = $node->getStartLine();
        $message = sprintf(
            '%s に requestBody がありません。リクエストボディの契約を new OA\RequestBody(...) で必ず指定してください。'
                .'body を受け付けない操作は、通常 API は %s、'
                .'管理 API は %s を指定してください。',
            $className,
            $this->dummyRequestBodyClass,
            $this->emptyRequestBodyClass,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('openApi.requestBodyMissing')
                ->line($line)
                ->build(),
        ];
    }

    /**
     * @param list<Arg> $args
     */
    private function hasRequestBodyArgument(array $args): bool
    {
        foreach ($args as $arg) {
            $name = $arg->name?->toString();
            if ($name === 'requestBody') {
                return true;
            }
        }

        return false;
    }
}
