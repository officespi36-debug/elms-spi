<?php

namespace App\Services;

use App\Models\TerminalLabRun;
use App\Models\User;
use App\Support\LabTools;
use App\Support\TerminalCatalogue;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * The terminal lab: tasks on simulated machines. The browser runs the commands;
 * the machines come back here as data, are marked here and are saved for the next visit.
 */
class TerminalLabService
{
    /** Minutes of work before a lab has to be started again. */
    public const LIMIT = 60;

    /** After this many checks that did not pass, the solution may be opened. */
    public const SOLUTION_AFTER = 3;

    /** Each hint takes this share of the XP. Hints and the solution together take at most half. */
    private const HINT_COST = 0.1;

    public static function createSchema(): void
    {
        if (Schema::hasTable('terminal_lab_runs')) {
            return;
        }
        Schema::create('terminal_lab_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('task', 80);
            $table->longText('world')->nullable();
            $table->json('answers')->nullable();
            $table->json('results')->nullable();
            $table->json('history')->nullable();
            $table->unsignedInteger('checks')->default(0);
            $table->unsignedTinyInteger('hints')->default(0);
            $table->unsignedInteger('seconds')->default(0);
            $table->boolean('solution_seen')->default(false);
            $table->unsignedInteger('xp')->default(0);
            $table->timestamp('passed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'task']);
        });
    }

    private static function ready(): void
    {
        StoredFiles::ensure('terminal_lab_runs', fn () => Schema::hasTable('terminal_lab_runs'), fn () => self::createSchema());
    }

    // ---- Pages

    public function index(User $student): array
    {
        $runs = $this->runs($student);
        $last = $runs->filter(fn (TerminalLabRun $run) => ! str_starts_with($run->task, 'play-') && TerminalCatalogue::find($run->task))->sortByDesc('updated_at')->first();

        return [
            'tracks' => collect(TerminalCatalogue::TRACKS)->map(fn (array $track, string $key) => [
                'key' => $key,
                'name' => TerminalCatalogue::text($track['name']),
                'about' => TerminalCatalogue::text($track['about']),
                'icon' => $track['icon'],
                'items' => $this->contents($key, $runs),
            ])->values(),
            'paths' => collect(TerminalCatalogue::PATHS)->map(fn (array $path, string $key) => [
                'key' => $key, 'name' => TerminalCatalogue::text($path['name']), 'goal' => TerminalCatalogue::text($path['goal']), 'icon' => $path['icon'], 'tracks' => $path['tracks'],
            ])->values(),
            'playgrounds' => array_map(fn (array $row) => ['slug' => $row['slug'], 'title' => TerminalCatalogue::text($row['title']), 'about' => TerminalCatalogue::text($row['about']), 'icon' => $row['icon'], 'type' => $row['type']], TerminalCatalogue::playgrounds()),
            'labs' => $this->labs(),
            'last' => $last?->task,
            'xp' => (int) $runs->sum('xp'),
        ];
    }

    /** The lessons and tasks of a course, and how far the student is with each. */
    private function contents(string $track, Collection $runs): array
    {
        return array_map(fn (array $item) => $this->head($item) + [
            'state' => $this->state($item, $runs),
            'earned' => $runs->get($item['slug'])?->xp ?? 0,
        ], TerminalCatalogue::items($track));
    }

    /** The other IT labs that run for real in the browser, unless an administrator has closed them. */
    private function labs(): array
    {
        $icons = [
            'LAB-04' => ['/images/tech/python.svg', 'Python', 'Python'], 'LAB-01' => ['/images/tech/javascript.svg', 'JavaScript', 'JavaScript'], 'LAB-05' => ['/images/glyphs/database.svg', 'SQL', 'SQL'],
            'LAB-09' => ['/images/glyphs/server.svg'], 'LAB-12' => ['/images/glyphs/lab.svg', 'សុវត្ថិភាពប្រព័ន្ធ', 'Cybersecurity'], 'LAB-13' => ['/images/glyphs/results.svg'], 'LAB-14' => ['/images/glyphs/ai.svg'], 'LAB-02' => ['/images/glyphs/code.svg'],
        ];
        $tools = collect(LabTools::all())->where('open', true)->keyBy('code');

        return collect($icons)->filter(fn ($icon, string $code) => $tools->has($code))->map(function (array $icon, string $code) use ($tools) {
            $tool = $tools->get($code);

            return ['title' => ['km' => $icon[1] ?? $tool['km'], 'en' => $icon[2] ?? $tool['en']], 'icon' => $icon[0], 'href' => $tool['href']];
        })->values()->all();
    }

