<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Play } from 'lucide-vue-next'
import StudentLayout from '@/Layouts/StudentLayout.vue'
import TempleScene from '@/Components/Student/Dashboard/TempleScene.vue'
import CardHead from '@/Components/Student/Dashboard/CardHead.vue'
import TodaysGoalWidget from '@/Components/Student/TodaysGoalWidget.vue'
import StudyTimePanel from '@/Components/Student/StudyTimePanel.vue'
import { i18n } from '@/Services/i18n'
import coursesIcon from '@/Components/Student/Dashboard/icons/courses.svg'
import progressIcon from '@/Components/Student/Dashboard/icons/progress.svg'
import assignmentsIcon from '@/Components/Student/Dashboard/icons/assignments.svg'
import scoreIcon from '@/Components/Student/Dashboard/icons/score.svg'
import trendingIcon from '@/Components/Student/Dashboard/icons/trending.svg'
import deadlineIcon from '@/Components/Student/Dashboard/icons/deadline.svg'
import aiIcon from '@/Components/Student/Dashboard/icons/ai.svg'
import labIcon from '@/Components/Student/Dashboard/icons/lab.svg'
import resultsIcon from '@/Components/Student/Dashboard/icons/results.svg'
import scheduleIcon from '@/Components/Student/Dashboard/icons/schedule.svg'
import bellIcon from '@/Components/Student/Dashboard/icons/bell.svg'
import doneIcon from '@/Components/Student/Dashboard/icons/done.svg'
import documentIcon from '@/Components/Student/Dashboard/icons/document.svg'
import quizIcon from '@/Components/Student/Dashboard/icons/quiz.svg'

interface CourseRow {
  id: number
  title: string
  title_kh?: string
  progress: number
  status: string
  overview_url?: string
  href: string
}

const props = defineProps<{
  dashboardUnavailable?: boolean
  studentProfile?: { name: string; name_kh?: string }
  stats?: { enrolledCount: number }
  continueCourse?: {
    title: string
    title_kh?: string
    lessons_total?: number
    lessons_done?: number
    progress: number
    lastLesson: string
    lastLesson_kh?: string
    href: string
  } | null
  dbCourses?: CourseRow[]
  todayGoals?: any
  studyTimeBreakdown?: any
  quizPerformance?: { hasData?: boolean; averageScoreNum: number | null }
  cards?: {
    pendingAssignments: number
    deadlines: Array<{ id: number; kind: 'quiz' | 'assignment'; title: string; course: string; course_km: string; days: number; time: string; href: string }>
    todaySchedule: Array<{ id: number; title: string; title_km: string; start: string; end?: string | null; room?: string | null; online: boolean }>
    review: { attempt_id: number; course_id: number; title: string; course: string; course_km: string; score: number; href: string } | null
  }
}>()

const page = usePage<any>()
const user = computed(() => page.props.auth?.user || {})
const lang = computed(() => i18n.locale.value)
const km = computed(() => lang.value === 'km')
const t = (khmer: string, english: string) => (km.value ? khmer : english)
const named = (row: { title: string; title_kh?: string }) => (km.value ? row.title_kh || row.title : row.title)

// ---- Hero
const KM_DAYS = ['អាទិត្យ', 'ចន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍']
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ']
const today = computed(() => {
  // The date in Cambodia, whatever the device is set to; read back as UTC so it does not shift.
  const now = new Date(`${new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Phnom_Penh' })}T00:00:00Z`)
  return km.value
    ? `ថ្ងៃ${KM_DAYS[now.getUTCDay()]} ទី ${now.getUTCDate()} ខែ${KM_MONTHS[now.getUTCMonth()]} ${now.getUTCFullYear()}`
    : now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' })
})
const studentName = computed(() => {
  const who = props.studentProfile || user.value
  return (km.value ? who.name_kh || who.name : who.name) || ''
})

