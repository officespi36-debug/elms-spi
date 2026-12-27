<?php

// Short lessons between the tasks of a course. Each one is read beside a terminal, and its commands can be clicked.
// - before: the day of the task that the lesson prepares for; play: the playground whose machines are used.
// - flow: boxes joined by arrows: [km, en, name of a picture in public/images]
// - parts: [heading, text, commands, start of the output that explains it (optional)]

return [
    'linux' => [
        [
            'slug' => 'read-linux-basics', 'before' => 1, 'play' => 'play-linux', 'minutes' => 4, 'title' => ['Terminal គឺជាអ្វី?', 'What is a terminal?'],
            'intro' => ['Terminal ជាកន្លែងដែលអ្នកសរសេរបញ្ជា ហើយម៉ាស៊ីនឆ្លើយជាអត្ថបទ។ Server ភាគច្រើនគ្មានអេក្រង់ចុចទេ ដូច្នេះនេះជាជំនាញដំបូងរបស់អ្នក IT។', 'In a terminal you write a command and the machine answers with text. Most servers have no windows to click, so this is the first skill in IT.'],
            'flow' => [['អ្នកវាយបញ្ជា', 'You type', 'glyphs/terminal'], ['Shell អានវា', 'The shell reads it', 'glyphs/code'], ['Linux ធ្វើការ', 'Linux does it', 'tech/linux']],
            'parts' => [
                [['អ្នកនៅឯណា?', 'Where are you?'], ['`pwd` បង្ហាញថតបច្ចុប្បន្ន ហើយ `ls` បង្ហាញអ្វីមានក្នុងវា។ ថតផ្ទះរបស់អ្នកសរសេរខ្លីថា `~`។', '`pwd` shows the present folder and `ls` what is in it. Your home folder is written `~` for short.'], ['pwd', 'ls', 'ls -l']],
                [['បញ្ជាមានបីផ្នែក', 'A command has three parts'], ['ឧទាហរណ៍ `ls -l /home`៖ `ls` ជាបញ្ជា `-l` ជាជម្រើស ហើយ `/home` ជាអ្វីដែលវាធ្វើលើ។', 'Take `ls -l /home`: `ls` is the command, `-l` an option, and `/home` what it works on.'], ['ls -l /home', 'man ls']],
                [['ចូល និងចេញពីថត', 'Move between folders'], ['`cd ថត` ចូលថត ហើយ `cd ..` ឡើងទៅលើមួយជាន់។ ចុច Tab ដើម្បីបំពេញឈ្មោះ និង ↑ ដើម្បីយកបញ្ជាចាស់។', '`cd FOLDER` goes in, `cd ..` goes one level up. Press Tab to finish a name and ↑ for an earlier command.'], ['cd /home', 'cd ~', 'cat notes.txt']],
            ],
        ],
        [
            'slug' => 'read-linux-rights', 'before' => 4, 'play' => 'play-linux', 'minutes' => 5, 'title' => ['យល់ពីសិទ្ធិ rwx', 'Understand rwx'],
            'intro' => ['ឯកសារនីមួយៗមានម្ចាស់ម្នាក់ និងក្រុមមួយ។ Linux សួរជានិច្ច៖ តើអ្នកជាម្ចាស់ ជាសមាជិកក្រុម ឬជាអ្នកដទៃ?', 'Every file has one owner and one group. Linux always asks: are you the owner, a member of the group, or somebody else?'],
            'flow' => [['ម្ចាស់ rwx = 7', 'Owner rwx = 7', 'glyphs/present'], ['ក្រុម r-x = 5', 'Group r-x = 5', 'glyphs/social'], ['អ្នកដទៃ --- = 0', 'Others --- = 0', 'glyphs/absent']],
            'parts' => [
                [['អានបន្ទាត់របស់ ls -l', 'Read a line of ls -l'], ['`r` អាន = 4, `w` សរសេរ = 2, `x` ដំណើរការ = 1។ បូកគ្នាបានជាលេខ៖ `rwx` = 7, `r-x` = 5។', '`r` read = 4, `w` write = 2, `x` run = 1. Add them up: `rwx` = 7, `r-x` = 5.'], ['ls -l']],
                [['ប្តូរសិទ្ធិ', 'Change the rights'], ['`chmod 750 ឯកសារ` កំណត់ទាំងបីផ្នែក។ `chmod u+x ឯកសារ` បន្ថែមតែសិទ្ធិដំណើរការសម្រាប់ម្ចាស់។', '`chmod 750 FILE` sets all three parts. `chmod u+x FILE` only lets the owner run it.'], ['chmod 750 hello.sh', 'ls -l hello.sh', './hello.sh']],
                [['ធ្វើជា root', 'Act as root'], ['`sudo` ដំណើរការបញ្ជាមួយជា root ដែលធ្វើបានគ្រប់យ៉ាង។ ប្រើវាតែពេលចាំបាច់។', '`sudo` runs one command as root, who may do anything. Use it only when you need it.'], ['whoami', 'sudo whoami']],
            ],
        ],
        [
            'slug' => 'read-linux-services', 'before' => 8, 'play' => 'play-linux', 'minutes' => 4, 'title' => ['កម្មវិធី និងសេវា', 'Packages and services'],
            'intro' => ['សេវាជាកម្មវិធីដែលដំណើរការនៅខាងក្រោយ ដូចជា web server។ `apt` ដំឡើងវា ហើយ `systemctl` គ្រប់គ្រងវា។', 'A service is a program that runs in the background, such as a web server. `apt` installs it and `systemctl` controls it.'],
            'flow' => [['apt install', 'apt install', 'glyphs/download'], ['systemctl start', 'systemctl start', 'glyphs/play'], ['curl ពិនិត្យ', 'curl checks it', 'glyphs/present']],
            'parts' => [
                [['ដំឡើង', 'Install'], ['ការដំឡើងប៉ះពាល់ម៉ាស៊ីនទាំងមូល ដូច្នេះវាត្រូវការ `sudo`។', 'Installing changes the whole machine, so it needs `sudo`.'], ['sudo apt install nginx']],
                [['start ខុសពី enable', 'start is not enable'], ['`start` ដំណើរការវាឥឡូវ។ `enable` ឲ្យវាចាប់ផ្តើមឯងពេលម៉ាស៊ីនបើក។ ជាទូទៅត្រូវការទាំងពីរ។', '`start` runs it now. `enable` starts it whenever the machine starts. You usually want both.'], ['sudo systemctl start nginx', 'sudo systemctl enable nginx', 'systemctl status nginx']],
                [['សាកមើល', 'Try it'], ['`curl` បើកទំព័រពី terminal។', '`curl` opens a page from the terminal.'], ['curl http://localhost']],
            ],
        ],
    ],
    'network' => [
        [
            'slug' => 'read-net-address', 'before' => 1, 'play' => 'play-network', 'minutes' => 5, 'title' => ['Address IP និងបណ្តាញ', 'IP addresses and networks'],
            'intro' => ['Address IP ដូចជាលេខផ្ទះរបស់កុំព្យូទ័រ។ `/24` ប្រាប់ថាលេខបីដំបូងជាឈ្មោះផ្លូវ ហើយលេខចុងក្រោយជាផ្ទះ។', 'An IP address is like the house number of a computer. `/24` says that the first three numbers are the street and the last one is the house.'],
            'flow' => [['pc1 10.0.1.10', 'pc1 10.0.1.10', 'glyphs/computer'], ['r1 10.0.1.1', 'r1 10.0.1.1', 'glyphs/router'], ['web1 10.0.2.10', 'web1 10.0.2.10', 'glyphs/server']],
            'parts' => [
                [['មើល address របស់អ្នក', 'See your address'], ['`10.0.1.10/24` និង `10.0.1.20/24` នៅបណ្តាញតែមួយ។ `10.0.2.10` នៅបណ្តាញផ្សេង។', '`10.0.1.10/24` and `10.0.1.20/24` are in the same network. `10.0.2.10` is in another one.'], ['ip addr']],
                [['ផ្លូវចេញ', 'The way out'], ['ដើម្បីទៅបណ្តាញផ្សេង packet ទៅរក gateway គឺ router។ បន្ទាត់ `default` បង្ហាញវា។', 'To reach another network a packet goes to the gateway, which is a router. The line `default` shows it.'], ['ip route']],
                [['សាក', 'Try it'], ['`ping` សួរថា «អ្នកនៅទេ?»។ បើមានចម្លើយ ផ្លូវទៅ និងមកដំណើរការទាំងពីរ។', '`ping` asks “are you there?”. An answer means that the way there and the way back both work.'], ['ping -c 2 10.0.1.1', 'ping -c 2 10.0.2.10']],
            ],
        ],
        [
            'slug' => 'read-net-dns', 'before' => 6, 'play' => 'play-network', 'minutes' => 4, 'title' => ['DNS៖ ពីឈ្មោះទៅ address', 'DNS: from a name to an address'],
            'intro' => ['មនុស្សចាំឈ្មោះ តែម៉ាស៊ីនត្រូវការ address។ DNS server ជាសៀវភៅទូរស័ព្ទរវាងទាំងពីរ។', 'People remember names, but machines need addresses. A DNS server is the phone book between them.'],
            'flow' => [['web.spi.lab?', 'web.spi.lab?', 'glyphs/computer'], ['DNS server', 'DNS server', 'glyphs/book'], ['10.0.2.10', '10.0.2.10', 'glyphs/server']],
            'parts' => [
                [['សួរ DNS', 'Ask the DNS server'], ['`nslookup` បង្ហាញថាអ្នកណាឆ្លើយ និងឆ្លើយអ្វី។', '`nslookup` shows who answers, and what.'], ['nslookup web.spi.lab']],
                [['DNS server មួយណា?', 'Which DNS server?'], ['Linux អានវាពី `/etc/resolv.conf`។ បើ address ទីនេះខុស ping តាមលេខនៅតែបាន តែតាមឈ្មោះមិនបានទេ។', 'Linux reads it from `/etc/resolv.conf`. When this address is wrong, ping still works with numbers but not with names.'], ['cat /etc/resolv.conf']],
                [['ប្រើឈ្មោះ', 'Use the name'], ['ក្រោយរកឃើញ address ហើយ កម្មវិធីភ្ជាប់ដូចធម្មតា។', 'Once the address is found, programs connect as usual.'], ['ping -c 2 web.spi.lab', 'curl http://web.spi.lab']],
            ],
        ],
        [
            'slug' => 'read-net-ports', 'before' => 8, 'play' => 'play-network', 'minutes' => 4, 'title' => ['Port និង firewall', 'Ports and the firewall'],
            'intro' => ['Address នាំទៅដល់ម៉ាស៊ីន ហើយ port នាំទៅដល់កម្មវិធីក្នុងវា៖ 22 គឺ SSH, 80 គឺ web។ Firewall សម្រេចថា port ណាអាចចូលបាន។', 'The address leads to the machine, the port to one program in it: 22 is SSH, 80 is web. The firewall decides which ports may be used from outside.'],
            'flow' => [['ពីខាងក្រៅ', 'From outside', 'glyphs/computer'], ['Firewall', 'Firewall', 'glyphs/lab'], ['Port 80 → web', 'Port 80 → web', 'glyphs/server']],
            'parts' => [
                [['កម្មវិធីណាកំពុងស្តាប់?', 'What is listening?'], ['`ss -tln` បង្ហាញ port ដែលបើកលើម៉ាស៊ីននេះ។', '`ss -tln` shows the open ports of this machine.'], ['ss -tln']],
                [['refused ឬ timed out?', 'Refused or timed out?'], ['`refused` មានន័យថាម៉ាស៊ីនឆ្លើយ តែគ្មានកម្មវិធីលើ port នោះ។ `timed out` ច្រើនមានន័យថា firewall ទប់។', '`refused` means that the machine answers but has nothing on that port. `timed out` usually means that a firewall is in the way.'], ['curl http://10.0.2.10', 'curl http://10.0.2.53']],
                [['បើក firewall ដោយប្រុងប្រយ័ត្ន', 'Turn on a firewall with care'], ['អនុញ្ញាត SSH (22) មុនបើក firewall បើមិនដូច្នេះអ្នកអាចចាក់សោខ្លួនឯងនៅខាងក្រៅ។', 'Allow SSH (22) before you turn the firewall on, or you may lock yourself out.'], ['sudo ufw allow 22', 'sudo ufw enable', 'sudo ufw status']],
            ],
        ],
    ],
    'cisco' => [
        [
            'slug' => 'read-cisco-modes', 'before' => 1, 'play' => 'play-cisco', 'minutes' => 4, 'title' => ['របៀបទាំងបីរបស់ router', 'The three modes of a router'],
            'intro' => ['Router បែប Cisco មានរបៀប។ សញ្ញាចុង prompt ប្រាប់ថាអ្នកនៅរបៀបណា ហើយបញ្ជានីមួយៗប្រើបានតែក្នុងរបៀបរបស់វា។', 'A Cisco-style router has modes. The end of the prompt tells which one you are in, and each command works only in its own mode.'],
            'flow' => [['> មើល', '> look', 'glyphs/research'], ['# គ្រប់គ្រង', '# manage', 'glyphs/lab'], ['(config)# កែ', '(config)# change', 'glyphs/design']],
            'parts' => [
                [['ឡើងមួយជាន់ម្តងៗ', 'One step at a time'], ['`enable` នាំទៅ `#` ហើយ `configure terminal` នាំទៅ `(config)#`។ `end` ត្រឡប់មក `#` វិញ។', '`enable` leads to `#`, and `configure terminal` to `(config)#`. `end` comes back to `#`.'], ['enable', 'configure terminal', 'end']],
                [['មើលស្ថានភាព', 'See the state'], ['បញ្ជាសរសេរខ្លីបាន៖ `sh ip int br` ដូច `show ip interface brief`។ វាយ `?` ដើម្បីមើលអ្វីអាចបន្ត។', 'Commands may be shortened: `sh ip int br` is `show ip interface brief`. Type `?` to see what can follow.'], ['show ip interface brief', 'show running-config']],
                [['រក្សាទុក', 'Save it'], ['ការកែនៅក្នុងអង្គចងចាំប៉ុណ្ណោះ។ បើមិនរក្សាទុក វាបាត់ពេល router បិទ។', 'Changes are only in memory. Without saving, they are lost when the router restarts.'], ['copy running-config startup-config']],
            ],
        ],
        [
            'slug' => 'read-cisco-vlan', 'before' => 5, 'play' => 'play-cisco', 'minutes' => 4, 'title' => ['VLAN គឺជាអ្វី?', 'What is a VLAN?'],
            'intro' => ['VLAN ចែក switch មួយជា switch ច្រើនដាច់ពីគ្នា។ កុំព្យូទ័រនិស្សិត និងការិយាល័យប្រើឧបករណ៍តែមួយ តែមើលមិនឃើញគ្នា។', 'A VLAN divides one switch into several separate ones. The computers of students and of the office use one device, but do not see each other.'],
            'flow' => [['VLAN 10 និស្សិត', 'VLAN 10 students', 'glyphs/computer'], ['Switch', 'Switch', 'glyphs/switch'], ['VLAN 20 ការិយាល័យ', 'VLAN 20 office', 'glyphs/computer']],
            'parts' => [
                [['ពីរប្រភេទ port', 'Two kinds of ports'], ['Port `access` ជារបស់ VLAN មួយ ហើយភ្ជាប់កុំព្យូទ័រ។ Port `trunk` ដឹក VLAN ច្រើនរវាង switch។', 'An `access` port belongs to one VLAN and leads to a computer. A `trunk` port carries several VLANs between switches.'], []],
                [['មើលលើ switch', 'Look on a switch'], ['ចុច `sw1` លើផែនទីបណ្តាញ រួចវាយ `enable` និង `show vlan brief`។ ដំបូង port ទាំងអស់នៅ VLAN 1។', 'Click `sw1` on the network map, then type `enable` and `show vlan brief`. In the beginning every port is in VLAN 1.'], []],
                [['រវាង VLAN ត្រូវការ router', 'Between VLANs you need a router'], ['VLAN នីមួយៗជាបណ្តាញ IP ផ្សេង ដូច្នេះត្រូវការ router ដើម្បីនិយាយគ្នា។', 'Each VLAN is its own IP network, so a router is needed to talk between them.'], []],
            ],
        ],
    ],
    'git' => [
        [
            'slug' => 'read-git-idea', 'before' => 1, 'play' => 'play-git', 'minutes' => 4, 'title' => ['Git ចងចាំការងាររបស់អ្នក', 'Git remembers your work'],
            'intro' => ['គ្មាន `report-final-2-new.doc` ទៀតទេ។ Git រក្សាកំណែនីមួយៗជា commit ជាមួយអ្នកធ្វើ ពេលវេលា និងមូលហេតុ។', 'No more `report-final-2-new.doc`. Git keeps each version as a commit, with who, when and why.'],
            'flow' => [['ឯកសារដែលកែ', 'Changed files', 'glyphs/document'], ['git add', 'git add', 'glyphs/assignment'], ['git commit', 'git commit', 'tech/git']],
            'parts' => [
                [['មើលស្ថានភាព', 'See the state'], ['`git status` ជាបញ្ជាដែលប្រើញឹកញាប់បំផុត។ វាប្រាប់ថាអ្វីបានកែ និងត្រូវធ្វើអ្វីបន្ត។', '`git status` is the command you use most. It says what has changed and what to do next.'], ['cd ~/play', 'git status']],
                [['រក្សាទុកជាពីរជំហាន', 'Saving takes two steps'], ['`git add` ជ្រើសអ្វីដែលចូលក្នុង commit ហើយ `git commit` រក្សាទុកវា។', '`git add` chooses what goes into the commit, and `git commit` keeps it.'], ['echo "News" > news.txt', 'git add news.txt', 'git commit -m "Add news"']],
                [['មើលប្រវត្តិ', 'See the history'], ['លេខខ្លីនៅខាងមុខជាឈ្មោះរបស់ commit។', 'The short code in front is the name of the commit.'], ['git log --oneline', 'git show']],
            ],
        ],
        [
            'slug' => 'read-git-branch', 'before' => 3, 'play' => 'play-git', 'minutes' => 4, 'title' => ['Branch៖ សាកដោយមិនខូច', 'Branches: try without breaking'],
            'intro' => ['Branch ជាផ្លូវចំហៀង។ អ្នកសាកគំនិតនៅទីនោះ ខណៈ `main` នៅដំណើរការធម្មតា។ ពេលល្អហើយ អ្នក merge វាចូលវិញ។', 'A branch is a side road. You try an idea there while `main` keeps working. When it is good, you merge it back.'],
            'flow' => [['main', 'main', 'tech/git'], ['branch idea', 'branch idea', 'glyphs/hint'], ['merge', 'merge', 'glyphs/present']],
            'parts' => [
                [['បង្កើត និងប្តូរ', 'Make one and move to it'], ['`git switch -c ឈ្មោះ` ធ្វើទាំងពីរ។', '`git switch -c NAME` does both.'], ['cd ~/play', 'git switch -c idea', 'echo "Idea" > idea.txt', 'git add idea.txt', 'git commit -m "Try an idea"']],
                [['ត្រឡប់ទៅ main', 'Back to main'], ['ឯកសារ `idea.txt` បាត់ពីថត ព្រោះវានៅតែលើ branch `idea`។', 'The file `idea.txt` leaves the folder, because it is only on the branch `idea`.'], ['git switch main', 'ls']],
                [['បញ្ចូលគ្នា', 'Join them'], ['បើអ្នកទាំងពីរកែបន្ទាត់ដដែល Git សុំឲ្យអ្នកជ្រើស។ នោះហៅថា conflict។', 'When both sides changed the same line, Git asks you to choose. That is a conflict.'], ['git merge idea', 'git log --oneline --graph']],
            ],
        ],
        [
            'slug' => 'read-git-remote', 'before' => 7, 'play' => 'play-git', 'minutes' => 4, 'title' => ['Remote៖ ធ្វើការជាក្រុម', 'Remotes: working as a team'],
            'intro' => ['Remote ជា repository រួមនៅលើ server ដូច GitHub។ អ្នក `push` ការងាររបស់អ្នកឡើង ហើយ `pull` ការងាររបស់អ្នកដទៃចុះ។', 'A remote is the shared repository on a server, such as GitHub. You `push` your work up and `pull` the work of others down.'],
            'flow' => [['Laptop របស់អ្នក', 'Your laptop', 'glyphs/computer'], ['push / pull', 'push / pull', 'glyphs/network'], ['Remote', 'Remote', 'glyphs/server']],
            'parts' => [
                [['Remote នៅឯណា?', 'Where is the remote?'], ['ឈ្មោះធម្មតារបស់វាគឺ `origin`។', 'Its usual name is `origin`.'], ['cd ~/play', 'git remote -v']],
                [['pull មុន រួច push', 'Pull first, then push'], ['បើមាននរណា push មុនអ្នក Git បដិសេធ push របស់អ្នក ដើម្បីការពារការងាររបស់គេ។ `git pull` ដោះស្រាយវា។', 'When somebody pushed before you, Git rejects your push to protect their work. `git pull` solves it.'], ['git pull', 'git push']],
            ],
        ],
    ],
    'docker' => [
        [
            'slug' => 'read-docker-idea', 'before' => 1, 'play' => 'play-docker', 'minutes' => 4, 'title' => ['Container គឺជាអ្វី?', 'What is a container?'],
            'intro' => ['«លើម៉ាស៊ីនខ្ញុំវាដើរ!» Container ខ្ចប់កម្មវិធីជាមួយអ្វីៗដែលវាត្រូវការ ដូច្នេះវាដើរដូចគ្នានៅគ្រប់ទីកន្លែង។', '“It works on my machine!” A container packs a program with all it needs, so it works the same everywhere.'],
            'flow' => [['Registry', 'Registry', 'glyphs/library'], ['Image', 'Image', 'glyphs/install'], ['Container', 'Container', 'tech/docker']],
            'parts' => [
                [['Image និង container', 'Image and container'], ['Image ជារូបមន្ត ហើយ container ជានំដែលធ្វើចេញពីវា។ Image មួយអាចបង្កើត container ច្រើន។', 'The image is the recipe, the container the cake made from it. One image can make many containers.'], ['docker pull nginx', 'docker images']],
                [['ខុសពី virtual machine', 'Not a virtual machine'], ['Virtual machine មានប្រព័ន្ធប្រតិបត្តិការពេញ។ Container ប្រើ Linux របស់ម៉ាស៊ីនរួមគ្នា ដូច្នេះវាតូច ហើយចាប់ផ្តើមក្នុងមួយវិនាទី។', 'A virtual machine has a whole operating system. Containers share the Linux of the machine, so they are small and start in a second.'], []],
                [['បើកមួយ', 'Start one'], ['`-d` នៅខាងក្រោយ, `--name` ដាក់ឈ្មោះ, `-p 8080:80` បើកផ្លូវពីម៉ាស៊ីនទៅ container។', '`-d` in the background, `--name` gives a name, `-p 8080:80` opens a way from the machine to the container.'], ['docker run -d --name web -p 8080:80 nginx', 'docker ps', 'curl http://localhost:8080']],
            ],
        ],
        [
            'slug' => 'read-docker-image', 'before' => 5, 'play' => 'play-docker', 'minutes' => 5, 'title' => ['Dockerfile៖ រូបមន្តរបស់ image', 'The Dockerfile: recipe of an image'],
            'intro' => ['Dockerfile ជាអត្ថបទខ្លីដែលប្រាប់ពីរបៀបបង្កើត image។ បន្ទាត់នីមួយៗបន្ថែមស្រទាប់មួយ។', 'A Dockerfile is a short text that tells how an image is made. Each line adds a layer.'],
            'flow' => [['Dockerfile', 'Dockerfile', 'glyphs/document'], ['docker build', 'docker build', 'glyphs/lab'], ['Image របស់អ្នក', 'Your image', 'tech/docker']],
            'parts' => [
                [['អានវា', 'Read it'], ['`FROM` ជ្រើសចំណុចចាប់ផ្តើម ហើយ `COPY` ដាក់ឯកសាររបស់អ្នកចូល។', '`FROM` chooses where to start, `COPY` puts your files in.'], ['cat app/Dockerfile']],
                [['បង្កើត', 'Build it'], ['`-t` ដាក់ឈ្មោះ។ ចុងក្រោយជាថតដែលមាន Dockerfile។', '`-t` gives the name. The last word is the folder with the Dockerfile.'], ['docker build -t my-app app', 'docker images']],
                [['បើកវា', 'Run it'], ['ឥឡូវអ្នកណាមាន image នេះ ក៏បើកទំព័រដដែលបាន។', 'Now anybody with this image can run the same page.'], ['docker run -d --name my-app -p 9000:80 my-app', 'curl http://localhost:9000']],
            ],
        ],
        [
            'slug' => 'read-docker-compose', 'before' => 7, 'play' => 'play-docker', 'minutes' => 4, 'title' => ['Compose៖ ឯកសារមួយសម្រាប់ទាំងអស់', 'Compose: one file for everything'],
            'intro' => ['ប្រព័ន្ធពិតមាន container ច្រើន៖ web, database, cache។ `compose.yaml` ពិពណ៌នាពួកវា ហើយបញ្ជាមួយបើកទាំងអស់។', 'Real systems have several containers: web, database, cache. `compose.yaml` describes them, and one command starts them all.'],
            'flow' => [['compose.yaml', 'compose.yaml', 'glyphs/document'], ['web', 'web', 'glyphs/server'], ['cache', 'cache', 'glyphs/database']],
            'parts' => [
                [['អានឯកសារ', 'Read the file'], ['ចន្លោះដើមបន្ទាត់សំខាន់ណាស់ក្នុង YAML៖ ប្រើ 2 ចន្លោះ។', 'The spaces at the start of a line matter in YAML: use 2 of them.'], ['cd ~/shop', 'cat compose.yaml']],
                [['បើកទាំងអស់', 'Start it all'], ['Compose បង្កើត network មួយផងដែរ ដូច្នេះ `web` ហៅ `cache` តាមឈ្មោះបាន។', 'Compose also makes a network, so `web` can call `cache` by its name.'], ['docker compose up -d', 'docker compose ps', 'docker compose exec web ping cache']],
                [['បិទវិញ', 'Stop it again'], ['`down` លុប container និង network។', '`down` removes the containers and the network.'], ['docker compose down']],
            ],
        ],
    ],
    'kubernetes' => [
        [
            'slug' => 'read-kube-idea', 'before' => 1, 'play' => 'play-kubernetes', 'minutes' => 5, 'title' => ['ហេតុអ្វីត្រូវការ Kubernetes?', 'Why Kubernetes?'],
            'intro' => ['Docker បើក container លើម៉ាស៊ីនមួយ។ Kubernetes មើលថែ container រាប់រយលើម៉ាស៊ីនច្រើន៖ បើកឡើងវិញពេលខូច បន្ថែមពេលមនុស្សច្រើន។', 'Docker starts containers on one machine. Kubernetes looks after hundreds on many machines: it restarts what breaks and adds more when many people come.'],
            'flow' => [['Cluster', 'Cluster', 'tech/kubernetes'], ['Node', 'Node', 'glyphs/server'], ['Pod', 'Pod', 'tech/docker']],
            'parts' => [
                [['Cluster និង node', 'Cluster and node'], ['Cluster ជាក្រុមម៉ាស៊ីន ហើយ node ជាម៉ាស៊ីនមួយក្នុងនោះ។ `kubectl` ជាឧបករណ៍ដែលនិយាយជាមួយវា។', 'A cluster is a group of machines, a node is one of them. `kubectl` is the tool that talks to it.'], ['kubectl get nodes']],
                [['Pod', 'Pod'], ['Pod ជារង្វេចតូចបំផុត។ វាមាន container មួយ (ពេលខ្លះច្រើន) និង address ផ្ទាល់ខ្លួន។', 'A pod is the smallest parcel. It holds one container (sometimes more) and has its own address.'], ['kubectl run web --image=nginx', 'kubectl get pods -o wide']],
                [['ពេលមានបញ្ហា', 'When something is wrong'], ['`describe` ប្រាប់អ្វីកើតឡើង ហើយ `logs` បង្ហាញអ្វីដែលកម្មវិធីនិយាយ។', '`describe` tells what happened, and `logs` shows what the program said.'], ['kubectl describe pod web', 'kubectl logs web']],
            ],
        ],
        [
            'slug' => 'read-kube-service', 'before' => 3, 'play' => 'play-kubernetes', 'minutes' => 5, 'title' => ['Deployment, Pod និង Service', 'Deployments, pods and services'],
            'intro' => ['អ្នកប្រាប់អ្វីដែលអ្នកចង់បាន ហើយ Kubernetes ធ្វើឲ្យវាពិត។ Deployment រក្សាចំនួន pod ហើយ service ផ្តល់ទ្វារតែមួយ។', 'You say what you want and Kubernetes makes it true. A deployment keeps the number of pods, a service gives one door to them.'],
            'flow' => [['Service', 'Service', 'glyphs/network'], ['Deployment', 'Deployment', 'tech/kubernetes'], ['Pod × 3', 'Pod × 3', 'tech/docker']],
            'parts' => [
                [['ចង់បាន 3', 'I want 3'], ['លុប pod មួយ ហើយមួយថ្មីមកជំនួសភ្លាម។', 'Delete a pod, and a new one takes its place at once.'], ['kubectl create deployment shop --image=nginx --replicas=3', 'kubectl get pods']],
                [['Label ភ្ជាប់គ្នា', 'Labels connect them'], ['Service រក pod តាម label មិនមែនតាម address ទេ។ នេះជាកន្លែងដែលមនុស្សខុសញឹកញាប់បំផុត។', 'A service finds its pods by their label, not by address. This is where most mistakes happen.'], ['kubectl get pods --show-labels', 'kubectl expose deployment shop --port=80 --type=NodePort']],
                [['ចូលពីខាងក្រៅ', 'Come in from outside'], ['`NodePort` បើក port មួយ (30000 ទៅ 32767) លើ node។', '`NodePort` opens one port (30000 to 32767) on the node.'], ['kubectl get services', 'curl http://localhost:30080']],
            ],
        ],
        [
            'slug' => 'read-kube-yaml', 'before' => 6, 'play' => 'play-kubernetes', 'minutes' => 4, 'title' => ['អាន YAML របស់ Kubernetes', 'Read Kubernetes YAML'],
            'intro' => ['Object នីមួយៗមានបួនផ្នែក៖ `apiVersion`, `kind`, `metadata` និង `spec`។ យល់បួននេះ អ្នកអានអ្វីក៏បាន។', 'Every object has four parts: `apiVersion`, `kind`, `metadata` and `spec`. Know these four and you can read anything.'],
            'flow' => [['ឯកសារ YAML', 'YAML file', 'glyphs/document'], ['kubectl apply', 'kubectl apply', 'glyphs/terminal'], ['Cluster', 'Cluster', 'tech/kubernetes']],
            'parts' => [
                [['ឲ្យ kubectl សរសេរ', 'Let kubectl write it'], ['`--dry-run=client -o yaml` បង្ហាញឯកសារ ដោយមិនបង្កើតអ្វី។', '`--dry-run=client -o yaml` shows the file without making anything.'], ['kubectl create deployment api --image=httpd --dry-run=client -o yaml > api.yaml', 'cat api.yaml']],
                [['apply', 'Apply it'], ['កែឯកសារ រួច `apply` ម្តងទៀត៖ Kubernetes ប្តូរតែអ្វីដែលខុស។', 'Change the file and `apply` it again: Kubernetes changes only what is different.'], ['kubectl apply -f api.yaml', "sed -i 's/replicas: 1/replicas: 2/' api.yaml", 'kubectl apply -f api.yaml', 'kubectl get deployment api']],
            ],
        ],
    ],
    'devops' => [
        [
            'slug' => 'read-ci', 'before' => 1, 'play' => 'play-devops', 'minutes' => 4, 'title' => ['CI/CD ធ្វើការជំនួសអ្នក', 'CI/CD works for you'],
            'intro' => ['រាល់ពេល push ម៉ាស៊ីនមួយយកកូដ ពិនិត្យវា ហើយប្រាប់បៃតង ឬក្រហម។ កំហុសត្រូវបានរកឃើញក្នុងប៉ុន្មាននាទី មិនមែនពីអ្នកប្រើទេ។', 'After every push a machine takes the code, checks it, and says green or red. Mistakes are found in minutes, and not by your users.'],
            'flow' => [['git push', 'git push', 'tech/git'], ['តេស្ត', 'Test', 'tech/githubactions'], ['បៃតង → ប្រើបាន', 'Green → use it', 'glyphs/present']],
            'parts' => [
                [['Workflow', 'The workflow'], ['`on` ប្រាប់ពេលណា, `jobs` ប្រាប់អ្វី ហើយ `steps` ជាបញ្ជាមួយៗ។ Job នីមួយៗចាប់ផ្តើមលើម៉ាស៊ីនទទេ។', '`on` says when, `jobs` what, and `steps` are the single commands. Every job starts on an empty machine.'], ['cd ~/app', 'cat .github/workflows/check.yml']],
                [['មើលលទ្ធផល', 'See the result'], ['ជំហានមួយបរាជ័យពេលបញ្ជារបស់វាចប់ដោយលេខខុសពី 0។', 'A step fails when its command ends with a number other than 0.'], ['gh run list', 'gh run view --log']],
                [['ធ្វើឲ្យវាដំណើរការ', 'Make it run'], ['Push អ្វីមួយ ហើយមើល pipeline ចាប់ផ្តើម។', 'Push something and watch the pipeline start.'], ['echo "<p>News</p>" >> index.html', 'git commit -am "Add news"', 'git push']],
            ],
        ],
        [
            'slug' => 'read-terraform', 'before' => 4, 'play' => 'play-terraform', 'minutes' => 4, 'title' => ['Infrastructure ជាកូដ', 'Infrastructure as code'],
            'intro' => ['ជំនួសឲ្យការចុចបង្កើត server ដោយដៃ អ្នកសរសេរវាជាកូដ។ Terraform ប្រៀបធៀបកូដជាមួយការពិត ហើយធ្វើតែអ្វីដែលខ្វះ។', 'Instead of making servers by clicking, you write them as code. Terraform compares the code with what exists and does only what is missing.'],
            'flow' => [['init', 'init', 'glyphs/download'], ['plan', 'plan', 'glyphs/research'], ['apply', 'apply', 'tech/terraform']],
            'parts' => [
                [['កូដ', 'The code'], ['`resource` ជាអ្វីដែលគួរមាន, `variable` ជាអ្វីដែលប្តូរបាន, `output` ជាអ្វីដែលបង្ហាញចុងក្រោយ។', 'A `resource` is what should exist, a `variable` what can change, an `output` what is shown at the end.'], ['cd ~/infra', 'cat main.tf']],
                [['មើលមុនធ្វើ', 'Look before you act'], ['`plan` មិនប្តូរអ្វីទេ។ អានវាជានិច្ច មុន `apply`។', '`plan` changes nothing. Always read it before `apply`.'], ['terraform init', 'terraform plan']],
                [['ធ្វើ', 'Do it'], ['Terraform សួរ ហើយអ្នកវាយ `yes`។ វាចងចាំអ្វីដែលបានបង្កើតក្នុង state។', 'Terraform asks, and you type `yes`. It remembers what it made in its state.'], ['terraform apply', 'terraform state list']],
            ],
        ],
    ],
];
