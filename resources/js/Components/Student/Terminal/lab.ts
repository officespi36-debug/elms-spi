import { t, type Level, type Text } from '@/Components/Student/Skill/skill'
import type { Problem } from '@/lab/shell'

export type Kind = 'lab' | 'lesson' | 'play'
export interface TaskHead { slug: string; kind: Kind; day: number; title: Text; minutes: number; xp: number; level: Level }
export interface TaskRow extends TaskHead { state: 'locked' | 'new' | 'open' | 'passed'; earned: number }
export interface Track { key: string; name: Text; about: Text; icon: string; items: TaskRow[] }
export interface Path { key: string; name: Text; goal: Text; icon: string; tracks: string[] }
export type PlayType = 'system' | 'network' | 'container' | 'code'
export interface Playground { slug: string; title: Text; about: Text; icon: string; type: PlayType }
export interface OtherLab { title: Text; icon: string; href: string }
export interface Goal extends Text { asks: boolean }
export interface TaskPage extends TaskHead { track: string; trackName: Text; icon: string; free: boolean; tries: Array<{ title: Text; commands: string[] }>; flow: Array<{ name: Text; icon: string }>; parts: Array<{ title: Text; text: Text; commands: string[] }>; intro: Text; start: string; goals: Goal[]; hintCount: number }
export interface Result { ok: boolean; why: Text | null }
export interface Run {
  answers: Record<number, string>
  results: Result[] | null
  checks: number
  history: Array<{ at: string; results: boolean[] }>
  seconds: number
  passed: boolean
  xp: number
  hints: Text[]
  solution: Array<{ host: string; command: string }> | null
}

export const LAB = '/student/practice-lab/terminal'
export const passed = (items: TaskRow[]) => items.filter(row => row.state === 'passed').length
export const share = (items: TaskRow[]) => (items.length ? Math.round(passed(items) / items.length * 100) : 0)
/** The first lesson or lab that can be done now and is not finished. */
export const upNext = (items: TaskRow[]) => items.find(row => row.state === 'open' || row.state === 'new')
export const nextLabel = (row: TaskHead) => (row.kind === 'lesson' ? t('មេរៀន', 'Lesson') : `Lab ${row.day}`)