// ---- Statistics
const courses = computed(() => props.dbCourses ?? [])
const overall = computed(() => {
  const list = courses.value
  return list.length ? Math.round(list.reduce((sum, course) => sum + (Number(course.progress) || 0), 0) / list.length) : 0
})
const score = computed(() => (props.quizPerformance?.hasData ? Number(props.quizPerformance.averageScoreNum) || 0 : null))
const stats = computed(() => [
  { key: 'courses', icon: coursesIcon, label: t('វគ្គសិក្សា', 'Courses'), value: String(props.stats?.enrolledCount ?? courses.value.length), href: '/student/my-courses/enrolled' },
  { key: 'progress', icon: progressIcon, label: t('វឌ្ឍនភាពសរុប', 'Overall progress'), value: `${overall.value}%`, ring: overall.value, color: 'var(--link)', href: '/student/progress/learning-time' },
  { key: 'pending', icon: assignmentsIcon, label: t('កិច្ចការមិនទាន់ដាក់', 'Not handed in'), value: String(props.cards?.pendingAssignments ?? 0), href: '/student/assignments' },
  { key: 'score', icon: scoreIcon, label: t('ពិន្ទុមធ្យម', 'Average score'), value: score.value === null ? '—' : `${score.value}%`, ring: score.value ?? 0, color: '#C7A04C', href: '/student/quizzes/scores' },
])

// ---- Progress by course
const bars = computed(() => [...courses.value].sort((a, b) => b.progress - a.progress).slice(0, 6))

// ---- Review tip. Skipping hides it until there is a newer result.
const review = computed(() => props.cards?.review ?? null)
const skipKey = computed(() => `elms_review_skipped_${user.value?.id}`)
const readSkipped = () => {
  try { return Number(localStorage.getItem(skipKey.value)) || 0 } catch { return 0 }
}
const skipped = ref(readSkipped())
const tip = computed(() => (review.value && review.value.attempt_id !== skipped.value ? review.value : null))
const skipTip = () => {
  if (!review.value) return
  skipped.value = review.value.attempt_id
  try { localStorage.setItem(skipKey.value, String(skipped.value)) } catch {}
}

// ---- Deadlines and notifications
const dueLabel = (days: number) => {
  if (days <= 0) return t('ថ្ងៃនេះ', 'Today')
  if (days === 1) return t('ស្អែក', 'Tomorrow')
  return t(`${days} ថ្ងៃទៀត`, `In ${days} days`)
}
const dueTone = (days: number) => (days <= 0 ? 'is-today' : days === 1 ? 'is-soon' : 'is-later')

const NOTICE_ICONS: Record<string, string> = { lesson: documentIcon, quiz: doneIcon, ai: aiIcon }
const notices = computed<any[]>(() => {
  const items = page.props.student_notifications?.items ?? []
  return [...items].sort((a, b) => Number(!!a.read) - Number(!!b.read)).slice(0, 2)
})

const quickLinks = computed(() => [
  { href: '/student/ai-tutor/chat', icon: aiIcon, title: t('ជំនួយការ AI', 'AI Assistant'), text: t('សួរអំពីមេរៀនរបស់អ្នក', 'Ask about your lessons') },
  { href: '/student/practice-lab', icon: labIcon, title: t('បន្ទប់ពិសោធន៍និម្មិត', 'Virtual Lab'), text: t('បើក Lab តាមជំនាញ', 'Open the lab for your major') },
  { href: '/student/quizzes/scores', icon: resultsIcon, title: t('លទ្ធផលរបស់ខ្ញុំ', 'My Results'), text: t('ពិន្ទុ និងមតិគ្រូ', 'Scores and teacher feedback') },
])

const retrying = ref(false)
const retry = () => {
  retrying.value = true
  router.reload({ headers: { 'X-Dashboard-Refresh': '1' }, onFinish: () => { retrying.value = false } })
}
</script>

