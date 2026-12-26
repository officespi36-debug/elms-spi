<?php

use App\Services\StoredFiles;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        StoredFiles::createTable();
    }

    public function down(): void
    {
        // The table holds teachers' files and is shared; it is never dropped from here.
    }
};
