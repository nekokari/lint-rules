<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Attribute>
 */
final readonly class RequireOpenApiOperationIdRule implements Rule
{
    /**
     * @var list<string>
     */
    private const array OPERATION_ATTRIBUTES = [
        'OpenApi\\Attributes\\Get',
        'OpenApi\\Attributes\\Post',
        'OpenApi\\Attributes\\Put',
        'OpenApi\\Attributes\\Delete',
        'OpenApi\\Attributes\\Patch',
        'OpenApi\\Attributes\\Head',
        'OpenApi\\Attributes\\Options',
        'OpenApi\\Attributes\\Trace',
    ];

    private const string OPERATION_ID_PATTERN = '/^[a-z][A-Za-z0-9]*$/';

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

        $operationId = $this->extractOperationId($node->args);
        $line = $node->getStartLine();
        if ($operationId === null) {
            $message = sprintf(
                '%s に operationId がありません。operationId はクライアント生成時の関数名・型名になるため、'
                    .'camelCase の意味ある名前(例: getUser, listUsers)を必ず指定してください。',
                $className,
            );

            return [
                RuleErrorBuilder::message($message)
                    ->identifier('openApi.operationIdMissing')
                    ->line($line)
                    ->build(),
            ];
        }

        $isCamelCase = preg_match(self::OPERATION_ID_PATTERN, $operationId) === 1;
        if (! $isCamelCase) {
            $message = sprintf(
                '%s の operationId "%s" が camelCase ではありません。クライアント生成時の関数名・型名に使われるため、'
                    .'先頭小文字の英数字のみで指定してください(例: getUser, listUsers)。',
                $className,
                $operationId,
            );

            return [
                RuleErrorBuilder::message($message)
                    ->identifier('openApi.operationIdNotCamelCase')
                    ->line($line)
                    ->build(),
            ];
        }

        return [];
    }

    /**
     * @param list<Arg> $args
     */
    private function extractOperationId(array $args): ?string
    {
        foreach ($args as $arg) {
            $name = $arg->name?->toString();
            if ($name !== 'operationId') {
                continue;
            }
            $value = $arg->value;
            if (! $value instanceof String_) {
                return null;
            }

            return $value->value;
        }

        return null;
    }
}
