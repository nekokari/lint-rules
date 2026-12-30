<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

final class NoMultipleDropIfExistsOutsideMigrations
{
    public function up(): void
    {
        Schema::dropIfExists('first');
        Schema::dropIfExists('second');
    }
}
