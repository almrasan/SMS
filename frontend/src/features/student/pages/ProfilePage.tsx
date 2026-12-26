import { BookOpen, FileCheck, FileUp, Wallet } from 'lucide-react'
import { Link } from 'react-router'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { AnnouncementFeed } from '@/features/announcements/components/AnnouncementFeed'
import { useRecord } from '@/hooks/useApi'

const labels = {
  student_number: 'Student number', programme: 'Programme', department: 'Department', curriculum: 'Curriculum',
  status: 'Status', email: 'Email', phone: 'Phone', date_of_birth: 'Date of birth', address: 'Address',
}

const shortcuts = [
  { to: '/student/assignments', label: 'Assignments', icon: FileUp },
  { to: '/student/materials', label: 'Materials', icon: BookOpen },
  { to: '/student/results', label: 'Results', icon: FileCheck },
  { to: '/student/fees', label: 'Fees', icon: Wallet },
]

type Profile = Record<keyof typeof labels | 'name', string | null>

export function ProfilePage() {
  const query = useRecord<Profile>('/student/profile')
  return (
    <>
      <QueryState query={query}>
        {(profile) => (
          <>
            <PageHeader title={`Welcome, ${profile.name}`} />
            <nav aria-label="Shortcuts" className="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
              {shortcuts.map(({ to, label, icon: Icon }) => (
                <Link key={to} to={to} className="flex min-h-16 items-center gap-3 rounded-xl border bg-card p-3 text-sm font-medium shadow-xs outline-none hover:border-primary focus-visible:ring-3 focus-visible:ring-ring/50 sm:p-4">
                  <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"><Icon aria-hidden className="size-5" /></span>
                  {label}
                </Link>
              ))}
            </nav>
            <h2 className="mb-3 text-lg font-semibold">My details</h2>
            <dl className="grid gap-4 rounded-xl border bg-card p-4 shadow-xs sm:p-5 sm:grid-cols-2 lg:grid-cols-3">
              {(Object.keys(labels) as (keyof typeof labels)[]).map((key) => (
                <div key={key}>
                  <dt className="text-sm text-muted-foreground">{labels[key]}</dt>
                  <dd className="font-medium">{key === 'status' && profile.status ? <StatusBadge status={profile.status} /> : profile[key] ?? '–'}</dd>
                </div>
              ))}
            </dl>
          </>
        )}
      </QueryState>
      <AnnouncementFeed />
    </>
  )
}
