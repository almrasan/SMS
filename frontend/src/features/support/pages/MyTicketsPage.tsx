import { useState } from 'react'
import { Link } from 'react-router'
import { DataTable } from '@/components/common/DataTable'
import { Modal } from '@/components/common/Modal'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { Button } from '@/components/ui/button'
import { useRecord } from '@/hooks/useApi'
import { categories, categoryLabel, timeLabel, type TicketRow } from '../types'

export function MyTicketsPage() {
  const query = useRecord<TicketRow[]>('/tickets')
  const [adding, setAdding] = useState(false)
  return (
    <>
      <PageHeader title="Support" description="Ask the administration for help and follow the answers here.">
        <Button onClick={() => setAdding(true)}>New ticket</Button>
      </PageHeader>
      <QueryState query={query}>
        {(tickets) => (
          <DataTable
            rows={tickets} rowKey={({ id }) => id} empty="You have no tickets."
            columns={[
              { header: 'Subject', cell: (row) => <Link className="font-medium break-words whitespace-normal text-primary underline-offset-4 hover:underline" to={String(row.id)}>{row.subject}</Link> },
              { header: 'Category', cell: (row) => categoryLabel(row.category) },
              { header: 'Status', cell: (row) => <StatusBadge status={row.status} /> },
              { header: 'Last activity', cell: (row) => timeLabel(row.updated_at) },
            ]}
          />
        )}
      </QueryState>
      {adding && (
        <Modal title="New ticket" onClose={() => setAdding(false)}>
          <ResourceForm
            method="post" url="/tickets" submitLabel="Send" onDone={() => setAdding(false)} values={{ subject: '', category: '', body: '' }}
            fields={[
              { name: 'subject', label: 'Subject' },
              { name: 'category', label: 'Category', type: 'select', options: categories },
              { name: 'body', label: 'Message', type: 'textarea' },
            ]}
          />
        </Modal>
      )}
    </>
  )
}
