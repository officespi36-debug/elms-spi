<?php

namespace App\Support;

/**
 * The tasks of the terminal lab, one file for each track in resources/terminal-lab.
 *
 * A task is: slug, title and intro [km, en], minutes, xp, world, start (the machine that is opened first),
 * goals, hints and the solution that is shown afterwards.
 * - world: hosts (os linux|win|router|switch, files, users, ifaces, routes ...) and cables; resources/js/lab/shell/world.ts builds it.
 * - goals: [[km, en], test]. The tests are in TerminalLabService::test(). An "answer" test asks the student to type something.
 * - solution: a command for the first machine, or [machine, command, what is typed when it asks]. "!" marks one that is meant to fail.
 */
class TerminalCatalogue
{
    public const TRACKS = [
        'linux' => ['name' => ['Linux 10 ថ្ងៃ', '10 Days of Linux'], 'about' => ['ឯកសារ សិទ្ធិ អ្នកប្រើ ស្គ្រីប និងសេវា', 'Files, permissions, users, scripts and services'], 'icon' => '/images/tech/linux.svg'],
        'network' => ['name' => ['បញ្ជាបណ្តាញ 10 ថ្ងៃ', '10 Days of Network Commands'], 'about' => ['IP, gateway, DNS, SSH, port និង firewall លើ Linux និង Windows', 'IP, gateway, DNS, SSH, ports and firewall on Linux and Windows'], 'icon' => '/images/glyphs/network.svg'],
        'cisco' => ['name' => ['Router និង Switch 8 ថ្ងៃ', '8 Days of Routers and Switches'], 'about' => ['ការកំណត់បែប Cisco៖ interface, route, VLAN និង trunk', 'Cisco-style settings: interfaces, routes, VLANs and trunks'], 'icon' => '/images/glyphs/router.svg'],
        'git' => ['name' => ['Git 7 ថ្ងៃ', '7 Days of Git'], 'about' => ['commit, branch, conflict និងការធ្វើការជាក្រុម', 'Commits, branches, conflicts and teamwork'], 'icon' => '/images/tech/git.svg'],
        'docker' => ['name' => ['Docker 7 ថ្ងៃ', '7 Days of Docker'], 'about' => ['container, image, volume, network និង Compose', 'Containers, images, volumes, networks and Compose'], 'icon' => '/images/tech/docker.svg'],
        'kubernetes' => ['name' => ['Kubernetes 7 ថ្ងៃ', '7 Days of Kubernetes'], 'about' => ['pod, deployment, service, secret និងការរកកំហុស', 'Pods, deployments, services, secrets and repairs'], 'icon' => '/images/tech/kubernetes.svg'],
        'devops' => ['name' => ['DevOps 6 ថ្ងៃ', '6 Days of DevOps'], 'about' => ['CI/CD pipeline និង Terraform', 'CI/CD pipelines and Terraform'], 'icon' => '/images/tech/githubactions.svg'],
    ];

    /** Courses in the order in which they are best learned. */
    public const PATHS = [
        'foundations' => ['name' => ['មូលដ្ឋាន IT', 'IT Foundations'], 'goal' => ['ចប់ផ្លូវនេះ អ្នកប្រើ Linux បាន យល់ពីបណ្តាញ រក្សាទុកកូដដោយ Git និងបើកកម្មវិធីដោយ Docker។ ល្អសម្រាប់អ្នកទើបចាប់ផ្តើម។', 'At the end you can use Linux, understand networks, keep code with Git and run programs with Docker. Good for beginners.'], 'icon' => '/images/glyphs/courses.svg', 'tracks' => ['linux', 'network', 'git', 'docker']],
        'devops' => ['name' => ['វិស្វករ DevOps', 'DevOps Engineer'], 'goal' => ['ចប់ផ្លូវនេះ អ្នកនាំកូដពី laptop ទៅដល់ cluster៖ Git, container, Kubernetes, pipeline និង Terraform។', 'At the end you can bring code from a laptop to a cluster: Git, containers, Kubernetes, pipelines and Terraform.'], 'icon' => '/images/tech/githubactions.svg', 'tracks' => ['linux', 'git', 'docker', 'kubernetes', 'devops']],
        'network' => ['name' => ['វិស្វករបណ្តាញ', 'Network Engineer'], 'goal' => ['ចប់ផ្លូវនេះ អ្នករកកំហុសបណ្តាញពីកុំព្យូទ័រ និងកំណត់ router និង switch បែប Cisco។', 'At the end you can find network faults from a computer and set up Cisco-style routers and switches.'], 'icon' => '/images/glyphs/network.svg', 'tracks' => ['linux', 'network', 'cisco']],
    ];

