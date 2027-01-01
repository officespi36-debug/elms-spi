<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The site shows only the name E-LMS. Seeded faculty texts and saved settings still named the school. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['faculties' => 'description', 'settings' => 'value'] as $table => $column) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }
            foreach (DB::table($table)->where($column, 'like', '%Saint Paul%')->orWhere($column, 'like', '%សន្តប៉ូល%')->get(['id', $column]) as $row) {
                $text = str_ireplace([' at Saint Paul Institute', ' of Saint Paul Institute'], '', $row->$column);
                $text = str_replace(['វិទ្យាស្ថាន សន្តប៉ូល (Saint Paul Institute)', 'Saint Paul Institute (E-LMS)', 'Saint Paul Institute (SPI)', 'Saint Paul Institute E-LMS', 'Saint Paul Institute', 'វិទ្យាស្ថាន សន្តប៉ូល'], 'E-LMS', $text);
                DB::table($table)->where('id', $row->id)->update([$column => $text]);
            }
        }
    }

    public function down(): void {}
};
