<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The sample clip used as lesson 2 of every course stops with a decode error after three seconds on
 * some computers (Chrome and Edge with hardware video), so lesson 2 could never be finished there and lesson 3 stayed
 * locked. Another sample clip takes its place; videos chosen by teachers are not touched.
 */
return new class extends Migration
{
    private const BROKEN = 'https://media.w3.org/2010/05/bunny/trailer.mp4';

    private const PLAYS = 'https://media.w3.org/2010/05/video/movie_300.mp4';

    public function up(): void
    {
        foreach (['video_url', 'preview_url'] as $column) {
            if (Schema::hasColumn('lessons', $column)) {
                DB::table('lessons')->where($column, self::BROKEN)->update([$column => self::PLAYS, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // The clip that cannot be played is not put back.
    }
};
