import { expect, test } from './fixtures'

// Every address of the student sidebar opens without an error.
for (const path of [
  'dashboard', 'my-courses/enrolled', 'assignments', 'quizzes/practice', 'quizzes/scores', 'calendar', 'attendance', 'content',
  'skill-practice', 'practice-lab', 'practice-lab/agronomy', 'practice-lab/sensors', 'practice-lab/social-work', 'practice-lab/english', 'practice-lab/tourism',
  'practice-lab/it', 'portfolio', 'ai-tutor/chat', 'ai-path/recommended', 'progress/learning-time', 'certificates/my-certificates',
  'notifications', 'discussions', 'profile', 'profile?tab=security', 'discussions/tickets', 'offline',
]) {
  test(`/student/${path}`, async ({ page }) => {
    const errors: string[] = []
    page.on('pageerror', error => errors.push(error.message))
    const response = await page.goto(`/student/${path}`)
    expect(response?.status()).toBe(200)
    expect(new URL(page.url()).pathname).toMatch(/^\/student\//)
    await expect(page.locator('main').first()).toBeVisible()
    expect(errors).toEqual([])
  })
}

test('an AI failure never shows a score', async ({ page }) => {
  await page.route('**/student/practice-lab/ai/**', route => route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ success: false, message: 'AI is off' }) }))
  for (const lab of ['agronomy', 'english', 'social-work', 'tourism']) {
    await page.goto(`/student/practice-lab/${lab}`)
    await page.locator('[data-ai] textarea').first().fill('A test of the page, long enough to be sent.')
    await page.locator('[data-ai] button[type=submit]').click()
    await expect(page.getByRole('alert').filter({ hasText: 'AI is off' })).toBeVisible()
    await expect(page.locator('[data-ai]').getByText(/\d+\/100|Confidence: \d/)).toHaveCount(0)
  }
})
