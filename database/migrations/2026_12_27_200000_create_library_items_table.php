<?php

use App\Services\LibraryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        LibraryService::createSchema();
    }

    public function down(): void
    {
        Schema::dropIfExists('library_items');
        Schema::table('student_content_states', fn (Blueprint $table) => $table->dropColumn('downloaded_at'));
    }
};