<template>
  <StudentLayout :title="t('ផ្ទាំងគ្រប់គ្រង', 'Dashboard')">
    <div class="student-dashboard notranslate" translate="no">
      <div>
        <section class="hero" :aria-label="t('សូមស្វាគមន៍', 'Welcome')">
          <div class="scene"><TempleScene /></div>
          <div class="hello">
            <p class="date">{{ today }}</p>
            <h1 :class="{ 'is-km': km, 'is-long': studentName.length > 12 }">{{ t('សួស្តី', 'Hello,') }} {{ studentName }}</h1>
            <template v-if="continueCourse">
              <p class="from">{{ t('រៀនបន្ត៖', 'Continue:') }} {{ named(continueCourse) }}</p>
              <p class="lesson">{{ km ? continueCourse.lastLesson_kh || continueCourse.lastLesson : continueCourse.lastLesson }}</p>
              <div class="course-progress">
                <div class="track" role="progressbar" :aria-label="t('វឌ្ឍនភាពវគ្គ', 'Course progress')" :aria-valuenow="continueCourse.progress" aria-valuemin="0" aria-valuemax="100">
                  <div :style="{ width: `${continueCourse.progress}%` }"></div>
                </div>
                <span>{{ continueCourse.progress }}%</span>
              </div>
              <p class="count">{{ t(`រៀនចប់ ${continueCourse.lessons_done ?? 0} ក្នុង ${continueCourse.lessons_total ?? 0} មេរៀន`, `${continueCourse.lessons_done ?? 0} of ${continueCourse.lessons_total ?? 0} lessons done`) }}</p>
            </template>
            <p v-else-if="!dashboardUnavailable" class="lesson">{{ t('ជ្រើសរើសវគ្គដំបូងរបស់អ្នក', 'Choose your first course') }}</p>
            <div class="actions">
              <Link class="gold" :href="continueCourse?.href || '/student/browse'">
                <Play v-if="continueCourse" class="size-4 fill-current" aria-hidden="true" />
                {{ !continueCourse ? t('ស្វែងរកវគ្គ', 'Browse courses') : continueCourse.progress >= 100 ? t('ពិនិត្យឡើងវិញ', 'Review course') : t('បន្តមេរៀន', 'Continue lesson') }}
              </Link>
              <Link v-if="continueCourse" class="all" href="/student/my-courses/enrolled" prefetch="hover" cache-for="30s">{{ t('មើលវគ្គទាំងអស់', 'View all courses') }}</Link>
            </div>
          </div>
        </section>

        <section v-if="!dashboardUnavailable" class="stats" :aria-label="t('សង្ខេប', 'Summary')">
          <Link v-for="stat in stats" :key="stat.key" :href="stat.href" class="stat" prefetch="hover" cache-for="30s">
            <span v-if="stat.ring === undefined" class="tile big"><img :src="stat.icon" alt="" width="36" height="36" /></span>
            <span v-else class="dial">
              <svg viewBox="0 0 64 64" aria-hidden="true">
                <circle cx="32" cy="32" r="28" stroke="var(--track)" />
                <circle v-if="stat.ring > 0" cx="32" cy="32" r="28" :stroke="stat.color" stroke-linecap="round" pathLength="100" :stroke-dasharray="`${stat.ring} 100`" />
              </svg>
              <img :src="stat.icon" alt="" width="26" height="26" />
            </span>
            <span class="min-w-0">
              <span class="stat-label">{{ stat.label }}</span>
              <span class="stat-value">{{ stat.value }}</span>
            </span>
          </Link>
        </section>
      </div>

      <div v-if="dashboardUnavailable" role="alert" class="card unavailable">
        <p>{{ t('មិនអាចទាញទិន្នន័យសិក្សាបានទេ។', 'Your learning data could not be loaded.') }}</p>
        <button type="button" class="gold" :disabled="retrying" @click="retry">{{ retrying ? t('កំពុងផ្ទុក...', 'Loading...') : t('ព្យាយាមម្ដងទៀត', 'Try again') }}</button>
      </div>

      <template v-else>
        <div class="row">
          <section class="card">
            <CardHead :icon="trendingIcon" :title="t('វឌ្ឍនភាពតាមវគ្គ', 'Progress by course')" href="/student/progress/learning-time" :link-label="t('វិភាគការសិក្សា', 'Learning Analytics')" />
            <ul v-if="bars.length" class="bars">
              <li v-for="course in bars" :key="course.id">
                <Link :href="course.overview_url || course.href" class="bar" :title="named(course)">
                  <span class="bar-value">{{ course.progress }}%</span>
                  <span class="bar-track" aria-hidden="true">
                    <span :class="{ 'is-review': tip?.course_id === course.id }" :style="{ height: `${course.progress}%` }"></span>
                  </span>
                  <span class="bar-name">{{ named(course) }}</span>
                </Link>
              </li>
            </ul>
            <p v-else class="empty">{{ t('មិនទាន់មានវគ្គសិក្សានៅឡើយទេ។', 'You have no courses yet.') }}</p>
            <p v-if="tip && bars.some(course => course.id === tip?.course_id)" class="legend">{{ t('វគ្គដែល AI ណែនាំឱ្យរំលឹក', 'Course the AI suggests reviewing') }}</p>
          </section>

          <section class="card">
            <CardHead :icon="deadlineIcon" :title="t('កិច្ចការជិតផុតកំណត់', 'Due soon')" href="/student/assignments" :link-label="t('ទាំងអស់', 'View all')" />
            <ul v-if="cards?.deadlines.length" class="due">
              <li v-for="item in cards.deadlines" :key="item.id">
                <Link :href="item.href">
                  <span class="tile"><img :src="item.kind === 'quiz' ? quizIcon : assignmentsIcon" alt="" width="26" height="26" /></span>
                  <span class="due-text">
                    <span class="row-title">{{ item.title }}</span>
                    <span class="row-meta">{{ km ? item.course_km : item.course }}</span>
                  </span>
                  <span :class="['due-label', dueTone(item.days)]" :title="t(`ម៉ោង ${item.time}`, `At ${item.time}`)">{{ dueLabel(item.days) }}</span>
                </Link>
              </li>
            </ul>
            <p v-else class="empty">{{ t('មិនមានកិច្ចការជិតផុតកំណត់ទេ។', 'Nothing is due soon.') }}</p>
          </section>
        </div>

        <nav class="quick" :aria-label="t('តំណរហ័ស', 'Quick links')">
          <Link v-for="link in quickLinks" :key="link.href" :href="link.href" class="card">
            <span class="tile"><img :src="link.icon" alt="" width="32" height="32" /></span>
            <span>
              <span class="quick-title">{{ link.title }}</span>
              <span class="row-meta">{{ link.text }}</span>
            </span>
          </Link>
        </nav>

        <div class="last">
          <section class="card ai">
            <div class="ai-head"><img :src="aiIcon" alt="" width="34" height="34" /><h2>{{ t('AI ណែនាំសម្រាប់អ្នក', 'AI suggestion for you') }}</h2></div>
            <template v-if="tip">
              <h3>{{ t('រំលឹក', 'Review') }} {{ tip.title }}</h3>
              <p>
                {{ t(`ពិន្ទុ Quiz ចុងក្រោយក្នុងវគ្គ ${tip.course_km} គឺ ${tip.score}%។`, `Your last quiz score in ${tip.course} is ${tip.score}%.`) }}
                {{ tip.score >= 50
                  ? t('ពិន្ទុចន្លោះ 50–79% គួររំលឹកមេរៀនមុនបន្ត។', 'Scores from 50 to 79% are worth a review before you move on.')
                  : t('ពិន្ទុក្រោម 50% គួររៀនមេរៀននេះម្ដងទៀត។', 'Below 50%, take the lesson again.') }}
              </p>
              <div class="scale" role="img" :aria-label="t(`ពិន្ទុ ${tip.score}% លើមាត្រដ្ឋាន 0 ដល់ 100`, `Score ${tip.score}% on a scale from 0 to 100`)">
                <b :style="{ left: `clamp(16px, ${tip.score}%, calc(100% - 16px))` }">{{ tip.score }}%</b>
                <i class="line"></i><i class="zone"></i><i class="dot" :style="{ left: `clamp(10px, ${tip.score}%, calc(100% - 10px))` }"></i>
                <span style="left: 0">0</span><span style="left: 50%; transform: translateX(-50%)">50</span><span style="left: 79%; transform: translateX(-50%)">79</span><span style="right: 0">100</span>
              </div>
              <div class="actions">
                <Link class="gold" :href="tip.href">{{ t('រំលឹកឥឡូវ', 'Review now') }}</Link>
                <button type="button" class="outline-button" @click="skipTip">{{ t('រំលង', 'Skip') }}</button>
              </div>
            </template>
            <template v-else>
              <p class="grow">{{ review
                ? t('អ្នកបានរំលងការណែនាំនេះ។ វានឹងបង្ហាញម្ដងទៀត ពេលមានលទ្ធផលថ្មី។', 'You skipped this suggestion. A new one appears after your next result.')
                : score === null
                  ? t('ធ្វើ Quiz ដំបូង ដើម្បីទទួលបានការណែនាំតាមពិន្ទុរបស់អ្នក។', 'Take your first quiz to get suggestions based on your score.')
                  : t('ពិន្ទុ Quiz ចុងក្រោយរបស់អ្នកទាំងអស់គឺ 80% ឡើងទៅ។ មិនមានមេរៀនត្រូវរំលឹកទេ។', 'All your latest quiz scores are 80% or higher. There is nothing to review.') }}</p>
              <div class="actions"><Link class="gold" href="/student/ai-path/recommended">{{ t('មើលការណែនាំ', 'See recommendations') }}</Link></div>
            </template>
          </section>

          <section class="card">
            <CardHead :icon="scheduleIcon" :title="t('កាលវិភាគថ្ងៃនេះ', 'Today’s schedule')" href="/student/calendar" :link-label="t('ប្រតិទិន', 'Calendar')" />
            <ol v-if="cards?.todaySchedule.length" class="timeline">
              <li v-for="slot in cards.todaySchedule" :key="slot.id">
                <span class="slot-time">{{ slot.start }}<template v-if="slot.end">–{{ slot.end }}</template></span>
                <span>
                  <span class="row-title">{{ km ? slot.title_km : slot.title }}</span>
                  <span class="row-meta">{{ slot.online ? t('តាមអនឡាញ', 'Online') : slot.room ? t(`បន្ទប់ ${slot.room}`, `Room ${slot.room}`) : t('នៅសាលា', 'On campus') }}</span>
                </span>
              </li>
            </ol>
            <p v-else class="empty">{{ t('ថ្ងៃនេះមិនមានថ្នាក់រៀនទេ។', 'No classes today.') }}</p>
          </section>

          <section class="card">
            <CardHead :icon="bellIcon" :title="t('ការជូនដំណឹងថ្មី', 'Latest notifications')" href="/student/notifications" :link-label="t('ទាំងអស់', 'View all')" />
            <ul v-if="notices.length" class="notices">
              <li v-for="item in notices" :key="item.key || item.id">
                <Link href="/student/notifications">
                  <img :src="NOTICE_ICONS[item.type] || bellIcon" alt="" width="30" height="30" />
                  <span class="min-w-0">
                    <span class="row-title">{{ km ? item.title_km : item.title_en }}</span>
                    <span class="row-meta">{{ km ? item.time_km : item.time_en }}</span>
                  </span>
                </Link>
              </li>
            </ul>
            <p v-else class="empty">{{ t('មិនមានការជូនដំណឹងទេ។', 'No notifications.') }}</p>
          </section>
        </div>

        <div class="more">
          <TodaysGoalWidget :initial-goals="todayGoals" :user-id="user?.id" :current-lang="lang" />
          <StudyTimePanel :breakdown="studyTimeBreakdown" :lang="lang" />
        </div>
      </template>
    </div>
  </StudentLayout>
