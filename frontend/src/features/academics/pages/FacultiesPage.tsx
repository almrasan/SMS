import { ResourcePage } from '@/components/resource/ResourcePage'
import type { Faculty } from '../types'

export function FacultiesPage() {
  return (
    <ResourcePage<Faculty>
      title="Faculties" singular="faculty" endpoint="/admin/faculties"
      columns={[
        { header: 'Code', cell: (row) => row.code },
        { header: 'Name', cell: (row) => row.name },
      ]}
      fields={[
        { name: 'code', label: 'Code' },
        { name: 'name', label: 'Name' },
      ]}
    />
  )
}
