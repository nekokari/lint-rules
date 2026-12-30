<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\New_;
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
final readonly class RestrictFrontViewableConditionRule implements Rule
{
    /**
     * @param list<string> $allowedHttpDirs
     * @param list<string> $testPaths
     * @param list<string> $fixtureDataPaths
     */
    public function __construct(
        private string $conditionClass = 'App\\Services\\FrontViewable\\FrontViewableCondition',
        private array $allowedHttpDirs = ['/app/Http/'],
        private string $allowedInteractorSuffix = 'Interactor.php',
        private array $testPaths = ['/tests/'],
        private array $fixtureDataPaths = ['tests/Unit/PHPStan/data', 'php/tests/data'],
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
        $isHttp = $this->isHttpFile($file);
        $isInteractor = $this->allowedInteractorSuffix !== ''
            && str_ends_with($file, $this->allowedInteractorSuffix);
        $isTests = $this->isAllowedTestFile($file);
        $shortConditionName = $this->shortConditionName();
        $conditionFileSuffix = $shortConditionName.'.php';
        $isConditionItself = str_ends_with($file, $conditionFileSuffix);
        $isAllowedFile = $isHttp || $isInteractor || $isTests || $isConditionItself;
        if ($isAllowedFile) {
            return [];
        }

        $isCurrentCall = false;
        $isNew = false;
        if ($node instanceof StaticCall && $node->class instanceof Name && $node->name instanceof Identifier) {
            $resolvedClass = $scope->resolveName($node->class);
            $isConditionClass = $resolvedClass === $this->conditionClass;
            $methodName = $node->name->toLowerString();
            $isCurrentMethod = $methodName === 'current';
            $isCurrentCall = $isConditionClass && $isCurrentMethod;
        }
        if ($node instanceof New_ && $node->class instanceof Name) {
            $resolvedClass = $scope->resolveName($node->class);
            $isNew = $resolvedClass === $this->conditionClass;
        }
        if (! $isCurrentCall && ! $isNew) {
            return [];
        }

        $line = $node->getStartLine();
        $message = sprintf(
            '%s はここで生成できません。公開条件はリクエスト密接箇所'
                .'(FormRequest・Controller・Interactor)でのみ生成し、Service や Repository には生成済みの値を渡してください。',
            $shortConditionName,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('restrictFrontViewableCondition.generation')
                ->file($file)
                ->line($line)
                ->build(),
        ];
    }

    private function isHttpFile(string $file): bool
    {
        foreach ($this->allowedHttpDirs as $dir) {
            $matches = str_contains($file, $dir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isAllowedTestFile(string $file): bool
    {
        $inTests = false;
        foreach ($this->testPaths as $testPath) {
            $matches = str_contains($file, $testPath);
            if ($matches) {
                $inTests = true;
                break;
            }
        }
        if (! $inTests) {
            return false;
        }

        foreach ($this->fixtureDataPaths as $fixtureDataPath) {
            $isFixture = str_contains($file, $fixtureDataPath);
            if ($isFixture) {
                return false;
            }
        }

        return true;
    }

    private function shortConditionName(): string
    {
        $lastSeparator = strrpos($this->conditionClass, '\\');
        if ($lastSeparator === false) {
            return $this->conditionClass;
        }

        return substr($this->conditionClass, $lastSeparator + 1);
    }
}
