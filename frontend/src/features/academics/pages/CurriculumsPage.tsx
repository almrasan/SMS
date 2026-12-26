import { ResourcePage } from '@/components/resource/ResourcePage'
import { Link } from 'react-router'
import { StatusBadge } from '@/components/common/StatusBadge'
import { buttonVariants } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import { programmeOptions } from '../options'
import type { Curriculum } from '../types'

export function CurriculumsPage() {
  return (
    <ResourcePage<Curriculum>
      title="Curriculums" singular="curriculum" endpoint="/admin/curriculums"
      columns={[
        { header: 'Programme', cell: (row) => row.programme.name },
        { header: 'Version', cell: (row) => row.version },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : 'inactive'} /> },
      ]}
      fields={[
        { name: 'programme_id', label: 'Programme', type: 'select', options: programmeOptions },
        { name: 'version', label: 'Version' },
        { name: 'is_active', label: 'Active (used for new students)', type: 'checkbox', defaultValue: true },
      ]}
      rowActions={(row) => <Link className={cn(buttonVariants({ size: 'sm', variant: 'outline' }))} to={String(row.id)}>Subjects</Link>}
    />
  )
}
