import { useState } from 'react'
import { DataTable } from '@/components/common/DataTable'
import { PageHeader } from '@/components/common/PageHeader'
import { Pagination } from '@/components/common/Pagination'
import { QueryState } from '@/components/common/QueryState'
import { useList } from '@/hooks/useApi'

interface AuditLog {
  id: number
  action: string
  auditable_type: string | null
  auditable_id: number | null
  created_at: string
  user: { name: string } | null
}

export function AuditLogPage() {
  const [page, setPage] = useState(1)
  const query = useList<AuditLog>('/admin/audit-logs', { page })
  return (
    <>
      <PageHeader title="Audit log" description="Who changed what, newest first." />
      <QueryState query={query}>
        {({ data, meta }) => (
          <>
            <DataTable
              rows={data} rowKey={({ id }) => id}
              columns={[
                { header: 'When', cell: (row) => new Date(row.created_at).toLocaleString() },
                { header: 'User', cell: (row) => row.user?.name ?? 'System' },
                { header: 'Action', cell: (row) => row.action },
                { header: 'Record', cell: (row) => (row.auditable_type ? `${row.auditable_type.split('\\').pop()} #${row.auditable_id}` : '–') },
              ]}
            />
            <Pagination meta={meta} onChange={setPage} />
          </>
        )}
      </QueryState>
    </>
  )
}
