<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Expr>
 */
final readonly class DisallowConfigFunctionReadRule implements Rule
{
    private const string CONFIG_FACADE_CLASS = 'Illuminate\\Support\\Facades\\Config';

    /**
     * @param list<string> $excludedPaths
     */
    public function __construct(
        private array $excludedPaths = ['/tests/', '/config/', '/routes/'],
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isExcluded = $this->isExcludedFile($file);
        if ($isExcluded) {
            return [];
        }

        $line = $node->getStartLine();

        $isConfigFunctionRead = $this->isConfigFunctionRead($node);
        if ($isConfigFunctionRead) {
            $error = $this->buildError($line);

            return [$error];
        }

        $isConfigMethodGet = $this->isConfigMethodGet($node);
        if ($isConfigMethodGet) {
            $error = $this->buildError($line);

            return [$error];
        }

        $isConfigFacadeGet = $this->isConfigFacadeGet($node, $scope);
        if ($isConfigFacadeGet) {
            $error = $this->buildError($line);

            return [$error];
        }

        return [];
    }

    private function isExcludedFile(string $file): bool
    {
        foreach ($this->excludedPaths as $directory) {
            $contains = str_contains($file, $directory);
            if ($contains) {
                return true;
            }
        }

        return false;
    }

    private function isConfigFunctionRead(Node $node): bool
    {
        if (! $node instanceof FuncCall) {
            return false;
        }

        if (! $node->name instanceof Name) {
            return false;
        }

        $functionName = $node->name->toString();
        if ($functionName !== 'config') {
            return false;
        }

        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return false;
        }

        $args = $node->getArgs();
        $argCount = count($args);

        if ($argCount === 0) {
            return false;
        }

        return $argCount !== 1 || ! $args[0]->value instanceof Array_;
    }

    private function isConfigMethodGet(Node $node): bool
    {
        if (! $node instanceof MethodCall) {
            return false;
        }

        if (! $node->var instanceof FuncCall) {
            return false;
        }

        $funcCall = $node->var;
        if (! $funcCall->name instanceof Name) {
            return false;
        }

        $functionName = $funcCall->name->toString();
        if ($functionName !== 'config') {
            return false;
        }

        $isFirstClassCallable = $funcCall->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return false;
        }

        $funcCallArgs = $funcCall->getArgs();
        if ($funcCallArgs !== []) {
            return false;
        }

        if (! $node->name instanceof Identifier) {
            return false;
        }

        $methodName = $node->name->toString();

        return $methodName === 'get';
    }

    private function isConfigFacadeGet(Node $node, Scope $scope): bool
    {
        if (! $node instanceof StaticCall) {
            return false;
        }

        if (! $node->class instanceof Name || ! $node->name instanceof Identifier) {
            return false;
        }

        $className = $scope->resolveName($node->class);
        if ($className !== self::CONFIG_FACADE_CLASS) {
            return false;
        }

        $methodName = $node->name->toString();

        return $methodName === 'get';
    }

    private function buildError(int $line): IdentifierRuleError
    {
        $message = 'config() / Config::get() による読み取りは禁止されています。'
            .'Config::string() / integer() / boolean() / float() / array() / collection() を使用してください。';

        return RuleErrorBuilder::message($message)
            ->identifier('config.disallowRead')
            ->line($line)
            ->build();
    }
}