    /** What the Skill Practice page shows about the lab. */
    public function card(User $student): array
    {
        self::ready();

        return [
            'passed' => TerminalLabRun::query()->where('user_id', $student->id)->whereNotNull('passed_at')->whereIn('task', array_keys(TerminalCatalogue::tasks()))->count(),
            'total' => count(TerminalCatalogue::tasks()),
        ];
    }

    public function show(User $student, array $task): array
    {
        $free = $task['free'] ?? false;
        $runs = $this->runs($student);
        abort_if($this->state($task, $runs) === 'locked', 403);
        $run = TerminalLabRun::query()->where('user_id', $student->id)->where('task', $task['slug'])->first();

        return [
            'task' => $this->head($task) + [
                'track' => $task['track'] ?? '',
                'trackName' => TerminalCatalogue::text(empty($task['track']) ? ['Terminal Lab', 'Terminal Lab'] : TerminalCatalogue::TRACKS[$task['track']]['name']),
                'icon' => $task['icon'] ?? TerminalCatalogue::TRACKS[$task['track']]['icon'],
                'free' => $free,
                'flow' => array_map(fn (array $row) => ['name' => TerminalCatalogue::text($row), 'icon' => "/images/{$row[2]}.svg"], $task['flow'] ?? []),
                'parts' => array_map(fn (array $row) => ['title' => TerminalCatalogue::text($row[0]), 'text' => TerminalCatalogue::text($row[1]), 'commands' => $row[2]], $task['parts'] ?? []),
                'tries' => array_map(fn (array $row) => ['title' => TerminalCatalogue::text($row[0]), 'commands' => $row[1]], $task['try'] ?? []),
                'intro' => TerminalCatalogue::text($task['intro']),
                'start' => $task['start'],
                'goals' => array_map(fn (array $goal) => TerminalCatalogue::text($goal[0]) + ['asks' => $goal[1][0] === 'answer'], $task['goals']),
                'hintCount' => count($task['hints']),
            ],
            'spec' => $task['world'],
            // As text: PHP cannot tell an empty list from an empty map.
            'world' => $run?->world,
            'run' => $this->summary($task, $run),
            'contents' => empty($task['track']) ? [] : $this->contents($task['track'], $runs),
            'next' => ($next = $this->next($task)) ? $this->head($next) : null,
            'limit' => self::LIMIT * 60,
            'solutionAfter' => self::SOLUTION_AFTER,
        ];
    }

    // ---- Work

    public function save(User $student, array $task, string $world, array $answers, int $seconds): void
    {
        $this->decode($task, $world);
        $this->run($student, $task)->fill(['world' => $world, 'answers' => $answers, 'seconds' => $this->time($seconds)])->save();
    }

    public function check(User $student, array $task, string $world, array $answers, int $seconds): array
    {
        abort_if($task['free'] ?? false, 404);
        $machines = $this->decode($task, $world);
        $run = $this->run($student, $task);
        $results = [];
        foreach ($task['goals'] as $i => [, $test]) {
            try {
                $why = $this->test($machines, $test, (string) ($answers[$i] ?? ''));
            } catch (\TypeError|\ErrorException) {
                // The machines have a shape that the lab itself never sends.
                throw ValidationException::withMessages(['world' => 'These are not the machines of this task.']);
            }
            $results[] = ['ok' => $why === null, 'why' => $why === null ? null : TerminalCatalogue::text($why)];
        }
        $passed = ! in_array(false, array_column($results, 'ok'), true);
        $run->fill(['world' => $world, 'answers' => $answers, 'results' => $results, 'seconds' => $this->time($seconds), 'checks' => $run->checks + 1]);
        $run->history = array_slice([['at' => now()->toIso8601String(), 'results' => array_column($results, 'ok')], ...($run->history ?? [])], 0, 20);
        if ($passed && ! $run->passed_at) {
            $lost = min(0.5, $run->solution_seen ? 0.5 : $run->hints * self::HINT_COST);
            $run->fill(['passed_at' => now(), 'xp' => (int) round($task['xp'] * (1 - $lost))]);
        }
        $run->save();

        return $this->summary($task, $run) + ['now' => $passed];
    }

    public function hint(User $student, array $task): array
    {
        abort_if($task['free'] ?? false, 404);
        $run = $this->run($student, $task);
        // After a pass a hint costs nothing, so it is not counted against the XP already given.
        $run->fill(['hints' => min(count($task['hints']), $run->hints + 1)])->save();

        return $this->summary($task, $run);
    }

