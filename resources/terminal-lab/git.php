<?php

// Seven days of Git. The format is described in app/Support/TerminalCatalogue.php.

$home = '/home/student';
$config = ["{$home}/.gitconfig" => "[user]\n\tname = Sok Dara\n\temail = dara@spi.lab\n"];
$pc = fn (array $files, array $setup = [], array $more = []) => ['hosts' => ['laptop' => ['files' => $config + $files]], 'setup' => $setup] + $more;
$url = 'https://git.spi.lab/school-site.git';

return [
    [
        'slug' => 'git-first-commit', 'title' => ['Repository និង commit ដំបូង', 'Your first repository and commit'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['Git ចងចាំគ្រប់កំណែនៃការងាររបស់អ្នក។ ថត `site` មានទំព័រមួយរួចហើយ តែមិនទាន់មាន Git ទេ។', 'Git remembers every version of your work. The folder `site` already has a page, but no Git yet.'],
        'world' => ['hosts' => ['laptop' => ['files' => ["{$home}/site/index.html" => "<h1>SPI</h1>\n"]]]],
        'goals' => [
            [['ថត `/home/student/site` ជា Git repository', 'The folder `/home/student/site` is a Git repository'], ['git', 'laptop', "{$home}/site", []]],
            [['Git ស្គាល់ឈ្មោះ និងអ៊ីមែលរបស់អ្នក', 'Git knows your name and your email'], ['file', 'laptop', "{$home}/.gitconfig", ['has' => '/name = \S.*email = \S|email = \S.*name = \S/s']]],
            [['`index.html` នៅក្នុង commit មួយដែលមានសារ `Add home page`', '`index.html` is in a commit with the message `Add home page`'], ['git', 'laptop', "{$home}/site", ['commits' => 1, 'message' => '/^add home page$/i', 'has' => ['index.html' => '/SPI/']]]],
        ],
        'hints' => [['`cd site` រួច `git init`។ កំណត់ឈ្មោះដោយ `git config --global user.name "ឈ្មោះ"` និង `user.email`។', 'Go in with `cd site`, then `git init`. Set your name with `git config --global user.name "NAME"`, and `user.email` too.'], ['ការរក្សាទុកមានពីរជំហាន៖ `git add index.html` រួច `git commit -m "សារ"`។', 'Saving takes two steps: `git add index.html`, then `git commit -m "MESSAGE"`.']],
        'solution' => ['cd site', 'git init', 'git config --global user.name "Sok Dara"', 'git config --global user.email dara@spi.lab', 'git add index.html', 'git commit -m "Add home page"', 'git log'],
    ],
    [
        'slug' => 'git-history', 'title' => ['មើលប្រវត្តិ និងយកឯកសារត្រឡប់មកវិញ', 'Read the history and get a file back'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['Repository `shop` មានប្រវត្តិរួចហើយ។ មាននរណាម្នាក់ធ្វើឲ្យ `price.txt` ខូច តែមិនទាន់ commit ទេ។', 'The repository `shop` already has a history. Somebody broke `price.txt`, but has not committed it.'],
        'world' => $pc(["{$home}/shop/price.txt" => "rice 4000\n"], [
            'cd shop', 'git init', 'git add .', 'git commit -m "Add price list"', 'echo "fish 12000" >> price.txt', 'git commit -am "Add fish"',
            "sed -i 's/rice 4000/rice 4500/' price.txt", 'git commit -am "Raise the price of rice"', 'echo "Open 7:00" > hours.txt', 'git add .', 'git commit -m "Add opening hours"', 'echo oops > price.txt',
        ]),
        'goals' => [
            [['តើមាន commit ប៉ុន្មាន?', 'How many commits are there?'], ['answer', '/^4$/']],
            [['តើតម្លៃ `rice` ថ្មីស្មើប៉ុន្មានក្នុង commit ចុងក្រោយ?', 'What is the new price of `rice` in the last commit?'], ['answer', '/^4500$/']],
            [['`price.txt` ត្រឡប់ទៅដូចក្នុង commit ចុងក្រោយវិញ', '`price.txt` is again as it was in the last commit'], ['file', 'laptop', "{$home}/shop/price.txt", ['is' => "rice 4500\nfish 12000"]]],
        ],
        'hints' => [['`git log --oneline` បង្ហាញ commit ក្នុងមួយបន្ទាត់ៗ ហើយ `git show លេខ` បង្ហាញអ្វីដែលបានកែ។', '`git log --oneline` shows one commit on each line; `git show NUMBER` shows what it changed.'], ['`git diff` បង្ហាញអ្វីដែលមិនទាន់រក្សាទុក។ `git restore ឯកសារ` បោះបង់វា។', '`git diff` shows what is not saved yet. `git restore FILE` throws it away.']],
        'solution' => ['cd shop', 'git log --oneline', 'git show HEAD~1', 'git diff', 'git restore price.txt', 'cat price.txt'],
        'answers' => [0 => '4', 1 => '4500'],
    ],
    [
        'slug' => 'git-branch', 'title' => ['ធ្វើការលើ branch', 'Work on a branch'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['អ្នកចង់បន្ថែមទំព័រទំនាក់ទំនង ដោយមិនប៉ះពាល់ `main` ទាល់តែវាចប់។', 'You want to add a contact page without touching `main` until it is ready.'],
        'world' => $pc(["{$home}/site/index.html" => "<h1>SPI</h1>\n"], ['cd site', 'git init', 'git add .', 'git commit -m "Add home page"']),
        'goals' => [
            [['ធ្លាប់មាន branch `contact` ដែលបង្កើតដោយអ្នក', 'You made a branch named `contact`'], ['ran', 'laptop', '/^git (switch -c|checkout -b|branch) contact\b/']],
            [['`contact.html` មានអត្ថបទ `Contact us` ហើយនៅក្នុង `main`', '`contact.html` holds the text `Contact us` and is in `main`'], ['git', 'laptop', "{$home}/site", ['on' => 'main', 'commits' => 2, 'has' => ['contact.html' => '/Contact us/', 'index.html' => '/SPI/']]]],
            [['branch `contact` ត្រូវបានលុបក្រោយ merge', 'The branch `contact` is deleted after the merge'], ['all', ['ran', 'laptop', '/^git merge contact\b/'], ['git', 'laptop', "{$home}/site", ['no_branch' => ['contact']]]]],
        ],
        'hints' => [['`git switch -c contact` បង្កើត branch ហើយប្តូរទៅវាភ្លាម។', '`git switch -c contact` makes a branch and moves to it.'], ['ត្រឡប់ទៅ `main` មុន រួច `git merge contact` និង `git branch -d contact`។', 'Go back to `main` first, then `git merge contact` and `git branch -d contact`.']],
        'solution' => ['cd site', 'git switch -c contact', 'echo "<h1>Contact us</h1>" > contact.html', 'git add contact.html', 'git commit -m "Add contact page"', 'git switch main', 'git merge contact', 'git branch -d contact'],
    ],
    [
        'slug' => 'git-conflict', 'title' => ['ដោះស្រាយ conflict', 'Solve a merge conflict'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['មនុស្សពីរនាក់បានកែបន្ទាត់ដដែលក្នុង `site/title.txt`៖ `main` សរសេរ `Saint Paul Institute` ហើយ branch `khmer` សរសេរ `SPI Cambodia`។', 'Two people changed the same line of `site/title.txt`: `main` says `Saint Paul Institute`, the branch `khmer` says `SPI Cambodia`.'],
        'world' => $pc(["{$home}/site/title.txt" => "SPI\n"], ['cd site', 'git init', 'git add .', 'git commit -m "Add title"', 'git switch -c khmer', 'echo "SPI Cambodia" > title.txt', 'git commit -am "Name the country"', 'git switch main', 'echo "Saint Paul Institute" > title.txt', 'git commit -am "Write the full name"']),
        'goals' => [
            [['`khmer` ត្រូវបាន merge ចូល `main`', '`khmer` is merged into `main`'], ['git', 'laptop', "{$home}/site", ['on' => 'main', 'merged' => true, 'settled' => true, 'message' => '/^Name the country$/']]],
            [['`title.txt` ក្នុង commit ចុងក្រោយមានតែបន្ទាត់ `Saint Paul Institute, Cambodia`', '`title.txt` in the last commit holds only the line `Saint Paul Institute, Cambodia`'], ['git', 'laptop', "{$home}/site", ['has' => ['title.txt' => '/^Saint Paul Institute, Cambodia\s*$/']]]],
        ],
        'hints' => [['`git merge khmer` នឹងឈប់ ហើយសរសេរសញ្ញា `<<<<<<<` ចូលឯកសារ។ បើកវាដោយ `nano title.txt`។', '`git merge khmer` stops and writes the marks `<<<<<<<` into the file. Open it with `nano title.txt`.'], ['លុបសញ្ញាទាំងបី ទុកតែបន្ទាត់ត្រឹមត្រូវ រួច `git add title.txt` និង `git commit -m "Merge khmer"`។', 'Remove the three marks, keep the right line, then `git add title.txt` and `git commit -m "Merge khmer"`.']],
        'solution' => ['cd site', '!git merge khmer', 'cat title.txt', 'echo "Saint Paul Institute, Cambodia" > title.txt', 'git add title.txt', 'git commit -m "Merge khmer"', 'git log --oneline --graph'],
    ],
    [
        'slug' => 'git-ignore', 'title' => ['កុំឲ្យពាក្យសម្ងាត់ចូល Git', 'Keep passwords out of Git'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['ឯកសារ `.env` មានពាក្យសម្ងាត់ ហើយត្រូវបាន commit ដោយច្រឡំក្នុង `app`។ ឯកសារ `*.log` ក៏មិនគួរនៅក្នុង Git ដែរ។', 'The file `.env` holds a password and was committed to `app` by mistake. The `*.log` files do not belong in Git either.'],
        'world' => $pc(["{$home}/app/.env" => "DB_PASSWORD=secret\n", "{$home}/app/app.txt" => "app\n"], ['cd app', 'git init', 'git add .', 'git commit -m "Add app"', 'echo started > debug.log']),
        'goals' => [
            [['`.gitignore` ដែលមាន `.env` និង `*.log` នៅក្នុង commit ចុងក្រោយ', 'A `.gitignore` with `.env` and `*.log` is in the last commit'], ['git', 'laptop', "{$home}/app", ['has' => ['.gitignore' => '/^(?=.*^\/?\.env\s*$)(?=.*^\*\.log\s*$)/ms']]]],
            [['Git លែងតាមដាន `.env` និង `debug.log`', 'Git no longer tracks `.env` or `debug.log`'], ['git', 'laptop', "{$home}/app", ['commits' => 2, 'lacks' => ['.env', 'debug.log']]]],
            [['ឯកសារ `.env` នៅលើម៉ាស៊ីនដដែល', 'The file `.env` is still on the machine'], ['file', 'laptop', "{$home}/app/.env", ['has' => '/secret/']]],
        ],
        'hints' => [['`echo ".env" > .gitignore` រួច `echo "*.log" >> .gitignore`។', 'Write it with `echo ".env" > .gitignore`, then `echo "*.log" >> .gitignore`.'], ['`.gitignore` មិនប៉ះឯកសារដែលតាមដានរួចទេ៖ `git rm --cached .env` ឈប់តាមដាន តែមិនលុបឯកសារ។', '`.gitignore` does not touch files that are already tracked: `git rm --cached .env` stops tracking without deleting the file.']],
        'solution' => ['cd app', 'echo ".env" > .gitignore', 'echo "*.log" >> .gitignore', 'git rm --cached .env', 'git add .gitignore', 'git commit -m "Stop tracking secrets"', 'git status'],
    ],
    [
        'slug' => 'git-undo', 'title' => ['ត្រឡប់ commit ដែលខុស', 'Take back a bad commit'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['ក្នុង `shop` commit `Give everything away` បានធ្វើឲ្យតម្លៃខុស ហើយមាន commit ថ្មីមួយទៀតក្រោយវា។ អ្នកដទៃបានយក commit ទាំងនោះទៅហើយ ដូច្នេះប្រវត្តិមិនត្រូវលុបទេ។', 'In `shop` the commit `Give everything away` broke the prices, and a newer commit came after it. Others already have these commits, so the history must stay.'],
        'world' => $pc(["{$home}/shop/price.txt" => "rice 4500\nfish 12000\n"], ['cd shop', 'git init', 'git add .', 'git commit -m "Add prices"', "sed -i 's/12000/0/' price.txt", 'git commit -am "Give everything away"', 'echo "Open 7:00" > hours.txt', 'git add .', 'git commit -m "Add opening hours"', 'echo draft > notes.txt', 'git add notes.txt']),
        'goals' => [
            [['`price.txt` ក្នុង commit ចុងក្រោយមាន `fish 12000` វិញ', '`price.txt` in the last commit says `fish 12000` again'], ['git', 'laptop', "{$home}/shop", ['has' => ['price.txt' => '/fish 12000/', 'hours.txt' => '/7:00/']]]],
            [['commit ចាស់ទាំង 3 នៅមាន ហើយមាន commit revert ថ្មី', 'The 3 old commits are still there, with a new revert commit'], ['git', 'laptop', "{$home}/shop", ['commits' => 4, 'message' => '/^Give everything away$/']]],
            [['`notes.txt` មិននៅក្នុង commit ណាមួយ តែនៅលើម៉ាស៊ីន', '`notes.txt` is in no commit, but still on the machine'], ['all', ['git', 'laptop', "{$home}/shop", ['commits' => 4, 'lacks' => ['notes.txt']]], ['file', 'laptop', "{$home}/shop/notes.txt", []]]],
        ],
        'hints' => [['`notes.txt` ត្រូវបាន `add` រួចហើយ។ `git restore --staged notes.txt` ដកវាចេញវិញ។', '`notes.txt` has been added already. `git restore --staged notes.txt` takes it out again.'], ['រកលេខ commit ដោយ `git log --oneline` រួច `git revert លេខ` បង្កើត commit ថ្មីដែលធ្វើផ្ទុយពីវា។', 'Find the number with `git log --oneline`; `git revert NUMBER` makes a new commit that does the opposite.']],
        'solution' => ['cd shop', 'git status', 'git restore --staged notes.txt', 'git log --oneline', 'git revert HEAD~1', 'cat price.txt'],
    ],
    [
        'slug' => 'git-remote', 'title' => ['ធ្វើការជាមួយក្រុមតាម remote', 'Work with a team through a remote'], 'minutes' => 25, 'xp' => 125,
        'intro' => ["Repository របស់ក្រុមស្ថិតនៅ `{$url}`។ អ្នកមាន clone ក្នុង `school-site` ហើយ តែសុភាបាន push ការងារថ្មីក្រោយពីនោះ។", "The team keeps its repository at `{$url}`. You already have a clone in `school-site`, but Sophea has pushed new work since then."],
        'world' => $pc([], [
            "git clone {$url} /tmp/sophea", 'cd /tmp/sophea', 'echo "<h1>SPI</h1>" > index.html', 'git add .', 'git commit -m "Add home page"', 'git push -u origin main',
            'cd', "git clone {$url}", 'cd /tmp/sophea', 'echo "<h1>News</h1>" > news.html', 'git add .', 'git commit -m "Add news page"', 'git push', 'cd', 'rm -rf /tmp/sophea',
        ], ['remotes' => [$url]]),
        'goals' => [
            [['`about.html` របស់អ្នក ដែលមាន `About SPI` នៅលើ remote', 'Your `about.html`, with the text `About SPI`, is on the remote'], ['remote', $url, 'main', ['has' => ['about.html' => '/About SPI/']]]],
            [['ការងាររបស់សុភា (`news.html`) នៅលើ remote ដដែល', 'The work of Sophea (`news.html`) is still on the remote'], ['remote', $url, 'main', ['commits' => 3, 'message' => '/^Add news page$/', 'has' => ['news.html' => '/News/']]]],
        ],
        'hints' => [['commit ការងាររបស់អ្នក រួច `git push`។ បើត្រូវបានបដិសេធ នោះ remote មានអ្វីដែលអ្នកមិនទាន់មាន។', 'Commit your work, then `git push`. When it is rejected, the remote has something that you do not have yet.'], ['`git pull` យកការងារអ្នកដទៃមកបញ្ចូលជាមួយរបស់អ្នក រួច `git push` ម្តងទៀត។ កុំប្រើ `--force`។', '`git pull` joins the work of others with yours; then `git push` again. Do not use `--force`.']],
        'solution' => ['cd school-site', 'echo "<h1>About SPI</h1>" > about.html', 'git add about.html', 'git commit -m "Add about page"', '!git push', 'git pull', 'git push', 'git log --oneline --graph'],
    ],
];
