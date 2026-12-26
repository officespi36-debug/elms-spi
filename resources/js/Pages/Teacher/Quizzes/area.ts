// A teacher and an administrator use the same pages at different addresses.
const isAdmin = () => window.location.pathname.startsWith('/admin')

/** Where changes and details are sent. */
export const area = () => (isAdmin() ? '/admin/quizzes/manage' : '/teacher')

/** The page itself. */
export const assessment = (query: string) => `${isAdmin() ? '/admin/quizzes' : '/teacher/assessment'}?${query}`
