import type { LucideIcon } from 'lucide-react'
import { Link } from 'react-router'

/** White text on every solid colour, and every colour on white, has a contrast of at least 4.5:1. */
const colours = {
  blue: { solid: 'bg-[#1d5fc4]', soft: 'bg-[#1d5fc4]/10 text-[#1d5fc4]' },
  violet: { solid: 'bg-[#6a4ce2]', soft: 'bg-[#6a4ce2]/10 text-[#6a4ce2]' },
  orange: { solid: 'bg-[#b8470f]', soft: 'bg-[#b8470f]/10 text-[#b8470f]' },
  pink: { solid: 'bg-[#c2286b]', soft: 'bg-[#c2286b]/10 text-[#c2286b]' },
  teal: { solid: 'bg-[#0b7480]', soft: 'bg-[#0b7480]/10 text-[#0b7480]' },
  green: { solid: 'bg-[#0b7a3b]', soft: 'bg-[#0b7a3b]/10 text-[#0b7a3b]' },
}
export type Colour = keyof typeof colours

interface Props {
  label: string
  value: string | number
  to: string
  icon: LucideIcon
  colour: Colour
  /** Solid tiles stand out; use them for work that is waiting. */
  solid?: boolean
}

/** A figure that opens its list. The whole tile is the link. */
export function Tile({ label, value, to, icon: Icon, colour, solid }: Props) {
  const tone = colours[colour]
  return (
    <div className={`relative overflow-hidden rounded-2xl p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0 ${solid ? `text-white ${tone.solid}` : 'border bg-card'}`}>
      <span className={`mb-4 grid size-12 place-items-center rounded-xl ${solid ? 'bg-white/20' : tone.soft}`}><Icon aria-hidden className="size-6" /></span>
      <p className={`font-semibold tracking-tight ${String(value).length > 10 ? 'text-xl' : 'text-3xl'}`}>{value}</p>
      <p className={`mt-1 text-sm ${solid ? '' : 'text-muted-foreground'}`}>
        <Link to={to} className={`outline-none after:absolute after:inset-0 after:rounded-2xl focus-visible:after:ring-3 focus-visible:after:ring-inset ${solid ? 'focus-visible:after:ring-white' : 'focus-visible:after:ring-ring'}`}>{label}</Link>
      </p>
    </div>
  )
}
