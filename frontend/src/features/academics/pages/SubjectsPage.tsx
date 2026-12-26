import { ResourcePage } from '@/components/resource/ResourcePage'
import { departmentOptions, subjectOptions } from '../options'
import type { Subject } from '../types'

export function SubjectsPage() {
  return (
    <ResourcePage<Subject>
      title="Subjects" singular="subject" endpoint="/admin/subjects"
      columns={[
        { header: 'Code', cell: (row) => row.code },
        { header: 'Name', cell: (row) => row.name },
        { header: 'Credits', cell: (row) => row.credits },
        { header: 'Department', cell: (row) => row.department.name },
        { header: 'Prerequisites', cell: (row) => row.prerequisites.map(({ code }) => code).join(', ') || '–' },
      ]}
      fields={[
        { name: 'code', label: 'Code' },
        { name: 'name', label: 'Name' },
        { name: 'department_id', label: 'Department', type: 'select', options: departmentOptions },
        { name: 'credits', label: 'Credits', type: 'number', step: '0.5' },
        { name: 'prerequisite_ids', label: 'Prerequisites', type: 'multiselect', options: subjectOptions },
      ]}
      toForm={(row) => ({ prerequisite_ids: row.prerequisites.map(({ id }) => String(id)) })}
    />
  )
}
