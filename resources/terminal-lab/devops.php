<?php

// Six days of DevOps: pipelines (CI) and Terraform. The format is described in app/Support/TerminalCatalogue.php.

$home = '/home/student';
$config = ["{$home}/.gitconfig" => "[user]\n\tname = Sok Dara\n\temail = dara@spi.lab\n"];
$url = 'https://git.spi.lab/school-site.git';
$start = ["git clone {$url}", 'cd school-site', 'echo "<title>ELMS</title>" > index.html', 'echo "<h1>Welcome</h1>" >> index.html'];
$push = ['git add .', 'git commit -m "Add site"', 'git push -u origin main'];
$flow = "cat > .github/workflows/check.yml <<EOF\nname: Check\non: push\njobs:\n  test:\n    runs-on: ubuntu-latest\n    steps:\n      - uses: actions/checkout@v4\n      - name: Title\n        run: grep -q ELMS index.html\nEOF";
$work = fn (array $setup) => ['hosts' => ['laptop' => ['files' => $config]], 'remotes' => [$url], 'setup' => $setup];
$infra = fn (array $files, array $setup = []) => ['hosts' => ['laptop' => ['files' => $files]], 'setup' => $setup];

return [
    [
        'slug' => 'ci-first', 'title' => ['Pipeline ដំបូង', 'Your first pipeline'], 'minutes' => 20, 'xp' => 75,
        'intro' => ['Pipeline ពិនិត្យកូដដោយស្វ័យប្រវត្តិរាល់ពេល push។ ឯកសាររបស់វានៅក្នុង `.github/workflows/`។ Repository គឺ `school-site`។', 'A pipeline checks the code by itself after every push. Its file is in `.github/workflows/`. The repository is `school-site`.'],
        'world' => $work([...$start, ...$push]),
        'goals' => [
            [['`.github/workflows/check.yml` នៅលើ remote', '`.github/workflows/check.yml` is on the remote'], ['remote', $url, 'main', ['has' => ['.github/workflows/check.yml' => '/jobs:/']]]],
            [['pipeline យកកូដមក (`actions/checkout`) រួចពិនិត្យថា `index.html` មាន `ELMS`', 'The pipeline gets the code (`actions/checkout`) and checks that `index.html` holds `ELMS`'], ['remote', $url, 'main', ['has' => ['.github/workflows/check.yml' => '/actions\/checkout.*grep.*ELMS.*index\.html/s']]]],
            [['ការដំណើរការចុងក្រោយជោគជ័យ', 'The last run succeeded'], ['ci', $url, []]],
        ],
        'hints' => [['`mkdir -p .github/workflows` រួចសរសេរឯកសារដោយ `nano`៖ `name`, `on: push` និង `jobs`។', '`mkdir -p .github/workflows`, then write the file with `nano`: `name`, `on: push` and `jobs`.'], ['job មួយត្រូវការ `runs-on: ubuntu-latest` និង `steps`៖ មួយជា `uses: actions/checkout@v4` មួយទៀតជា `run: grep -q ELMS index.html`។ មើលលទ្ធផលដោយ `gh run view --log`។', 'A job needs `runs-on: ubuntu-latest` and `steps`: one is `uses: actions/checkout@v4`, another `run: grep -q ELMS index.html`. See the result with `gh run view --log`.']],
        'solution' => ['cd school-site', 'mkdir -p .github/workflows', $flow, 'git add .', 'git commit -m "Add pipeline"', 'git push', 'gh run view --log'],
    ],
    [
        'slug' => 'ci-fix', 'title' => ['ជួសជុល pipeline ក្រហម', 'Repair a red pipeline'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['ការដំណើរការចុងក្រោយក្នុង `school-site` បរាជ័យ។ អាន log ហើយជួសជុលកូដ មិនមែនតេស្តទេ។', 'The last run in `school-site` failed. Read the log and repair the code, not the test.'],
        'world' => $work([...$start, 'mkdir -p .github/workflows', $flow, "echo '      - name: Description' >> .github/workflows/check.yml", "echo '        run: bash test.sh' >> .github/workflows/check.yml", "cat > test.sh <<'EOF'\nset -e\ngrep -q \"Welcome\" index.html\ntest -f about.html\ngrep -q \"Phnom Penh\" about.html\nEOF", ...$push]),
        'goals' => [
            [['ការដំណើរការចុងក្រោយជោគជ័យ', 'The last run succeeded'], ['ci', $url, ['steps' => '/Title.*Description/s']]],
            [['`test.sh` មិនត្រូវបានកែ', '`test.sh` has not been changed'], ['all', ['remote', $url, 'main', ['commits' => 2, 'has' => ['test.sh' => '/test -f about\.html\n.*Phnom Penh/']]]]],
        ],
        'hints' => [['`gh run list` រួច `gh run view --log-failed` បង្ហាញជំហានដែលបរាជ័យ។ `cat test.sh` បង្ហាញអ្វីដែលវាត្រូវការ។', '`gh run list`, then `gh run view --log-failed` shows the step that failed. `cat test.sh` shows what it wants.'], ['តេស្តត្រូវការ `about.html` ដែលមាន `Phnom Penh`។ សាកលើម៉ាស៊ីនមុន៖ `bash test.sh; echo $?`។', 'The test wants an `about.html` with `Phnom Penh`. Try it on your machine first: `bash test.sh; echo $?`.']],
        'solution' => ['cd school-site', 'gh run view --log-failed', 'cat test.sh', 'echo "<p>Phnom Penh</p>" > about.html', 'bash test.sh', 'git add about.html', 'git commit -m "Add about page"', 'git push', 'gh run list'],
    ],
    [
        'slug' => 'ci-build', 'title' => ['តេស្តមុន រួចទើប build image', 'Test first, then build an image'], 'minutes' => 25, 'xp' => 125,
        'intro' => ['Pipeline ពិតមាន job ច្រើន។ job `build` ត្រូវរង់ចាំ `test` ជាប់សិន រួចទើបបង្កើត Docker image។ `Dockerfile` មានរួចហើយ។', 'Real pipelines have several jobs. The job `build` has to wait until `test` has passed, and then builds a Docker image. The `Dockerfile` is already there.'],
        'world' => $work([...$start, "cat > Dockerfile <<EOF\nFROM nginx:alpine\nCOPY index.html /usr/share/nginx/html/\nEOF", 'mkdir -p .github/workflows', $flow, ...$push]),
        'goals' => [
            [['job `build` មាន `needs: test`', 'The job `build` has `needs: test`'], ['remote', $url, 'main', ['has' => ['.github/workflows/check.yml' => '/^  build:.*needs:\s*(\[\s*)?test/ms']]]],
            [['job `build` បង្កើត image ដោយ `docker build`', 'The job `build` makes the image with `docker build`'], ['remote', $url, 'main', ['has' => ['.github/workflows/check.yml' => '/^  build:.*docker build/ms']]]],
            [['ការដំណើរការចុងក្រោយជោគជ័យ ទាំង `test` ទាំង `build`', 'The last run succeeded, with both `test` and `build`'], ['ci', $url, ['steps' => '/test \/.*build \//s']]],
        ],
        'hints' => [['job នីមួយៗដំណើរការលើម៉ាស៊ីនថ្មី ដូច្នេះ `build` ត្រូវការ `actions/checkout` របស់ខ្លួន។', 'Each job runs on a new machine, so `build` needs its own `actions/checkout`.'], ['នៅកម្រិតដូច `test:` បន្ថែម `build:` ជាមួយ `needs: test`, `runs-on` និង `run: docker build -t school-site .`។', 'At the same level as `test:` add `build:` with `needs: test`, `runs-on` and `run: docker build -t school-site .`.']],
        'solution' => ['cd school-site', "cat >> .github/workflows/check.yml <<EOF\n  build:\n    needs: test\n    runs-on: ubuntu-latest\n    steps:\n      - uses: actions/checkout@v4\n      - name: Image\n        run: docker build -t school-site .\nEOF", 'git commit -am "Build an image"', 'git push', 'gh run view --log'],
    ],
    [
        'slug' => 'tf-first', 'title' => ['Terraform៖ ពិពណ៌នា រួច apply', 'Terraform: describe, then apply'], 'minutes' => 20, 'xp' => 75,
        'intro' => ['ជាមួយ Terraform អ្នកសរសេរអ្វីដែលគួរមាន ហើយវាបង្កើតឲ្យ។ ទីនេះវាបង្កើតឯកសារដោយ resource `local_file`។ ធ្វើការក្នុងថត `infra`។', 'With Terraform you write what should exist, and it makes it. Here it makes files, with the resource `local_file`. Work in the folder `infra`.'],
        'world' => $infra(["{$home}/infra" => ['d' => 1]]),
        'goals' => [
            [['`infra/main.tf` មាន resource `local_file`', '`infra/main.tf` has a resource `local_file`'], ['file', 'laptop', "{$home}/infra/main.tf", ['has' => '/resource\s+"local_file"\s+"\w+"/']]],
            [['អ្នកបានមើល plan មុន', 'You looked at the plan first'], ['ran', 'laptop', '/^terraform plan\b/']],
            [['Terraform បានបង្កើត `infra/hello.txt` ដែលមាន `Hello ELMS`', 'Terraform made `infra/hello.txt` with the text `Hello ELMS`'], ['all', ['file', 'laptop', "{$home}/infra/hello.txt", ['has' => '/^Hello ELMS\s*$/']], ['file', 'laptop', "{$home}/infra/terraform.tfstate", ['has' => '/hello\.txt/']]]],
        ],
        'hints' => [['resource មួយមាន `filename = "hello.txt"` និង `content = "Hello ELMS"`។ `terraform help` បង្ហាញឧទាហរណ៍។', 'The resource has `filename = "hello.txt"` and `content = "Hello ELMS"`. `terraform help` shows an example.'], ['លំដាប់៖ `terraform init`, `terraform plan`, `terraform apply` រួចវាយ `yes`។', 'The order: `terraform init`, `terraform plan`, `terraform apply`, and then type `yes`.']],
        'solution' => ['cd infra', "cat > main.tf <<EOF\nresource \"local_file\" \"hello\" {\n  filename = \"hello.txt\"\n  content  = \"Hello ELMS\"\n}\nEOF", 'terraform init', 'terraform plan', ['laptop', 'terraform apply', ['yes']], 'cat hello.txt'],
    ],
    [
        'slug' => 'tf-variables', 'title' => ['Variable និង output', 'Variables and outputs'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['កូដក្នុង `infra` សរសេរឈ្មោះបន្ទប់ផ្ទាល់។ ធ្វើឲ្យវាប្រើឡើងវិញបានដោយ variable `room`។', 'The code in `infra` has the name of the room written into it. Make it reusable with a variable `room`.'],
        'world' => $infra(["{$home}/infra/main.tf" => "resource \"local_file\" \"sign\" {\n  filename = \"sign.txt\"\n  content  = \"Room A1\"\n}\n"], ['cd infra', 'terraform init', 'terraform apply -auto-approve']),
        'goals' => [
            [['មាន variable `room` ហើយ `content` ប្រើ `var.room`', 'There is a variable `room`, and `content` uses `var.room`'], ['any', ['file', 'laptop', "{$home}/infra/main.tf", ['has' => '/^(?=.*variable\s+"room")(?=.*content\s*=.*var\.room)/s']], ['all', ['file', 'laptop', "{$home}/infra/variables.tf", ['has' => '/variable\s+"room"/']], ['file', 'laptop', "{$home}/infra/main.tf", ['has' => '/content\s*=.*var\.room/']]]]],
            [['`sign.txt` មាន `Room B2` ដោយ apply របស់ Terraform', '`sign.txt` says `Room B2`, applied by Terraform'], ['all', ['file', 'laptop', "{$home}/infra/sign.txt", ['has' => '/^Room B2\s*$/']], ['file', 'laptop', "{$home}/infra/terraform.tfstate", ['has' => '/Room B2/']]]],
            [['output `file` បង្ហាញឈ្មោះឯកសារ', 'An output `file` shows the name of the file'], ['file', 'laptop', "{$home}/infra/terraform.tfstate", ['has' => '/"outputs":\s*\{[^}]*"file":\s*"[^"]*sign\.txt"/s']]],
        ],
        'hints' => [['`variable "room" { default = "A1" }` ហើយ `content = "Room ${var.room}"`។', '`variable "room" { default = "A1" }`, and `content = "Room ${var.room}"`.'], ['`output "file" { value = local_file.sign.filename }` រួច `terraform apply -var "room=B2"`។', '`output "file" { value = local_file.sign.filename }`, then `terraform apply -var "room=B2"`.']],
        'solution' => ['cd infra', "cat > main.tf <<'EOF'\nvariable \"room\" {\n  type    = string\n  default = \"A1\"\n}\n\nresource \"local_file\" \"sign\" {\n  filename = \"sign.txt\"\n  content  = \"Room \${var.room}\"\n}\n\noutput \"file\" {\n  value = local_file.sign.filename\n}\nEOF", 'terraform validate', ['laptop', 'terraform apply -var "room=B2"', ['yes']], 'cat sign.txt', 'terraform output'],
    ],
    [
        'slug' => 'tf-drift', 'title' => ['ពេលមានគេកែដោយដៃ', 'When somebody changes it by hand'], 'minutes' => 25, 'xp' => 125,
        'intro' => ['Terraform ក្នុង `infra` គ្រប់គ្រងឯកសារបី។ មានគេកែ `config/web.txt` ដោយដៃ ហើយ `config/old.txt` លែងត្រូវការ។', 'Terraform manages three files in `infra`. Somebody changed `config/web.txt` by hand, and `config/old.txt` is not needed any more.'],
        'world' => $infra(["{$home}/infra/main.tf" => "resource \"local_file\" \"web\" {\n  filename = \"config/web.txt\"\n  content  = \"port=80\"\n}\n\nresource \"local_file\" \"db\" {\n  filename = \"config/db.txt\"\n  content  = \"port=3306\"\n}\n", "{$home}/infra/old.tf" => "resource \"local_file\" \"old\" {\n  filename = \"config/old.txt\"\n  content  = \"port=21\"\n}\n"], ['cd infra', 'terraform init', 'terraform apply -auto-approve', 'echo "port=8888" > config/web.txt']),
        'goals' => [
            [['តើ plan ប្រាប់ថាត្រូវជំនួស resource មួយណា? (ឈ្មោះពេញ)', 'Which resource does the plan want to replace? (its full name)'], ['answer', '/^local_file\.web$/']],
            [['`config/web.txt` មាន `port=80` វិញ', '`config/web.txt` says `port=80` again'], ['file', 'laptop', "{$home}/infra/config/web.txt", ['is' => 'port=80']]],
            [['`config/old.txt` បាត់ ហើយ state មានតែ `web` និង `db`', '`config/old.txt` is gone, and the state holds only `web` and `db`'], ['all', ['file', 'laptop', "{$home}/infra/config/old.txt", ['gone' => true]], ['file', 'laptop', "{$home}/infra/terraform.tfstate", ['has' => '/^(?!.*old\.txt)(?=.*web\.txt)(?=.*db\.txt)/s']]]],
        ],
        'hints' => [['`terraform plan` ប្រៀបធៀបឯកសារពិត ជាមួយកូដ។ មើលបន្ទាត់ `must be replaced`។', '`terraform plan` compares the real files with the code. Look for the line `must be replaced`.'], ['កុំលុបឯកសារដោយដៃ៖ ដក resource ចេញពីកូដ (`rm old.tf`) រួច `terraform apply`។', 'Do not delete the file by hand: take the resource out of the code (`rm old.tf`), then `terraform apply`.']],
        'solution' => ['cd infra', 'terraform state list', 'terraform plan', 'rm old.tf', ['laptop', 'terraform apply', ['yes']], 'cat config/web.txt', 'terraform state list'],
        'answers' => [0 => 'local_file.web'],
    ],
];
