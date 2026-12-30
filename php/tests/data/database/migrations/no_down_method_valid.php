<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

final class NoDownMethodValid
{
    public function up(): void
    {
        Schema::dropIfExists('sample');
    }
}
