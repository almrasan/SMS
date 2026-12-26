import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { useRecord } from '@/hooks/useApi'
import { StatusSelect } from '../components/StatusSelect'
import { categoryLabel, timeLabel, type Ticket } from '../types'

interface Props {
  /** List endpoint of the API; the ticket is below it. */
  api: string
  /** List page to go back to. */
  back: string
  canManage?: boolean
}

export function TicketPage({ api, back, canManage = false }: Props) {
  const endpoint = `${api}/${useParams().id}`
  const query = useRecord<Ticket>(endpoint)
  const [sent, setSent] = useState(0)

  return (
    <div className="max-w-3xl">
      <Link to={back} className="mb-3 inline-block text-sm underline underline-offset-4">All tickets</Link>
      <QueryState query={query}>
        {(ticket) => (
          <>
            <PageHeader
              title={ticket.subject}
              description={[categoryLabel(ticket.category), canManage && `${ticket.requester.name} (${ticket.requester.email})`].filter(Boolean).join(' · ')}
            >
              {canManage ? <StatusSelect ticket={ticket} endpoint={endpoint} /> : <StatusBadge status={ticket.status} />}
            </PageHeader>
            <ol className="mb-6 grid gap-3">
              {ticket.messages.map(({ id, body, author, from_requester, created_at }) => (
                <li key={id} className={`rounded-lg border p-3 ${from_requester ? '' : 'bg-muted'}`}>
                  <p className="text-sm text-muted-foreground"><strong className="text-foreground">{author}</strong>{!from_requester && ' (support)'} · {timeLabel(created_at)}</p>
                  <p className="mt-1 break-words whitespace-pre-line">{body}</p>
                </li>
              ))}
            </ol>
            <ResourceForm
              key={sent} method="post" url={`${endpoint}/messages`} submitLabel="Send reply" values={{ body: '' }}
              fields={[{ name: 'body', label: ticket.status === 'closed' ? 'Reply (opens the ticket again)' : 'Reply', type: 'textarea' }]}
              onDone={() => setSent(sent + 1)}
            />
          </>
        )}
      </QueryState>
    </div>
  )
}
