import { execFileSync } from 'node:child_process'
import { mkdirSync, writeFileSync } from 'node:fs'

// Signs the seeded student in without the login page, which has a captcha.
export default function setup() {
  const cookie = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', ['tests/e2e/session.php'], { encoding: 'utf8' }))
  mkdirSync('storage/framework/testing', { recursive: true })
  writeFileSync('storage/framework/testing/student.json', JSON.stringify({
    cookies: [{ ...cookie, domain: '127.0.0.1', path: '/', expires: -1, httpOnly: true, secure: false, sameSite: 'Lax' }],
    origins: [],
  }))
}
