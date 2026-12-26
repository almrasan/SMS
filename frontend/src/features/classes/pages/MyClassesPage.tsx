import { Link } from 'react-router'
import { DataTable } from '@/components/common/DataTable'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { semesterLabel } from '@/features/academics/options'
import { AnnouncementFeed } from '@/features/announcements/components/AnnouncementFeed'
import { useRecord } from '@/hooks/useApi'
import type { ClassSection } from '../types'

export function MyClassesPage() {
  const query = useRecord<ClassSection[]>('/lecturer/classes')
  return (
    <>
      <PageHeader title="My classes" description="Open a class to share materials and record attendance and marks." />
      <QueryState query={query}>
        {(classes) => (
          <DataTable
            rows={classes} rowKey={({ id }) => id} empty="No classes are assigned to you yet."
            columns={[
              { header: 'Class', cell: (row) => <Link className="font-medium text-primary underline-offset-4 hover:underline" to={`/lecturer/classes/${row.id}`}>{row.subject.code} – {row.subject.name} ({row.code})</Link> },
              { header: 'Semester', cell: (row) => semesterLabel(row.semester) },
              { header: 'Timetable', cell: (row) => row.timetable ?? '–' },
              { header: 'Students', cell: (row) => row.registrations_count },
              { header: 'Results', cell: (row) => <StatusBadge status={row.results_status} /> },
            ]}
          />
        )}
      </QueryState>
      <AnnouncementFeed />
    </>
  )
}
