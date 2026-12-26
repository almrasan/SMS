import { Button } from '@/components/ui/button'
import type { Page } from '@/hooks/useApi'

export function Pagination({ meta, onChange }: { meta: Page<unknown>['meta']; onChange: (page: number) => void }) {
  return (
    <nav aria-label="Pages" className="mt-4 flex items-center justify-between text-sm">
      <span className="text-muted-foreground">{meta.total} total{meta.last_page > 1 && ` · page ${meta.current_page} of ${meta.last_page}`}</span>
      {meta.last_page > 1 && <div className="flex gap-2">
        <Button variant="outline" size="sm" disabled={meta.current_page <= 1} onClick={() => onChange(meta.current_page - 1)}>Previous</Button>
        <Button variant="outline" size="sm" disabled={meta.current_page >= meta.last_page} onClick={() => onChange(meta.current_page + 1)}>Next</Button>
      </div>}
    </nav>
  )
}
