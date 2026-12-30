<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class NoDynamicMethodCallRule implements Rule
{
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $isDynamicMethodCall = ($node instanceof MethodCall || $node instanceof NullsafeMethodCall)
            && ! $node->name instanceof Identifier;
        if ($isDynamicMethodCall) {
            $message = '動的メソッド呼び出し($obj->{$method}() / $obj?->{$method}())は禁止されています。静的なメソッド呼び出しに書き換えてください';

            return [
                RuleErrorBuilder::message($message)
                    ->identifier('methodCall.dynamicForbidden')
                    ->build(),
            ];
        }

        if ($node instanceof StaticCall && ! $node->name instanceof Identifier) {
            $message = '動的静的メソッド呼び出し(Foo::{$method}())は禁止されています。静的なメソッド呼び出しに書き換えてください';

            return [
                RuleErrorBuilder::message($message)
                    ->identifier('staticCall.dynamicForbidden')
                    ->build(),
            ];
        }

        return [];
    }
}
