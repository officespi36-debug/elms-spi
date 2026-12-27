<?php

// Seven days of Kubernetes. The format is described in app/Support/TerminalCatalogue.php.

$home = '/home/student';
$cluster = fn (array $files = [], array $setup = []) => ['hosts' => ['cluster1' => ['files' => $files]], 'setup' => $setup];

return [
    [
        'slug' => 'kube-pod', 'title' => ['Pod ដំបូង', 'Your first pod'], 'minutes' => 10, 'xp' => 50,
        'intro' => ['Pod ជាឯកតាតូចបំផុតដែល Kubernetes ដំណើរការ។ អ្នកមាន cluster មួយដែលត្រៀមរួចហើយ។', 'A pod is the smallest thing that Kubernetes runs. You have a cluster that is ready to use.'],
        'world' => $cluster(),
        'goals' => [
            [['តើ node របស់ cluster ឈ្មោះអ្វី?', 'What is the name of the node of the cluster?'], ['answer', '/^cluster1$/i']],
            [['pod `web` ពី image `nginx` ដំណើរការ', 'The pod `web` runs from the image `nginx`'], ['all', ['kube', 'cluster1', 'Pod/default/web', ['spec.containers.0.image' => '/^nginx(:|$)/']], ['pods', 'cluster1', ['default', 'web'], ['ready' => 1]]]],
            [['namespace `school` មាន pod `cache` ពី image `redis`', 'The namespace `school` has a pod `cache` from the image `redis`'], ['all', ['kube', 'cluster1', 'Pod/school/cache', ['spec.containers.0.image' => '/^redis(:|$)/']], ['pods', 'cluster1', ['school', 'cache'], ['ready' => 1]]]],
        ],
        'hints' => [['`kubectl get nodes` បង្ហាញ node ហើយ `kubectl run ឈ្មោះ --image=nginx` បង្កើត pod។', '`kubectl get nodes` shows the nodes; `kubectl run NAME --image=nginx` makes a pod.'], ['`kubectl create namespace school` រួចបន្ថែម `-n school` ទៅបញ្ជា `run`។', '`kubectl create namespace school`, then add `-n school` to the `run` command.']],
        'solution' => ['kubectl get nodes', 'kubectl run web --image=nginx', 'kubectl get pods', 'kubectl create namespace school', 'kubectl run cache --image=redis -n school', 'kubectl get pods -A'],
        'answers' => [0 => 'cluster1'],
    ],
    [
        'slug' => 'kube-deployment', 'title' => ['Deployment និងការជួសជុលខ្លួនឯង', 'A deployment that repairs itself'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['Deployment រក្សាចំនួន pod ឲ្យគ្រប់ជានិច្ច។ បើ pod មួយបាត់ វាបង្កើតថ្មីជំនួស។', 'A deployment always keeps the right number of pods. When one disappears, it makes a new one.'],
        'world' => $cluster(),
        'goals' => [
            [['deployment `shop` ប្រើ image `nginx:1.27`', 'The deployment `shop` uses the image `nginx:1.27`'], ['kube', 'cluster1', 'Deployment/default/shop', ['spec.template.spec.containers.0.image' => '/^nginx:1\.27$/']]],
            [['អ្នកបានលុប pod មួយរបស់វា ដើម្បីមើលវាត្រឡប់មកវិញ', 'You deleted one of its pods to see it come back'], ['ran', 'cluster1', '/^(kubectl|k) delete (pods?|po)[\s\/]/']],
            [['pod ចំនួន 4 កំពុងដំណើរការ', '4 pods are running'], ['pods', 'cluster1', ['default', 'shop'], ['ready' => 4]]],
        ],
        'hints' => [['`kubectl create deployment shop --image=nginx:1.27` រួច `kubectl get pods` បង្ហាញឈ្មោះ pod។', '`kubectl create deployment shop --image=nginx:1.27`, then `kubectl get pods` shows the names of the pods.'], ['`kubectl scale deployment shop --replicas=4` ប្តូរចំនួន។', '`kubectl scale deployment shop --replicas=4` changes the number.']],
        'solution' => ['kubectl create deployment shop --image=nginx:1.27 --replicas=2', 'kubectl get pods', 'kubectl delete pod $(kubectl get pods -o name | head -1 | cut -d / -f 2)', 'kubectl get pods', 'kubectl scale deployment shop --replicas=4', 'kubectl get deployments'],
    ],
    [
        'slug' => 'kube-service', 'title' => ['បើកផ្លូវចូលដោយ Service', 'Open the way with a service'], 'minutes' => 15, 'xp' => 75,
        'intro' => ['Pod ប្តូរ address រាល់ពេលបង្កើតថ្មី។ Service ផ្តល់ឈ្មោះ និង address ថេរ។ deployment `site` ដំណើរការរួចហើយ។', 'Pods get a new address each time they are made. A service gives them one fixed name and address. The deployment `site` is already running.'],
        'world' => $cluster([], ['kubectl create deployment site --image=nginx --replicas=2', 'kubectl run tester --image=nginx']),
        'goals' => [
            [['service `site` ប្រភេទ `NodePort` លើ port 80', 'The service `site` has the type `NodePort` on port 80'], ['kube', 'cluster1', 'Service/default/site', ['spec.type' => '/^NodePort$/', 'spec.ports.0.port' => '/^80$/']]],
            [['ទំព័របើកបានតាម port របស់ node (30080)', 'The page opens on the port of the node (30080)'], ['web', 'cluster1', 30080, '/Welcome to nginx/']],
            [['pod `tester` បានបើក `http://site` តាមឈ្មោះ', 'The pod `tester` opened `http://site` by its name'], ['ran', 'cluster1', '/^(kubectl|k) exec (-\w+ )*(pod\/)?tester (-- )?(curl|wget) .*site\b/']],
        ],
        'hints' => [['`kubectl expose deployment site --port=80 --type=NodePort` បង្កើត service។', '`kubectl expose deployment site --port=80 --type=NodePort` makes the service.'], ['`kubectl get svc` បង្ហាញ port។ ពីក្នុង pod៖ `kubectl exec tester -- curl http://site`។', '`kubectl get svc` shows the port. From inside a pod: `kubectl exec tester -- curl http://site`.']],
        'solution' => ['kubectl expose deployment site --port=80 --type=NodePort', 'kubectl get svc', 'curl http://localhost:30080', 'kubectl exec tester -- curl http://site'],
    ],
    [
        'slug' => 'kube-rollback', 'title' => ['ធ្វើបច្ចុប្បន្នភាព និងត្រឡប់ក្រោយ', 'Update and roll back'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['`shop` ប្រើ `nginx:1.25`។ សាកធ្វើបច្ចុប្បន្នភាពទៅ `nginx:1.99` ដែលមិនមាន មើលអ្វីកើតឡើង ត្រឡប់ក្រោយ រួចទៅ `nginx:1.27`។', '`shop` uses `nginx:1.25`. Try the update to `nginx:1.99`, which does not exist, see what happens, roll back, and then go to `nginx:1.27`.'],
        'world' => $cluster([], ['kubectl create deployment shop --image=nginx:1.25 --replicas=3']),
        'goals' => [
            [['តើ `STATUS` របស់ pod គឺអ្វី ពេល image មិនមាន?', 'What is the `STATUS` of a pod whose image does not exist?'], ['answer', '/^(ImagePullBackOff|ErrImagePull)$/i']],
            [['អ្នកបានប្រើ `rollout undo`', 'You used `rollout undo`'], ['ran', 'cluster1', '/^(kubectl|k) rollout undo deploy\w*[\s\/]+shop\b/']],
            [['`shop` ដំណើរការ 3 pod ជាមួយ `nginx:1.27`', '`shop` runs 3 pods with `nginx:1.27`'], ['all', ['kube', 'cluster1', 'Deployment/default/shop', ['spec.template.spec.containers.0.image' => '/^nginx:1\.27$/']], ['pods', 'cluster1', ['default', 'shop'], ['ready' => 3]]]],
        ],
        'hints' => [['`kubectl set image deployment/shop nginx=nginx:1.99`៖ `nginx` មុខ `=` ជាឈ្មោះ container។', '`kubectl set image deployment/shop nginx=nginx:1.99`: the `nginx` before `=` is the name of the container.'], ['`kubectl get pods`, `kubectl rollout undo deployment/shop` រួច `kubectl rollout status deployment/shop`។', '`kubectl get pods`, `kubectl rollout undo deployment/shop`, then `kubectl rollout status deployment/shop`.']],
        'solution' => ['kubectl set image deployment/shop nginx=nginx:1.99', 'kubectl get pods', 'kubectl rollout undo deployment/shop', 'kubectl set image deployment/shop nginx=nginx:1.27', 'kubectl rollout status deployment/shop', 'kubectl rollout history deployment/shop'],
        'answers' => [0 => 'ImagePullBackOff'],
    ],
    [
        'slug' => 'kube-config', 'title' => ['ConfigMap និង Secret', 'ConfigMaps and secrets'], 'minutes' => 20, 'xp' => 100,
        'intro' => ['ការកំណត់ និងពាក្យសម្ងាត់មិនគួរនៅក្នុង image ទេ។ `db` កំពុងបរាជ័យ ព្រោះវាខ្វះពាក្យសម្ងាត់។', 'Settings and passwords do not belong in an image. `db` keeps failing, because it has no password.'],
        'world' => $cluster([], ['kubectl create deployment db --image=mysql:8', 'kubectl create deployment site --image=nginx']),
        'goals' => [
            [['ConfigMap `site-config` មាន `COLOR=blue`', 'The ConfigMap `site-config` holds `COLOR=blue`'], ['kube', 'cluster1', 'ConfigMap/default/site-config', ['data.COLOR' => '/^blue$/']]],
            [['Secret `db-secret` មាន `MYSQL_ROOT_PASSWORD`', 'The Secret `db-secret` holds `MYSQL_ROOT_PASSWORD`'], ['kube', 'cluster1', 'Secret/default/db-secret', ['data.MYSQL_ROOT_PASSWORD' => '/\S/']]],
            [['`site` ឃើញ `COLOR` ហើយ `db` ដំណើរការ', '`site` sees `COLOR`, and `db` is running'], ['all', ['pods', 'cluster1', ['default', 'site'], ['ready' => 1, 'env' => ['COLOR' => 'blue']]], ['pods', 'cluster1', ['default', 'db'], ['ready' => 1]]]],
        ],
        'hints' => [['`kubectl create configmap site-config --from-literal=COLOR=blue` និង `kubectl create secret generic db-secret --from-literal=...`។', '`kubectl create configmap site-config --from-literal=COLOR=blue`, and `kubectl create secret generic db-secret --from-literal=...`.'], ['`kubectl set env deployment/site --from=configmap/site-config` ហើយ `--from=secret/db-secret` សម្រាប់ `db`។', '`kubectl set env deployment/site --from=configmap/site-config`, and `--from=secret/db-secret` for `db`.']],
        'solution' => ['kubectl get pods', 'kubectl logs deployment/db', 'kubectl create configmap site-config --from-literal=COLOR=blue', 'kubectl create secret generic db-secret --from-literal=MYSQL_ROOT_PASSWORD=spi2027', 'kubectl set env deployment/site --from=configmap/site-config', 'kubectl set env deployment/db --from=secret/db-secret', 'kubectl exec deployment/site -- env', 'kubectl get pods'],
    ],
    [
        'slug' => 'kube-yaml', 'title' => ['ពិពណ៌នាដោយ YAML', 'Describe it in YAML'], 'minutes' => 25, 'xp' => 125,
        'intro' => ['ក្នុងការងារពិត គេរក្សាទុកការកំណត់ជាឯកសារ YAML។ `kubectl` អាចសរសេរឯកសារដំបូងឲ្យអ្នក។', 'In real work the settings are kept as YAML files. `kubectl` can write the first version for you.'],
        'world' => $cluster(),
        'goals' => [
            [['ឯកសារ `/home/student/api.yaml` ពិពណ៌នា deployment `api`', 'The file `/home/student/api.yaml` describes the deployment `api`'], ['file', 'cluster1', "{$home}/api.yaml", ['has' => '/^(?=.*kind: Deployment)(?=.*name: api)(?=.*replicas: 3)/s']]],
            [['`api` ដំណើរការ 3 pod ពី `httpd:2.4`', '`api` runs 3 pods from `httpd:2.4`'], ['all', ['kube', 'cluster1', 'Deployment/default/api', ['spec.template.spec.containers.0.image' => '/^httpd:2\.4$/']], ['pods', 'cluster1', ['default', 'api'], ['ready' => 3]]]],
            [['អ្នកបានប្រើ `kubectl apply -f`', 'You used `kubectl apply -f`'], ['ran', 'cluster1', '/^(kubectl|k) apply (-f|--filename)[\s=]\S*api\.yaml/']],
        ],
        'hints' => [['`kubectl create deployment api --image=httpd:2.4 --dry-run=client -o yaml > api.yaml` សរសេរឯកសារ ដោយមិនបង្កើតអ្វីឡើយ។', '`kubectl create deployment api --image=httpd:2.4 --dry-run=client -o yaml > api.yaml` writes the file without making anything.'], ['`nano api.yaml` ប្តូរ `replicas: 1` ទៅ `3` រួច `kubectl apply -f api.yaml`។', 'With `nano api.yaml` change `replicas: 1` to `3`, then `kubectl apply -f api.yaml`.']],
        'solution' => ['kubectl create deployment api --image=httpd:2.4 --dry-run=client -o yaml > api.yaml', "sed -i 's/replicas: 1/replicas: 3/' api.yaml", 'cat api.yaml', 'kubectl apply -f api.yaml', 'kubectl get pods'],
    ],
    [
        'slug' => 'kube-troubleshoot', 'title' => ['ជួសជុល cluster ដែលខូច', 'Repair a broken cluster'], 'minutes' => 30, 'xp' => 150,
        'intro' => ['គេហទំព័រ `portal` បើកមិនបាន។ មានកំហុសច្រើនជាងមួយ។ port របស់ node គឺ 30100។', 'The website `portal` does not open. There is more than one mistake. The port of the node is 30100.'],
        'world' => $cluster(["{$home}/portal-service.yaml" => "apiVersion: v1\nkind: Service\nmetadata:\n  name: portal\nspec:\n  type: NodePort\n  selector:\n    app: portl\n  ports:\n    - port: 80\n      targetPort: 8080\n      nodePort: 30100\n"], ['kubectl create deployment portal --image=ngnix:1.27 --replicas=2', 'kubectl apply -f portal-service.yaml']),
        'goals' => [
            [['pod ទាំង 2 របស់ `portal` ដំណើរការ', 'Both pods of `portal` are running'], ['pods', 'cluster1', ['default', 'portal'], ['ready' => 2]]],
            [['service `portal` រក pod ឃើញ', 'The service `portal` finds the pods'], ['kube', 'cluster1', 'Service/default/portal', ['spec.selector.app' => '/^portal$/', 'spec.ports.0.targetPort' => '/^80$/']]],
            [['ទំព័របើកបាននៅ port 30100', 'The page opens on port 30100'], ['web', 'cluster1', 30100, '/Welcome to nginx/']],
        ],
        'hints' => [['ចាប់ផ្តើមពី `kubectl get pods` និង `kubectl describe pod ឈ្មោះ`។ អានឈ្មោះ image ឲ្យច្បាស់។', 'Begin with `kubectl get pods` and `kubectl describe pod NAME`. Read the name of the image closely.'], ['`kubectl describe svc portal`៖ `Endpoints` ទទេមានន័យថា selector មិនត្រូវ label របស់ pod។ `targetPort` ក៏ត្រូវជា port ដែល nginx ស្តាប់ដែរ។', '`kubectl describe svc portal`: empty `Endpoints` mean that the selector does not match the labels of the pods. `targetPort` also has to be the port where nginx listens.']],
        'solution' => ['kubectl get pods', 'kubectl get deployment portal -o wide', 'kubectl set image deployment/portal ngnix=nginx:1.27', 'kubectl describe svc portal', "sed -i 's/portl/portal/' portal-service.yaml", "sed -i 's/8080/80/' portal-service.yaml", 'kubectl apply -f portal-service.yaml', 'kubectl describe svc portal', 'curl http://localhost:30100'],
    ],
];
