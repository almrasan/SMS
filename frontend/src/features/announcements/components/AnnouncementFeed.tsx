import { QueryState } from '@/components/common/QueryState'
import { useRecord } from '@/hooks/useApi'

interface Announcement { id: number; title: string; body: string; published_at: string }

export function AnnouncementFeed() {
  const query = useRecord<Announcement[]>('/announcements')
  return (
    <section className="mt-8">
      <h2 className="mb-3 text-lg font-semibold">Announcements</h2>
      <QueryState query={query}>
        {(items) => items.length === 0 ? <p className="text-sm text-muted-foreground">No announcements.</p> : (
          <ul className="grid gap-3">
            {items.map(({ id, title, body, published_at }) => (
              <li key={id} className="rounded-xl border bg-card p-4 shadow-xs sm:p-5">
                <h3 className="font-medium">{title}</h3>
                <p className="text-xs text-muted-foreground">{new Date(published_at).toLocaleDateString([], { dateStyle: 'medium' })}</p>
                <p className="mt-2 max-w-prose text-sm whitespace-pre-wrap">{body}</p>
              </li>
            ))}
          </ul>
        )}
      </QueryState>
    </section>
  )
}
