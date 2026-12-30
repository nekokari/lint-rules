<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<StaticCall>
 */
final readonly class RequireNotNullTimestampsInMigrationRule implements Rule
{
    private const string SCHEMA_FACADE_CLASS = 'Illuminate\\Support\\Facades\\Schema';

    private const string IDENTIFIER = 'migration.requireNotNullTimestamps';

    /**
     * @var list<string>
     */
    private array $requiredLines;

    /**
     * @param list<string> $migrationPaths
     * @param list<string> $requiredLines
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
        private string $minTargetDate = '2026_12_04',
        array $requiredLines = [
            '$table->timestamp(\'created_at\')->nullable(false)->comment(\'作成日時\');',
            '$table->timestamp(\'updated_at\')->nullable(false)->comment(\'更新日時\');',
        ],
    ) {
        $uniqueLines = array_unique($requiredLines);
        $this->requiredLines = array_values($uniqueLines);
    }

    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $isTargetMigration = $this->isTargetMigration($scope);
        if (! $isTargetMigration) {
            return [];
        }

        $isSchemaCreate = $this->isSchemaCreateCall($node, $scope);
        if (! $isSchemaCreate) {
            return [];
        }

        $file = $scope->getFile();
        $contents = file_get_contents($file);
        if ($contents === false) {
            return [];
        }

        $callbackText = $this->extractCallbackText($node, $contents);
        $codeText = $this->stripComments($callbackText);
        $hasAllowedBlock = $this->hasAllowedBlock($codeText);
        if ($hasAllowedBlock) {
            return [];
        }

        $message = $this->buildMessage();
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier(self::IDENTIFIER)
                ->line($line)
                ->build(),
        ];
    }

    private function extractCallbackText(StaticCall $node, string $contents): string
    {
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return '';
        }

        foreach ($node->getArgs() as $arg) {
            $value = $arg->value;
            $isCallback = $value instanceof Closure || $value instanceof ArrowFunction;
            if (! $isCallback) {
                continue;
            }

            $start = $value->getStartFilePos();
            $length = $value->getEndFilePos() - $start + 1;

            return substr($contents, $start, $length);
        }

        return '';
    }

    private function stripComments(string $text): string
    {
        $tokens = token_get_all('<?php '.$text);
        $stripped = '';
        foreach ($tokens as $token) {
            $isStringToken = is_string($token);
            if ($isStringToken) {
                $stripped .= $token;

                continue;
            }

            $tokenId = $token[0];
            $isComment = $tokenId === T_COMMENT || $tokenId === T_DOC_COMMENT;
            if ($isComment) {
                $comment = (string) preg_replace('/[^\r\n]/', ' ', $token[1]);
                $stripped .= $comment;

                continue;
            }

            $stripped .= $token[1];
        }

        return $stripped;
    }

    private function hasAllowedBlock(string $codeText): bool
    {
        $requiredCount = count($this->requiredLines);
        if ($requiredCount === 0) {
            return true;
        }

        $rawLines = explode("\n", $codeText);
        $lines = [];
        foreach ($rawLines as $rawLine) {
            $lines[] = trim($rawLine);
        }

        $lastIndex = count($lines) - 1;
        foreach ($lines as $index => $line) {
            if ($line !== $this->requiredLines[0]) {
                continue;
            }

            $allMatch = true;
            for ($offset = 1; $offset < $requiredCount; $offset++) {
                $candidateLine = $lines[$index + $offset] ?? null;
                if ($candidateLine !== $this->requiredLines[$offset]) {
                    $allMatch = false;
                    break;
                }
            }
            if (! $allMatch) {
                continue;
            }

            $hasBlankLineBefore = $index > 0 && $lines[$index - 1] === '';
            if (! $hasBlankLineBefore) {
                continue;
            }

            $nextIndex = $index + $requiredCount;
            $nextLine = $lines[$nextIndex] ?? null;
            $hasBlankLineAfter = $nextLine === '';
            $isCallbackEnd = $nextIndex === $lastIndex && $nextLine === '}';
            if ($hasBlankLineAfter || $isCallbackEnd) {
                return true;
            }
        }

        return false;
    }

    private function isTargetMigration(Scope $scope): bool
    {
        $file = $scope->getFile();
        $isMigration = false;
        foreach ($this->migrationPaths as $migrationPath) {
            $matches = str_contains($file, $migrationPath);
            if ($matches) {
                $isMigration = true;
                break;
            }
        }
        if (! $isMigration) {
            return false;
        }

        $fileName = basename($file);
        $hasDatePrefix = preg_match('/^\d{4}_\d{2}_\d{2}_/', $fileName) === 1;
        if (! $hasDatePrefix) {
            return false;
        }

        $datePrefix = substr($fileName, 0, 10);

        return $datePrefix >= $this->minTargetDate;
    }

    private function isSchemaCreateCall(StaticCall $node, Scope $scope): bool
    {
        if (! $node->name instanceof Identifier) {
            return false;
        }

        $methodName = $node->name->toString();
        if ($methodName !== 'create') {
            return false;
        }

        if (! $node->class instanceof Name) {
            return false;
        }

        $className = $scope->resolveName($node->class);

        return $className === self::SCHEMA_FACADE_CLASS;
    }

    private function buildMessage(): string
    {
        $indentedLines = [];
        foreach ($this->requiredLines as $requiredLine) {
            $indentedLines[] = '            '.$requiredLine;
        }
        $allowedExample = "\n\n".implode("\n", $indentedLines)."\n\n";

        return 'マイグレーションの created_at と updated_at は直前の空行と直後の空行または callback の末尾で区切られた次の許可形で記述すること。'
            .$allowedExample;
    }
}
