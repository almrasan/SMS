import { useQuery } from '@tanstack/react-query'
import { Bell } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Modal } from '@/components/common/Modal'
import { Button } from '@/components/ui/button'
import { useAction } from '@/hooks/useApi'
import { api } from '@/lib/api'

interface Notifications {
  data: { id: string; title: string; url: string; is_read: boolean; created_at: string }[]
  unread: number
}

export function NotificationBell() {
  const [open, setOpen] = useState(false)
  const read = useAction()
  const { data, error } = useQuery({
    queryKey: ['notifications'],
    queryFn: async () => (await api.get<Notifications>('/notifications')).data,
    refetchInterval: 60_000,
  })
  const unread = data?.unread ?? 0
  const markRead = (id?: string) => read.mutate({ method: 'post', url: '/notifications/read', data: { id } })

  return (
    <>
      <Button variant="outline" size="icon" className="relative" aria-label={`Notifications, ${unread} unread`} onClick={() => setOpen(true)}>
        <Bell aria-hidden /> {unread > 0 && <span className="absolute -top-1.5 -right-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-red-700 px-1 text-xs font-semibold text-white tabular-nums">{unread > 99 ? '99+' : unread}</span>}
      </Button>
      {open && (
        <Modal title="Notifications" onClose={() => setOpen(false)}>
          <ErrorMessage error={error ?? read.error} />
          {data?.data.length === 0 && <p className="text-sm text-muted-foreground">Nothing new.</p>}
          {!!data?.data.length && (
            <ul className="divide-y rounded-lg border">
              {data.data.map(({ id, title, url, is_read, created_at }) => (
                <li key={id}>
                  <Link
                    to={url} className={`block p-3 text-sm hover:bg-muted ${is_read ? 'text-muted-foreground' : 'font-medium'}`}
                    onClick={() => {
                      if (!is_read) markRead(id)
                      setOpen(false)
                    }}
                  >
                    <span className="block break-words">{title}{!is_read && <span className="sr-only"> (unread)</span>}</span>
                    <span className="text-xs font-normal text-muted-foreground">{new Date(created_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}</span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
          {unread > 0 && <Button variant="outline" className="justify-self-end" disabled={read.isPending} onClick={() => markRead()}>Mark all as read</Button>}
        </Modal>
      )}
    </>
  )
}