    public function solution(User $student, array $task): array
    {
        abort_if($task['free'] ?? false, 404);
        $run = $this->run($student, $task);
        abort_unless($run->passed_at || $run->checks >= self::SOLUTION_AFTER, 403);
        $run->fill(['solution_seen' => true])->save();

        return $this->summary($task, $run);
    }

    /** A lesson that has been read. */
    public function finish(User $student, array $task): array
    {
        abort_unless($task['lesson'] ?? false, 404);
        $run = $this->run($student, $task);
        $run->fill(['passed_at' => $run->passed_at ?? now()])->save();

        return $this->summary($task, $run);
    }

    /** New machines and a new clock. What was earned, and the help already taken, stay. */
    public function restart(User $student, array $task): array
    {
        $run = $this->run($student, $task);
        $run->fill(['world' => null, 'answers' => null, 'results' => null, 'seconds' => 0])->save();

        return $this->summary($task, $run);
    }

    // ---- Parts

    private function head(array $task): array
    {
        return ['slug' => $task['slug'], 'kind' => ($task['lesson'] ?? false) ? 'lesson' : (($task['free'] ?? false) ? 'play' : 'lab'), 'day' => $task['day'], 'title' => TerminalCatalogue::text($task['title']), 'minutes' => $task['minutes'], 'xp' => $task['xp'], 'level' => TerminalCatalogue::level($task)];
    }

    private function summary(array $task, ?TerminalLabRun $run): array
    {
        return [
            'answers' => (object) ($run?->answers ?? []),
            'results' => $run?->results,
            'checks' => $run?->checks ?? 0,
            'history' => $run?->history ?? [],
            'seconds' => $run?->seconds ?? 0,
            'passed' => (bool) $run?->passed_at,
            'xp' => $run?->xp ?? 0,
            'hints' => array_map(TerminalCatalogue::text(...), array_slice($task['hints'], 0, $run?->hints ?? 0)),
            'solution' => $run?->solution_seen ? TerminalCatalogue::solution($task) : null,
        ];
    }

    private function runs(User $student): Collection
    {
        self::ready();

        return TerminalLabRun::query()->where('user_id', $student->id)->get(['id', 'task', 'xp', 'passed_at', 'seconds', 'checks', 'updated_at'])->keyBy('task');
    }

    private function run(User $student, array $task): TerminalLabRun
    {
        $runs = $this->runs($student);
        abort_if($this->state($task, $runs) === 'locked', 403);

        return TerminalLabRun::query()->createOrFirst(['user_id' => $student->id, 'task' => $task['slug']])->refresh();
    }

    private function state(array $task, Collection $runs): string
    {
        if ($task['free'] ?? false) {
            return $runs->get($task['slug'])?->passed_at ? 'passed' : ($runs->has($task['slug']) ? 'open' : 'new');
        }
        $run = $runs->get($task['slug']);
        if ($run?->passed_at) {
            return 'passed';
        }
        $before = collect(TerminalCatalogue::tasks())->first(fn (array $row) => $row['track'] === $task['track'] && $row['day'] === $task['day'] - 1);
        if ($before && ! $runs->get($before['slug'])?->passed_at) {
            return 'locked';
        }

        return $run && ($run->seconds || $run->checks) ? 'open' : 'new';
    }

    private function next(array $task): ?array
    {
        $items = empty($task['track']) ? [] : TerminalCatalogue::items($task['track']);
        $at = array_search($task['slug'], array_column($items, 'slug'), true);

        return $at === false ? null : $items[$at + 1] ?? null;
    }

    private function time(int $seconds): int
    {
        return min(self::LIMIT * 60, max(0, $seconds));
    }

    /** The machines sent by the browser; they must be the machines of this task. */
    private function decode(array $task, string $world): array
    {
        $data = json_decode($world, true, 64);
        $hosts = is_array($data) ? ($data['hosts'] ?? null) : null;
        $same = is_array($hosts) && array_keys($hosts) === array_keys($task['world']['hosts']) && array_filter($hosts, 'is_array') === $hosts
            
            && array_filter(array_intersect_key($data, array_flip(['remotes', 'pods', 'web', 'pings'])), 'is_array') === array_intersect_key($data, array_flip(['remotes', 'pods', 'web', 'pings']))
            && is_array($data['log'] ?? null) && array_filter($data['log'], 'is_array') === $data['log'];
        if (! $same) {
            throw ValidationException::withMessages(['world' => 'These are not the machines of this task.']);
        }

        return $data;
    }

