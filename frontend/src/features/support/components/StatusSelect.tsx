import { ErrorMessage } from '@/components/common/ErrorMessage'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useAction } from '@/hooks/useApi'
import { statuses, type Ticket } from '../types'

export function StatusSelect({ ticket, endpoint }: { ticket: Ticket; endpoint: string }) {
  const change = useAction()
  return (
    <div className="grid gap-1">
      <NativeSelect
        aria-label="Ticket status" value={ticket.status} disabled={change.isPending}
        onChange={(event) => change.mutate({ method: 'put', url: `${endpoint}/status`, data: { status: event.target.value } })}
      >
        {statuses.map(({ value, label }) => <NativeSelectOption key={value} value={value}>{label}</NativeSelectOption>)}
      </NativeSelect>
      <ErrorMessage error={change.error} />
    </div>
  )
}
