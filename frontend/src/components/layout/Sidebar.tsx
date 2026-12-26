import { NavLink } from 'react-router'
import type { PortalPage } from './types'

export function Sidebar({ base, pages, onNavigate }: { base: string; pages: PortalPage[]; onNavigate: () => void }) {
  return (
    <nav aria-label="Main menu" className="grid gap-1 p-3">
      {pages.filter(({ label }) => label).map(({ path, label, icon: Icon }) => (
        <NavLink
          key={path} to={path ? `${base}/${path}` : base} end={!path} onClick={onNavigate}
          className={({ isActive }) => `flex items-center gap-2 rounded-lg px-3 py-2 text-sm outline-none focus-visible:ring-3 focus-visible:ring-ring/50 ${isActive ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'}`}
        >
          {Icon && <Icon aria-hidden className="size-4" />} {label}
        </NavLink>
      ))}
    </nav>
  )
}
