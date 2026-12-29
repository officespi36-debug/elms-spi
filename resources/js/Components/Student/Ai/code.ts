import type { LabLanguage } from '@/lab/runner'

// What the AI writes after ```, the name people know, the colours to use and the ending of a saved file.
const LANGUAGES: [names: string, label: string, colours: string, ending: string][] = [
  ['php', 'PHP', 'php', 'php'], ['blade', 'Blade', 'xml', 'blade.php'], ['html xhtml', 'HTML', 'xml', 'html'], ['xml svg', 'XML', 'xml', 'xml'], ['vue', 'Vue', 'xml', 'vue'],
  ['js javascript node mjs', 'JavaScript', 'javascript', 'js'], ['jsx', 'React JSX', 'javascript', 'jsx'], ['ts typescript', 'TypeScript', 'typescript', 'ts'], ['tsx', 'React TSX', 'typescript', 'tsx'],
  ['py python python3', 'Python', 'python', 'py'], ['java', 'Java', 'java', 'java'], ['c h', 'C', 'c', 'c'], ['cpp c++ arduino ino', 'C++', 'cpp', 'cpp'], ['cs csharp c#', 'C#', 'csharp', 'cs'],
  ['sql mysql pgsql sqlite', 'SQL', 'sql', 'sql'], ['css scss', 'CSS', 'css', 'css'], ['json', 'JSON', 'json', 'json'], ['yaml yml', 'YAML', 'yaml', 'yml'], ['ini env dotenv toml', 'Config', 'ini', 'ini'],
  ['bash sh shell console terminal cmd powershell', 'Terminal', 'bash', 'sh'], ['dart flutter', 'Dart', 'dart', 'dart'], ['go golang', 'Go', 'go', 'go'], ['kotlin kt', 'Kotlin', 'kotlin', 'kt'],
]
const guess = (code: string) => {
  if (/^\s*<\?php|\bnamespace App\\|\$this->|^\s*use Illuminate\\/m.test(code)) return 'php'
  if (/^\s*<(!doctype html|html|div|form|head|body)\b/i.test(code)) return 'html'
  if (/^\s*(php artisan|composer|npm|npx|git|cd|sudo|pip) /m.test(code)) return 'bash'
  if (/^\s*(SELECT|INSERT INTO|CREATE TABLE|UPDATE|DELETE FROM)\b/m.test(code)) return 'sql'
  if (/^\s*(def \w+\(.*\):|print\(|from \w+ import )/m.test(code)) return 'python'
  if (/#include\s*</.test(code)) return /\bcout\b|\bstd::/.test(code) ? 'cpp' : 'c'
  return ''
}
export const languageOf = (written: string, code: string) => {
  const name = written.trim().toLowerCase() || guess(code)
  const row = LANGUAGES.find(item => item[0].split(' ').includes(name))
  return row ? { label: row[1], colours: row[2], ending: row[3] } : { label: name, colours: '', ending: 'txt' }
}

// "// app/Http/Controllers/UserController.php" on one of the first lines says which file this is.
export const fileOf = (code: string) => {
  for (const line of code.split('\n', 4)) {
    const found = /^\s*(?:\/\/|#|--|\/\*+|<!--|\{\{--)\s*(?:file(?:name)?:\s*)?([\w@.\-/\\]*[\w-]+\.[a-z]{1,5}(?:\.php)?)\s*(?:\*\/|-->|--\}\})?\s*$/i.exec(line)
    if (found) return found[1].replace(/\\/g, '/')
  }
  return ''
}

const escape = (text: string) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
// Coloured code cut into lines: a colour that goes over several lines is closed and opened again on each.
export const linesOf = (code: string, coloured: string | null) => {
  const open: string[] = []
  return (coloured ?? escape(code)).split('\n').map(line => {
    const before = open.join('')
    for (const [tag] of line.matchAll(/<span[^>]*>|<\/span>/g)) if (tag === '</span>') open.pop(); else open.push(tag)
    return before + line + '</span>'.repeat(open.length)
  })
}

// Only a program that stands alone can run here: no framework, no other files, nothing to type in.
export const runnable = (label: string, code: string): LabLanguage | null => {
  if (label === 'Python') return /\binput\(|^\s*(?:import|from)\s+(?!math\b|random\b|datetime\b|json\b|re\b|collections\b|itertools\b|functools\b|statistics\b|string\b|time\b|typing\b|dataclasses\b)/m.test(code) || !/\bprint\(/.test(code) ? null : 'python'
  if (label === 'JavaScript') return /\b(?:document|window|require|localStorage|fetch|prompt|alert|process)\b|^\s*(?:import|export)\b/m.test(code) || !/\bconsole\.\w+\(/.test(code) ? null : 'javascript'
  if (label === 'C') return /\b(?:scanf|gets|fgets|getchar)\b/.test(code) || !/\bmain\s*\(/.test(code) ? null : 'c'
  if (label === 'PHP') return /^\s*(?:namespace|use)\s|\b(?:Route|Schema|DB|Auth)::|\b(?:require|include)(?:_once)?\b|\$_(?:GET|POST|SESSION|FILES|SERVER)|\b(?:mysqli|PDO|readline|fgets)\b|<\/?[a-z]+>\s*$/m.test(code) || !/\b(?:echo|print|printf|print_r|var_dump)\b/.test(code) ? null : 'php'
  return null
}
