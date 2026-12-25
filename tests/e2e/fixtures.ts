import { test as base } from '@playwright/test'

export { expect, type Page } from '@playwright/test'

export const test = base.extend({
  baseURL: async ({}, use, info) => use(`http://127.0.0.1:${8124 + info.parallelIndex}`),
})

// The page follows the language saved in the student's account, so a label is found in either one.
export const either = (...labels: string[]) => new RegExp(`^(${labels.join('|')})$`)
