import { either, expect, test, type Page } from './fixtures'

const openLab = async (page: Page, tool: string) => {
  await page.goto('/student/practice-lab/it')
  await page.getByRole('button', { name: tool, exact: true }).click()
}
const write = async (page: Page, code: string) => {
  await page.locator('.monaco-editor').first().click()
  await page.keyboard.press('Control+A')
  await page.keyboard.insertText(code)
}
const run = async (page: Page) => page.getByRole('button', { name: either('Run', 'ដំណើរការ') }).click()
const terminal = (page: Page) => page.locator('.xterm-rows')

// Each program prints something the page could not know beforehand.
for (const [tool, code, printed] of [
  ['Python', 'print("sum", sum(range(1, 38)))', 'sum 703'],
  ['C / C++', '#include <stdio.h>\nint main() { int a = 19, b = 37; printf("mul %d\\n", a * b); return 0; }', 'mul 703'],
  ['PHP', '<?php class A { public $n = 700; } echo "php ", (new A)->n + 3, "\\n";', 'php 703'],
  ['JavaScript', 'console.log("js", 19 * 37)', 'js 703'],
  ['SQL', "SELECT 'n=' || (COUNT(*) + 698) AS total FROM students;", 'n=703'],
]) {
  test(`${tool} code really runs`, async ({ page }) => {
    await openLab(page, tool)
    await write(page, code)
    await run(page)
    await expect(terminal(page)).toContainText(printed, { timeout: 50_000 })
    await expect(terminal(page)).toContainText('exit code 0')
    // A second run works too, also for languages that keep state.
    await run(page)
    await expect(async () => expect((await terminal(page).innerText()).split('exit code 0').length).toBe(3)).toPass({ timeout: 40_000 })
  })
}

test('errors, input and an endless loop are handled', async ({ page }) => {
  await openLab(page, 'Python')
  await write(page, 'name = input()\nprint("Hi " + name)\n1 / 0')
  await page.getByLabel(/Program input|ទិន្នន័យបញ្ចូល/).fill('Dara')
  await run(page)
  await expect(terminal(page)).toContainText('Hi Dara', { timeout: 50_000 })
  await expect(terminal(page)).toContainText('ZeroDivisionError')
  await expect(terminal(page)).toContainText('exit code 1')

  await write(page, 'while True: pass')
  await run(page)
  await expect(terminal(page)).toContainText('longer than 10 seconds', { timeout: 40_000 })
  await expect(page.getByRole('button', { name: either('Run', 'ដំណើរការ') })).toBeVisible()
})

test('a program cannot reach the site or the session', async ({ page, baseURL }) => {
  await openLab(page, 'JavaScript')
  await write(page, `console.log("origin", self.origin)\ntry { const r = await fetch("${baseURL}/student/profile", { credentials: "include" }); console.log("reached", r.status) } catch { console.log("blocked") }`)
  await run(page)
  await expect(terminal(page)).toContainText('origin null')
  await expect(terminal(page)).toContainText('blocked')
})

test('terminal commands work', async ({ page }) => {
  await openLab(page, 'JavaScript')
  await write(page, 'console.log("typed", 700 + 3)')
  await page.locator('.xterm').click()
  await page.keyboard.type('run\n')
  await expect(terminal(page)).toContainText('typed 703')
  await page.keyboard.type('nothing\n')
  await expect(terminal(page)).toContainText('Unknown command: nothing')
})

test('Khmer output is also shown as normal text', async ({ page }) => {
  await openLab(page, 'JavaScript')
  await write(page, 'console.log("សួស្តី " + 703)')
  await run(page)
  await expect(page.locator('section pre')).toHaveText('សួស្តី 703')
})

test('diagrams are drawn, and mistakes are shown', async ({ page }) => {
  await openLab(page, 'ERD / UML / DFD')
  for (const [name, text] of [['UML', 'Teacher'], ['DFD', 'Submissions'], ['Flowchart', 'Passed'], ['ERD', 'ENROLLMENT']]) {
    await page.getByRole('button', { name, exact: true }).click()
    await expect(page.locator('.lab-diagram svg')).toContainText(text)
  }
  await write(page, 'erDiagram\n  A ||--')
  await expect(page.getByRole('alert').filter({ hasText: /error/i })).toBeVisible()
})

test('a project is saved, opened from the portfolio and deleted', async ({ page }) => {
  const name = `E2E ${Date.now()}`
  await openLab(page, 'JavaScript')
  await write(page, `console.log("${name}")`)
  await page.getByLabel(either('Project name', 'ឈ្មោះគម្រោង')).fill(name)
  await page.getByLabel(either('Show in my portfolio', 'បង្ហាញក្នុងសំណុំស្នាដៃ')).check()
  await page.getByRole('button', { name: either('Save', 'រក្សាទុក') }).click()
  await expect(page.getByRole('status').filter({ hasText: either('Saved', 'បានរក្សាទុក') })).toBeVisible()

  await page.evaluate(() => sessionStorage.clear())
  await page.goto('/student/portfolio')
  await page.getByRole('link', { name }).click()
  await expect(page.locator('.view-lines')).toContainText(name)

  await page.getByRole('button', { name: either(`Delete ${name}`, `លុប ${name}`) }).click()
  await page.getByRole('button', { name: either('Delete', 'លុប') }).click()
  await expect(page.getByRole('button', { name: either(`Delete ${name}`, `លុប ${name}`) })).toHaveCount(0)
})
