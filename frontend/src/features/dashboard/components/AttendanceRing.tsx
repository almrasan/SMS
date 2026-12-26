import type { Bar } from '../types'

const colours: Record<string, string> = { Present: '#0aac23', Late: '#fbb315', Excused: '#b4b8bf', Absent: '#dc3c3d' }
const radius = 42
const length = 2 * Math.PI * radius

/** The list beside the ring has every number, so the ring itself is hidden from screen readers. */
export function AttendanceRing({ rows }: { rows: Bar[] }) {
  const total = rows.reduce((sum, { value }) => sum + value, 0)
  const attended = rows.filter(({ label }) => label === 'Present' || label === 'Late').reduce((sum, { value }) => sum + value, 0)
  const parts = rows.filter(({ value }) => value > 0)
  const gap = parts.length > 1 ? 1.5 : 0
  return (
    <div className="grid justify-items-center gap-5">
      <div className="relative size-44">
        <svg aria-hidden viewBox="0 0 100 100" className="size-full -rotate-90">
          {parts.map(({ label, value }, index) => {
            const start = parts.slice(0, index).reduce((sum, part) => sum + part.value, 0)
            const size = Math.max(0.5, (value / total) * length - gap)
            return (
              <circle key={label} cx="50" cy="50" r={radius} fill="none" stroke={colours[label]} strokeWidth="13" strokeDasharray={`${size} ${length - size}`} strokeDashoffset={-(start / total) * length}>
                <title>{`${label}: ${value}`}</title>
              </circle>
            )
          })}
        </svg>
        <p className="absolute inset-0 grid place-content-center text-center">
          <span className="text-3xl font-semibold tracking-tight">{Math.round((attended / total) * 100)}%</span>
          <span className="text-xs text-muted-foreground">present or late</span>
        </p>
      </div>
      <ul className="grid w-full grid-cols-2 gap-x-6 gap-y-2 text-sm">
        {rows.map(({ label, value }) => (
          <li key={label} className="flex items-center gap-2">
            <span aria-hidden className="size-3 rounded-full" style={{ background: colours[label] }} /> {label}
            <span className="ml-auto font-medium tabular-nums">{value}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}
