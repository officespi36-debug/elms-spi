<?php

// Eight days of router and switch commands. The format is described in app/Support/TerminalCatalogue.php.

$ports = fn (string $kind, array $rows) => array_combine(array_map(fn ($n) => "{$kind}0/{$n}", array_keys($rows)), $rows);
$router = fn (int $x, int $y, array $rows, array $routes = []) => ['os' => 'router', 'x' => $x, 'y' => $y, 'hostname' => 'Router', 'routes' => $routes,
    'ifaces' => $ports('GigabitEthernet', array_map(fn ($ip) => is_array($ip) ? $ip : ($ip === '' ? ['up' => false] : ['ip' => $ip]), $rows))];
$switch = fn (int $x, int $y, array $rows = [1 => [], 2 => [], 3 => [], 4 => []], array $vlans = []) => ['os' => 'switch', 'x' => $x, 'y' => $y, 'hostname' => 'Switch', 'vlans' => $vlans, 'ifaces' => $ports('FastEthernet', $rows)];
$pc = fn (int $x, int $y, string $ip, string $gate = '') => ['x' => $x, 'y' => $y, 'ifaces' => ['eth0' => ['ip' => $ip]], 'routes' => $gate === '' ? [] : ['0.0.0.0/0' => $gate]];
$g = fn (string $host, int $n) => "{$host}:GigabitEthernet0/{$n}";
$f = fn (string $host, int $n) => "{$host}:FastEthernet0/{$n}";
$on = fn (string $host, array $commands) => array_map(fn ($c) => [$host, $c], $commands);
$offices = fn (array $r1, array $r2) => ['hosts' => ['pc1' => $pc(8, 50, '192.168.1.10/24', '192.168.1.1'), 'r1' => $r1, 'r2' => $r2, 'pc2' => $pc(92, 50, '192.168.2.10/24', '192.168.2.1')],
    'cables' => [['pc1:eth0', $g('r1', 0)], [$g('r1', 1), $g('r2', 1)], [$g('r2', 0), 'pc2:eth0']]];

