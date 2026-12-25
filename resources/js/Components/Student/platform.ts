// What the server really runs, sent with the dashboard.
export interface PlatformInfo {
  database: string
  cdn: boolean
  ga4: boolean
  gtm: boolean
  turnstile: boolean
}
