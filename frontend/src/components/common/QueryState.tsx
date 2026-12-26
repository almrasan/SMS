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
  return <p role="status" className="text-sm text-muted-foreground">Loading…</p>
}
