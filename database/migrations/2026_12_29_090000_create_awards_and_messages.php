<?php

use App\Services\BadgeService;
use App\Services\CertificateAwardService;
use App\Services\MessageService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        CertificateAwardService::createSchema();
        BadgeService::createSchema();
        MessageService::createSchema();
    }

    public function down(): void
    {
        foreach (['chat_reads', 'chat_messages', 'chat_conversations', 'student_badges', 'certificate_nominations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('reported_contents', fn ($table) => $table->dropColumn(['chat_message_id', 'reporter_id']));
    }
};
