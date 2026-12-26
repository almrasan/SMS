import { ResourcePage } from '@/components/resource/ResourcePage'
import { StatusBadge } from '@/components/common/StatusBadge'
import { departmentOptions } from '../options'
import type { Programme } from '../types'

export function ProgrammesPage() {
  return (
    <ResourcePage<Programme>
      title="Programmes" singular="programme" endpoint="/admin/programmes"
      columns={[
        { header: 'Code', cell: (row) => row.code },
        { header: 'Name', cell: (row) => row.name },
        { header: 'Department', cell: (row) => row.department.name },
        { header: 'Semesters', cell: (row) => row.duration_semesters },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : 'inactive'} /> },
      ]}
      fields={[
        { name: 'code', label: 'Code' },
        { name: 'name', label: 'Name' },
        { name: 'department_id', label: 'Department', type: 'select', options: departmentOptions },
        { name: 'duration_semesters', label: 'Number of semesters', type: 'number' },
        { name: 'is_active', label: 'Active', type: 'checkbox', defaultValue: true },
      ]}
    />
  )
}