    // ---- Marking

    /** @return array{string, string}|null what is still missing, or null when the goal is reached */
    public function test(array $world, array $test, string $answer = ''): ?array
    {
        [$kind, $a, $b, $c] = $test + [1 => null, 2 => null, 3 => null];
        $host = is_string($a) ? $world['hosts'][$a] ?? [] : [];
        $get = fn (string $path, $default = null) => data_get($host, $path, $default);
        // Names such as /etc/hosts and GigabitEthernet0/0 are keys, not paths.
        $row = function (string $map, string $key) use ($host): ?array {
            $value = $host[$map][$key] ?? null;

            return is_array($value) ? $value : null;
        };

        switch ($kind) {
            case 'all':
                foreach (array_slice($test, 1) as $part) {
                    if ($why = $this->test($world, $part, $answer)) {
                        return $why;
                    }
                }

                return null;

            case 'any':
                $first = null;
                foreach (array_slice($test, 1) as $part) {
                    if (! ($why = $this->test($world, $part, $answer))) {
                        return null;
                    }
                    $first ??= $why;
                }

                return $first;

            case 'answer':
                $text = trim($answer);

                return $text === '' ? ['មិនទាន់មានចម្លើយ', 'There is no answer yet'] : (preg_match($a, $text) ? null : ["ចម្លើយ `{$this->short($text)}` មិនត្រឹមត្រូវ", "The answer `{$this->short($text)}` is not right"]);

            case 'file':
                return $this->testFile($a, $b, $row('files', $b), $c ?? []);

            case 'user':
                if (! $user = $row('users', $b)) {
                    return ["មិនទាន់មានអ្នកប្រើ `{$b}` លើ `{$a}`", "There is no user `{$b}` on `{$a}` yet"];
                }
                if (isset($c['shell']) && ! preg_match($c['shell'], $now = (string) ($user['shell'] ?? ''))) {
                    return ["shell បច្ចុប្បន្នគឺ `{$this->short($now)}`", "The shell is now `{$this->short($now)}`"];
                }
                if (isset($c['expires']) && ($user['expires'] ?? null) !== $c['expires']) {
                    $now = $this->short((string) ($user['expires'] ?? ''));

                    return $now === '' ? ['គណនីមិនទាន់មានថ្ងៃផុតកំណត់', 'The account has no end date yet'] : ["ថ្ងៃផុតកំណត់បច្ចុប្បន្នគឺ `{$now}`", "The end date is now `{$now}`"];
                }
                if (isset($c['group']) && ! in_array($b, (array) ($row('groups', $c['group'])['members'] ?? []), true)) {
                    return $row('groups', $c['group']) ? ["`{$b}` មិនទាន់នៅក្នុងក្រុម `{$c['group']}`", "`{$b}` is not in the group `{$c['group']}` yet"] : ["មិនទាន់មានក្រុម `{$c['group']}`", "There is no group `{$c['group']}` yet"];
                }

                return null;

            case 'ran':
                $rows = array_filter($world['log'], fn (array $line) => ($line['h'] ?? null) === $a && is_string($line['c'] ?? null) && preg_match($b, $line['c']));
                if (array_filter($rows, fn (array $line) => ($line['ok'] ?? false) === true)) {
                    return null;
                }

                return $rows ? ["បញ្ជានេះបានសាកលើ `{$a}` ហើយ តែមិនទាន់ជោគជ័យ", "This was tried on `{$a}` but did not succeed yet"] : ["មិនទាន់ឃើញបញ្ជានេះលើ `{$a}`", "This has not been done on `{$a}` yet"];

            case 'ping':
            case 'noping':
                $reached = ($world['pings']["{$a}>{$b}"] ?? false) === true;
                if ($reached === ($kind === 'ping')) {
                    return null;
                }

                return $kind === 'ping' ? ["`{$a}` មិនទាន់ទាក់ទង `{$b}` បាន", "`{$a}` cannot reach `{$b}` yet"] : ["`{$a}` នៅតែទាក់ទង `{$b}` បាន", "`{$a}` can still reach `{$b}`"];

            case 'iface':
                return $this->testInterface($a, $b, $row('ifaces', $b) ?? [], $c);

            case 'route':
                $via = $test[4];
                foreach ((array) $get('routes', []) as $route) {
                    if (($route['net'] ?? null) === $b && (int) ($route['len'] ?? -1) === $c && ($route['via'] ?? null) === $via) {
                        return null;
                    }
                }

                return ["`{$a}` មិនទាន់មានផ្លូវទៅ `{$b}/{$c}` តាម `{$via}`", "`{$a}` has no route to `{$b}/{$c}` via `{$via}` yet"];

            case 'service':
                if (! $service = $row('services', $b)) {
                    return ["`{$b}` មិនទាន់ដំឡើងលើ `{$a}`", "`{$b}` is not installed on `{$a}` yet"];
                }
                if (($c['active'] ?? false) && ($service['active'] ?? false) !== true) {
                    return ["`{$b}` មិនទាន់ដំណើរការ", "`{$b}` is not running yet"];
                }

                return ($c['enabled'] ?? false) && ($service['enabled'] ?? false) !== true ? ["`{$b}` មិនទាន់កំណត់ឲ្យចាប់ផ្តើមដោយខ្លួនឯង", "`{$b}` does not start by itself yet"] : null;

            case 'ufw':
                if ($get('ufw.on') !== true) {
                    return ['firewall មិនទាន់បើក', 'The firewall is not on yet'];
                }
                $allowed = (array) $get('ufw.allow', []);
                foreach ($b['allow'] ?? [] as $port) {
                    if (! in_array($port, $allowed, true)) {
                        return ["port `{$port}` មិនទាន់អនុញ្ញាត", "Port `{$port}` is not allowed yet"];
                    }
                }
                foreach ($b['closed'] ?? [] as $port) {
                    if (in_array($port, $allowed, true)) {
                        return ["port `{$port}` នៅតែអនុញ្ញាត", "Port `{$port}` is still allowed"];
                    }
                }

                return null;

            case 'cron':
                $jobs = $host['cron'][$b] ?? '';

                return is_string($jobs) && preg_match($c, $jobs) ? null : ($jobs ? ['មិនទាន់មានបន្ទាត់ត្រឹមត្រូវក្នុង crontab', 'The crontab has no line that fits yet'] : ["crontab របស់ `{$b}` នៅទទេ", "The crontab of `{$b}` is empty"]);

            case 'git':
                $repo = $this->repo($host, $b);

                return $repo ? $this->testRepo($repo, $repo['loose'] ?? $repo['branches'][$repo['head'] ?? ''] ?? null, $c, "`{$b}`") : ["`{$b}` មិនទាន់ជា repository", "`{$b}` is not a repository yet"];

            case 'remote':
                $repo = $world['remotes'][$a] ?? null;
                $tip = is_array($repo) ? $repo['branches'][$b] ?? null : null;

                return $tip ? $this->testRepo($repo, $tip, $c ?? [], "remote `{$b}`") : ["branch `{$b}` មិនទាន់បាន push ទៅ remote", "The branch `{$b}` has not been pushed to the remote yet"];

            case 'ci':
                $run = $world['remotes'][$a]['runs'][0] ?? null;
                if (! is_array($run)) {
                    return ['មិនទាន់មាន workflow ណាដំណើរការ', 'No workflow has run yet'];
                }
                $steps = implode("\n", array_map(fn ($step) => is_array($step) ? (string) ($step['name'] ?? '') : '', (array) ($run['steps'] ?? [])));
                if (isset($b['steps']) && ! preg_match($b['steps'], $steps)) {
                    return ['ការដំណើរការចុងក្រោយមិនទាន់មានជំហានដែលត្រូវការ', 'The last run does not have the steps that are needed yet'];
                }

                return ($run['ok'] ?? false) === true ? null : ['ការដំណើរការចុងក្រោយបរាជ័យ។ មើល `gh run view --log-failed`', 'The last run failed. Look at `gh run view --log-failed`'];

            case 'container':
                return $this->testContainer($host['docker'] ?? [], $b, $c ?? []);

            case 'image':
                return isset($host['docker']['images'][$b]) === ($c ?? true) ? null : (($c ?? true) ? ["មិនទាន់មាន image `{$b}`", "There is no image `{$b}` yet"] : ["image `{$b}` នៅមាន", "The image `{$b}` is still there"]);

            case 'web':
                $page = $world['web']["{$a}:{$b}"] ?? null;
                if (! is_string($page)) {
                    return ["មិនទាន់មានទំព័រណាឆ្លើយនៅ port `{$b}`", "No page answers on port `{$b}` yet"];
                }

                return preg_match($c, $page) ? null : ["ទំព័រនៅ port `{$b}` មិនទាន់ត្រឹមត្រូវ", "The page on port `{$b}` is not the right one yet"];

            case 'kube':
                $object = $host['kube']['objects'][$b] ?? null;
                [$type, , $name] = explode('/', $b);
                if ($c === false) {
                    return $object ? ["{$type} `{$name}` នៅមាន", "The {$type} `{$name}` is still there"] : null;
                }
                if (! is_array($object)) {
                    return ["មិនទាន់មាន {$type} `{$name}`", "There is no {$type} `{$name}` yet"];
                }
                foreach ($c ?? [] as $path => $want) {
                    $now = data_get($object, $path);
                    $now = is_scalar($now) ? (string) $now : '';
                    if (! preg_match($want, $now)) {
                        $label = last(explode('.', $path));

                        return $now === '' ? ["{$type} `{$name}` មិនទាន់មាន `{$label}`", "The {$type} `{$name}` has no `{$label}` yet"] : ["`{$label}` របស់ {$type} `{$name}` គឺ `{$this->short($now)}`", "`{$label}` of the {$type} `{$name}` is `{$this->short($now)}`"];
                    }
                }

                return null;

            case 'pods':
                // b: [namespace, name of the deployment or the pod], c: how many are ready, and what they know.
                $pods = array_filter((array) ($world['pods'][$a] ?? []), fn ($pod) => is_array($pod) && ($pod['ns'] ?? '') === $b[0] && in_array($b[1], [$pod['owner'] ?? null, $pod['name'] ?? null], true));
                $good = array_filter($pods, fn (array $pod) => ($pod['ready'] ?? false) === true);
                if (count($good) !== $c['ready']) {
                    $status = $this->short((string) (array_values(array_diff_key($pods, $good))[0]['status'] ?? ''));

                    return ["pod របស់ `{$b[1]}` ដែលដំណើរការមាន ".count($good)." មិនមែន {$c['ready']}".($status ? " (`{$status}`)" : ''), count($good)." pods of `{$b[1]}` are ready, not {$c['ready']}".($status ? " (`{$status}`)" : '')];
                }
                foreach ($c['env'] ?? [] as $key => $want) {
                    foreach ($good as $pod) {
                        if (($pod['env'][$key] ?? null) !== $want) {
                            return ["pod របស់ `{$b[1]}` មិនទាន់ឃើញ `{$key}` ត្រឹមត្រូវ", "The pods of `{$b[1]}` do not see the right `{$key}` yet"];
                        }
                    }
                }

                return null;

            case 'hostname':
                $now = $this->short((string) $get('hostname', ''));

                return $now === $b ? null : ["ឈ្មោះបច្ចុប្បន្នគឺ `{$now}`", "The name is now `{$now}`"];

            case 'saved':
                $saved = $get('saved');

                return is_string($saved) && preg_match($b, $saved) ? null : ["`{$a}` មិនទាន់រក្សាទុកការកំណត់ថ្មី", "`{$a}` has not saved the new settings yet"];

            case 'vlan':
                foreach ($b as $id => $name) {
                    $now = $host['vlans'][$id] ?? null;
                    if (! is_string($now)) {
                        return ["មិនទាន់មាន VLAN `{$id}` លើ `{$a}`", "There is no VLAN `{$id}` on `{$a}` yet"];
                    }
                    if ($name !== null && strcasecmp($now, $name)) {
                        return ["VLAN `{$id}` មានឈ្មោះ `{$this->short($now)}`", "VLAN `{$id}` is named `{$this->short($now)}`"];
                    }
                }

                return null;
        }

        throw new \LogicException("Unknown test {$kind}");
    }

