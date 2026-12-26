import type { Bar } from '../types'

const colours = ['bg-slate-100 text-slate-900', 'bg-amber-100 text-amber-950', 'bg-sky-100 text-sky-950', 'bg-emerald-100 text-emerald-950']

/** The four steps every class goes through, in order. */
export function ResultSteps({ rows }: { rows: Bar[] }) {
  return (
    <ol className="grid grid-cols-2 gap-3">
      {rows.map(({ label, value }, index) => (
        <li key={label} className={`rounded-xl p-4 ${colours[index]}`}>
          <p className="text-3xl font-semibold tracking-tight">{value}</p>
          <p className="text-sm">{index + 1}. {label}</p>
        </li>
      ))}
    </ol>
  )
}
