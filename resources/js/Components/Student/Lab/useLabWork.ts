import { computed, ref } from 'vue'
import { labRequest } from '@/lab/api'
import type { Outcome } from '@/lab/tools/outcome'
import type { Run, Sent, Work } from './work'

/** The runs and the handed-in work of a lab page, kept in step with the server. */
export function useLabWork(start: Work) {
  const runs = ref<Run[]>([...start.runs])
  const sent = ref<Sent[]>([...start.sent])

  // Handing in waits for a run still on its way, so that the teacher gets its output.
  let onItsWay: Promise<unknown> = Promise.resolve()
  const record = (...run: Parameters<typeof store>) => {
    const kept = store(...run)
    onItsWay = kept.catch(() => {})
    return kept
  }
  const store = async (tool: string, exercise: string | null, input: string, output: string, outcome: Outcome, ms = 0) => {
    const { run } = await labRequest<{ run: Run }>('/runs', 'POST', { tool, exercise, input, output: output.slice(0, 30000), ok: outcome.ok, summary: outcome.summary, ms: Math.round(ms) })
    runs.value = [run, ...runs.value].slice(0, 30)
    return run
  }
  const openRun = async (id: number) => (await labRequest<{ run: Run & { exercise_id: string | null; input: string; output: string | null } }>(`/runs/${id}`)).run
  const submit = async (project: number, course: number, note: string) => {
    await onItsWay
    const { sent: row } = await labRequest<{ sent: Sent }>('/submissions', 'POST', { project_id: project, course_id: course, note })
    sent.value = [row, ...sent.value.filter(item => item.id !== row.id)]
    return row
  }
  const withdraw = async (id: number) => {
    await labRequest(`/submissions/${id}`, 'DELETE')
    sent.value = sent.value.filter(item => item.id !== id)
  }
  const sentOf = (project: number | null) => (project ? sent.value.find(item => item.project_id === project) : undefined)

  return { runs, sent, courses: start.courses, record, openRun, submit, withdraw, sentOf, any: computed(() => runs.value.length > 0) }
}
