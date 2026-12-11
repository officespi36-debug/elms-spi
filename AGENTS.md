# AGENTS.md — SPILMS (Saint Paul Institute E-LMS)

Guidance for AI coding agents working in this repository (`c:\xampp\htdocs\elms-db`).

## 1. Tech Stack & Runtime
- **Backend**: Laravel 13 (`php ^8.3` in production), Inertia.js Laravel (`^3.1`), Sanctum, DomPDF (`barryvdh/laravel-dompdf`), Excel (`maatwebsite/excel`), Reverb, Horizon.
- **Frontend**: Vue 3 + TypeScript + `@inertiajs/vue3` (`^3.6.1`), Tailwind CSS v4, Vite 8 (`vite-plugin-pwa`), `lucide-vue-next`, PrimeIcons, ApexCharts, Plyr, CodeMirror.
- **Production**: Render Web Service (`srv-da7qsm3bc2fs73bt2dng`, `https://spilms.tech`) with **PostgreSQL** (`DB_CONNECTION=pgsql`), database sessions/cache/queue, ephemeral disk.
- **Local Dev**: Windows (PowerShell 5.1 — use `;`, not `&&`), XAMPP PHP 8.2.12 + MySQL.
  - Note: Local `php artisan test` fails under XAMPP PHP 8.2.12 due to PHPUnit 12 requiring PHP 8.3 typed class constants. Always verify PHP files with `php -l <file>`.

## 2. Project Structure
- `routes/web.php` — Main web routes + session-authenticated student endpoints (`/student/...`, `/api/student/content/...`, `/student/api/ai-tutor/chat`).
- `app/Http/Controllers/Student/` — Student portal controllers (`DashboardController`, `BrowseController`, `CourseController`, `EnrollmentController`, `LearningController`, `StudentContentApiController`, `ProgressController`, `PreferenceController`, `AiTutorController`).
- `app/Services/` — Core domain services (`CourseProgressService`, `ContinueLearningService`, `DashboardAnalyticsService`, `LearningActivityService`, `EnrollmentService`).
- `resources/js/Layouts/StudentLayout.vue` — Shared Student sidebar, top navbar, notifications, theme toggle, language switcher, and global Inertia prefetch registry (`window.__elmsPrefetchedUrls`).
- `resources/js/Pages/Student/` — Student Inertia pages:
  - `Dashboard.vue` (`/student/dashboard`)
  - `Browse/Index.vue` (`/student/browse`)
  - `MyCourses/CurrentCourse.vue` (`/student/my-courses/{course}/lessons/{lesson}`)
  - `ProgressTracking/LearningTime.vue` (`/student/progress/learning-time`)
  - `LearningContent/Index.vue` (`/student/content`)
  - `Discussions/CourseDiscussions.vue` (`/student/discussions`)
  - `AiTutor/ChatSupport.vue` (`/student/ai-tutor/...`)
- `resources/js/Components/Student/Content/` — Modular document components (`ContentToolbar`, `FileTypeChips`, `CourseGroup`, `DocumentRow`, `PreviewModal`, `EmptyState`, `types.ts`).
- `resources/js/Components/Common/MessengerPillInput.vue` — Reusable Messenger-style rounded pill input with emoji picker used across student chats and comments.
- `resources/js/Pages/Auth/Login.vue` — Multi-step login (Identifier -> Password / OAuth / Turnstile).

## 3. Database & Backend Conventions
- **PostgreSQL + MySQL Compatibility**:
  - Never compare boolean columns to `1`/`0` in raw SQL; use true booleans or Eloquent query builder.
  - Never hardcode double-quoted `"order"` or backtick-quoted `` `order` `` in `orderByRaw`; use native Query Builder `->orderBy('table.order')`.
  - Guard optional/newly added tables with `Schema::hasTable(...)` to avoid 500s before migrations run.
- **Module-Linked Lessons**: Courses may store lessons with `lessons.course_id = NULL` linked via `modules.course_id`. Always resolve course ownership via `COALESCE(lessons.course_id, modules.course_id)` or fallback to `modules()->withCount('lessons')`.
- **Lesson Resources**: The storage path column on `LessonResource` is `disk_path` (not `file_path`). Because Render uses an ephemeral disk, `StudentContentApiController::download()` falls back to on-the-fly DomPDF generation from real DB course/lesson data when a seeded file is absent on disk.
- **Concurrency & Cache Invalidation**:
  - Use `firstOrCreate` / unique-race handling for toggles (wishlists, likes, bookmarks, content states).
  - Invalidate user caches (`DashboardAnalyticsService::invalidateUserCache`, `LearningActivityService::invalidateUserCache`, `student_learning_content_{id}_v1`, `student_course_overview_{uid}_{cid}_v1`) after enrollments, completions, or mutations.
- **CSRF on `fetch()`**: Always send `credentials: 'same-origin'`, `X-CSRF-TOKEN` (from `<meta name="csrf-token">`), and `Accept: application/json`.

## 4. UI / UX Standards
- **Bilingual**: Support Khmer (`km`, default) and English (`en`) via `useLanguage()` / `i18n`, with Khmer-friendly fonts (`Noto Sans Khmer`, `Kantumruy Pro`, `Inter`).
- **Light & Dark Mode**: Every component must have clean contrast in both Light Mode and Dark Mode (`dark:bg-[#1e1f20]`, `dark:border-[#2d2f31]`, purple primary `#7045F5`).
- **Icons**: Prefer Lucide icons (`lucide-vue-next`) or clean SVGs over emojis in production UI chrome.
- **Instant Navigation**: Use Inertia `<Link prefetch cache-for="30s">` (or `3m` in sidebar) and resolve direct lesson URLs server-side to avoid 302 double round-trips.

## 5. Build & Deployment Workflow
- **Frontend Build** (required whenever Vue/TS/CSS files change, since `public/build/` and `public/sw.js` are tracked in git):
  ```powershell
  npm run build
  ```
- **PHP Syntax Check**:
  ```powershell
  php -l app/Http/Controllers/Student/BrowseController.php
  ```
- **Deploy to Production**:
  - Push once to `origin/main` using OpenSSL backend (do not unset proxy env vars; Render auto-deploys from `main`):
    ```powershell
    git -c http.sslBackend=openssl push origin main
    ```
