export const portals = [
  { path: '/admin', label: 'Admin', permission: 'access-admin-portal' },
  { path: '/lecturer', label: 'Lecturer', permission: 'access-lecturer-portal' },
  { path: '/student', label: 'Student', permission: 'access-student-portal' },
] as const

export type Portal = (typeof portals)[number]
