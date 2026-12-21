import { onMounted, onUnmounted, toValue, watch, type MaybeRefOrGetter } from 'vue'

export type LearningActivityType = 'lesson' | 'document' | 'quiz' | 'assignment' | 'other'

interface LearningSessionOptions {
  courseId: MaybeRefOrGetter<number | null | undefined>
  lessonId?: MaybeRefOrGetter<number | null | undefined>
  activityType: MaybeRefOrGetter<LearningActivityType>
  enabled?: MaybeRefOrGetter<boolean>
  playing?: MaybeRefOrGetter<boolean>
  requiresPlayback?: MaybeRefOrGetter<boolean>
  idleTimeoutMs?: number
}

interface SessionIdentity {
  courseId: number | null
  lessonId: number | null
  activityType: LearningActivityType
}

const endpoint = '/api/student/learning-time'

const csrfToken = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || ''

const uuid = () => {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return crypto.randomUUID()
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = Math.random() * 16 | 0
    return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16)
  })
}

export function useLearningSession(options: LearningSessionOptions) {
  let identity: SessionIdentity = { courseId: null, lessonId: null, activityType: 'other' }
  let sessionKey = uuid()
  const tabKey = uuid()
  let timer: ReturnType<typeof setInterval> | null = null
  let lastInteractionAt = Date.now()
  let inFlight = false
  let ready = false
  let blocked = false
  let unwatch: (() => void) | null = null
  let unwatchPlayback: (() => void) | null = null

  const activeNow = () => {
    const enabled = options.enabled === undefined ? true : Boolean(toValue(options.enabled))
    if (!enabled || typeof document === 'undefined' || document.visibilityState !== 'visible') return false
    if (Boolean(toValue(options.playing ?? false))) return true
    if (Boolean(toValue(options.requiresPlayback ?? false))) return false
    return Date.now() - lastInteractionAt <= (options.idleTimeoutMs ?? 120_000)
  }

  const post = async (path: string, body: Record<string, unknown>, keepalive = false) => {
    try {
      const response = await fetch(`${endpoint}/${path}`, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
          'Accept': 'application/json',
        },
        body: JSON.stringify(body),
      })
      let payload: any = {}
      try { payload = await response.json() } catch {}
      return { ok: response.ok, status: response.status, data: payload?.data ?? payload }
    } catch {
      return { ok: false, status: 0, data: {} }
    }
  }

  const sessionPayload = () => ({ session_key: sessionKey, tab_key: tabKey })

  const start = async () => {
    const result = await post('start', {
      ...sessionPayload(),
      course_id: identity.courseId,
      lesson_id: identity.lessonId,
      activity_type: identity.activityType,
    })
    if (result.ok) {
      ready = true
      return true
    }
    if (result.status === 409 || result.status === 422 || result.status === 403) blocked = true
    return false
  }

  const pause = async () => {
    if (!ready || inFlight) return
    inFlight = true
    await post('pause', sessionPayload())
    ready = false
    inFlight = false
  }

  const stop = async (keepalive = false) => {
    if (!ready || inFlight) return
    inFlight = true
    await post('stop', sessionPayload(), keepalive)
    ready = false
    inFlight = false
  }

  const tick = async () => {
    if (inFlight || blocked || typeof document === 'undefined') return
    const active = activeNow()
    if (!active) {
      await pause()
      return
    }
    if (!ready) {
      inFlight = true
      await start()
      inFlight = false
      return
    }

    inFlight = true
    const result = await post('heartbeat', {
      ...sessionPayload(),
      visible: document.visibilityState === 'visible',
      active,
    })
    if (!result.ok || result.data?.expired) ready = false
    inFlight = false
  }

  const onInteraction = () => {
    lastInteractionAt = Date.now()
    void tick()
  }
  const onVisibilityChange = () => { void tick() }
  const onPageHide = () => { void stop(true) }

  const readIdentity = (): SessionIdentity => ({
    courseId: toValue(options.courseId) ? Number(toValue(options.courseId)) : null,
    lessonId: toValue(options.lessonId) ? Number(toValue(options.lessonId)) : null,
    activityType: toValue(options.activityType),
  })

  onMounted(() => {
    identity = readIdentity()
    unwatch = watch(
      () => [toValue(options.courseId), toValue(options.lessonId), toValue(options.activityType), options.enabled === undefined ? true : toValue(options.enabled)],
      async () => {
        await stop()
        identity = readIdentity()
        sessionKey = uuid()
        blocked = false
        lastInteractionAt = Date.now()
        void tick()
      },
      { deep: true },
    )
    unwatchPlayback = watch(
      () => options.playing === undefined ? false : toValue(options.playing),
      () => { void tick() },
    )
    for (const event of ['pointerdown', 'keydown', 'scroll', 'touchstart']) {
      window.addEventListener(event, onInteraction, { passive: true })
    }
    document.addEventListener('visibilitychange', onVisibilityChange)
    window.addEventListener('pagehide', onPageHide)
    timer = setInterval(() => { void tick() }, 15_000)
    void tick()
  })

  onUnmounted(() => {
    unwatch?.()
    unwatchPlayback?.()
    if (timer) clearInterval(timer)
    for (const event of ['pointerdown', 'keydown', 'scroll', 'touchstart']) {
      window.removeEventListener(event, onInteraction)
    }
    document.removeEventListener('visibilitychange', onVisibilityChange)
    window.removeEventListener('pagehide', onPageHide)
    void stop(true)
  })

  return { stop }
}
