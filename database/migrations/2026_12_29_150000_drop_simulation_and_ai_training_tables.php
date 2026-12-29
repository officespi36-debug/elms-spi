<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Both features were removed. Tables that hold a student's attempts or training work are left in place. */
return new class extends Migration
{
    // Each group: the tables whose rows are people's work, then every table with the dependent ones first.
    private const GROUPS = [
        [
            ['simulation_attempts'],
            ['simulation_attempt_steps', 'simulation_attempts', 'simulation_choices', 'simulation_nodes', 'simulations'],
        ],
        [
            ['ai_training_examples', 'ai_training_runs', 'ai_model_versions'],
            ['ai_training_runs', 'ai_training_examples', 'ai_model_versions'],
        ],
    ];

    public function up(): void
    {
        foreach (self::GROUPS as [$work, $tables]) {
            foreach ($work as $table) {
                if (Schema::hasTable($table) && DB::table($table)->exists()) {
                    echo "Kept, {$table} has rows: ".implode(', ', $tables)."\n";

                    continue 2;
                }
            }
            array_map(Schema::dropIfExists(...), $tables);
        }
    }

    /** The older migrations create only the tables that are missing. */
    public function down(): void
    {
        foreach ([
            '2026_11_19_090000_create_simulations_and_scenario_tables',
            '2026_11_19_093000_add_multilingual_fields_to_simulation_tables',
            '2026_12_25_151000_create_local_ai_tables',
        ] as $migration) {
            (require __DIR__."/{$migration}.php")->up();
        }
    }
};
