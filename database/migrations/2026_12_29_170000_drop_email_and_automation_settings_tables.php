<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Nothing in the site ever wrote to these tables. One that was filled by hand is kept. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['email_templates', 'notification_automations', 'smtp_settings'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                echo "Kept, {$table} has rows.\n";
            } else {
                Schema::dropIfExists($table);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('email_templates')) {
            Schema::create('email_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('trigger_event');
                $table->string('subject_kh');
                $table->string('subject_en')->nullable();
                $table->longText('html_body');
                $table->string('from_name')->default('E.LMS Education');
                $table->string('reply_to')->default('support@elms.com');
                $table->boolean('attach_pdf_receipt')->default(false);
                $table->string('send_delay')->default('immediate');
                $table->string('status')->default('active');
                $table->integer('sent_count')->default(0);
                $table->decimal('open_rate', 5, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notification_automations')) {
            Schema::create('notification_automations', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('trigger_event');
                $table->json('trigger_conditions')->nullable();
                $table->json('audience_filter')->nullable();
                $table->json('action_channels')->nullable();
                $table->string('push_message')->nullable();
                $table->unsignedBigInteger('email_template_id')->nullable();
                $table->string('timing')->default('19:00');
                $table->string('frequency')->default('repeat_3_days');
                $table->integer('max_sends')->default(3);
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('smtp_settings')) {
            Schema::create('smtp_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider')->default('mailgun');
                $table->string('host')->default('smtp.mailgun.org');
                $table->integer('port')->default(587);
                $table->string('encryption')->default('tls');
                $table->string('username')->default('postmaster@elms.com');
                $table->string('password')->default('encrypted_secret');
                $table->string('from_email')->default('noreply@elms.com');
                $table->integer('daily_limit')->default(10000);
                $table->integer('used_today')->default(1245);
                $table->string('status')->default('connected');
                $table->timestamps();
            });
        }
    }
};
