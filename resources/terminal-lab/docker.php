<?php

// Seven days of Docker. The format is described in app/Support/TerminalCatalogue.php.

$home = '/home/student';
$pc = fn (array $files = [], array $setup = []) => ['hosts' => ['server1' => ['files' => $files]], 'setup' => $setup];

return [
    [
        'slug' => 'docker-run', 'title' => ['Container ដំបូង', 'Your first container'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['Container ដំណើរការកម្មវិធីមួយ ជាមួយអ្វីៗដែលវាត្រូវការ។ សូមបើក web server `nginx` មួយលើ `server1`។', 'A container runs one program together with all it needs. Start the web server `nginx` on `server1`.'],
        'world' => $pc(),
        'goals' => [
            [['container `web` ដំណើរការពី image `nginx`', 'The container `web` runs from the image `nginx`'], ['container', 'server1', 'web', ['image' => '/^nginx:/']]],
            [['`http://localhost:8080` បង្ហាញទំព័រស្វាគមន៍របស់ nginx', '`http://localhost:8080` shows the welcome page of nginx'], ['web', 'server1', 8080, '/Welcome to nginx/']],
        ],
        'hints' => [['`docker run -d --name ឈ្មោះ image`៖ `-d` ឲ្យវាដំណើរការនៅខាងក្រោយ។', '`docker run -d --name NAME IMAGE`: `-d` keeps it running in the background.'], ['`-p 8080:80` ភ្ជាប់ port 8080 របស់ម៉ាស៊ីន ទៅ port 80 ក្នុង container។ សាកដោយ `curl http://localhost:8080`។', '`-p 8080:80` leads port 8080 of the machine to port 80 in the container. Try it with `curl http://localhost:8080`.']],
        'solution' => ['docker run -d --name web -p 8080:80 nginx', 'docker ps', 'curl http://localhost:8080'],
    ],
    [
        'slug' => 'docker-cleanup', 'title' => ['បញ្ឈប់ និងសម្អាត container', 'Stop and clean up containers'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['`server1` មាន container ចាស់ៗ។ `shop` ត្រូវបន្តដំណើរការ តែ `old-web` និង `test` លែងត្រូវការ។', '`server1` has old containers. `shop` has to keep running, but `old-web` and `test` are not needed any more.'],
        'world' => $pc([], ['docker run -d --name shop -p 8080:80 nginx', 'docker run -d --name old-web -p 8081:80 httpd', 'docker run -d --name test redis', 'docker stop test']),
        'goals' => [
            [['container `old-web` និង `test` ត្រូវបានលុប', 'The containers `old-web` and `test` are gone'], ['all', ['container', 'server1', 'old-web', ['gone' => true]], ['container', 'server1', 'test', ['gone' => true]]]],
            [['image `httpd` ត្រូវបានលុបដែរ', 'The image `httpd` is gone too'], ['image', 'server1', 'httpd:latest', false]],
            [['`shop` នៅតែដំណើរការលើ port 8080', '`shop` still runs on port 8080'], ['all', ['ran', 'server1', '/^docker (container )?rm\b/'], ['web', 'server1', 8080, '/nginx/']]],
        ],
        'hints' => [['`docker ps` បង្ហាញតែអ្វីដែលដំណើរការ។ `docker ps -a` បង្ហាញទាំងអស់។', '`docker ps` shows only what runs. `docker ps -a` shows everything.'], ['`docker stop` មុន `docker rm`។ image លុបដោយ `docker rmi` ក្រោយពេលគ្មាន container ប្រើវា។', '`docker stop` comes before `docker rm`. An image goes with `docker rmi`, once no container uses it.']],
        'solution' => ['docker ps -a', 'docker stop old-web', 'docker rm old-web test', 'docker rmi httpd', 'docker images'],
    ],
    [
        'slug' => 'docker-logs', 'title' => ['ហេតុអ្វី container ឈប់?', 'Why did the container stop?'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['Database `db` ឈប់ភ្លាមៗក្រោយចាប់ផ្តើម។ រកមូលហេតុ ហើយបង្កើតវាឡើងវិញ។', 'The database `db` stops right after it starts. Find out why, and create it again.'],
        'world' => $pc([], ['docker run -d --name db mysql:8']),
        'goals' => [
            [['អ្នកបានមើល logs របស់ `db`', 'You looked at the logs of `db`'], ['ran', 'server1', '/^docker logs db\b/']],
            [['`db` ដំណើរការពី `mysql:8`', '`db` runs from `mysql:8`'], ['container', 'server1', 'db', ['image' => '/^mysql:8$/']]],
        ],
        'hints' => [['`docker ps -a` បង្ហាញ `Exited` ហើយ `docker logs db` ប្រាប់មូលហេតុ។', '`docker ps -a` shows `Exited`, and `docker logs db` tells why.'], ['លុប `db` ចាស់ រួចបន្ថែម `-e MYSQL_ROOT_PASSWORD=ពាក្យសម្ងាត់` ក្នុង `docker run`។', 'Remove the old `db`, then add `-e MYSQL_ROOT_PASSWORD=PASSWORD` to `docker run`.']],
        'solution' => ['docker ps -a', 'docker logs db', 'docker rm db', 'docker run -d --name db -e MYSQL_ROOT_PASSWORD=spi2027 mysql:8', 'docker ps'],
    ],
    [
        'slug' => 'docker-volume', 'title' => ['ឲ្យ container ប្រើឯកសាររបស់អ្នក', 'Give a container your files'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['ទំព័រសាលាស្ថិតក្នុង `/home/student/site`។ `nginx` អានទំព័រពី `/usr/share/nginx/html` ក្នុង container។', 'The page of the school is in `/home/student/site`. `nginx` reads its pages from `/usr/share/nginx/html` in the container.'],
        'world' => $pc(["{$home}/site/index.html" => "<h1>Welcome to ELMS</h1>\n"]),
        'goals' => [
            [['container `site` ប្រើថត `/home/student/site`', 'The container `site` uses the folder `/home/student/site`'], ['container', 'server1', 'site', ['mounts' => ['/usr/share/nginx/html' => "{$home}/site"]]]],
            [['port 8080 បង្ហាញទំព័រដែលមាន `Open day 10 January` ដោយមិនបង្កើត container ថ្មី', 'Port 8080 shows the page, now with `Open day 10 January`'], ['web', 'server1', 8080, '/ELMS.*Open day 10 January/s']],
        ],
        'hints' => [['`-v ថតរបស់ម៉ាស៊ីន:ថតក្នុង container` ភ្ជាប់ថតមួយ។', '`-v FOLDER-OF-THE-MACHINE:FOLDER-IN-THE-CONTAINER` connects a folder.'], ['ក្រោយភ្ជាប់រួច គ្រាន់តែកែឯកសារលើម៉ាស៊ីន៖ `echo "<p>Open day 10 January</p>" >> site/index.html`។', 'After that, just change the file on the machine: `echo "<p>Open day 10 January</p>" >> site/index.html`.']],
        'solution' => ['docker run -d --name site -p 8080:80 -v /home/student/site:/usr/share/nginx/html nginx', 'curl http://localhost:8080', 'echo "<p>Open day 10 January</p>" >> site/index.html', 'curl http://localhost:8080'],
    ],
    [
        'slug' => 'docker-build', 'title' => ['បង្កើត image ផ្ទាល់ខ្លួន', 'Build your own image'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['ថត `app` មានទំព័រមួយ។ សរសេរ `Dockerfile` ដើម្បីដាក់វាចូល image ដែលអ្នកណាក៏បើកបាន។', 'The folder `app` holds a page. Write a `Dockerfile` that puts it into an image that anybody can run.'],
        'world' => $pc(["{$home}/app/index.html" => "<h1>ELMS app</h1>\n"]),
        'goals' => [
            [['`app/Dockerfile` ចាប់ផ្តើមពី `nginx` ហើយចម្លង `index.html`', '`app/Dockerfile` starts from `nginx` and copies `index.html`'], ['file', 'server1', "{$home}/app/Dockerfile", ['has' => '/^FROM\s+nginx.*^(COPY|ADD)\s/ims']]],
            [['មាន image `spi-app:1.0`', 'There is an image `spi-app:1.0`'], ['image', 'server1', 'spi-app:1.0']],
            [['container `app` ពី image នោះឆ្លើយនៅ port 9000', 'A container `app` from that image answers on port 9000'], ['all', ['container', 'server1', 'app', ['image' => '/^spi-app:1\.0$/']], ['web', 'server1', 9000, '/ELMS app/']]],
        ],
        'hints' => [['ពីរបន្ទាត់គ្រប់គ្រាន់៖ `FROM nginx:alpine` និង `COPY index.html /usr/share/nginx/html/`។ សរសេរដោយ `nano Dockerfile`។', 'Two lines are enough: `FROM nginx:alpine` and `COPY index.html /usr/share/nginx/html/`. Write them with `nano Dockerfile`.'], ['`docker build -t spi-app:1.0 .` ត្រូវការសញ្ញាចុចនៅចុង៖ វាជាថតបច្ចុប្បន្ន។', '`docker build -t spi-app:1.0 .` needs the dot at the end: it is the present folder.']],
        'solution' => ['cd app', "cat > Dockerfile <<EOF\nFROM nginx:alpine\nCOPY index.html /usr/share/nginx/html/\nEOF", 'docker build -t spi-app:1.0 .', 'docker run -d --name app -p 9000:80 spi-app:1.0', 'curl http://localhost:9000'],
    ],
    [
        'slug' => 'docker-network', 'title' => ['Container ពីរនិយាយគ្នា', 'Two containers that talk'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['Container ក្នុង network ដែលអ្នកបង្កើត អាចហៅគ្នាតាមឈ្មោះ។ លើ network `bridge` ដើម វាធ្វើមិនបានទេ។', 'Containers in a network that you made can call each other by name. On the standard `bridge` network they cannot.'],
        'world' => $pc(),
        'goals' => [
            [['container `web` (`nginx`) និង `cache` (`redis`) នៅក្នុង network `school`', 'The containers `web` (`nginx`) and `cache` (`redis`) are in the network `school`'], ['all', ['container', 'server1', 'web', ['image' => '/^nginx:/', 'net' => 'school']], ['container', 'server1', 'cache', ['image' => '/^redis:/', 'net' => 'school']]]],
            [['`web` អាច ping `cache` តាមឈ្មោះ', '`web` can ping `cache` by its name'], ['ran', 'server1', '/^docker exec (-\w+ )*web ping (-c \d+ )?cache\b/']],
        ],
        'hints' => [['`docker network create school` រួចដាក់ `--network school` ក្នុង `docker run`។', '`docker network create school`, then put `--network school` in `docker run`.'], ['`docker exec web ping cache` បើកបញ្ជា `ping` ខាងក្នុង `web`។', '`docker exec web ping cache` runs `ping` inside `web`.']],
        'solution' => ['docker network create school', 'docker run -d --name web --network school nginx', 'docker run -d --name cache --network school redis', 'docker exec web ping cache'],
    ],
    [
        'slug' => 'docker-compose', 'title' => ['បើកអ្វីៗទាំងអស់ដោយ Compose', 'Start everything with Compose'], 'minutes' => 25, 'xp' => 125,
        'intro' => ['ជំនួសឲ្យបញ្ជា `docker run` វែងៗ ឯកសារ `compose.yaml` មួយពិពណ៌នាប្រព័ន្ធទាំងមូល។ ធ្វើវាក្នុងថត `shop`។', 'Instead of long `docker run` commands, one file `compose.yaml` describes the whole system. Work in the folder `shop`.'],
        'world' => $pc(["{$home}/shop/html/index.html" => "<h1>ELMS shop</h1>\n"]),
        'goals' => [
            [['`shop/compose.yaml` ពិពណ៌នា service `web` និង `db`', '`shop/compose.yaml` describes the services `web` and `db`'], ['file', 'server1', "{$home}/shop/compose.yaml", ['has' => '/^services:.*^\s+(web|db):.*^\s+(web|db):/ms']]],
            [['`web` ប្រើ `nginx` ហើយបង្ហាញថត `html` នៅ port 8080', '`web` uses `nginx` and shows the folder `html` on port 8080'], ['all', ['container', 'server1', 'web', ['service' => true, 'image' => '/^nginx:/']], ['web', 'server1', 8080, '/ELMS shop/']]],
            [['`db` ប្រើ `mysql:8` ហើយដំណើរការ', '`db` uses `mysql:8` and is running'], ['container', 'server1', 'db', ['service' => true, 'image' => '/^mysql:8/']]],
        ],
        'hints' => [["ក្រោម `services:` សរសេរ `web:` និង `db:` ដោយចូលបន្ទាត់ 2 ចន្លោះ។ `web` ត្រូវការ `image`, `ports` និង `volumes`។", 'Under `services:` write `web:` and `db:`, each indented by 2 spaces. `web` needs `image`, `ports` and `volumes`.'], ['`volumes: ["./html:/usr/share/nginx/html"]` ហើយ `db` ត្រូវការ `environment` ជាមួយ `MYSQL_ROOT_PASSWORD`។ បើកដោយ `docker compose up -d`។', '`volumes: ["./html:/usr/share/nginx/html"]`, and `db` needs `environment` with `MYSQL_ROOT_PASSWORD`. Start it with `docker compose up -d`.']],
        'solution' => ['cd shop', "cat > compose.yaml <<EOF\nservices:\n  web:\n    image: nginx\n    ports:\n      - \"8080:80\"\n    volumes:\n      - ./html:/usr/share/nginx/html\n  db:\n    image: mysql:8\n    environment:\n      MYSQL_ROOT_PASSWORD: spi2027\nEOF", 'docker compose up -d', 'docker compose ps', 'curl http://localhost:8080'],
    ],
];