    private function testFile(string $host, string $path, ?array $node, array $want): ?array
    {
        if ($want['gone'] ?? false) {
            return $node ? ["`{$path}` នៅមាន", "`{$path}` is still there"] : null;
        }
        if (! $node) {
            return ["មិនទាន់មាន `{$path}` លើ `{$host}`", "There is no `{$path}` on `{$host}` yet"];
        }
        if (! empty($node['d']) !== ($want['dir'] ?? false)) {
            return ($want['dir'] ?? false) ? ["`{$path}` ជាឯកសារ មិនមែនថត", "`{$path}` is a file, not a folder"] : ["`{$path}` ជាថត មិនមែនឯកសារ", "`{$path}` is a folder, not a file"];
        }
        $text = str_replace("\r", '', (string) ($node['c'] ?? ''));
        if ((isset($want['is']) && trim($text) !== trim($want['is'])) || (isset($want['has']) && ! preg_match($want['has'], $text))) {
            return trim($text) === '' ? ["`{$path}` នៅទទេ", "`{$path}` is empty"] : ["អត្ថបទក្នុង `{$path}` មិនទាន់ត្រឹមត្រូវ", "The text in `{$path}` is not right yet"];
        }
        $mode = decoct((int) ($node['m'] ?? 0));
        if (isset($want['mode']) && $mode !== $want['mode']) {
            return ["សិទ្ធិបច្ចុប្បន្នគឺ `{$mode}`", "The mode is now `{$mode}`"];
        }
        if (($want['runs'] ?? false) && ! ((int) ($node['m'] ?? 0) & 0100)) {
            return ["សិទ្ធិបច្ចុប្បន្នគឺ `{$mode}` គ្មាន `x`", "The mode is now `{$mode}`, without `x`"];
        }
        foreach (['owner' => ['o', 'ម្ចាស់', 'owner'], 'group' => ['g', 'ក្រុម', 'group']] as $key => [$field, $km, $en]) {
            if (isset($want[$key]) && ($now = (string) ($node[$field] ?? '')) !== $want[$key]) {
                return ["{$km}បច្ចុប្បន្នគឺ `{$this->short($now)}`", "The {$en} is now `{$this->short($now)}`"];
            }
        }

        return null;
    }

