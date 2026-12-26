import type { LucideIcon } from 'lucide-react'
import type { ReactNode } from 'react'

interface Props {
  title: string
  icon: LucideIcon
  /** Colour of the icon; use the colour of the chart. */
  colour: string
  className?: string
  description?: string
  /** Shown instead of the chart when there is no data. */
  empty?: string | false
  /** The same numbers as text, for charts that do not print every value. */
  table?: { columns: string[]; rows: (string | number)[][] }
  children: ReactNode
}

export function ChartCard({ title, icon: Icon, colour, className = '', description, empty, table, children }: Props) {
  return (
    <section className={`flex min-w-0 flex-col rounded-2xl border bg-card p-4 shadow-sm sm:p-5 ${className}`}>
      <div className="flex items-start gap-3">
        <span className="grid size-10 shrink-0 place-items-center rounded-xl text-white" style={{ background: colour }}><Icon aria-hidden className="size-5" /></span>
        <div className="min-w-0">
          <h3 className="font-semibold">{title}</h3>
          {description && <p className="text-sm text-muted-foreground">{description}</p>}
        </div>
      </div>
      {empty ? <p className="grid min-h-32 flex-1 place-items-center py-6 text-center text-sm text-muted-foreground">{empty}</p> : (
        <>
          <div className="mt-5">{children}</div>
          {table && (
            <details className="mt-3 text-sm">
              <summary className="w-fit cursor-pointer rounded text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-3 focus-visible:ring-ring/50">Show as table</summary>
              <table className="mt-2 w-full tabular-nums">
                <thead><tr>{table.columns.map((name, index) => <th key={name} scope="col" className={`border-b py-1.5 font-medium text-muted-foreground ${index ? 'text-right' : 'text-left'}`}>{name}</th>)}</tr></thead>
                <tbody>
                  {table.rows.map((row) => <tr key={row[0]}>{row.map((cell, index) => <td key={index} className={`border-b py-1.5 ${index ? 'text-right' : ''}`}>{cell}</td>)}</tr>)}
                </tbody>
              </table>
            </details>
          )}
        </>
      )}
    </section>
  )
}