</template>

<style scoped>
.student-dashboard {
  --card: #fff;
  --ink: #1b2b3d;
  --muted: #526273;
  --link: #2767aa;
  --track: #e1e8f0;
  --tile: #edf1f7;
  --soft: #f4f7fb;
  container-type: inline-size;
  display: flex;
  flex-direction: column;
  gap: 24px;
  color: var(--ink);
  font-size: 14px;
  line-height: 1.6;
}
html.dark .student-dashboard {
  --color-student-panel: #142b45;
  --card: #142b45;
  --ink: #edf2f8;
  --muted: #afc0d3;
  --link: #94c2ee;
  --track: #2b4562;
  --tile: #1e3a59;
  --soft: #1b344f;
}
.student-dashboard :is(a, button):focus-visible {
  outline: 3px solid #e9be5c !important;
  outline-offset: 2px;
  box-shadow: 0 0 0 6px #0e2745;
}
.card, .more > :deep(section) {
  display: flex;
  flex-direction: column;
  min-width: 0;
  border: 0;
  border-radius: 24px;
  background: var(--card);
  box-shadow: 0 8px 24px rgb(14 39 69 / 0.07);
}
.card { padding: 24px; }
.row-title, .row-meta, .stat-label, .stat-value, .quick-title { display: block; }
.row-title { font-size: 15px; font-weight: 600; overflow-wrap: anywhere; }
.row-meta { font-size: 13px; color: var(--muted); }
.empty { flex: 1; display: grid; place-items: center; min-height: 120px; text-align: center; color: var(--muted); }
.tile { flex: none; display: grid; place-items: center; width: 48px; height: 48px; border-radius: 16px; background: var(--tile); }
.tile.big { width: 64px; height: 64px; }