    /** The repository in a folder of a machine. */
    private function repo(array $host, string $path): ?array
    {
        $id = trim((string) ($host['files']["{$path}/.git/id"]['c'] ?? ''));
        $repo = $id === '' ? null : ($host['repos'][$id] ?? null);

        return is_array($repo) && is_array($repo['commits'] ?? null) && is_array($repo['branches'] ?? null) ? $repo : null;
    }

    /** @param array<string, mixed> $want on, commits, message, has, lacks, merged, branch, no_branch, clean, pushed */
    private function testRepo(array $repo, ?string $tip, array $want, string $name): ?array
    {
        $commits = (array) ($repo['commits'] ?? []);
        $past = [];
        for ($queue = [$tip]; $queue;) {
            $id = array_shift($queue);
            if (is_string($id) && ! isset($past[$id]) && is_array($commits[$id] ?? null)) {
                $past[$id] = $commits[$id];
                array_push($queue, ...array_values((array) ($commits[$id]['from'] ?? [])));
            }
        }
        $tree = (array) ($past[$tip]['tree'] ?? []);
        $head = (string) ($repo['head'] ?? '');
        if (isset($want['on']) && $head !== $want['on']) {
            return ["អ្នកកំពុងនៅលើ branch `{$this->short($head)}`", "You are on the branch `{$this->short($head)}`"];
        }
        if (count($past) < ($want['commits'] ?? 0)) {
            return ["{$name} មាន commit ចំនួន ".count($past), "{$name} has ".count($past).' commits'];
        }
        if (isset($want['message']) && ! array_filter($past, fn (array $row) => preg_match($want['message'], (string) ($row['msg'] ?? '')))) {
            return ["{$name} មិនទាន់មាន commit ដែលត្រូវការ", "{$name} does not have the commit that is needed yet"];
        }
        foreach ($want['has'] ?? [] as $file => $text) {
            if (! isset($tree[$file])) {
                return ["`{$file}` មិនទាន់នៅក្នុង commit ចុងក្រោយ", "`{$file}` is not in the last commit yet"];
            }
            if (! preg_match($text, (string) ($tree[$file]['c'] ?? ''))) {
                return ["អត្ថបទ `{$file}` ក្នុង commit ចុងក្រោយមិនទាន់ត្រឹមត្រូវ", "The text of `{$file}` in the last commit is not right yet"];
            }
        }
        foreach ($want['lacks'] ?? [] as $file) {
            if (isset($tree[$file])) {
                return ["`{$file}` នៅតែត្រូវបាន Git តាមដាន", "`{$file}` is still tracked by Git"];
            }
        }
        foreach ($want['branch'] ?? [] as $branch) {
            if (! isset($repo['branches'][$branch])) {
                return ["មិនទាន់មាន branch `{$branch}`", "There is no branch `{$branch}` yet"];
            }
        }
        foreach ($want['no_branch'] ?? [] as $branch) {
            if (isset($repo['branches'][$branch])) {
                return ["branch `{$branch}` នៅមាន", "The branch `{$branch}` is still there"];
            }
        }
        if (($want['merged'] ?? false) && ! array_filter($past, fn (array $row) => count((array) ($row['from'] ?? [])) > 1)) {
            return ['មិនទាន់មាន merge commit', 'There is no merge commit yet'];
        }
        if (($want['settled'] ?? false) && (! empty($repo['conflicts']) || ! empty($repo['merging']))) {
            return ['ការ merge មិនទាន់ចប់', 'The merge is not finished yet'];
        }

        return null;
    }

