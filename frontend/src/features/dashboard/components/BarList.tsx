import type { Bar } from '../types'

/** Horizontal bars with every value printed. With `max`, each bar fills towards its own limit. */
export function BarList({ rows, unit, colour }: { rows: Bar[]; unit: string; colour: string }) {
  const largest = Math.max(1, ...rows.map(({ value }) => value))
  return (
    <ul className="grid gap-3">
      {rows.map(({ label, value, max }) => (
        <li key={label} className="text-sm">
          <div className="mb-1 flex justify-between gap-3">
            <span className="min-w-0 break-words">{label}</span>
            <span className="shrink-0 font-medium tabular-nums">{value}{max !== undefined && <span className="font-normal text-muted-foreground"> of {max}</span>}<span className="sr-only"> {unit}</span></span>
          </div>
          <div aria-hidden className={`h-3 rounded-r-md ${max === undefined ? '' : 'bg-muted'}`}>
            <div className="h-full rounded-r-md" style={{ background: colour, width: `${Math.min(100, (value / (max || largest)) * 100)}%` }} />
          </div>
        </li>
      ))}
    </ul>
  )
}
