<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DropDormantTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tables_go_but_never_with_work_in_them(): void
    {
        $this->assertFalse(Schema::hasTable('simulations'));
        $this->assertFalse(Schema::hasTable('ai_training_runs'));
        $this->assertTrue(Schema::hasTable('ai_knowledge_chunks'));

        $migration = require database_path('migrations/2026_12_29_150000_drop_simulation_and_ai_training_tables.php');
        $migration->down();
        $this->assertTrue(Schema::hasColumn('simulation_nodes', 'body_kh'));
        DB::table('ai_training_examples')->insert(['prompt' => 'Q', 'completion' => 'A']);

        $this->expectOutputRegex('/ai_training_examples has rows/');
        $migration->up();
        $this->assertFalse(Schema::hasTable('simulation_attempts'));
        $this->assertSame(1, DB::table('ai_training_examples')->count());
    }
}
