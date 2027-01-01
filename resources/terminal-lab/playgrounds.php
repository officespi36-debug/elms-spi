<?php

// Free places to try things: the same machines as in the tasks, without goals, time or XP.
// "try" is a list of commands that can be clicked: [[km, en], [command, ...]].

$home = '/home/student';
$config = ["{$home}/.gitconfig" => "[user]\n\tname = Sok Dara\n\temail = dara@spi.lab\n"];

return [
    'play-linux' => [
        'type' => 'system',
        'title' => ['Linux', 'Linux'], 'about' => ['ឯកសារ អ្នកប្រើ សិទ្ធិ ស្គ្រីប និងសេវា', 'Files, users, rights, scripts and services'], 'icon' => '/images/tech/linux.svg',
        'world' => ['hosts' => ['server1' => ['ifaces' => ['eth0' => ['ip' => '10.0.0.10/24']], 'users' => ['dara' => ['pass' => 'dara']], 'files' => ["{$home}/notes.txt" => "rice 4500\nfish 12000\nmilk 3000\n", "{$home}/hello.sh" => "echo \"Hello \$USER\"\n"]]]],
        'try' => [
            [['មើលជុំវិញ', 'Look around'], ['ls -l', 'tree /home', 'cat /etc/passwd']],
            [['អត្ថបទ', 'Text'], ['cat notes.txt', 'grep fish notes.txt', 'sort -k 2 -n notes.txt']],
            [['សិទ្ធិ និងស្គ្រីប', 'Rights and scripts'], ['chmod +x hello.sh', './hello.sh', 'sudo useradd -m vannak']],
            [['សេវា', 'Services'], ['sudo apt install nginx', 'sudo systemctl start nginx', 'curl http://localhost']],
        ],
    ],
    'play-network' => [
        'type' => 'network',
        'title' => ['បណ្តាញ', 'Networking'], 'about' => ['កុំព្យូទ័រ router DNS និង firewall', 'Computers, a router, DNS and a firewall'], 'icon' => '/images/glyphs/network.svg',
        'world' => ['hosts' => [
            'pc1' => ['x' => 12, 'y' => 28, 'dns' => '10.0.2.53', 'ifaces' => ['eth0' => ['ip' => '10.0.1.10/24']], 'routes' => ['0.0.0.0/0' => '10.0.1.1']],
            'win1' => ['os' => 'win', 'x' => 12, 'y' => 74, 'dns' => '10.0.2.53', 'ifaces' => ['Ethernet' => ['ip' => '10.0.1.20/24']], 'routes' => ['0.0.0.0/0' => '10.0.1.1']],
            'sw1' => ['os' => 'switch', 'x' => 34, 'y' => 50, 'ifaces' => ['FastEthernet0/1' => [], 'FastEthernet0/2' => [], 'FastEthernet0/24' => []]],
            'r1' => ['os' => 'router', 'x' => 54, 'y' => 50, 'ifaces' => ['GigabitEthernet0/0' => ['ip' => '10.0.1.1/24'], 'GigabitEthernet0/1' => ['ip' => '10.0.2.1/24']]],
            'sw2' => ['os' => 'switch', 'x' => 72, 'y' => 50, 'ifaces' => ['FastEthernet0/1' => [], 'FastEthernet0/2' => [], 'FastEthernet0/24' => []]],
            'web1' => ['x' => 90, 'y' => 28, 'dns' => '10.0.2.53', 'ifaces' => ['eth0' => ['ip' => '10.0.2.10/24']], 'routes' => ['0.0.0.0/0' => '10.0.2.1'], 'services' => ['nginx' => ['port' => 80]], 'files' => ['/var/www/html/index.html' => "<h1>ELMS</h1>\n"]],
            'dns1' => ['x' => 90, 'y' => 74, 'ifaces' => ['eth0' => ['ip' => '10.0.2.53/24']], 'routes' => ['0.0.0.0/0' => '10.0.2.1'], 'names' => ['web.spi.lab' => '10.0.2.10', 'dns.spi.lab' => '10.0.2.53']],
        ], 'cables' => [['pc1:eth0', 'sw1:FastEthernet0/1'], ['win1:Ethernet', 'sw1:FastEthernet0/2'], ['sw1:FastEthernet0/24', 'r1:GigabitEthernet0/0'], ['r1:GigabitEthernet0/1', 'sw2:FastEthernet0/24'], ['sw2:FastEthernet0/1', 'web1:eth0'], ['sw2:FastEthernet0/2', 'dns1:eth0']]],
        'try' => [
            [['Address', 'Addresses'], ['ip addr', 'ip route', 'cat /etc/resolv.conf']],
            [['សាកការតភ្ជាប់', 'Test the connection'], ['ping -c 2 10.0.2.10', 'traceroute 10.0.2.10', 'curl http://web.spi.lab']],
            [['ឈ្មោះ', 'Names'], ['nslookup web.spi.lab', 'dig web.spi.lab']],
            [['Firewall', 'Firewall'], ['sudo ufw allow 22', 'sudo ufw enable', 'sudo ufw status']],
        ],
    ],
    'play-git' => [
        'type' => 'code',
        'title' => ['Git', 'Git'], 'about' => ['Repository ជាមួយ remote សម្រាប់សាក', 'A repository with a remote to try things on'], 'icon' => '/images/tech/git.svg',
        'world' => ['hosts' => ['laptop' => ['files' => $config]], 'remotes' => ['https://git.spi.lab/play.git'], 'setup' => ['git clone https://git.spi.lab/play.git', 'cd play', 'echo "<h1>ELMS</h1>" > index.html', 'git add .', 'git commit -m "Add home page"', 'echo "Open 7:00" > hours.txt', 'git add .', 'git commit -m "Add opening hours"', 'git push -u origin main']],
        'try' => [
            [['មើលប្រវត្តិ', 'See the history'], ['cd ~/play', 'git status', 'git log --oneline', 'git show']],
            [['រក្សាទុក', 'Save work'], ['echo "News" > news.txt', 'git add news.txt', 'git commit -m "Add news"', 'git push']],
            [['Branch', 'Branches'], ['git switch -c idea', 'git switch main', 'git merge idea', 'git log --oneline --graph --all']],
            [['ត្រឡប់ក្រោយ', 'Undo'], ['git restore index.html', 'git stash', 'git revert HEAD']],
        ],
    ],
    'play-docker' => [
        'type' => 'container',
        'title' => ['Docker', 'Docker'], 'about' => ['container, image, volume និង Compose', 'Containers, images, volumes and Compose'], 'icon' => '/images/tech/docker.svg',
        'world' => ['hosts' => ['server1' => ['files' => ["{$home}/app/index.html" => "<h1>My app</h1>\n", "{$home}/app/Dockerfile" => "FROM nginx:alpine\nCOPY index.html /usr/share/nginx/html/\n", "{$home}/shop/compose.yaml" => "services:\n  web:\n    image: nginx\n    ports:\n      - \"8090:80\"\n  cache:\n    image: redis\n"]]]],
        'try' => [
            [['Container', 'Containers'], ['docker run -d --name web -p 8080:80 nginx', 'docker ps', 'curl http://localhost:8080', 'docker logs web']],
            [['Image របស់អ្នក', 'Your own image'], ['cat app/Dockerfile', 'docker build -t my-app app', 'docker run -d --name my-app -p 9000:80 my-app', 'curl http://localhost:9000']],
            [['Compose', 'Compose'], ['cd ~/shop', 'docker compose up -d', 'docker compose exec web ping cache', 'docker compose down']],
            [['សម្អាត', 'Clean up'], ['docker rm -f web my-app', 'docker images', 'docker rmi my-app']],
        ],
    ],
    'play-kubernetes' => [
        'type' => 'container',
        'title' => ['Kubernetes', 'Kubernetes'], 'about' => ['Cluster មួយ node សម្រាប់សាក', 'A cluster with one node to try things on'], 'icon' => '/images/tech/kubernetes.svg',
        'world' => ['hosts' => ['cluster1' => []]],
        'try' => [
            [['ចាប់ផ្តើម', 'Begin'], ['kubectl get nodes', 'kubectl run web --image=nginx', 'kubectl get pods -o wide', 'kubectl describe pod web']],
            [['Deployment', 'Deployments'], ['kubectl create deployment shop --image=nginx:1.25 --replicas=3', 'kubectl scale deployment shop --replicas=5', 'kubectl set image deployment/shop nginx=nginx:1.27', 'kubectl rollout undo deployment/shop']],
            [['Service', 'Services'], ['kubectl expose deployment shop --port=80 --type=NodePort', 'kubectl get all', 'curl http://localhost:30080']],
            [['YAML', 'YAML'], ['kubectl get deployment shop -o yaml', 'kubectl create deployment api --image=httpd --dry-run=client -o yaml > api.yaml', 'nano api.yaml', 'kubectl apply -f api.yaml']],
        ],
    ],
    'play-devops' => [
        'type' => 'code',
        'title' => ['CI/CD', 'CI/CD'], 'about' => ['Pipeline ដែលដំណើរការរាល់ពេល push', 'A pipeline that runs after every push'], 'icon' => '/images/tech/githubactions.svg',
        'world' => ['hosts' => ['laptop' => ['files' => $config]], 'remotes' => ['https://git.spi.lab/app.git'], 'setup' => ['git clone https://git.spi.lab/app.git', 'cd app', 'echo "<h1>ELMS</h1>" > index.html', 'mkdir -p .github/workflows', "cat > .github/workflows/check.yml <<'EOF'\nname: Check\non: push\njobs:\n  test:\n    runs-on: ubuntu-latest\n    steps:\n      - uses: actions/checkout@v4\n      - name: Page has the name of the school\n        run: grep -q ELMS index.html\n  build:\n    needs: test\n    runs-on: ubuntu-latest\n    steps:\n      - uses: actions/checkout@v4\n      - name: List the files\n        run: ls -l\nEOF", 'git add .', 'git commit -m "Add page and pipeline"', 'git push -u origin main']],
        'try' => [
            [['មើល pipeline', 'See the pipeline'], ['cd ~/app', 'cat .github/workflows/check.yml', 'gh run list', 'gh run view --log']],
            [['ធ្វើឲ្យវាបរាជ័យ', 'Make it fail'], ['echo "<h1>Hello</h1>" > index.html', 'git commit -am "Break it"', 'git push', 'gh run view --log-failed']],
            [['ជួសជុល', 'Repair it'], ['git revert HEAD', 'git push', 'gh run list']],
        ],
    ],
    'play-terraform' => [
        'type' => 'code',
        'title' => ['Terraform', 'Terraform'], 'about' => ['ពិពណ៌នាក្នុងកូដ ហើយ apply', 'Describe it in code, then apply'], 'icon' => '/images/tech/terraform.svg',
        'world' => ['hosts' => ['laptop' => ['files' => ["{$home}/infra/main.tf" => "variable \"name\" {\n  default = \"ELMS\"\n}\n\nresource \"local_file\" \"hello\" {\n  filename = \"hello.txt\"\n  content  = \"Hello \${var.name}\"\n}\n\noutput \"file\" {\n  value = local_file.hello.filename\n}\n"]]], 'setup' => ['cd infra']],
        'try' => [
            [['ចាប់ផ្តើម', 'Begin'], ['cd ~/infra', 'cat main.tf', 'terraform init', 'terraform plan']],
            [['បង្កើត', 'Make it'], ['terraform apply', 'cat hello.txt', 'terraform output']],
            [['ប្តូរ', 'Change it'], ['terraform apply -var "name=Phnom Penh"', 'nano main.tf', 'terraform state list']],
            [['លុប', 'Remove it'], ['terraform destroy', 'ls']],
        ],
    ],
    'play-cisco' => [
        'type' => 'network',
        'title' => ['Router និង Switch', 'Router and switch'], 'about' => ['ការកំណត់បែប Cisco ចាប់ពីទទេ', 'Cisco-style settings from the beginning'], 'icon' => '/images/glyphs/router.svg',
        'world' => ['hosts' => [
            'pc1' => ['x' => 12, 'y' => 50, 'ifaces' => ['eth0' => ['ip' => '192.168.1.10/24']], 'routes' => ['0.0.0.0/0' => '192.168.1.1']],
            'sw1' => ['os' => 'switch', 'x' => 32, 'y' => 50, 'ifaces' => ['FastEthernet0/1' => [], 'FastEthernet0/24' => []]],
            'r1' => ['os' => 'router', 'x' => 54, 'y' => 50, 'ifaces' => ['GigabitEthernet0/0' => ['up' => false], 'GigabitEthernet0/1' => ['up' => false]]],
            'pc2' => ['x' => 88, 'y' => 50, 'ifaces' => ['eth0' => ['ip' => '192.168.2.10/24']], 'routes' => ['0.0.0.0/0' => '192.168.2.1']],
        ], 'cables' => [['pc1:eth0', 'sw1:FastEthernet0/1'], ['sw1:FastEthernet0/24', 'r1:GigabitEthernet0/0'], ['r1:GigabitEthernet0/1', 'pc2:eth0']]],
        'start' => 'r1',
        'try' => [
            [['មើល', 'Look'], ['enable', 'show ip interface brief', 'show running-config']],
            [['កំណត់ interface', 'Set an interface'], ['configure terminal', 'interface GigabitEthernet0/0', 'ip address 192.168.1.1 255.255.255.0', 'no shutdown']],
            [['ផ្នែកទីពីរ', 'The other side'], ['interface GigabitEthernet0/1', 'ip address 192.168.2.1 255.255.255.0', 'no shutdown', 'end']],
            [['សាក និងរក្សាទុក', 'Test and save'], ['ping 192.168.1.10', 'show ip route', 'copy running-config startup-config']],
        ],
    ],
];
