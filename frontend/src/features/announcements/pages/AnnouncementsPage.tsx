import { ResourcePage } from '@/components/resource/ResourcePage'

interface Announcement { id: number; title: string; audience: string; published_at: string }

const audiences = [{ value: 'all', label: 'Everyone' }, { value: 'lecturer', label: 'Lecturers' }, { value: 'student', label: 'Students' }]

export function AnnouncementsPage() {
  return (
    <ResourcePage<Announcement>
      title="Announcements" singular="announcement" endpoint="/admin/announcements"
      columns={[
        { header: 'Title', cell: (row) => row.title },
        { header: 'Audience', cell: (row) => audiences.find(({ value }) => value === row.audience)?.label },
        { header: 'Published', cell: (row) => new Date(row.published_at).toLocaleString() },
      ]}
      fields={[
        { name: 'title', label: 'Title' },
        { name: 'body', label: 'Message', type: 'textarea' },
        { name: 'audience', label: 'Audience', type: 'select', options: audiences, defaultValue: 'all' },
      ]}
    />
  )
}
