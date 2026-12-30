<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final class NoPsr4NamespaceMismatchRule implements Rule
{
    /**
     * @var array<string, array{root: string, map: array<string, string>}|null>
     */
    private array $psr4ConfigCache = [];

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Namespace_) {
            $name = $node->name;
            if (! $name instanceof Name) {
                return [];
            }
            $namespace = $name->toString();

            return $this->checkNamespace($namespace, $node, $scope);
        }
        $isNamedClassLike = $node instanceof ClassLike;
        if (! $isNamedClassLike) {
            return [];
        }
        // 無名クラスは構文名を付与されるため除外する。
        $isAnonymous = $node instanceof Class_ && $node->isAnonymous();
        $name = $node->name;
        if ($isAnonymous || $name === null) {
            return [];
        }
        $className = $name->toString();
        $line = $node->getStartLine();

        return $this->checkFilename($className, $line, $scope);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkNamespace(string $namespace, Namespace_ $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $fileDir = dirname($file);
        $config = $this->psr4Config($fileDir);
        if ($config === null) {
            return [];
        }
        $matched = $this->matchPrefix($namespace, $config['map']);
        if ($matched === null) {
            $message = sprintf(
                '名前空間 %s は composer.json の PSR-4 マップに属していません。配置先ディレクトリとマップを見直してください。',
                $namespace,
            );
            $line = $node->getStartLine();

            return [$this->buildError($message, 'psr4.namespaceUnmapped', $line)];
        }
        [$prefix, $directory] = $matched;
        $isRootNamespace = $namespace === $prefix;
        $offset = strlen($prefix) + 1;
        $remainder = $isRootNamespace ? '' : substr($namespace, $offset);
        $directoryWithoutSlash = rtrim($directory, '/');
        $normalizedRemainder = str_replace('\\', '/', $remainder);
        $expectedRelative = $isRootNamespace
            ? $directoryWithoutSlash
            : $directoryWithoutSlash.'/'.$normalizedRemainder;
        $composerRoot = $config['root'];
        $expectedPath = $composerRoot.'/'.$expectedRelative;
        $expected = $this->normalizeDir($expectedPath);
        $actual = $this->normalizeDir($fileDir);
        $isConsistent = $expected === $actual;
        if (! $isConsistent) {
            $message = sprintf(
                '名前空間 %s は PSR-4 の配置と一致しません。%s 配下に配置してください。',
                $namespace,
                $expectedRelative,
            );
            $line = $node->getStartLine();

            return [$this->buildError($message, 'psr4.namespaceMismatch', $line)];
        }

        return [];
    }

    /**
     * @param array<string, string> $map
     * @return array{string, string}|null
     */
    private function matchPrefix(string $namespace, array $map): ?array
    {
        foreach ($map as $prefix => $directory) {
            $isExact = $namespace === $prefix;
            $prefixWithSeparator = $prefix.'\\';
            $isPrefixed = str_starts_with($namespace, $prefixWithSeparator);
            $isMatch = $isExact || $isPrefixed;
            if ($isMatch) {
                return [$prefix, $directory];
            }
        }

        return null;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkFilename(string $className, int $line, Scope $scope): array
    {
        $file = $scope->getFile();
        $fileName = basename($file, '.php');
        $isConsistent = $className === $fileName;
        if ($isConsistent) {
            return [];
        }
        $message = sprintf(
            '1クラス1ファイルの規約により、%s はファイル名と一致する %s.php に定義してください。',
            $className,
            $className,
        );

        return [$this->buildError($message, 'psr4.filenameMismatch', $line)];
    }

    /**
     * @return array{root: string, map: array<string, string>}|null
     */
    private function psr4Config(string $startDir): ?array
    {
        $composerPath = $this->findComposerPath($startDir);
        if ($composerPath === null) {
            return null;
        }
        $isCached = array_key_exists($composerPath, $this->psr4ConfigCache);
        if ($isCached) {
            return $this->psr4ConfigCache[$composerPath];
        }

        $contents = file_get_contents($composerPath);
        if ($contents === false) {
            $this->psr4ConfigCache[$composerPath] = null;

            return null;
        }
        $decoded = json_decode($contents, true);
        $isDecodedArray = is_array($decoded);
        if (! $isDecodedArray) {
            $this->psr4ConfigCache[$composerPath] = null;

            return null;
        }
        $map = [];
        foreach (['autoload', 'autoload-dev'] as $section) {
            $sectionMap = $this->psr4Section($decoded, $section);
            foreach ($sectionMap as $prefix => $directory) {
                $map[$prefix] = $directory;
            }
        }
        $hasMap = $map !== [];
        if (! $hasMap) {
            $this->psr4ConfigCache[$composerPath] = null;

            return null;
        }
        uksort($map, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $root = dirname($composerPath);

        $this->psr4ConfigCache[$composerPath] = ['root' => $root, 'map' => $map];

        return $this->psr4ConfigCache[$composerPath];
    }

    private function findComposerPath(string $startDir): ?string
    {
        $dir = $startDir;
        while (true) {
            $candidate = $dir.'/composer.json';
            $exists = is_file($candidate);
            if ($exists) {
                return $candidate;
            }
            $parent = dirname($dir);
            $isProjectRoot = $parent === $dir;
            if ($isProjectRoot) {
                return null;
            }
            $dir = $parent;
        }
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return array<string, string>
     */
    private function psr4Section(array $decoded, string $section): array
    {
        $sectionValue = $decoded[$section] ?? null;
        $isSectionArray = is_array($sectionValue);
        if (! $isSectionArray) {
            return [];
        }
        $psr4 = $sectionValue['psr-4'] ?? null;
        $isPsr4Array = is_array($psr4);
        if (! $isPsr4Array) {
            return [];
        }
        $map = [];
        foreach ($psr4 as $prefix => $directory) {
            $isValid = is_string($prefix) && is_string($directory);
            if (! $isValid) {
                continue;
            }
            $normalizedPrefix = rtrim($prefix, '\\');
            $normalizedDirectory = rtrim($directory, '/');
            $map[$normalizedPrefix] = $normalizedDirectory;
        }

        return $map;
    }

    private function normalizeDir(string $directory): string
    {
        $withSlashes = str_replace('\\', '/', $directory);

        return rtrim($withSlashes, '/');
    }

    private function buildError(string $message, string $identifier, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->line($line)
            ->build();
    }
}