/** What a student can do about an error message. */
export const tipFor = ({ command, message }: Problem): string => {
  const name = command.replace(/^sudo\s+/, '').split(/\s+/)[0]
  const tips: Array<[RegExp, string, string]> = [
    [/not a git repository/, 'អ្នកមិននៅក្នុង repository ទេ៖ ប្រើ `cd ថត` ឬ `git init`។', 'You are not inside a repository: use `cd FOLDER`, or `git init`.'],
    [/tell me who you are/, 'កំណត់ឈ្មោះដោយ `git config --global user.name "ឈ្មោះ"` និង `user.email`។', 'Set your name with `git config --global user.name "NAME"`, and `user.email`.'],
    [/no changes added|nothing added/, 'ប្រើ `git add ឯកសារ` មុន commit។', 'Use `git add FILE` before the commit.'],
    [/upstream branch|push destination/, 'លើកដំបូងត្រូវសរសេរ `git push -u origin main`។', 'The first time, write `git push -u origin main`.'],
    [/\[rejected\]/, 'Remote មានការងារថ្មី៖ `git pull` រួច `git push` ម្តងទៀត។', 'The remote has newer work: `git pull`, then `git push` again.'],
    [/fix conflicts|unmerged files/, 'បើកឯកសារដែលមានសញ្ញា `<<<<<<<` កែវា រួច `git add` និង `git commit`។', 'Open the file with the marks `<<<<<<<`, correct it, then `git add` and `git commit`.'],
    [/port is already allocated/, 'Port នេះមានគេប្រើហើយ៖ មើល `docker ps` ឬជ្រើស port ផ្សេង។', 'Something already uses this port: look at `docker ps`, or choose another one.'],
    [/container name .* is already in use/, 'ឈ្មោះនេះមានហើយ៖ `docker rm -f ឈ្មោះ` ឬប្រើឈ្មោះផ្សេង។', 'This name is taken: `docker rm -f NAME`, or use another name.'],
    [/pull access denied|manifest unknown/, 'ពិនិត្យអក្ខរាវិរុទ្ធ និង tag របស់ image។', 'Check the spelling and the tag of the image.'],
    [/\(NotFound\)/, 'រកមិនឃើញ។ មើល `kubectl get all` ឬបន្ថែម `-n namespace`។', 'It was not found. Look at `kubectl get all`, or add `-n NAMESPACE`.'],
    [/terraform init/, 'វាយ `terraform init` ម្តងជាមុន ក្នុងថតនេះ។', 'Run `terraform init` once in this folder first.'],
    [/yaml:|error parsing|error validating/i, 'ពិនិត្យចន្លោះដើមបន្ទាត់ក្នុង YAML៖ ប្រើ 2 ចន្លោះ កុំប្រើ Tab។', 'Check the spaces at the start of each YAML line: use 2 spaces, never a tab.'],
  ]
  const tip = tips.find(row => row[0].test(message))
  if (tip) return t(tip[1], tip[2])
  if (/command not found|not recognized/.test(message)) {
    const other: Record<string, string> = { ipconfig: 'ip addr', cls: 'clear', dir: 'ls -l', tracert: 'traceroute', copy: 'cp', move: 'mv', del: 'rm', type: 'cat', md: 'mkdir', ifconfig: 'ipconfig', ip: 'ipconfig /all', ls: 'help', traceroute: 'tracert', clear: 'cls', adduser: 'useradd -m' }
    if (Object.hasOwn(other, name)) return t(`ម៉ាស៊ីននេះប្រើ \`${other[name]}\` ជំនួសវិញ។`, `This machine uses \`${other[name]}\` instead.`)
    return t('ពិនិត្យអក្ខរាវិរុទ្ធ ឬវាយ `help` ដើម្បីមើលបញ្ជាទាំងអស់។', 'Check the spelling, or type `help` to see every command.')
  }
  if (/this simulator does not have it/.test(message)) return t('បញ្ជានេះមានលើ Linux ពិត តែមិនមានក្នុងកម្មវិធីក្លែងធ្វើនេះទេ។', 'Real Linux has this command; this simulator does not.')
  if (/Permission denied/.test(message) && !/@/.test(message)) return t('អ្នកគ្មានសិទ្ធិ។ ពិនិត្យដោយ `ls -l` ឬដាក់ `sudo` ពីមុខបញ្ជា។', 'You do not have the right. Look with `ls -l`, or put `sudo` before the command.')
  if (/not permitted|needs root|Only root|need to be root/.test(message)) return t('ត្រូវការសិទ្ធិ root៖ ដាក់ `sudo` ពីមុខបញ្ជា។', 'This needs root: put `sudo` before the command.')
  if (/Permission denied \(publickey/.test(message)) return t('ឈ្មោះអ្នកប្រើ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ។', 'The user name or the password is wrong.')
  if (/No such file or directory/.test(message)) return t('ពិនិត្យឈ្មោះ និងទីតាំង៖ `pwd` បង្ហាញថាអ្នកនៅណា `ls` បង្ហាញអ្វីមាន។', 'Check the name and the place: `pwd` shows where you are, `ls` what is there.')
  if (/Is a directory|omitting directory/.test(message)) return t('នេះជាថត៖ បន្ថែម `-r` ដើម្បីធ្វើលើថត។', 'That is a folder: add `-r` to work on folders.')
  if (/Network is unreachable|transmit failed/.test(message)) return t('ម៉ាស៊ីនមិនស្គាល់ផ្លូវទៅបណ្តាញនោះទេ។ ពិនិត្យ `ip route` និង gateway។', 'The machine knows no way to that network. Look at `ip route` and the gateway.')
  if (/packet loss|0 percent|trace stops|timed out/.test(message)) return t('គ្មានចម្លើយមកវិញ។ ពិនិត្យ address, ខ្សែ, route ទាំងទៅទាំងមក និង firewall។', 'No answer came back. Check the address, the cable, the routes both ways and the firewall.')
  if (/Connection refused/.test(message)) return t('ម៉ាស៊ីនឆ្លើយ តែ port នោះគ្មានសេវាដំណើរការ។ ពិនិត្យ `ss -tln` លើម៉ាស៊ីននោះ។', 'The machine answers, but nothing runs on that port. Look at `ss -tln` there.')
  if (/resolve|name server|no servers|Name or service|could not find host|DNS/.test(message)) return t('រក address តាមឈ្មោះមិនឃើញ។ ពិនិត្យ DNS ឬអក្ខរាវិរុទ្ធ។', 'The name has no address. Check the DNS setting or the spelling.')
  if (/belongs to:/.test(message)) return t('បញ្ជាត្រឹមត្រូវ តែអ្នកនៅខុសរបៀប។ មើល prompt រួចប្រើ `enable`, `configure terminal` ឬ `end`។', 'The command is right but the mode is not. Look at the prompt, then use `enable`, `configure terminal` or `end`.')
  if (/^%/.test(message)) return t('វាយ `?` ដើម្បីមើលបញ្ជាដែលប្រើបាននៅទីនេះ។', 'Type `?` to see what can be used here.')
  if (['git', 'docker', 'kubectl', 'terraform', 'gh'].includes(name)) return t(`វាយ \`${name} help\` ដើម្បីមើលបញ្ជាដែលមាន។`, `Type \`${name} help\` to see what it can do.`)
  return t(`វាយ \`man ${name}\` ដើម្បីមើលរបៀបសរសេរ។`, `Type \`man ${name}\` to see how it is written.`)
}

export const clock = (seconds: number) => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`
