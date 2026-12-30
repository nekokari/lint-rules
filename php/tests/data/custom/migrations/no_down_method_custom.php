<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

final class NoDownMethodViolationsWithBody
{
    public function up(): void
    {
        Schema::dropIfExists('sample');
    }

    public function down(): void
    {
        Schema::dropIfExists('sample');
    }
}

final class NoDownMethodViolationsEmptyBody
{
    public function up(): void
    {
        Schema::dropIfExists('sample');
    }

    public function down(): void {}
}
