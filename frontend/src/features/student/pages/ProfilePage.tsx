import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { AnnouncementFeed } from '@/features/announcements/components/AnnouncementFeed'
import { useRecord } from '@/hooks/useApi'

const labels = {
  student_number: 'Student number', programme: 'Programme', department: 'Department', curriculum: 'Curriculum',
  status: 'Status', email: 'Email', phone: 'Phone', date_of_birth: 'Date of birth', address: 'Address',
}

type Profile = Record<keyof typeof labels | 'name', string | null>

export function ProfilePage() {
  const query = useRecord<Profile>('/student/profile')
  return (
    <>
      <QueryState query={query}>
        {(profile) => (
          <>
            <PageHeader title={`Welcome, ${profile.name}`} />
            <dl className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-3">
              {(Object.keys(labels) as (keyof typeof labels)[]).map((key) => (
                <div key={key}>
                  <dt className="text-sm text-muted-foreground">{labels[key]}</dt>
                  <dd className="font-medium">{profile[key] ?? '–'}</dd>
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
