import { ResourcePage } from '@/components/resource/ResourcePage'
import { yearOptions } from '../options'
import type { Semester } from '../types'

export function SemestersPage() {
  return (
    <ResourcePage<Semester>
      title="Semesters" singular="semester" endpoint="/admin/semesters"
      columns={[
        { header: 'Year', cell: (row) => row.academic_year.name },
        { header: 'Name', cell: (row) => row.name },
        { header: 'Dates', cell: (row) => `${row.starts_on} to ${row.ends_on}` },
        { header: 'Registration', cell: (row) => `${row.registration_opens_on} to ${row.registration_closes_on}` },
      ]}
      fields={[
        { name: 'academic_year_id', label: 'Academic year', type: 'select', options: yearOptions },
        { name: 'name', label: 'Name' },
        { name: 'starts_on', label: 'Starts on', type: 'date' },
        { name: 'ends_on', label: 'Ends on', type: 'date' },
        { name: 'registration_opens_on', label: 'Registration opens', type: 'date' },
        { name: 'registration_closes_on', label: 'Registration closes', type: 'date' },
      ]}
    />
  )
}
