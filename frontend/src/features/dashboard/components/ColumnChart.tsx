import { Area, Bar, CartesianGrid, ComposedChart, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'

interface Props {
  rows: Record<string, string | number>[]
  series: { key: string; label: string; colour: string }[]
  /** A filled line instead of columns, for one series over time. */
  area?: boolean
  /** Full value in the tooltip. */
  format?: (value: number) => string
  shortLabel?: (label: string) => string
}

const tick = { fill: 'var(--muted-foreground)', fontSize: 12 }
const compact = new Intl.NumberFormat('en-US', { notation: 'compact' })

/** Loaded separately, because the chart library is large. */
export default function ColumnChart({ rows, series, area, format = String, shortLabel }: Props) {
  const data = rows.map((row) => ({ ...row, ...Object.fromEntries(series.map(({ key }) => [key, Number(row[key])])) }))
  return (
    <ResponsiveContainer width="100%" height={240}>
      <ComposedChart data={data} margin={{ top: 4, right: 4, bottom: 0, left: 0 }} barGap={2} accessibilityLayer>
        <CartesianGrid vertical={false} stroke="var(--border)" />
        <XAxis dataKey="label" padding={area ? { left: 14, right: 14 } : undefined} tickFormatter={shortLabel} tick={tick} tickLine={false} axisLine={{ stroke: 'var(--input)' }} interval={0} />
        <YAxis width={44} allowDecimals={false} tickFormatter={(value: number) => (value < 10_000 ? value.toLocaleString('en-US') : compact.format(value))} tick={tick} tickLine={false} axisLine={false} />
        <Tooltip
          cursor={{ fill: 'var(--muted)' }} itemSorter={() => 0} formatter={(value) => format(Number(value))} itemStyle={{ color: 'var(--foreground)' }}
          contentStyle={{ borderRadius: 8, borderColor: 'var(--border)', background: 'var(--card)', fontSize: 13 }}
        />
        {series.length > 1 && <Legend iconType="square" iconSize={10} itemSorter={null} formatter={(label) => <span className="text-sm text-foreground">{label}</span>} />}
        {series.map(({ key, label, colour }) => (area ? (
          <Area
            key={key} dataKey={key} name={label} type="linear" stroke={colour} strokeWidth={2} fill={colour} fillOpacity={0.15} isAnimationActive={false}
            dot={{ r: 4, fill: colour, fillOpacity: 1, stroke: 'var(--card)', strokeWidth: 2 }}
          />
        ) : <Bar key={key} dataKey={key} name={label} fill={colour} maxBarSize={24} radius={[4, 4, 0, 0]} isAnimationActive={false} />))}
      </ComposedChart>
    </ResponsiveContainer>
  )
}
