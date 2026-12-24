<?php

namespace App\Console\Commands;

use App\Support\DatabaseHandover;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DatabaseHandoverCommand extends Command
{
    protected $signature = 'db:handover {--url= : Address of the running server (default: RENDER_EXTERNAL_URL)}';

    protected $description = 'Ask the running server to release its database connections before this one takes over';

    public function handle(): int
    {
        $url = (string) ($this->option('url') ?: getenv('RENDER_EXTERNAL_URL'));
        if ($url === '') {
            $this->info('Database handover skipped: no running server address.');

            return self::SUCCESS;
        }

        $time = time();
        try {
            $status = Http::timeout(10)->acceptJson()->post(rtrim($url, '/') . '/' . DatabaseHandover::PATH, [
                'time' => $time,
                'signature' => DatabaseHandover::sign($time),
            ])->status();
        } catch (\Throwable $e) {
            $this->warn('Database handover: the running server did not answer (' . $e->getMessage() . ').');

            return self::FAILURE;
        }

        if ($status !== 204) {
            $this->warn("Database handover: the running server answered {$status}.");

            return self::FAILURE;
        }
        $this->info('Database handover accepted by the running server.');

        return self::SUCCESS;
    }
}
