import { either, expect, test, type Page } from './fixtures'

const codes = (program: string, from: number, to: number) => Array.from({ length: to - from + 1 }, (_, i) => `${program}${String(from + i).padStart(2, '0')}`)
const open = (page: Page, code: string) => page.goto(`/student/practice-lab/tools/${code}`)
const save = either('Save', 'រក្សាទុក')
const type = async (page: Page, lines: string[]) => {
  for (const line of lines) {
    await page.locator('#command').fill(line)
    await page.locator('#command').press('Enter')
  }
}

// Every tool that has its own page draws without an error, on a phone too.
for (const code of [...codes('AG-L', 1, 8), ...codes('SW-L', 1, 8), ...codes('ENG-L', 1, 8), ...codes('TUM-L', 1, 8), 'LAB-02', 'LAB-03', ...codes('LAB-', 8, 18)]) {
  test(`${code} opens`, async ({ page }) => {
    const errors: string[] = []
    page.on('pageerror', error => errors.push(error.message))
    page.on('console', message => { if (message.type() === 'error' && /vue|TypeError/i.test(message.text())) errors.push(message.text()) })
    await page.setViewportSize({ width: 375, height: 800 })
    expect((await open(page, code))?.status()).toBe(200)
    await expect(page.getByRole('button', { name: save })).toBeVisible()
    await expect(page.locator('main section').first()).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(0)
    expect(errors).toEqual([])
  })
}

test('the list of tools leads to all fifty', async ({ page }) => {
  await page.goto('/student/practice-lab')
  await expect(page.locator('[data-lab] a')).toHaveCount(50)
  await page.goto('/student/practice-lab/tools/LAB-05')
  await expect(page.getByRole('button', { name: 'SQL', exact: true })).toHaveAttribute('aria-pressed', 'true')
})

test('changing a number changes the result', async ({ page }) => {
  await open(page, 'AG-L03')
  await page.getByRole('button', { name: either('Free practice', 'អនុវត្តសេរី') }).click()
  await page.locator('[data-run-button]').click()
  await expect(page.locator('main dl').first()).toContainText('120 m³')
  await page.locator('#in-dose').fill('0')
  await page.locator('[data-run-button]').click()
  await expect(page.locator('main dl').first()).not.toContainText('120 m³')
  await expect(page.locator('main dl').first()).toContainText('0 m³')
})

test('a choice explains itself and counts', async ({ page }) => {
  await open(page, 'ENG-L03')
  await page.getByRole('button', { name: 'goes', exact: true }).click()
  await expect(page.getByRole('status').first()).toContainText('present simple with -es')
  await expect(page.locator('main')).toContainText('1/8')
})

test('a timed test keeps its answers until the end', async ({ page }) => {
  await open(page, 'ENG-L08')
  await page.getByRole('button', { name: either('Start', 'ចាប់ផ្ដើម') }).click()
  await page.getByRole('button', { name: 'Saturday', exact: true }).click()
  await expect(page.getByText('It is open only Monday to Friday.')).toHaveCount(0)
  for (const answer of ['Water in a closed bottle', 'Tell the assistant', 'had started', 'in', 'fast', 'decrease', 'hey whats the price??']) await page.getByRole('button', { name: answer, exact: true }).click()
  await expect(page.locator('main')).toContainText('7/8')
  await expect(page.getByText('It is open only Monday to Friday.')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Monday', exact: true })).toBeDisabled()
})

test('the network can be repaired in the terminal', async ({ page }) => {
  await open(page, 'LAB-11')
  await type(page, ['ping pc1 pc3', 'set pc3 10.0.0.30 24 10.0.0.1', 'ping pc1 pc3'])
  await expect(page.locator('main')).toContainText('the answer is lost')
  await expect(page.locator('main')).toContainText('Reply from 10.0.0.30: ok, 2 hops')
})

test('tests of a program really run', async ({ page }) => {
  await open(page, 'LAB-15')
  await page.locator('[data-run-button]').click()
  await expect(page.locator('[data-output]')).toContainText('FAILED (failures=3)', { timeout: 50_000 })
})

test('work is saved, opened from the portfolio and deleted', async ({ page }) => {
  const name = `E2E ${Date.now()}`
  await open(page, 'LAB-03')
  await type(page, ['mkdir kept'])
  await page.locator('[data-name]').fill(name)
  await page.getByLabel(either('Show in my portfolio', 'បង្ហាញក្នុងសំណុំស្នាដៃ')).check()
  await page.getByRole('button', { name: save }).click()
  await expect(page.getByRole('status').filter({ hasText: /Saved|បានរក្សាទុក/ })).toBeVisible()

  await page.goto('/student/portfolio?tab=other')
  await page.getByRole('link', { name }).click()
  await expect(page.locator('[data-name]')).toHaveValue(name)
  // The saved commands were played again, so the folder is there.
  await type(page, ['ls'])
  await expect(page.locator('main')).toContainText('kept/')

  page.on('dialog', dialog => dialog.accept())
  await page.locator('[data-delete]').click()
  await expect(page.locator('[data-name]')).toHaveValue('')
  await page.goto('/student/portfolio?tab=other')
  await expect(page.getByRole('link', { name })).toHaveCount(0)
})
