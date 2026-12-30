<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

final class NoMultipleDropIfExistsValid
{
    public function up(): void
    {
        Schema::dropIfExists('users');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('posts');
    }
}