.gold, .outline-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 48px;
  padding: 0 26px;
  border-radius: 24px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
}
.gold { background: #e9be5c; color: #0e2745; }
.gold:hover { background: #f2cf7e; }
.outline-button { border: 1.5px solid #8fa9c6; color: #fff; }
.outline-button:hover { background: #1c4068; }
.actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; }
.unavailable { align-items: center; gap: 16px; text-align: center; }

/* Hero */
.hero {
  position: relative;
  min-height: 484px;
  padding-bottom: 94px;
  border-radius: 28px;
  overflow: hidden;
  background: linear-gradient(#0e2745, #163b66 45%, #2767aa);
}
.scene :deep(.art) { position: absolute; right: 0; bottom: 0; max-width: none; overflow: visible; }
.hello { position: relative; max-width: 500px; padding: 34px 0 0 42px; color: #fff; }
.date { font-size: 14px; line-height: 1.7; color: #d5e1ef; }
.hello h1 { font-size: 38px; font-weight: 700; line-height: 1.5; color: #f2cf7e; }
.hello h1.is-long { font-size: 32px; }
.hello h1.is-km { font-family: Moul, 'Kantumruy Pro', serif !important; font-size: 42px; font-weight: 400; line-height: 1.9; }
.hello h1.is-km.is-long { font-size: 32px; }
.from { margin-top: 4px; font-size: 15px; line-height: 1.7; }
.lesson { margin-top: 4px; font-size: 26px; font-weight: 700; line-height: 1.6; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.course-progress { display: flex; align-items: center; gap: 14px; margin-top: 10px; font-size: 15px; font-weight: 700; }
.track { width: 280px; height: 8px; border-radius: 4px; background: #0e2745; overflow: hidden; }
.track > div { height: 100%; border-radius: 4px; background: #e9be5c; }
.count { margin-top: 4px; font-size: 13px; color: #d5e1ef; }
.hello .actions { margin-top: 16px; }
.all { text-decoration: underline !important; display: inline-flex; align-items: center; min-height: 44px; font-size: 15px; font-weight: 600; color: #fff; text-underline-offset: 5px; }
.all:hover { color: #f2cf7e; }

/* Statistics */
.stats { position: relative; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: -70px 28px 0; }
.stat { display: flex; align-items: center; gap: 14px; min-height: 104px; padding: 16px; border-radius: 20px; background: var(--card); box-shadow: 0 8px 24px rgb(14 39 69 / 0.07); }
.stat:hover .stat-value, .due a:hover .row-title, .notices a:hover .row-title, .quick a:hover .quick-title, .bar:hover .bar-name { color: var(--link); }
.stat-label { font-size: 13px; color: var(--muted); }
.stat-value { font-size: 32px; font-weight: 700; line-height: 1.2; }
.dial { position: relative; flex: none; display: grid; place-items: center; width: 64px; height: 64px; }
.dial svg { position: absolute; inset: 0; transform: rotate(-90deg); fill: none; stroke-width: 7; }

/* Course bars and deadlines */
.row { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 24px; }
.bars { flex: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(84px, 1fr)); gap: 20px 12px; }
.bar { display: flex; flex-direction: column; align-items: center; gap: 8px; height: 100%; border-radius: 12px; text-align: center; }
.bar-value { font-size: 15px; font-weight: 700; }
.bar-track { flex: 1 0 196px; display: flex; flex-direction: column; justify-content: flex-end; width: 100%; max-width: 58px; border-radius: 16px; background: var(--track); overflow: hidden; }
.bar-track > span { border-radius: 16px; background: linear-gradient(#5b9fe3, #2767aa); }
.bar-track > .is-review { background: linear-gradient(#f2cf7e, #dda136); }
.bar-name { height: 42px; font-size: 13px; line-height: 21px; color: var(--muted); display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.legend { display: flex; align-items: center; gap: 10px; margin-top: 14px; font-size: 13px; color: var(--muted); }
.legend::before { content: ''; flex: none; width: 14px; height: 14px; border-radius: 4px; background: #e9be5c; }
.due { flex: 1; display: flex; flex-direction: column; justify-content: space-evenly; gap: 16px; }
.due a { display: flex; align-items: center; gap: 14px; border-radius: 12px; }
.due-text { flex: 1; min-width: 0; }
.due .row-title { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.due .row-meta { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.due-label { flex: none; padding: 3px 11px; border-radius: 10px; font-size: 13px; font-weight: 600; white-space: nowrap; }
.is-today { background: #fbe0da; color: #97291a; }
.is-soon { background: #fcefc8; color: #6a4c00; }
.is-later { background: #dfe9f4; color: #1d4a7c; }

/* Quick links */
.quick { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
.quick a { flex-direction: row; align-items: center; gap: 16px; padding: 18px 20px; }
.quick .tile { width: 56px; height: 56px; }
.quick-title { font-size: 16px; font-weight: 700; }

/* Suggestion, timetable, notifications */
.last { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
.ai { background: #0e2745; color: #fff; }
html.dark .ai { box-shadow: inset 0 0 0 1px #2b4d75; }
.ai-head { display: flex; align-items: center; gap: 12px; }
.ai h2 { font-size: 20px; font-weight: 700; line-height: 1.6; color: #f2cf7e; }
.ai h3 { margin-top: 12px; font-size: 18px; font-weight: 700; line-height: 1.6; }
.ai p { margin: 6px 0 16px; line-height: 1.7; color: #d5e1ef; }
.ai .actions { gap: 12px; margin-top: auto; }
.scale { position: relative; height: 74px; margin: auto 0 16px; font-size: 13px; color: #d5e1ef; }
.scale > * { position: absolute; }
.scale > b { top: 4px; transform: translateX(-50%); font-size: 15px; color: #f2cf7e; }
.scale > span { top: 52px; }
.scale .line { inset: 36px 0 auto; height: 8px; border-radius: 4px; background: #2b4d75; }
.scale .zone { left: 50%; width: 29%; top: 36px; height: 8px; background: #e9be5c; }
.scale .dot { top: 30px; width: 20px; height: 20px; margin-left: -10px; border: 5px solid #e9be5c; border-radius: 10px; background: #fff; }
.timeline { flex: 1; display: flex; flex-direction: column; }
.timeline li { position: relative; flex: 1; display: grid; grid-template-columns: 92px minmax(0, 1fr); gap: 38px; padding-bottom: 22px; }
.timeline li:last-child { flex: none; padding-bottom: 0; }
.timeline li::before { content: ''; position: absolute; left: 104px; top: 5px; width: 14px; height: 14px; border: 4px solid #c7a04c; border-radius: 7px; }
.timeline li:not(:last-child)::after { content: ''; position: absolute; left: 110px; top: 21px; bottom: -3px; width: 2px; background: var(--track); }
.slot-time { font-size: 13px; font-weight: 700; line-height: 24px; color: var(--link); white-space: nowrap; }
.notices { flex: 1; display: flex; flex-direction: column; gap: 14px; }
.notices li { flex: 1; display: flex; }
.notices a { flex: 1; min-width: 0; display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 16px; background: var(--soft); }
.notices .row-title { font-size: 14px; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }

.more { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 24px; }
.more :deep(:is(header, li, form) :is(a, button)) { min-height: 44px; }
.more :deep(header > div:last-child > a) { border-color: transparent; background: transparent; color: var(--link); }

/* Narrower than the full desktop layout: the picture moves below the text. */
@container (min-width: 880px) and (max-width: 1060px) {
  .scene :deep(.lotuses) { transform: translate(90px, 0); }
  .scene :deep(.birds) { transform: translate(50px, -30px); }
  .scene :deep(.near-text) { display: none; }
}
@container (max-width: 879px) {
  .hero { display: flex; flex-direction: column-reverse; min-height: 0; padding-bottom: 0; }
  .hello { max-width: none; padding-right: 24px; }
  .scene { position: relative; height: 400px; }
  .scene :deep(.art) { bottom: -56px; }
  .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 16px 0 0; }
  .row, .more { grid-template-columns: minmax(0, 1fr); }
  .quick { gap: 12px; }
  .quick a { flex-direction: column; align-items: flex-start; }
  .last { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .last > .ai { grid-column: 1 / -1; }
}
@media (max-width: 959px) {
  .quick, .last { grid-template-columns: minmax(0, 1fr); }
  .quick a { flex-direction: row; align-items: center; }
}
@media (max-width: 640px) {
  .hello { padding: 26px 20px 0; }
  .hello h1.is-km.is-long { font-size: 28px; }
  .lesson { font-size: 22px; }
  .track { width: auto; flex: 1; }
  .scene { height: 318px; }
  .scene :deep(.art) { width: 780px; height: 348px; right: -14px; bottom: -22px; }
  .scene :deep(.lotuses) { transform-box: fill-box; transform-origin: 0 100%; transform: translate(146px, 2px) scale(0.77); }
  .stats { gap: 12px; }
  .stat { flex-direction: column; align-items: flex-start; gap: 10px; }
  .card { padding: 20px; }
  .bars { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .bar-track { flex-basis: 130px; }
}
</style>
