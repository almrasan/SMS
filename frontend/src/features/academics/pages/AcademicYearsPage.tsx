import { ResourcePage } from '@/components/resource/ResourcePage'
import type { AcademicYear } from '../types'

export function AcademicYearsPage() {
  return (
    <ResourcePage<AcademicYear>
      title="Academic years" singular="academic year" endpoint="/admin/academic-years"
      columns={[
        { header: 'Name', cell: (row) => row.name },
        { header: 'Starts', cell: (row) => row.starts_on },
        { header: 'Ends', cell: (row) => row.ends_on },
      ]}
      fields={[
        { name: 'name', label: 'Name' },
        { name: 'starts_on', label: 'Starts on', type: 'date' },
        { name: 'ends_on', label: 'Ends on', type: 'date' },
      ]}
    />
  )
}
