import { ResourcePage } from '@/components/resource/ResourcePage'
import { facultyOptions } from '../options'
import type { Department } from '../types'

export function DepartmentsPage() {
  return (
    <ResourcePage<Department>
      title="Departments" singular="department" endpoint="/admin/departments"
      columns={[
        { header: 'Code', cell: (row) => row.code },
        { header: 'Name', cell: (row) => row.name },
        { header: 'Faculty', cell: (row) => row.faculty.name },
      ]}
      fields={[
        { name: 'code', label: 'Code' },
        { name: 'name', label: 'Name' },
        { name: 'faculty_id', label: 'Faculty', type: 'select', options: facultyOptions },
      ]}
    />
  )
}
