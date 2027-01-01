<?php

// Ten days of network commands on Linux and Windows. The format is described in app/Support/TerminalCatalogue.php.

$sw = fn (int $x, int $y, int $ports = 4) => ['os' => 'switch', 'x' => $x, 'y' => $y, 'ifaces' => array_fill_keys(array_map(fn ($n) => "FastEthernet0/{$n}", range(1, $ports)), [])];
$router = fn (int $x, int $y, array $ifaces, array $routes = []) => ['os' => 'router', 'x' => $x, 'y' => $y, 'routes' => $routes,
    'ifaces' => array_combine(array_map(fn ($n) => "GigabitEthernet0/{$n}", array_keys($ifaces)), array_map(fn ($ip) => is_array($ip) ? $ip : ['ip' => $ip], $ifaces))];
$pc = fn (int $x, int $y, string $ip, string $gate = '', array $more = []) => ['x' => $x, 'y' => $y, 'ifaces' => ['eth0' => $ip === '' ? ['up' => false] : ['ip' => $ip]], 'routes' => $gate === '' ? [] : ['0.0.0.0/0' => $gate]] + $more;
$win = fn (int $x, int $y, string $ip, string $gate, array $more = []) => ['os' => 'win', 'x' => $x, 'y' => $y, 'ifaces' => ['Ethernet' => ['ip' => $ip]], 'routes' => ['0.0.0.0/0' => $gate]] + $more;
$web = ['services' => ['nginx' => ['port' => 80]], 'files' => ['/var/www/html/index.html' => "<h1>ELMS intranet</h1>\n"]];
$g = fn (string $host, int $n) => "{$host}:GigabitEthernet0/{$n}";
$f = fn (string $host, int $n) => "{$host}:FastEthernet0/{$n}";
// Two networks joined by one router: PCs on the left, a server on the right.
$two = fn (array $pc1, array $server, array $more = [], array $cables = []) => [
    'hosts' => ['pc1' => $pc1, 'sw1' => $sw(32, 50), 'r1' => $router(55, 50, ['192.168.1.1/24', '10.0.0.1/24']), 'server' => $server] + $more,
    'cables' => array_merge([['pc1:eth0', $f('sw1', 1)], [$f('sw1', 4), $g('r1', 0)], [$g('r1', 1), 'server:eth0']], $cables),
];

