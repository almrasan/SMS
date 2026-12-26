import type { UseQueryResult } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { ErrorMessage } from './ErrorMessage'

interface Props<T> {
  query: UseQueryResult<T>
  children: (data: T) => ReactNode
}

/** Shows loading and error states, then the content. */
export function QueryState<T>({ query, children }: Props<T>) {
  if (query.data !== undefined) return <>{children(query.data)}</>
  if (query.error) return <ErrorMessage error={query.error} />
  return (
    <div role="status" className="grid gap-3">
      <span className="sr-only">Loading…</span>
      {['w-2/5', 'w-full', 'w-full', 'w-4/5'].map((width, index) => <div key={index} className={`h-10 animate-pulse rounded-lg bg-foreground/5 motion-reduce:animate-none ${width}`} />)}
    </div>
  )
}
