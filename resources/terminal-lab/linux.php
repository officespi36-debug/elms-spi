<?php

// Ten days of Linux. The format is described in app/Support/TerminalCatalogue.php.

$log = implode("\n", [
    '08:01 login ok dara', '08:04 login failed admin 10.0.0.77', '08:05 login failed admin 10.0.0.77', '08:09 login ok sophea',
    '08:15 login failed root 10.0.0.81', '08:20 login ok vannak', '08:31 login failed admin 10.0.0.77', '08:40 login ok rithy', '08:52 login failed dara 10.0.0.12',
]) . "\n";
$pc = fn (array $more = []) => ['hosts' => ['server1' => $more]];

return [
    [
        'slug' => 'linux-files', 'title' => ['បង្កើតថត និងឯកសារ', 'Create folders and files'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['ក្រុមការងារត្រូវការកន្លែងទុកឯកសារគម្រោងនៅលើ `server1`។ អ្នកស្ថិតក្នុងថតផ្ទះ `/home/student` ស្រាប់។', 'The team needs a place for its project files on `server1`. You start in your home folder `/home/student`.'],
        'world' => $pc(),
        'goals' => [
            [['មានថត `/home/student/project/docs`', 'The folder `/home/student/project/docs` exists'], ['file', 'server1', '/home/student/project/docs', ['dir' => true]]],
            [['មានឯកសារទទេ `todo.txt` ក្នុងថត `project`', 'An empty file `todo.txt` is in `project`'], ['file', 'server1', '/home/student/project/todo.txt', ['is' => '']]],
            [['ឯកសារ `project/docs/readme.txt` មានអត្ថបទ `Hello ELMS`', 'The file `project/docs/readme.txt` holds the text `Hello ELMS`'], ['file', 'server1', '/home/student/project/docs/readme.txt', ['is' => 'Hello ELMS']]],
        ],
        'hints' => [['`mkdir -p` បង្កើតថតច្រើនជាន់ក្នុងពេលតែមួយ។', '`mkdir -p` creates several levels of folders at once.'], ['`echo អត្ថបទ > ឯកសារ` សរសេរអត្ថបទចូលឯកសារ។', '`echo text > file` writes text into a file.']],
        'solution' => ['mkdir -p project/docs', 'touch project/todo.txt', 'echo "Hello ELMS" > project/docs/readme.txt'],
    ],
    [
        'slug' => 'linux-copy-move', 'title' => ['ចម្លង ផ្លាស់ទី និងលុប', 'Copy, move and delete'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['ថត `inbox` រញ៉េរញ៉ៃ។ សូមរៀបចំវាឲ្យមានរបៀប។', 'The folder `inbox` is a mess. Put it in order.'],
        'world' => $pc(['files' => ['/home/student/inbox/report.txt' => "Report of term 1\n", '/home/student/inbox/photo-old.txt' => "old\n", '/home/student/inbox/plan.txt' => "Plan for next year\n", '/home/student/archive' => ['d' => 1]]]),
        'goals' => [
            [['ចម្លង `inbox/report.txt` ទៅ `archive/report.txt` ហើយទុកឯកសារដើមនៅដដែល', 'Copy `inbox/report.txt` to `archive/report.txt` and keep the original'], ['all', ['file', 'server1', '/home/student/archive/report.txt', ['is' => 'Report of term 1']], ['file', 'server1', '/home/student/inbox/report.txt', []]]],
            [['ប្តូរឈ្មោះ `inbox/plan.txt` ទៅ `inbox/plan-2027.txt`', 'Rename `inbox/plan.txt` to `inbox/plan-2027.txt`'], ['all', ['file', 'server1', '/home/student/inbox/plan-2027.txt', ['is' => 'Plan for next year']], ['file', 'server1', '/home/student/inbox/plan.txt', ['gone' => true]]]],
            [['លុប `inbox/photo-old.txt`', 'Delete `inbox/photo-old.txt`'], ['file', 'server1', '/home/student/inbox/photo-old.txt', ['gone' => true]]],
        ],
        'hints' => [['`cp` ចម្លង ហើយ `mv` ប្រើបានទាំងផ្លាស់ទី និងប្តូរឈ្មោះ។', '`cp` copies; `mv` both moves and renames.'], ['`rm ឯកសារ` លុបឯកសារ។ Linux មិនមានធុងសំរាមទេ។', '`rm file` deletes a file. Linux has no recycle bin here.']],
        'solution' => ['cp inbox/report.txt archive/', 'mv inbox/plan.txt inbox/plan-2027.txt', 'rm inbox/photo-old.txt'],
    ],
    [
        'slug' => 'linux-search-log', 'title' => ['ស្វែងរកក្នុងកំណត់ហេតុ', 'Search a log file'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['មានគេព្យាយាមចូល `server1` ដោយគ្មានសិទ្ធិ។ កំណត់ហេតុស្ថិតនៅ `/var/log/login.log`។', 'Someone keeps trying to get into `server1`. The log is `/var/log/login.log`.'],
        'world' => $pc(['files' => ['/var/log/login.log' => $log]]),
        'goals' => [
            [['ឯកសារ `/home/student/failed.txt` មានតែបន្ទាត់ដែលមានពាក្យ `failed`', 'The file `/home/student/failed.txt` holds only the lines with `failed`'], ['file', 'server1', '/home/student/failed.txt', ['is' => implode("\n", preg_grep('/failed/', explode("\n", $log)))]]],
            [['តើមានការចូលបរាជ័យប៉ុន្មានដង?', 'How many logins failed?'], ['answer', '/^5$/']],
            [['តើ address IP មួយណាព្យាយាមញឹកញាប់ជាងគេ?', 'Which IP address tried most often?'], ['answer', '/^10\.0\.0\.77$/']],
        ],
        'hints' => [['`grep ពាក្យ ឯកសារ` បង្ហាញតែបន្ទាត់ដែលមានពាក្យនោះ។ `grep -c` រាប់ឲ្យ។', '`grep word file` shows the lines with the word. `grep -c` counts them.'], ['សាកភ្ជាប់បញ្ជា៖ `cut -d " " -f 5 failed.txt | sort | uniq -c`', 'Try joining commands: `cut -d " " -f 5 failed.txt | sort | uniq -c`']],
        'solution' => ['grep failed /var/log/login.log > failed.txt', 'grep -c failed /var/log/login.log', 'cut -d " " -f 5 failed.txt | sort | uniq -c'],
        'answers' => [1 => '5', 2 => '10.0.0.77'],
    ],
    [
        'slug' => 'linux-permissions', 'title' => ['សិទ្ធិលើឯកសារ', 'File permissions'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['ស្គ្រីប `hello.sh` មិនទាន់ដំណើរការបានទេ ហើយឯកសារ `salary.txt` អ្នកណាក៏អានបាន។ សូមកែសិទ្ធិទាំងពីរ។', 'The script `hello.sh` cannot run yet, and anyone can read `salary.txt`. Fix both.'],
        'world' => $pc(['files' => ['/home/student/hello.sh' => "#!/bin/bash\necho \"Hello from \$USER\"\n", '/home/student/salary.txt' => "private\n"]]),
        'goals' => [
            [['`hello.sh` មានសិទ្ធិ `750`', '`hello.sh` has mode `750`'], ['file', 'server1', '/home/student/hello.sh', ['mode' => '750']]],
            [['`salary.txt` មានសិទ្ធិ `600` ដើម្បីឲ្យតែម្ចាស់អាន និងសរសេរបាន', '`salary.txt` has mode `600`: only the owner reads and writes'], ['file', 'server1', '/home/student/salary.txt', ['mode' => '600']]],
            [['ដំណើរការ `./hello.sh` បានជោគជ័យ', 'Run `./hello.sh` successfully'], ['ran', 'server1', '~(^|\s)(\./|/home/student/)hello\.sh~']],
        ],
        'hints' => [['លេខ ៣ ខ្ទង់គឺ ម្ចាស់ ក្រុម និងអ្នកដទៃ។ អាន = 4, សរសេរ = 2, ដំណើរការ = 1។', 'The three digits are owner, group and others. Read = 4, write = 2, run = 1.'], ['`ls -l` បង្ហាញសិទ្ធិបច្ចុប្បន្ន។ `chmod 750 hello.sh` កែវា។', '`ls -l` shows the modes. `chmod 750 hello.sh` changes one.']],
        'solution' => ['ls -l', 'chmod 750 hello.sh', 'chmod 600 salary.txt', './hello.sh'],
    ],
    [
        'slug' => 'linux-nologin-user', 'title' => ['គណនីដែលមិនអាចចូលប្រើ shell', 'A user without a login shell'], 'minutes' => 10, 'xp' => 75,
        'intro' => ['កម្មវិធី backup ត្រូវការគណនីមួយ ប៉ុន្តែគ្មានមនុស្សណាត្រូវចូលប្រើគណនីនោះទេ។', 'A backup program needs an account, but no person should ever log in with it.'],
        'world' => $pc(),
        'goals' => [
            [['មានអ្នកប្រើឈ្មោះ `backup`', 'A user named `backup` exists'], ['user', 'server1', 'backup', []]],
            [['shell របស់ `backup` គឺ `/usr/sbin/nologin`', 'The shell of `backup` is `/usr/sbin/nologin`'], ['user', 'server1', 'backup', ['shell' => '~^(/usr)?/sbin/nologin$~']]],
        ],
        'hints' => [['ការបង្កើតអ្នកប្រើត្រូវការសិទ្ធិ root៖ ដាក់ `sudo` ពីមុខបញ្ជា។', 'Adding users needs root: put `sudo` before the command.'], ['`useradd -s SHELL ឈ្មោះ` កំណត់ shell។ បើបង្កើតរួចហើយ ប្រើ `usermod -s`។', '`useradd -s SHELL name` sets the shell. For an existing user, use `usermod -s`.']],
        'solution' => ['sudo useradd -s /usr/sbin/nologin backup', 'grep backup /etc/passwd'],
    ],
    [
        'slug' => 'linux-shared-folder', 'title' => ['ក្រុម និងថតរួម', 'Groups and a shared folder'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['Dara និង Sophea ធ្វើការជាមួយគ្នា។ ពួកគេត្រូវការថតរួមមួយ ដែលអ្នកក្រៅក្រុមចូលមិនបាន។', 'Dara and Sophea work together. They need a shared folder that nobody outside the group can open.'],
        'world' => $pc(['users' => ['dara' => [], 'sophea' => []]]),
        'goals' => [
            [['មានក្រុម `dev` ហើយ `dara` និង `sophea` ជាសមាជិក', 'The group `dev` exists with `dara` and `sophea` as members'], ['all', ['user', 'server1', 'dara', ['group' => 'dev']], ['user', 'server1', 'sophea', ['group' => 'dev']]]],
            [['ថត `/srv/dev` ជារបស់ក្រុម `dev`', 'The folder `/srv/dev` belongs to the group `dev`'], ['file', 'server1', '/srv/dev', ['dir' => true, 'group' => 'dev']]],
            [['ថតមានសិទ្ធិ `2770`៖ ឯកសារថ្មីនឹងជារបស់ក្រុមដោយស្វ័យប្រវត្តិ', 'The folder has mode `2770`, so new files belong to the group too'], ['file', 'server1', '/srv/dev', ['dir' => true, 'mode' => '2770']]],
        ],
        'hints' => [['`groupadd` បង្កើតក្រុម ហើយ `usermod -aG ក្រុម អ្នកប្រើ` បន្ថែមសមាជិក។ កុំភ្លេច `-a`។', '`groupadd` makes a group; `usermod -aG group user` adds a member. Do not forget `-a`.'], ['`chgrp dev /srv/dev` ប្តូរក្រុមរបស់ថត។ លេខ `2` ខាងមុខគឺ setgid។', '`chgrp dev /srv/dev` changes the group. The leading `2` is the setgid bit.']],
        'solution' => ['sudo groupadd dev', 'sudo usermod -aG dev dara', 'sudo usermod -aG dev sophea', 'sudo mkdir /srv/dev', 'sudo chgrp dev /srv/dev', 'sudo chmod 2770 /srv/dev', 'ls -ld /srv/dev'],
    ],
    [
        'slug' => 'linux-temporary-user', 'title' => ['គណនីបណ្តោះអាសន្ន', 'A temporary account'], 'minutes' => 10, 'xp' => 75,
        'intro' => ['សិស្សហាត់ការឈ្មោះ Vannak ធ្វើការដល់ថ្ងៃទី 30 ខែមិថុនា ឆ្នាំ 2027។ គណនីត្រូវបិទដោយខ្លួនឯងនៅថ្ងៃនោះ។', 'Vannak is an intern until 30 June 2027. The account has to close by itself on that day.'],
        'world' => $pc(),
        'goals' => [
            [['មានអ្នកប្រើ `vannak` ជាមួយថតផ្ទះ `/home/vannak`', 'The user `vannak` exists with the home folder `/home/vannak`'], ['all', ['user', 'server1', 'vannak', []], ['file', 'server1', '/home/vannak', ['dir' => true, 'owner' => 'vannak']]]],
            [['គណនីផុតកំណត់នៅ `2027-06-30`', 'The account expires on `2027-06-30`'], ['user', 'server1', 'vannak', ['expires' => '2027-06-30']]],
        ],
        'hints' => [['`useradd -m` បង្កើតថតផ្ទះ ហើយ `-e YYYY-MM-DD` កំណត់ថ្ងៃផុតកំណត់។', '`useradd -m` makes the home folder and `-e YYYY-MM-DD` sets the end date.'], ['ពិនិត្យដោយ `sudo chage -l vannak`។', 'Check it with `sudo chage -l vannak`.']],
        'solution' => ['sudo useradd -m -e 2027-06-30 vannak', 'sudo chage -l vannak'],
    ],
    [
        'slug' => 'linux-bash-script', 'title' => ['ស្គ្រីប Bash សម្រាប់ backup', 'A Bash backup script'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['ថត `website` ត្រូវចម្លងទុករាល់ថ្ងៃ។ សូមសរសេរស្គ្រីបមួយឲ្យធ្វើការងារនេះ។', 'The folder `website` has to be copied every day. Write a script that does it.'],
        'world' => $pc(['files' => ['/home/student/website/index.html' => "<h1>ELMS</h1>\n", '/home/student/website/style.css' => "h1 { color: navy }\n"]]),
        'goals' => [
            [['ស្គ្រីប `/home/student/backup.sh` ចាប់ផ្តើមដោយ `#!/bin/bash` និងមានបញ្ជា `cp`', 'The script `/home/student/backup.sh` starts with `#!/bin/bash` and uses `cp`'], ['file', 'server1', '/home/student/backup.sh', ['has' => '~^#!/bin/bash[\s\S]*\bcp\b~']]],
            [['ស្គ្រីបអាចដំណើរការបាន (សិទ្ធិ `x`)', 'The script may be run (mode `x`)'], ['file', 'server1', '/home/student/backup.sh', ['runs' => true]]],
            [['ក្រោយដំណើរការ មានឯកសារ `/home/student/backup/website/index.html`', 'After running it, `/home/student/backup/website/index.html` exists'], ['all', ['ran', 'server1', '~backup\.sh~'], ['file', 'server1', '/home/student/backup/website/index.html', ['is' => '<h1>ELMS</h1>']]]],
        ],
        'hints' => [['`nano backup.sh` បើកកន្លែងសរសេរ។ ស្គ្រីបគឺជាបញ្ជាធម្មតា មួយបន្ទាត់មួយបញ្ជា។', '`nano backup.sh` opens the editor. A script is ordinary commands, one per line.'], ['ក្នុងស្គ្រីប៖ `mkdir -p /home/student/backup` រួច `cp -r /home/student/website /home/student/backup/`', 'In the script: `mkdir -p /home/student/backup`, then `cp -r /home/student/website /home/student/backup/`']],
        'solution' => ['echo \'#!/bin/bash\' > backup.sh', 'echo \'mkdir -p /home/student/backup\' >> backup.sh', 'echo \'cp -r /home/student/website /home/student/backup/\' >> backup.sh', 'chmod +x backup.sh', './backup.sh'],
    ],
    [
        'slug' => 'linux-cron', 'title' => ['ការងារដែលដំណើរការតាមម៉ោង', 'A scheduled job'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['ស្គ្រីប `/home/student/backup.sh` មានស្រាប់ហើយ។ ឥឡូវធ្វើឲ្យវាដំណើរការដោយខ្លួនឯង។', 'The script `/home/student/backup.sh` is ready. Now make it run by itself.'],
        'world' => $pc(['files' => ['/home/student/backup.sh' => ['c' => "#!/bin/bash\necho done\n", 'm' => '755']]]),
        'goals' => [
            [['crontab របស់ `student` ដំណើរការ `/home/student/backup.sh` រៀងរាល់យប់ ម៉ោង 2:30', 'The crontab of `student` runs `/home/student/backup.sh` every night at 2:30'], ['cron', 'server1', 'student', '~^\s*30 0?2 \* \* \* .*?/home/student/backup\.sh~m']],
            [['បន្ទាត់ទីពីរសរសេរ `date` ចូល `/home/student/time.log` រៀងរាល់ 5 នាទី', 'A second line adds `date` to `/home/student/time.log` every 5 minutes'], ['cron', 'server1', 'student', '~^\s*\*/5 \* \* \* \* date\s*>>\s*(/home/student/)?time\.log~m']],
        ],
        'hints' => [['បន្ទាត់ cron មាន ៥ កន្លែង៖ នាទី ម៉ោង ថ្ងៃ ខែ ថ្ងៃសប្តាហ៍ រួចទើបបញ្ជា។', 'A cron line has five places: minute, hour, day, month, weekday; then the command.'], ['`crontab -e` បើកកន្លែងកែ។ `*/5` មានន័យថា រៀងរាល់ 5។', '`crontab -e` opens the editor. `*/5` means every 5.']],
        'solution' => ['echo "30 2 * * * /home/student/backup.sh" > jobs', 'echo "*/5 * * * * date >> /home/student/time.log" >> jobs', 'crontab jobs', 'crontab -l'],
    ],
    [
        'slug' => 'linux-web-server', 'title' => ['ដំឡើងម៉ាស៊ីនបម្រើវេប', 'Set up a web server'], 'minutes' => 20, 'xp' => 125,
        'intro' => ['សាលាចង់បានទំព័រវេបមួយនៅលើ `server1`។ សូមដំឡើង nginx ឲ្យដំណើរការ ទោះបីម៉ាស៊ីនបើកឡើងវិញក៏ដោយ។', 'The school wants a web page on `server1`. Install nginx and keep it running even after a restart.'],
        'world' => $pc(),
        'goals' => [
            [['`nginx` ត្រូវបានដំឡើង និងកំពុងដំណើរការ', '`nginx` is installed and running'], ['service', 'server1', 'nginx', ['active' => true]]],
            [['`nginx` ចាប់ផ្តើមដោយខ្លួនឯងពេលបើកម៉ាស៊ីន', '`nginx` starts by itself when the machine starts'], ['service', 'server1', 'nginx', ['enabled' => true]]],
            [['ទំព័រ `/var/www/html/index.html` មានអត្ថបទ `Welcome to ELMS`', 'The page `/var/www/html/index.html` holds `Welcome to ELMS`'], ['file', 'server1', '/var/www/html/index.html', ['has' => '~Welcome to ELMS~']]],
            [['`curl http://localhost` បានចម្លើយ', '`curl http://localhost` gets an answer'], ['ran', 'server1', '~curl .*(localhost|127\.0\.0\.1|server1)~']],
        ],
        'hints' => [['`sudo apt install nginx` ដំឡើង ហើយ `systemctl start` និង `systemctl enable` គ្រប់គ្រងវា។', '`sudo apt install nginx` installs it; `systemctl start` and `systemctl enable` control it.'], ['`sudo echo ... > ឯកសារ` មិនដំណើរការទេ ព្រោះ `>` មិនមែនជា root។ សាក `echo ... | sudo tee ឯកសារ`។', '`sudo echo ... > file` fails because `>` is not root. Try `echo ... | sudo tee file`.']],
        'solution' => ['sudo apt install nginx', 'sudo systemctl start nginx', 'sudo systemctl enable nginx', 'echo "Welcome to ELMS" | sudo tee /var/www/html/index.html', 'curl http://localhost'],
    ],
];
