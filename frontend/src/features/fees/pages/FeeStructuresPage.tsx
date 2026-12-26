import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { programmeOptions } from '@/features/academics/options'
import { feeCategories, money, optionLabel, type FeeStructure } from '../types'

export function FeeStructuresPage() {
  return (
    <ResourcePage<FeeStructure>
      title="Fee structures" singular="fee" endpoint="/admin/fee-structures"
      description="Fees that can be invoiced. Changing one does not alter invoices that were already issued."
      columns={[
        { header: 'Name', cell: (row) => row.name },
        { header: 'Category', cell: (row) => optionLabel(feeCategories, row.category) },
        { header: 'Programme', cell: (row) => row.programme?.name ?? 'All programmes' },
        { header: 'Amount', cell: (row) => money(row.amount) },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : 'inactive'} /> },
      ]}
      fields={[
        { name: 'name', label: 'Name' },
        { name: 'category', label: 'Category', type: 'select', options: feeCategories },
        { name: 'programme_id', label: 'Programme, or leave empty for all', type: 'select', options: programmeOptions, required: false },
        { name: 'amount', label: 'Amount (LKR)', type: 'number', step: '0.01' },
        { name: 'is_active', label: 'Active', type: 'checkbox', defaultValue: true },
      ]}
    />
  )
}