    private function testContainer(array $docker, string $name, array $want): ?array
    {
        $box = $docker['containers'][$name] ?? null;
        if (isset($want['service'])) {
            // Compose gives its containers longer names.
            $box = collect($docker['containers'] ?? [])->first(fn ($row) => is_array($row) && ($row['service'] ?? null) === $name);
        }
        if ($want['gone'] ?? false) {
            return $box ? ["container `{$name}` នៅមាន", "The container `{$name}` is still there"] : null;
        }
        if (! is_array($box)) {
            return ["មិនទាន់មាន container `{$name}`", "There is no container `{$name}` yet"];
        }
        if (isset($want['image']) && ! preg_match($want['image'], $now = (string) ($box['image'] ?? ''))) {
            return ["`{$name}` ប្រើ image `{$this->short($now)}`", "`{$name}` uses the image `{$this->short($now)}`"];
        }
        $logs = isset($want['service']) ? 'docker compose logs' : "docker logs {$name}";
        if (($want['running'] ?? true) !== (($box['running'] ?? false) === true)) {
            return ($want['running'] ?? true) ? ["`{$name}` មិនដំណើរការ។ មើល `{$logs}`", "`{$name}` is not running. Look at `{$logs}`"] : ["`{$name}` នៅដំណើរការ", "`{$name}` is still running"];
        }
        foreach ($want['ports'] ?? [] as $out => $in) {
            if ((int) ($box['ports'][$out] ?? 0) !== $in) {
                return ["port `{$out}` មិនទាន់ភ្ជាប់ទៅ port `{$in}` របស់ `{$name}`", "Port `{$out}` does not lead to port `{$in}` of `{$name}` yet"];
            }
        }
        foreach ($want['mounts'] ?? [] as $to => $from) {
            if (($box['mounts'][$to] ?? null) !== $from) {
                return ["`{$from}` មិនទាន់ភ្ជាប់ទៅ `{$to}` ក្នុង `{$name}`", "`{$from}` is not mounted at `{$to}` in `{$name}` yet"];
            }
        }
        if (isset($want['net']) && ($box['net'] ?? '') !== $want['net']) {
            return ["`{$name}` មិនទាន់នៅក្នុង network `{$want['net']}`", "`{$name}` is not in the network `{$want['net']}` yet"];
        }

        return null;
    }

