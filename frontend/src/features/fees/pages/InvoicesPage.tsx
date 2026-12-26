import { Link } from 'react-router'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { buttonVariants } from '@/components/ui/button'
import { semesterLabel, semesterOptions } from '@/features/academics/options'
import { cn } from '@/lib/utils'
import { invoiceStatus, money, type FeeStructure, type StaffInvoice } from '../types'

const statuses = [
  { value: 'unpaid', label: 'Unpaid' }, { value: 'partial', label: 'Part paid' }, { value: 'paid', label: 'Paid' },
  { value: 'overdue', label: 'Overdue' }, { value: 'cancelled', label: 'Cancelled' },
]

export function InvoicesPage() {
  return (
    <ResourcePage<StaffInvoice>
      title="Invoices" singular="invoices" endpoint="/admin/invoices"
      description="Issue a fee to every active student it applies to, or to one student. Nobody is invoiced twice for the same fee and semester."
      canEdit={() => false} canDelete={() => false}
      filter={{ name: 'status', label: 'Status', options: statuses }}
      columns={[
        { header: 'Invoice', cell: (row) => row.invoice_number },
        { header: 'Student', cell: (row) => <>{row.student.user.name}<br /><span className="text-muted-foreground">{row.student.student_number}</span></> },
        { header: 'Fee', cell: (row) => <>{row.description}<br /><span className="text-muted-foreground">{semesterLabel(row.semester)}</span></> },
        { header: 'Due', cell: (row) => row.due_on },
        { header: 'Amount', cell: (row) => money(row.amount) },
        { header: 'Balance', cell: (row) => money(row.balance) },
        { header: 'Status', cell: (row) => <StatusBadge status={invoiceStatus(row)} /> },
      ]}
      fields={[
        { name: 'fee_structure_id', label: 'Fee', type: 'select', options: { endpoint: '/admin/fee-structures', label: (row: FeeStructure) => `${row.name} – ${row.programme?.code ?? 'all programmes'} – ${money(row.amount)}` } },
        { name: 'semester_id', label: 'Semester', type: 'select', options: semesterOptions },
        { name: 'due_on', label: 'Due date', type: 'date' },
        { name: 'student_number', label: 'Student number, or leave empty for all students', required: false },
      ]}
      rowActions={(row) => <Link className={cn(buttonVariants({ size: 'sm', variant: 'outline' }))} to={String(row.id)}>View</Link>}
    />
  )
}