return [
    [
        'slug' => 'cisco-first-steps', 'title' => ['ជំហានដំបូងលើ router', 'First steps on a router'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['router ថ្មីមានឈ្មោះ `Router`។ ដាក់ឈ្មោះឲ្យវា ហើយរក្សាទុកការកំណត់។ វាយ `?` នៅពេលណាក៏បាន ដើម្បីមើលបញ្ជាដែលប្រើបាន។', 'A new router is just called `Router`. Name it and save its settings. Type `?` at any time to see the commands.'],
        'world' => ['hosts' => ['r1' => $router(50, 50, ['192.168.1.1/24', '']), 'pc1' => $pc(15, 50, '192.168.1.10/24', '192.168.1.1')], 'cables' => [['pc1:eth0', $g('r1', 0)]]],
        'goals' => [
            [['ឈ្មោះ router គឺ `R1`', 'The router is named `R1`'], ['hostname', 'r1', 'R1']],
            [['តើ address របស់ `GigabitEthernet0/0` គឺអ្វី?', 'What is the address of `GigabitEthernet0/0`?'], ['answer', '~^192\.168\.1\.1(/24)?$~']],
            [['ការកំណត់ថ្មីត្រូវបានរក្សាទុក (startup-config)', 'The new settings are saved (startup-config)'], ['saved', 'r1', '~^hostname R1$~m']],
        ],
        'hints' => [['`enable` រួច `configure terminal` ទើបប្តូរការកំណត់បាន។ `end` ត្រឡប់ក្រោយ។', '`enable`, then `configure terminal`, lets you change settings. `end` goes back.'], ['`hostname R1`, `show ip interface brief`, `copy running-config startup-config`', '`hostname R1`, `show ip interface brief`, `copy running-config startup-config`']],
        'solution' => ['enable', 'configure terminal', 'hostname R1', 'end', 'show ip interface brief', 'copy running-config startup-config'], 'answers' => [1 => '192.168.1.1'],
    ],
    [
        'slug' => 'cisco-interfaces', 'title' => ['ភ្ជាប់បណ្តាញពីរ', 'Join two networks'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['`r1` ត្រូវភ្ជាប់បណ្តាញរបស់ `pc1` និង `pc2`។ ច្រក router ទាំងពីរនៅទទេ និងបិទ។', '`r1` has to join the networks of `pc1` and `pc2`. Both of its ports are empty and off.'],
        'world' => ['hosts' => ['pc1' => $pc(10, 50, '192.168.1.10/24', '192.168.1.1'), 'r1' => $router(50, 50, ['', '']), 'pc2' => $pc(90, 50, '192.168.2.10/24', '192.168.2.1')], 'cables' => [['pc1:eth0', $g('r1', 0)], [$g('r1', 1), 'pc2:eth0']]],
        'start' => 'r1',
        'goals' => [
            [['`g0/0` មាន address `192.168.1.1/24` និងបើក', '`g0/0` has `192.168.1.1/24` and is on'], ['iface', 'r1', 'GigabitEthernet0/0', ['ip' => '192.168.1.1', 'len' => 24, 'up' => true]]],
            [['`g0/1` មាន address `192.168.2.1/24` និងបើក', '`g0/1` has `192.168.2.1/24` and is on'], ['iface', 'r1', 'GigabitEthernet0/1', ['ip' => '192.168.2.1', 'len' => 24, 'up' => true]]],
            [['`pc1` ទាក់ទង `pc2` បាន', '`pc1` can reach `pc2`'], ['ping', 'pc1', '192.168.2.10']],
        ],
        'hints' => [['ក្នុង `interface g0/0` វាយ `ip address ADDRESS MASK`។ `/24` គឺ `255.255.255.0`។', 'Inside `interface g0/0`, type `ip address ADDRESS MASK`. `/24` is `255.255.255.0`.'], ['ច្រក router បិទពីដំបូង៖ កុំភ្លេច `no shutdown`។', 'Router ports start switched off: do not forget `no shutdown`.']],
        'solution' => [...$on('r1', ['enable', 'configure terminal', 'interface g0/0', 'ip address 192.168.1.1 255.255.255.0', 'no shutdown', 'interface g0/1', 'ip address 192.168.2.1 255.255.255.0', 'no shutdown', 'end', 'show ip interface brief']), ['pc1', 'ping -c 2 192.168.2.10']],
    ],
    [
        'slug' => 'cisco-static-route', 'title' => ['Static route រវាងការិយាល័យពីរ', 'Static routes between two offices'], 'minutes' => 20, 'xp' => 125,
        'intro' => ['ការិយាល័យពីរភ្ជាប់គ្នាតាមបណ្តាញ `10.0.0.0/30`។ router នីមួយៗមិនទាន់ស្គាល់បណ្តាញរបស់ម្ខាងទៀតទេ។ `r1` = `10.0.0.1`, `r2` = `10.0.0.2`។', 'Two offices are joined by `10.0.0.0/30`. Neither router knows the other office yet. `r1` = `10.0.0.1`, `r2` = `10.0.0.2`.'],
        'world' => $offices($router(35, 50, ['192.168.1.1/24', '10.0.0.1/30']), $router(65, 50, ['192.168.2.1/24', '10.0.0.2/30'])),
        'start' => 'r1',
        'goals' => [
            [['`r1` មានផ្លូវទៅ `192.168.2.0/24`', '`r1` has a route to `192.168.2.0/24`'], ['route', 'r1', '192.168.2.0', 24, '10.0.0.2']],
            [['`r2` មានផ្លូវទៅ `192.168.1.0/24`', '`r2` has a route to `192.168.1.0/24`'], ['route', 'r2', '192.168.1.0', 24, '10.0.0.1']],
            [['`pc1` ទាក់ទង `pc2` បាន', '`pc1` can reach `pc2`'], ['ping', 'pc1', '192.168.2.10']],
        ],
        'hints' => [['ទិន្នន័យត្រូវការផ្លូវទៅ និងផ្លូវមក ដូច្នេះ router ទាំងពីរត្រូវការ route។', 'Data needs a way there and a way back, so both routers need a route.'], ['`ip route បណ្តាញ MASK next-hop` ឧទាហរណ៍ លើ `r1`៖ `ip route 192.168.2.0 255.255.255.0 10.0.0.2`', '`ip route NETWORK MASK NEXT-HOP`; on `r1`: `ip route 192.168.2.0 255.255.255.0 10.0.0.2`']],
        'solution' => [...$on('r1', ['enable', 'configure terminal', 'ip route 192.168.2.0 255.255.255.0 10.0.0.2', 'end', 'show ip route']), ...$on('r2', ['enable', 'configure terminal', 'ip route 192.168.1.0 255.255.255.0 10.0.0.1', 'end']), ['pc1', 'ping -c 2 192.168.2.10']],
    ],
    [
        'slug' => 'cisco-default-route', 'title' => ['Default route ទៅអ៊ីនធឺណិត', 'A default route to the internet'], 'minutes' => 15, 'xp' => 100,
        'intro' => ['`isp` ជា router របស់ក្រុមហ៊ុនអ៊ីនធឺណិត ហើយស្គាល់សាលារួចហើយ។ `r1` ត្រូវផ្ញើអ្វីៗដែលវាមិនស្គាល់ទៅ `203.0.113.1`។', '`isp` belongs to the internet company and already knows the school. `r1` has to send everything it does not know to `203.0.113.1`.'],
        'world' => ['hosts' => ['pc1' => $pc(8, 50, '192.168.1.10/24', '192.168.1.1'), 'r1' => $router(35, 50, ['192.168.1.1/24', '203.0.113.2/30']), 'isp' => ['hostname' => 'ISP'] + $router(65, 50, ['198.51.100.1/24', '203.0.113.1/30'], ['192.168.1.0/24' => '203.0.113.2']), 'web' => $pc(92, 50, '198.51.100.80/24', '198.51.100.1')],
            'cables' => [['pc1:eth0', $g('r1', 0)], [$g('r1', 1), $g('isp', 1)], [$g('isp', 0), 'web:eth0']]],
        'start' => 'r1',
        'goals' => [
            [['`r1` មាន default route តាម `203.0.113.1`', '`r1` has a default route via `203.0.113.1`'], ['route', 'r1', '0.0.0.0', 0, '203.0.113.1']],
            [['`pc1` ទាក់ទង `web` (`198.51.100.80`) បាន', '`pc1` can reach `web` (`198.51.100.80`)'], ['ping', 'pc1', '198.51.100.80']],
        ],
        'hints' => [['Default route គឺជាផ្លូវសម្រាប់បណ្តាញ `0.0.0.0` ជាមួយ mask `0.0.0.0`។', 'A default route is a route for the network `0.0.0.0` with the mask `0.0.0.0`.'], ['`ip route 0.0.0.0 0.0.0.0 203.0.113.1`', '`ip route 0.0.0.0 0.0.0.0 203.0.113.1`']],
        'solution' => [...$on('r1', ['enable', 'configure terminal', 'ip route 0.0.0.0 0.0.0.0 203.0.113.1', 'end', 'show ip route']), ['pc1', 'ping -c 2 198.51.100.80']],
    ],
    [
        'slug' => 'cisco-find-fault', 'title' => ['រកកំហុសលើ router', 'Find the faults on a router'], 'minutes' => 25, 'xp' => 150,
        'intro' => ['មាននរណាម្នាក់កែ `r2` ហើយការិយាល័យទីពីរដាច់។ មានកំហុសពីរនៅលើ `r2`។ `r1` ត្រឹមត្រូវ។ តំណរវាង router គឺ `10.0.0.0/30`។', 'Someone changed `r2` and the second office went dark. There are two faults on `r2`; `r1` is right. The link between the routers is `10.0.0.0/30`.'],
        'world' => $offices($router(35, 50, ['192.168.1.1/24', '10.0.0.1/30'], ['192.168.2.0/24' => '10.0.0.2']), $router(65, 50, ['192.168.2.1/24', '10.0.0.6/30'], ['192.168.1.0/24' => '10.0.0.5'])),
        'start' => 'r2',
        'goals' => [
            [['`g0/1` របស់ `r2` មាន address ត្រឹមត្រូវ (`10.0.0.2/30`)', '`g0/1` of `r2` has the right address (`10.0.0.2/30`)'], ['iface', 'r2', 'GigabitEthernet0/1', ['ip' => '10.0.0.2', 'len' => 30, 'up' => true]]],
            [['`r2` ផ្ញើទៅ `192.168.1.0/24` តាម `10.0.0.1`', '`r2` sends to `192.168.1.0/24` via `10.0.0.1`'], ['route', 'r2', '192.168.1.0', 24, '10.0.0.1']],
            [['`pc2` ទាក់ទង `pc1` បាន', '`pc2` can reach `pc1`'], ['ping', 'pc2', '192.168.1.10']],
        ],
        'hints' => [['`show running-config` បង្ហាញការកំណត់ទាំងអស់។ ប្រៀបធៀបវាជាមួយ `r1`។', '`show running-config` shows every setting. Compare it with `r1`.'], ['លុប route ខុសដោយដាក់ `no` ពីមុខ៖ `no ip route 192.168.1.0 255.255.255.0 10.0.0.5`', 'Remove the wrong route by putting `no` before it: `no ip route 192.168.1.0 255.255.255.0 10.0.0.5`']],
        'solution' => [...$on('r2', ['enable', 'show running-config', 'configure terminal', 'interface g0/1', 'ip address 10.0.0.2 255.255.255.252', 'exit', 'no ip route 192.168.1.0 255.255.255.0 10.0.0.5', 'ip route 192.168.1.0 255.255.255.0 10.0.0.1', 'end']), ['pc2', 'ping -c 2 192.168.1.10']],
    ],
    [
        'slug' => 'cisco-vlan', 'title' => ['បំបែកបណ្តាញដោយ VLAN', 'Split a network with VLANs'], 'minutes' => 20, 'xp' => 125,
        'intro' => ['និស្សិត និងបុគ្គលិកប្រើ switch តែមួយ។ ពួកគេមិនគួរមើលឃើញគ្នាទេ។ `student1` នៅ `f0/1`, `student2` នៅ `f0/2`, `staff1` នៅ `f0/3`។', 'Students and staff share one switch but should not see each other. `student1` is on `f0/1`, `student2` on `f0/2`, `staff1` on `f0/3`.'],
        'world' => ['hosts' => ['student1' => $pc(15, 22, '192.168.1.11/24'), 'student2' => $pc(15, 78, '192.168.1.12/24'), 'sw1' => $switch(50, 50), 'staff1' => $pc(85, 50, '192.168.1.21/24')], 'cables' => [['student1:eth0', $f('sw1', 1)], ['student2:eth0', $f('sw1', 2)], ['staff1:eth0', $f('sw1', 3)]]],
        'start' => 'sw1',
        'goals' => [
            [['មាន VLAN `10` ឈ្មោះ `STUDENTS` និង VLAN `20` ឈ្មោះ `STAFF`', 'VLAN `10` is named `STUDENTS` and VLAN `20` is named `STAFF`'], ['vlan', 'sw1', [10 => 'STUDENTS', 20 => 'STAFF']]],
            [['`f0/1` និង `f0/2` នៅក្នុង VLAN 10 ហើយ `f0/3` នៅក្នុង VLAN 20', '`f0/1` and `f0/2` are in VLAN 10, `f0/3` in VLAN 20'], ['all', ['iface', 'sw1', 'FastEthernet0/1', ['vlan' => 10]], ['iface', 'sw1', 'FastEthernet0/2', ['vlan' => 10]], ['iface', 'sw1', 'FastEthernet0/3', ['vlan' => 20]]]],
            [['`student1` ទាក់ទង `student2` បាន តែទៅ `staff1` មិនបាន', '`student1` reaches `student2` but not `staff1`'], ['all', ['ping', 'student1', '192.168.1.12'], ['noping', 'student1', '192.168.1.21']]],
        ],
        'hints' => [['`vlan 10` រួច `name STUDENTS` បង្កើត VLAN។ `show vlan brief` បង្ហាញលទ្ធផល។', '`vlan 10`, then `name STUDENTS`, makes a VLAN. `show vlan brief` shows the result.'], ['ក្នុង `interface f0/1`៖ `switchport mode access` រួច `switchport access vlan 10`', 'Inside `interface f0/1`: `switchport mode access`, then `switchport access vlan 10`']],
        'solution' => [...$on('sw1', ['enable', 'configure terminal', 'vlan 10', 'name STUDENTS', 'vlan 20', 'name STAFF', 'interface f0/1', 'switchport mode access', 'switchport access vlan 10', 'interface f0/2', 'switchport access vlan 10', 'interface f0/3', 'switchport access vlan 20', 'end', 'show vlan brief']), ['student1', 'ping -c 2 192.168.1.12'], ['student1', '!ping -c 2 192.168.1.21']],
    ],
    [
        'slug' => 'cisco-trunk', 'title' => ['Trunk រវាង switch ពីរ', 'A trunk between two switches'], 'minutes' => 20, 'xp' => 125,
        'intro' => ['VLAN 10 មាននៅជាន់ទី ១ (`sw1`) និងជាន់ទី ២ (`sw2`)។ ខ្សែ `f0/4` រវាង switch ទាំងពីរមិនទាន់ដឹក VLAN ទេ ហើយ `sw2` មិនទាន់មាន VLAN 20។', 'VLAN 10 is on floor 1 (`sw1`) and floor 2 (`sw2`). The cable `f0/4` between the switches does not carry VLANs yet, and `sw2` has no VLAN 20.'],
        'world' => ['hosts' => [
            'a10' => $pc(10, 22, '192.168.10.1/24'), 'a20' => $pc(10, 78, '192.168.20.1/24'), 'sw1' => $switch(37, 50, [1 => ['vlan' => 10], 2 => ['vlan' => 20], 3 => [], 4 => []], ['10' => 'STUDENTS', '20' => 'STAFF']),
            'sw2' => $switch(63, 50, [1 => ['vlan' => 10], 2 => [], 3 => [], 4 => []], ['10' => 'STUDENTS']), 'b10' => $pc(90, 22, '192.168.10.2/24'), 'b20' => $pc(90, 78, '192.168.20.2/24'),
        ], 'cables' => [['a10:eth0', $f('sw1', 1)], ['a20:eth0', $f('sw1', 2)], [$f('sw1', 4), $f('sw2', 4)], ['b10:eth0', $f('sw2', 1)], ['b20:eth0', $f('sw2', 2)]]],
        'start' => 'sw1',
        'goals' => [
            [['`f0/4` លើ switch ទាំងពីរជា trunk', '`f0/4` is a trunk on both switches'], ['all', ['iface', 'sw1', 'FastEthernet0/4', ['mode' => 'trunk']], ['iface', 'sw2', 'FastEthernet0/4', ['mode' => 'trunk']]]],
            [['`sw2` មាន VLAN 20 ហើយ `f0/2` នៅក្នុងនោះ', '`sw2` has VLAN 20 with `f0/2` in it'], ['all', ['vlan', 'sw2', [20 => null]], ['iface', 'sw2', 'FastEthernet0/2', ['vlan' => 20]]]],
            [['`a10` ទាក់ទង `b10` និង `a20` ទាក់ទង `b20` បាន', '`a10` reaches `b10`, and `a20` reaches `b20`'], ['all', ['ping', 'a10', '192.168.10.2'], ['ping', 'a20', '192.168.20.2']]],
        ],
        'hints' => [['trunk ដឹក VLAN ច្រើនលើខ្សែតែមួយ។ ត្រូវកំណត់ទាំងសងខាង។', 'A trunk carries many VLANs on one cable. Set it on both ends.'], ['ក្នុង `interface f0/4`៖ `switchport mode trunk`។ លើ `sw2` បង្កើត `vlan 20` ផង។', 'Inside `interface f0/4`: `switchport mode trunk`. On `sw2`, also make `vlan 20`.']],
        'solution' => [...$on('sw1', ['enable', 'configure terminal', 'interface f0/4', 'switchport mode trunk', 'end']), ...$on('sw2', ['enable', 'configure terminal', 'vlan 20', 'name STAFF', 'interface f0/2', 'switchport access vlan 20', 'interface f0/4', 'switchport mode trunk', 'end', 'show interfaces trunk']), ['a10', 'ping -c 2 192.168.10.2'], ['a20', 'ping -c 2 192.168.20.2']],
    ],
    [
        'slug' => 'cisco-final', 'title' => ['បណ្តាញសាលាពេញលេញ', 'The whole school network'], 'minutes' => 40, 'xp' => 200,
        'intro' => ['រៀបចំបណ្តាញពីរអគារតាំងពីដើម។ អគារ A ប្រើ `192.168.10.0/24`, អគារ B ប្រើ `192.168.20.0/24`, តំណរវាងគ្នា `10.1.1.0/30`។ PC និង switch រួចរាល់ហើយ។', 'Build the network of two buildings from the start. Building A uses `192.168.10.0/24`, building B `192.168.20.0/24`, and the link `10.1.1.0/30`. The PCs and the switch are ready.'],
        'world' => ['hosts' => ['pc-a1' => $pc(8, 22, '192.168.10.11/24', '192.168.10.1'), 'pc-a2' => $pc(8, 78, '192.168.10.12/24', '192.168.10.1'), 'sw1' => $switch(28, 50), 'r1' => $router(50, 50, ['', '']), 'r2' => $router(72, 50, ['', '']), 'pc-b1' => $pc(93, 50, '192.168.20.11/24', '192.168.20.1')],
            'cables' => [['pc-a1:eth0', $f('sw1', 1)], ['pc-a2:eth0', $f('sw1', 2)], [$f('sw1', 4), $g('r1', 0)], [$g('r1', 1), $g('r2', 1)], [$g('r2', 0), 'pc-b1:eth0']]],
        'start' => 'r1',
        'goals' => [
            [['`r1`៖ `g0/0` = `192.168.10.1/24` និង `g0/1` = `10.1.1.1/30` បើកទាំងពីរ', '`r1`: `g0/0` = `192.168.10.1/24` and `g0/1` = `10.1.1.1/30`, both on'], ['all', ['iface', 'r1', 'GigabitEthernet0/0', ['ip' => '192.168.10.1', 'len' => 24, 'up' => true]], ['iface', 'r1', 'GigabitEthernet0/1', ['ip' => '10.1.1.1', 'len' => 30, 'up' => true]]]],
            [['`r2`៖ `g0/0` = `192.168.20.1/24` និង `g0/1` = `10.1.1.2/30` បើកទាំងពីរ', '`r2`: `g0/0` = `192.168.20.1/24` and `g0/1` = `10.1.1.2/30`, both on'], ['all', ['iface', 'r2', 'GigabitEthernet0/0', ['ip' => '192.168.20.1', 'len' => 24, 'up' => true]], ['iface', 'r2', 'GigabitEthernet0/1', ['ip' => '10.1.1.2', 'len' => 30, 'up' => true]]]],
            [['PC ទាំងពីរនៅអគារ A ទាក់ទង `pc-b1` បាន', 'Both PCs of building A reach `pc-b1`'], ['all', ['ping', 'pc-a1', '192.168.20.11'], ['ping', 'pc-a2', '192.168.20.11']]],
            [['router ទាំងពីររក្សាទុកការកំណត់ដែលមាន route', 'Both routers have saved settings that include the route'], ['all', ['saved', 'r1', '~^ip route ~m'], ['saved', 'r2', '~^ip route ~m']]],
        ],
        'hints' => [['ធ្វើតាមលំដាប់៖ address → `no shutdown` → route → សាក ping → រក្សាទុក។', 'Work in order: addresses, `no shutdown`, routes, test with ping, save.'], ['`/30` គឺ mask `255.255.255.252`។ `write memory` រក្សាទុក។', '`/30` is the mask `255.255.255.252`. `write memory` saves.']],
        'solution' => [
            ...$on('r1', ['enable', 'configure terminal', 'interface g0/0', 'ip address 192.168.10.1 255.255.255.0', 'no shutdown', 'interface g0/1', 'ip address 10.1.1.1 255.255.255.252', 'no shutdown', 'exit', 'ip route 192.168.20.0 255.255.255.0 10.1.1.2', 'end', 'write memory']),
            ...$on('r2', ['enable', 'configure terminal', 'interface g0/0', 'ip address 192.168.20.1 255.255.255.0', 'no shutdown', 'interface g0/1', 'ip address 10.1.1.2 255.255.255.252', 'no shutdown', 'exit', 'ip route 192.168.10.0 255.255.255.0 10.1.1.1', 'end', 'write memory']),
            ['pc-a1', 'ping -c 2 192.168.20.11'],
        ],
    ],
];
