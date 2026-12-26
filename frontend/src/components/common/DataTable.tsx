import { Inbox } from 'lucide-react'
import type { ReactNode } from 'react'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

export interface Column<T> {
  header: string
  cell: (row: T) => ReactNode
}

interface Props<T> {
  columns: Column<T>[]
  rows: T[]
  rowKey: (row: T) => string | number
  empty?: string
}

/**
 * Below the lg width each row becomes a block with column names beside the values. Wider tables
 * that still do not fit scroll sideways, with the Actions column always in view.
 */
export function DataTable<T>({ columns, rows, rowKey, empty = 'Nothing here yet.' }: Props<T>) {
  if (rows.length === 0) {
    return (
      <div className="grid justify-items-center gap-2 rounded-xl border bg-card px-4 py-12 text-center text-sm text-muted-foreground">
        <Inbox aria-hidden className="size-8 opacity-60" />
        <p>{empty}</p>
      </div>
    )
  }

  return (
    <div className="overflow-x-auto rounded-xl border bg-card shadow-xs">
      <Table className="max-lg:block">
        <TableHeader className="bg-muted/60 max-lg:sr-only">
          <TableRow>{columns.map(({ header }) => <TableHead key={header} className={`px-3 text-muted-foreground first:pl-4 ${header === 'Actions' ? 'sticky right-0 bg-muted' : ''}`}>{header}</TableHead>)}</TableRow>
        </TableHeader>
        <TableBody className="max-lg:block">
          {rows.map((row) => (
            <TableRow key={rowKey(row)} className="group max-lg:grid max-lg:py-2 md:max-lg:grid-cols-2">
              {columns.map(({ header, cell }) => (
                <TableCell key={header} className={`px-3 py-3 lg:first:pl-4 max-lg:px-4 ${header === 'Actions' ? 'lg:sticky lg:right-0 lg:bg-card lg:group-hover:bg-muted' : ''} max-lg:grid max-lg:grid-cols-[6.5rem_minmax(0,1fr)] max-lg:gap-3 max-lg:py-1.5 max-lg:whitespace-normal`}>
                  <span aria-hidden className="text-muted-foreground lg:hidden">{header}</span>
                  <div className="min-w-0 break-words">{cell(row)}</div>
                </TableCell>
              ))}
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </div>
  )
}
