<?php

declare(strict_types=1);

/**
 * 単一ブロックの説明である。
 */
final class SingleDocBlockSample
{
    // 文レベルの変数注釈は対象外である。
    /** @var string $example */
    public string $property = '';
}