    private static ?array $lessons = null;

    private static ?array $tasks = null;

    private static ?array $playgrounds = null;

    /** @return array<string, array<string, mixed>> every task by its slug, with its track and day */
    public static function tasks(): array
    {
        if (self::$tasks === null) {
            self::$tasks = [];
            foreach (array_keys(self::TRACKS) as $track) {
                foreach (require resource_path("terminal-lab/{$track}.php") as $i => $task) {
                    self::$tasks[$task['slug']] = $task + ['track' => $track, 'day' => $i + 1, 'start' => array_key_first($task['world']['hosts'])];
                }
            }
        }

        return self::$tasks;
    }

    /** @return list<array<string, mixed>> the free places, shaped like tasks without goals */
    public static function playgrounds(): array
    {
        return self::$playgrounds ??= array_map(
            fn (array $row, string $slug): array => $row + ['slug' => $slug, 'free' => true, 'day' => 0, 'minutes' => 0, 'xp' => 0, 'intro' => $row['about'], 'goals' => [], 'hints' => [], 'solution' => [], 'start' => array_key_first($row['world']['hosts'])],
            $rows = require resource_path('terminal-lab/playgrounds.php'),
            array_keys($rows),
        );
    }

    /** @return array<string, array<string, mixed>> the lessons by their slug: a text beside the machines of a playground */
    public static function lessons(): array
    {
        if (self::$lessons === null) {
            self::$lessons = [];
            $places = array_column(self::playgrounds(), null, 'slug');
            foreach (require resource_path('terminal-lab/lessons.php') as $track => $rows) {
                foreach ($rows as $row) {
                    $place = $places[$row['play']];
                    self::$lessons[$row['slug']] = $row + ['track' => $track, 'free' => true, 'lesson' => true, 'day' => 0, 'xp' => 0, 'goals' => [], 'hints' => [], 'solution' => [], 'world' => $place['world'], 'start' => $place['start']];
                }
            }
        }

        return self::$lessons;
    }

    /** @return list<array<string, mixed>> the lessons and tasks of a course, in order */
    public static function items(string $track): array
    {
        $items = [];
        foreach (self::tasks() as $task) {
            if ($task['track'] === $track) {
                foreach (self::lessons() as $lesson) {
                    if ($lesson['track'] === $track && $lesson['before'] === $task['day']) {
                        $items[] = $lesson;
                    }
                }
                $items[] = $task;
            }
        }

        return $items;
    }

    public static function find(string $slug): ?array
    {
        return self::tasks()[$slug] ?? self::lessons()[$slug] ?? collect(self::playgrounds())->firstWhere('slug', $slug);
    }

    public static function level(array $task): string
    {
        return $task['xp'] <= 75 ? 'easy' : ($task['xp'] <= 100 ? 'medium' : 'hard');
    }

    /** @return array{km: string, en: string} */
    public static function text(array $pair): array
    {
        return ['km' => $pair[0], 'en' => $pair[1]];
    }

    /** @return list<array{host: string, command: string}> */
    public static function solution(array $task): array
    {
        return array_map(function ($row) use ($task) {
            [$host, $command] = is_array($row) ? $row : [$task['start'], $row];

            return ['host' => $host, 'command' => ltrim($command, '!')];
        }, $task['solution']);
    }
}