return [
    [
        'slug' => 'net-linux-address', 'title' => ['មើលកាតបណ្តាញ (Linux)', 'Read a network card (Linux)'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['មុនដោះស្រាយបញ្ហាបណ្តាញ ត្រូវដឹងថាម៉ាស៊ីនខ្លួនឯងមាន address អ្វី។ ប្រើ `pc1`។', 'Before solving a network problem, know the address of your own machine. Use `pc1`.'],
        'world' => $two($pc(10, 50, '192.168.1.25/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1')),
        'goals' => [
            [['តើ address IPv4 របស់ `eth0` គឺអ្វី?', 'What is the IPv4 address of `eth0`?'], ['answer', '~^192\.168\.1\.25(/24)?$~']],
            [['តើ gateway (default) គឺអ្វី?', 'What is the default gateway?'], ['answer', '/^192\.168\.1\.1$/']],
            [['ping ទៅ gateway បានចម្លើយ', 'Ping the gateway and get an answer'], ['ran', 'pc1', '/^ping .*192\.168\.1\.1\b/']],
        ],
        'hints' => [['Linux ប្រើ `ip addr` មិនមែន `ipconfig` ទេ។', 'Linux uses `ip addr`, not `ipconfig`.'], ['`ip route` បង្ហាញបន្ទាត់ `default via ...`។ `ping -c 4` ផ្ញើ 4 ដង។', '`ip route` shows the line `default via ...`. `ping -c 4` sends four.']],
        'solution' => ['ip addr', 'ip route', 'ping -c 4 192.168.1.1'], 'answers' => [0 => '192.168.1.25', 1 => '192.168.1.1'],
    ],
    [
        'slug' => 'net-windows-address', 'title' => ['មើលកាតបណ្តាញ (Windows)', 'Read a network card (Windows)'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['ម៉ាស៊ីន `pc-win` ប្រើ Windows។ បញ្ជាខុសពី Linux បន្តិច។', 'The machine `pc-win` runs Windows. Its commands are a little different.'],
        'world' => ['hosts' => [
            'pc-win' => $win(10, 50, '172.16.4.30/20', '172.16.0.1', ['dns' => '172.16.0.53']), 'sw1' => $sw(38, 50),
            'dns1' => $pc(38, 14, '172.16.0.53/20', '172.16.0.1', ['names' => ['www.spi.lab' => '10.0.0.10']]), 'r1' => $router(64, 50, ['172.16.0.1/20', '10.0.0.1/24']), 'server' => $pc(90, 50, '10.0.0.10/24', '10.0.0.1'),
        ], 'cables' => [['pc-win:Ethernet', $f('sw1', 1)], ['dns1:eth0', $f('sw1', 2)], [$f('sw1', 4), $g('r1', 0)], [$g('r1', 1), 'server:eth0']]],
        'goals' => [
            [['តើ Subnet Mask គឺអ្វី?', 'What is the subnet mask?'], ['answer', '/^255\.255\.240\.0$/']],
            [['តើ DNS Server គឺអ្វី?', 'What is the DNS server?'], ['answer', '/^172\.16\.0\.53$/']],
            [['ping ទៅ `www.spi.lab` បានចម្លើយ', 'Ping `www.spi.lab` and get an answer'], ['ran', 'pc-win', '/^ping .*www\.spi\.lab/i']],
        ],
        'hints' => [['`ipconfig` បង្ហាញ address និង mask។', '`ipconfig` shows the address and the mask.'], ['`ipconfig /all` បង្ហាញច្រើនជាង រួមទាំង DNS។', '`ipconfig /all` shows more, DNS included.']],
        'solution' => ['ipconfig', 'ipconfig /all', 'ping www.spi.lab'], 'answers' => [0 => '255.255.240.0', 1 => '172.16.0.53'],
    ],
    [
        'slug' => 'net-set-address', 'title' => ['កំណត់ address IP', 'Set an IP address'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['`pc2` ជាម៉ាស៊ីនថ្មី។ កាតបណ្តាញរបស់វាបិទ ហើយមិនទាន់មាន address។ `pc1` ប្រើ `192.168.1.10/24`។', '`pc2` is new. Its card is off and has no address. `pc1` uses `192.168.1.10/24`.'],
        'world' => ['hosts' => ['pc1' => $pc(12, 50, '192.168.1.10/24'), 'sw1' => $sw(50, 50), 'pc2' => $pc(88, 50, '')], 'cables' => [['pc1:eth0', $f('sw1', 1)], ['pc2:eth0', $f('sw1', 2)]]],
        'start' => 'pc2',
        'goals' => [
            [['កាត `eth0` របស់ `pc2` បើក', 'The card `eth0` of `pc2` is on'], ['iface', 'pc2', 'eth0', ['up' => true]]],
            [['`pc2` មាន address `192.168.1.20/24`', '`pc2` has the address `192.168.1.20/24`'], ['iface', 'pc2', 'eth0', ['ip' => '192.168.1.20', 'len' => 24]]],
            [['`pc2` ទាក់ទង `pc1` បាន', '`pc2` can reach `pc1`'], ['ping', 'pc2', '192.168.1.10']],
        ],
        'hints' => [['`sudo ip link set eth0 up` បើកកាត។', '`sudo ip link set eth0 up` switches the card on.'], ['`sudo ip addr add ADDRESS/24 dev eth0` ដាក់ address។', '`sudo ip addr add ADDRESS/24 dev eth0` gives it an address.']],
        'solution' => ['sudo ip link set eth0 up', 'sudo ip addr add 192.168.1.20/24 dev eth0', 'ping -c 2 192.168.1.10'],
    ],
    [
        'slug' => 'net-default-gateway', 'title' => ['កំណត់ gateway', 'Set the gateway'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['`pc1` ទាក់ទងម៉ាស៊ីនក្នុងបណ្តាញខ្លួនបាន តែទៅ `server` (`10.0.0.10`) មិនបាន។ router `r1` ដំណើរការធម្មតា។', '`pc1` reaches its own network but not `server` (`10.0.0.10`). The router `r1` works.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1')),
        'goals' => [
            [['`pc1` មាន default route តាម `192.168.1.1`', '`pc1` has a default route via `192.168.1.1`'], ['route', 'pc1', '0.0.0.0', 0, '192.168.1.1']],
            [['`pc1` ទាក់ទង `server` បាន', '`pc1` can reach `server`'], ['ping', 'pc1', '10.0.0.10']],
        ],
        'hints' => [['`ip route` បង្ហាញថាម៉ាស៊ីនស្គាល់បណ្តាញណាខ្លះ។ តើមានបន្ទាត់ `default` ទេ?', '`ip route` shows the networks the machine knows. Is there a `default` line?'], ['`sudo ip route add default via GATEWAY`', '`sudo ip route add default via GATEWAY`']],
        'solution' => ['!ping -c 2 10.0.0.10', 'ip route', 'sudo ip route add default via 192.168.1.1', 'ping -c 2 10.0.0.10'],
    ],
    [
        'slug' => 'net-traceroute', 'title' => ['រកកន្លែងដាច់ដោយ traceroute', 'Find the break with traceroute'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['`pc1` ទៅ `server` (`10.0.30.10`) មិនបាន។ ផ្លូវឆ្លងកាត់ router បី។ រកកន្លែងដាច់ រួចចុច router លើផែនទីដើម្បីជួសជុល។', '`pc1` cannot reach `server` (`10.0.30.10`). The way goes through three routers. Find the break, then click the router on the map to repair it.'],
        'world' => ['hosts' => [
            'pc1' => $pc(8, 50, '10.0.1.10/24', '10.0.1.1'),
            'r1' => $router(28, 50, ['10.0.1.1/24', '10.0.12.1/24'], ['10.0.23.0/24' => '10.0.12.2', '10.0.30.0/24' => '10.0.12.2']),
            'r2' => $router(50, 50, ['10.0.12.2/24', ['ip' => '10.0.23.2/24', 'up' => false]], ['10.0.1.0/24' => '10.0.12.1', '10.0.30.0/24' => '10.0.23.3']),
            'r3' => $router(72, 50, ['10.0.23.3/24', '10.0.30.1/24'], ['10.0.1.0/24' => '10.0.23.2', '10.0.12.0/24' => '10.0.23.2']),
            'server' => $pc(92, 50, '10.0.30.10/24', '10.0.30.1'),
        ], 'cables' => [['pc1:eth0', $g('r1', 0)], [$g('r1', 1), $g('r2', 0)], [$g('r2', 1), $g('r3', 0)], [$g('r3', 1), 'server:eth0']]],
        'goals' => [
            [['តើ address របស់ router ចុងក្រោយដែលឆ្លើយក្នុង traceroute គឺអ្វី?', 'What is the address of the last router that answers in the traceroute?'], ['answer', '/^10\.0\.12\.2$/']],
            [['`GigabitEthernet0/1` របស់ `r2` បើក', '`GigabitEthernet0/1` of `r2` is on'], ['iface', 'r2', 'GigabitEthernet0/1', ['up' => true]]],
            [['`pc1` ទាក់ទង `server` បាន', '`pc1` can reach `server`'], ['ping', 'pc1', '10.0.30.10']],
        ],
        'hints' => [['`traceroute 10.0.30.10` បង្ហាញ router ម្តងមួយ។ ផ្លូវឈប់ត្រង់ណា បញ្ហានៅទីនោះ។', '`traceroute 10.0.30.10` shows each router. The trouble is where the trace stops.'], ['លើ `r2`៖ `enable`, `show ip interface brief`, `configure terminal`, `interface g0/1`, `no shutdown`', 'On `r2`: `enable`, `show ip interface brief`, `configure terminal`, `interface g0/1`, `no shutdown`']],
        'solution' => ['!traceroute 10.0.30.10', ['r2', 'enable'], ['r2', 'show ip interface brief'], ['r2', 'configure terminal'], ['r2', 'interface g0/1'], ['r2', 'no shutdown'], 'ping -c 2 10.0.30.10'], 'answers' => [0 => '10.0.12.2'],
    ],
    [
        'slug' => 'net-dns', 'title' => ['ឈ្មោះ និង DNS', 'Names and DNS'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['`pc1` ប្រើ address បាន តែប្រើឈ្មោះមិនបាន។ ម៉ាស៊ីន DNS គឺ `192.168.1.53`។', '`pc1` can use addresses but not names. The DNS server is `192.168.1.53`.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1', $web), ['dns1' => $pc(32, 14, '192.168.1.53/24', '192.168.1.1', ['names' => ['www.spi.lab' => '10.0.0.10', 'mail.spi.lab' => '10.0.0.25']])], [['dns1:eth0', $f('sw1', 2)]]),
        'goals' => [
            [['ឯកសារ `/etc/resolv.conf` ចង្អុលទៅ `192.168.1.53`', '`/etc/resolv.conf` points to `192.168.1.53`'], ['file', 'pc1', '/etc/resolv.conf', ['has' => '~^\s*nameserver\s+192\.168\.1\.53\s*$~m']]],
            [['តើ `mail.spi.lab` មាន address អ្វី?', 'What is the address of `mail.spi.lab`?'], ['answer', '/^10\.0\.0\.25$/']],
            [['`curl http://www.spi.lab` បានទំព័រ', '`curl http://www.spi.lab` gets the page'], ['ran', 'pc1', '/^curl .*www\.spi\.lab/']],
        ],
        'hints' => [['បន្ទាត់ក្នុងឯកសារគឺ `nameserver ADDRESS`។ ឯកសារនេះជារបស់ root។', 'The line in the file is `nameserver ADDRESS`. The file belongs to root.'], ['`echo "nameserver 192.168.1.53" | sudo tee /etc/resolv.conf` រួច `nslookup ឈ្មោះ`', '`echo "nameserver 192.168.1.53" | sudo tee /etc/resolv.conf`, then `nslookup NAME`']],
        'solution' => ['echo "nameserver 192.168.1.53" | sudo tee /etc/resolv.conf', 'nslookup mail.spi.lab', 'curl http://www.spi.lab'], 'answers' => [1 => '10.0.0.25'],
    ],
    [
        'slug' => 'net-ssh', 'title' => ['ចូលម៉ាស៊ីនពីចម្ងាយដោយ SSH', 'Work on another machine with SSH'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['`server` (`10.0.0.10`) នៅបន្ទប់ផ្សេង។ គណនីគឺ `admin` ពាក្យសម្ងាត់ `spi123`។ ធ្វើការពី `pc1`។', '`server` (`10.0.0.10`) is in another room. The account is `admin` with the password `spi123`. Work from `pc1`.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1', ['user' => 'admin', 'users' => ['admin' => ['pass' => 'spi123']]])),
        'goals' => [
            [['ចូល `server` ពី `pc1` ដោយ SSH', 'Log in to `server` from `pc1` with SSH'], ['ran', 'pc1', '/^#ssh \w+ admin@server$/']],
            [['មានឯកសារ `/home/admin/visit.txt` លើ `server` ដែលមានពាក្យ `checked`', 'On `server` the file `/home/admin/visit.txt` holds `checked`'], ['file', 'server', '/home/admin/visit.txt', ['is' => 'checked']]],
            [['ឈ្មោះម៉ាស៊ីន `server` ប្តូរទៅ `web01`', 'The host name of `server` is now `web01`'], ['hostname', 'server', 'web01']],
        ],
        'hints' => [['`ssh admin@10.0.0.10`។ ពាក្យសម្ងាត់មិនបង្ហាញពេលវាយទេ នេះជារឿងធម្មតា។', '`ssh admin@10.0.0.10`. The password does not show while you type; that is normal.'], ['`sudo hostnamectl set-hostname ឈ្មោះ` ប្តូរឈ្មោះ។ `exit` ត្រឡប់មក `pc1`។', '`sudo hostnamectl set-hostname NAME` changes the name. `exit` brings you back to `pc1`.']],
        'solution' => [['pc1', 'ssh admin@10.0.0.10', ['spi123']], 'echo checked > visit.txt', 'sudo hostnamectl set-hostname web01', 'exit'],
    ],
    [
        'slug' => 'net-ssh-key', 'title' => ['SSH ដោយមិនវាយពាក្យសម្ងាត់', 'SSH without a password'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['ស្គ្រីបមួយលើ `pc1` ត្រូវចូល `server` (`10.0.0.10`) ដោយគ្មានមនុស្សវាយពាក្យសម្ងាត់។ គណនី `admin` ពាក្យសម្ងាត់ `spi123`។', 'A script on `pc1` has to log in to `server` (`10.0.0.10`) with nobody typing a password. Account `admin`, password `spi123`.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1', ['user' => 'admin', 'users' => ['admin' => ['pass' => 'spi123']]])),
        'goals' => [
            [['`pc1` មានគូ key ក្នុង `/home/student/.ssh`', '`pc1` has a key pair in `/home/student/.ssh`'], ['any', ['file', 'pc1', '/home/student/.ssh/id_ed25519.pub', []], ['file', 'pc1', '/home/student/.ssh/id_rsa.pub', []], ['file', 'pc1', '/home/student/.ssh/id_ecdsa.pub', []]]],
            [['key ស្ថិតក្នុង `authorized_keys` របស់ `admin` លើ `server`', 'The key is in `authorized_keys` of `admin` on `server`'], ['file', 'server', '/home/admin/.ssh/authorized_keys', ['has' => '~SIMULATED-KEY-pc1-student~']]],
            [['ចូល `server` បានដោយមិនសួរពាក្យសម្ងាត់', 'Log in to `server` without being asked for a password'], ['ran', 'pc1', '/^#ssh key admin@server$/']],
        ],
        'hints' => [['`ssh-keygen` បង្កើតគូ key។ ចុច Enter ដើម្បីយកតម្លៃដែលគេស្នើ។', '`ssh-keygen` makes the key pair. Press Enter to accept what it suggests.'], ['`ssh-copy-id admin@10.0.0.10` ដាក់ key លើម៉ាស៊ីនម្ខាងទៀត រួចសាក `ssh`។', '`ssh-copy-id admin@10.0.0.10` puts the key on the other machine; then try `ssh`.']],
        'solution' => [['pc1', 'ssh-keygen', ['', '']], ['pc1', 'ssh-copy-id admin@10.0.0.10', ['spi123']], 'ssh admin@10.0.0.10', 'exit'],
    ],
    [
        'slug' => 'net-ports', 'title' => ['Port និងសេវា', 'Ports and services'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['អ្នកប្រើនិយាយថា គេហទំព័រលើ `server` (`10.0.0.10`) បើកមិនបាន ប៉ុន្តែ ping បាន។ អ្នកមានផ្ទាំង terminal លើម៉ាស៊ីនទាំងពីរ។', 'Users say the site on `server` (`10.0.0.10`) does not open, yet ping works. You have a terminal on both machines.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1', ['services' => ['nginx' => ['port' => 80, 'active' => false, 'enabled' => false], 'mysql' => ['port' => 3306]], 'files' => $web['files']])),
        'goals' => [
            [['ក្រៅពី SSH តើមាន port មួយណាកំពុងបើកលើ `server`?', 'Besides SSH, which port was open on `server` at the start?'], ['answer', '/^3306$/']],
            [['`nginx` លើ `server` ដំណើរការ និងចាប់ផ្តើមដោយខ្លួនឯង', '`nginx` on `server` runs and starts by itself'], ['service', 'server', 'nginx', ['active' => true, 'enabled' => true]]],
            [['`curl http://10.0.0.10` ពី `pc1` បានទំព័រ', '`curl http://10.0.0.10` from `pc1` gets the page'], ['ran', 'pc1', '/^curl .*10\.0\.0\.10/']],
        ],
        'hints' => [['លើ `server` វាយ `ss -tln` ដើម្បីមើល port ដែលបើក។ គេហទំព័រប្រើ port 80។', 'On `server`, `ss -tln` lists open ports. A web site uses port 80.'], ['`sudo systemctl enable --now nginx` បើកសេវា និងឲ្យចាប់ផ្តើមដោយខ្លួនឯង។', '`sudo systemctl enable --now nginx` starts the service and keeps it for next time.']],
        'solution' => ['ping -c 2 10.0.0.10', '!curl http://10.0.0.10', ['server', 'ss -tln'], ['server', 'sudo systemctl enable --now nginx'], 'curl http://10.0.0.10'], 'answers' => [0 => '3306'],
    ],
    [
        'slug' => 'net-firewall', 'title' => ['ការពារដោយ firewall', 'Protect a server with a firewall'], 'minutes' => 20, 'xp' => 125,
        'intro' => ['`server` បើក port ច្រើនពេក។ អ្នកក្រៅត្រូវការតែ SSH និងគេហទំព័រ។ Database (`3306`) ត្រូវលាក់។', '`server` shows too many ports. Others need only SSH and the web site. The database (`3306`) must be hidden.'],
        'world' => $two($pc(10, 50, '192.168.1.10/24', '192.168.1.1'), $pc(88, 50, '10.0.0.10/24', '10.0.0.1', ['services' => ['nginx' => ['port' => 80], 'mysql' => ['port' => 3306]], 'files' => $web['files']])),
        'start' => 'server',
        'goals' => [
            [['firewall `ufw` លើ `server` បើក', 'The firewall `ufw` on `server` is on'], ['ufw', 'server', []]],
            [['port `22` និង `80` អនុញ្ញាត', 'Ports `22` and `80` are allowed'], ['ufw', 'server', ['allow' => [22, 80]]]],
            [['port `3306` មិនអនុញ្ញាត', 'Port `3306` is not allowed'], ['ufw', 'server', ['closed' => [3306]]]],
            [['`curl http://10.0.0.10` ពី `pc1` នៅតែបានទំព័រ', '`curl http://10.0.0.10` from `pc1` still gets the page'], ['ran', 'pc1', '/^curl .*10\.0\.0\.10(\/|\s|:80|$)/']],
        ],
        'hints' => [['អនុញ្ញាត SSH មុននឹងបើក firewall បើមិនដូច្នេះ អ្នកនឹងចាក់សោខ្លួនឯង។', 'Allow SSH before switching the firewall on, or you lock yourself out.'], ['`sudo ufw allow 22`, `sudo ufw allow 80`, `sudo ufw enable`, `sudo ufw status`', '`sudo ufw allow 22`, `sudo ufw allow 80`, `sudo ufw enable`, `sudo ufw status`']],
        'solution' => ['sudo ufw allow 22', 'sudo ufw allow 80', 'sudo ufw enable', 'sudo ufw status', ['pc1', 'curl http://10.0.0.10'], ['pc1', '!curl http://10.0.0.10:3306']],
    ],
];
