<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The seven tables of the local AI service (local-ai/README.md). */
return new class extends Migration
{
    private const TABLES = [
        'ai_retrieval_logs', 'ai_inference_logs', 'ai_training_runs', 'ai_training_examples',
        'ai_model_versions', 'ai_knowledge_chunks', 'ai_knowledge_documents',
    ];

    public function up(): void
    {
        $this->create('ai_knowledge_documents', function (Blueprint $table) {
            $table->id();
            // No foreign keys: a deleted lesson stays listed here until ai:knowledge-sync has removed its vectors.
            $table->unsignedBigInteger('course_id')->index();
            $table->unsignedBigInteger('lesson_id')->unique();
            $table->string('title');
            $table->char('checksum', 64);
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();
        });

        // The id is also the vector's id in the FAISS index.
        $this->create('ai_knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('ai_knowledge_documents')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('content');
            $table->timestamps();
            $table->unique(['document_id', 'position']);
        });

        $this->create('ai_model_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('base_model', 150);
            $table->string('file_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $this->create('ai_training_examples', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ai_message_id')->nullable()->unique();
            $table->text('prompt');
            $table->text('completion');
            $table->string('status', 10)->default('pending')->index(); // pending, approved, rejected
            $table->timestamps();
        });

        $this->create('ai_training_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_version_id')->constrained('ai_model_versions')->cascadeOnDelete();
            $table->unsignedInteger('example_count');
            $table->decimal('train_loss', 10, 5)->nullable();
            $table->decimal('eval_loss', 10, 5)->nullable();
            $table->json('parameters')->nullable();
            $table->timestamps();
        });

        $this->create('ai_inference_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model', 100);
            $table->unsignedInteger('latency_ms');
            $table->unsignedInteger('tokens')->nullable();
            $table->boolean('succeeded');
            $table->timestamp('created_at')->nullable()->index();
        });

        $this->create('ai_retrieval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inference_log_id')->constrained('ai_inference_logs')->cascadeOnDelete();
            $table->unsignedBigInteger('chunk_id')->index();
            $table->float('score');
        });
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function create(string $name, Closure $columns): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $columns);
        }
    }
};
