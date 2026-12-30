<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\Encapsed;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<MethodCall>
 */
final readonly class NoHardcodedUrlInTestRule implements Rule
{
    /**
     * @param list<string> $testPaths
     * @param list<string> $targetMethods
     */
    public function __construct(
        private array $testPaths = ['/tests/'],
        private array $targetMethods = [
            'getJson',
            'postJson',
            'putJson',
            'patchJson',
            'deleteJson',
        ],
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
        $isTargetMethodCall = $this->isTargetMethodCall($node);
        if (! $isTargetMethodCall) {
            return [];
        }

        $file = $scope->getFile();
        $isTest = $this->isTestFile($file);
        if (! $isTest) {
            return [];
        }

        $firstArg = $this->firstArgument($node);
        if (! $firstArg instanceof Arg) {
            return [];
        }

        $isHardcodedUrl = $firstArg->value instanceof String_ || $firstArg->value instanceof Encapsed;
        if (! $isHardcodedUrl) {
            return [];
        }

        $line = $node->getStartLine();
        $message = 'テストで HTTP リクエストの URL に文字列リテラルを直接指定することは禁止されています。'
            .'route() ヘルパーを使用してください（例: $this->getJson(route(\'api.v1.foo.index\'))）。';

        return [
            RuleErrorBuilder::message($message)
                ->identifier('testing.noHardcodedUrl')
                ->line($line)
                ->build(),
        ];
    }

    private function isTestFile(string $file): bool
    {
        foreach ($this->testPaths as $testPath) {
            $matches = str_contains($file, $testPath);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isTargetMethodCall(MethodCall $node): bool
    {
        if (! $node->name instanceof Identifier) {
            return false;
        }

        $methodName = $node->name->toString();

        return in_array($methodName, $this->targetMethods, true);
    }

    private function firstArgument(MethodCall $node): ?Arg
    {
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return null;
        }

        $args = $node->getArgs();
        if ($args === []) {
            return null;
        }

        return $args[0];
    }
}
