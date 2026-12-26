import { Badge } from '@/components/ui/badge'

const variants: Record<string, 'default' | 'secondary' | 'destructive'> = {
  open: 'default', active: 'default', approved: 'default', published: 'default',
  rejected: 'destructive', suspended: 'destructive', withdrawn: 'destructive', inactive: 'destructive',
}

export function StatusBadge({ status }: { status: string }) {
  return <Badge variant={variants[status] ?? 'secondary'} className="capitalize">{status.replace('-', ' ')}</Badge>
}
