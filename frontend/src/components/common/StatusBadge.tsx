import { Badge } from '@/components/ui/badge'

const good = 'bg-emerald-100 text-emerald-900'
const waiting = 'bg-amber-100 text-amber-900'
const info = 'bg-sky-100 text-sky-900'
const bad = 'bg-red-100 text-red-900'

/** The word always carries the meaning; the colour only helps to scan a list. */
const colours: Record<string, string> = {
  active: good, approved: good, published: good, paid: good, received: good, answered: good, registered: good, completed: good,
  pending: waiting, 'in-progress': waiting, submitted: waiting, 'part paid': waiting, unpaid: waiting, late: waiting,
  open: info, planned: info, graduated: info,
  rejected: bad, suspended: bad, withdrawn: bad, inactive: bad, overdue: bad, reversed: bad,
}

export function StatusBadge({ status }: { status: string }) {
  return <Badge variant="secondary" className={`h-6 px-2.5 capitalize ${colours[status] ?? ''}`}>{status.replace('-', ' ')}</Badge>
}
