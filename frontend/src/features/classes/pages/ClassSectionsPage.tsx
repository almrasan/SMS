import { ResourcePage } from '@/components/resource/ResourcePage'
import { StatusBadge } from '@/components/common/StatusBadge'
import { semesterLabel, semesterOptions, subjectOptions } from '@/features/academics/options'
import type { Lecturer } from '@/features/people/types'
import type { AdminClassSection } from '../types'

export function ClassSectionsPage() {
  return (
    <ResourcePage<AdminClassSection>
      title="Class sections" singular="class section" endpoint="/admin/class-sections"
      columns={[
        { header: 'Subject', cell: (row) => `${row.subject.code} – ${row.subject.name}` },
        { header: 'Section', cell: (row) => row.code },
        { header: 'Semester', cell: (row) => semesterLabel(row.semester) },
        { header: 'Lecturer', cell: (row) => row.lecturer.user.name },
        { header: 'Students', cell: (row) => `${row.registrations_count} / ${row.capacity}` },
        { header: 'Results', cell: (row) => <StatusBadge status={row.results_status} /> },
      ]}
      fields={[
        { name: 'semester_id', label: 'Semester', type: 'select', options: semesterOptions },
        { name: 'subject_id', label: 'Subject', type: 'select', options: subjectOptions },
        { name: 'lecturer_id', label: 'Lecturer', type: 'select', options: { endpoint: '/admin/lecturers', label: (row: Lecturer) => `${row.staff_number} – ${row.user.name}` } },
        { name: 'code', label: 'Section code' },
        { name: 'capacity', label: 'Capacity', type: 'number' },
        { name: 'timetable', label: 'Timetable', required: false },
      ]}
    />
  )
}
