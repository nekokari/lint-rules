<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

final class NoMultipleDropIfExistsViolations
{
    public function up(): void
    {
        Schema::dropIfExists('first');
        Schema::dropIfExists('second');
        Schema::dropIfExists('third');
    }

    public function down(): void
    {
        Schema::dropIfExists('first');
        Schema::dropIfExists('second');
    }
}