    private function testInterface(string $host, string $name, array $now, array $want): ?array
    {
        if (isset($want['ip']) && (($now['ip'] ?? null) !== $want['ip'] || (int) ($now['len'] ?? 0) !== $want['len'])) {
            $is = isset($now['ip']) ? $this->short("{$now['ip']}/".($now['len'] ?? '')) : '';

            return $is === '' ? ["`{$name}` របស់ `{$host}` មិនទាន់មាន address", "`{$name}` of `{$host}` has no address yet"] : ["`{$name}` របស់ `{$host}` មាន address `{$is}`", "`{$name}` of `{$host}` has the address `{$is}`"];
        }
        if (isset($want['up']) && ($now['up'] ?? false) !== $want['up']) {
            return ["`{$name}` របស់ `{$host}` នៅបិទ", "`{$name}` of `{$host}` is still off"];
        }
        if (isset($want['mode']) && ($now['mode'] ?? null) !== $want['mode']) {
            return ["`{$name}` របស់ `{$host}` មិនទាន់ជា {$want['mode']}", "`{$name}` of `{$host}` is not a {$want['mode']} yet"];
        }
        if (isset($want['vlan']) && ((int) ($now['vlan'] ?? 1) !== $want['vlan'] || ($now['mode'] ?? '') === 'trunk')) {
            return ["`{$name}` របស់ `{$host}` មិនទាន់នៅក្នុង VLAN {$want['vlan']}", "`{$name}` of `{$host}` is not in VLAN {$want['vlan']} yet"];
        }

        return null;
    }

    private function short(string $text): string
    {
        return str_replace('`', "'", mb_strimwidth($text, 0, 60, '…'));
    }
}
