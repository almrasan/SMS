import { Link } from 'react-router'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { buttonVariants } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import { categoryLabel, statuses, timeLabel, type AdminTicketRow } from '../types'

export function AdminTicketsPage() {
  return (
    <ResourcePage<AdminTicketRow>
      title="Support tickets" singular="ticket" endpoint="/admin/tickets" description="Questions from students and lecturers, latest activity first."
      canCreate={false} canEdit={() => false} canDelete={() => false}
      filter={{ name: 'status', label: 'Status', options: statuses }}
      columns={[
        { header: 'Subject', cell: (row) => <span className="break-words whitespace-normal">{row.subject}</span> },
        { header: 'From', cell: (row) => row.user.name },
        { header: 'Category', cell: (row) => categoryLabel(row.category) },
        { header: 'Status', cell: (row) => <StatusBadge status={row.status} /> },
        { header: 'Last activity', cell: (row) => timeLabel(row.updated_at) },
      ]}
      rowActions={(row) => <Link className={cn(buttonVariants({ size: 'sm', variant: 'outline' }))} to={String(row.id)}>View</Link>}
    />
  )
}
