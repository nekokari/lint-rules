<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<MethodCall>
 */
final readonly class NoDateTimePublishedAtRule implements Rule
{
    private const string TARGET_METHOD = 'dateTime';

    public function __construct(
        private string $targetField = 'published_at',
    ) {}

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $isDateTimeMethod = $node->name instanceof Identifier
            && $node->name->toString() === self::TARGET_METHOD;
        if (! $isDateTimeMethod) {
            return [];
        }

        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $nameArg = $this->findNameArgument($node);
        if (! $nameArg instanceof Arg) {
            return [];
        }

        $argValue = $nameArg->value;
        $isPublishedAt = $argValue instanceof String_
            && $argValue->value === $this->targetField;
        if (! $isPublishedAt) {
            return [];
        }

        $line = $node->getStartLine();
        $message = sprintf(
            '%s に %s() は使用禁止です。'
                .'公開状態として Projection::published(\'%s\', ...) / '
                .'RecordView::published(\'%s\') を使用してください。',
            $this->targetField,
            self::TARGET_METHOD,
            $this->targetField,
            $this->targetField,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('adminCrud.noDateTimePublishedAt')
                ->line($line)
                ->build(),
        ];
    }

    private function findNameArgument(MethodCall $node): ?Arg
    {
        $args = $node->getArgs();
        foreach ($args as $arg) {
            $argName = $arg->name?->toString();
            if ($argName === 'name') {
                return $arg;
            }
        }

        $firstArg = $args[0] ?? null;
        if (! $firstArg instanceof Arg || $firstArg->name instanceof Identifier) {
            return null;
        }

        return $firstArg;
    }
}
