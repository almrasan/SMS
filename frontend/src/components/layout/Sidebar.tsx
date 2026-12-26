import { useEffect, useRef } from 'react'
import { NavLink } from 'react-router'
import { Logo } from '@/components/common/Logo'
import type { PortalPage } from './types'

interface Props {
  portal: string
  base: string
  pages: PortalPage[]
  onNavigate?: () => void
}

/** Pages with the same `group` are listed together under that heading. */
export function Sidebar({ portal, base, pages, onNavigate }: Props) {
  const nav = useRef<HTMLElement>(null)
  const links = pages.filter(({ label }) => label)
  const groups = [...new Set(links.map(({ group }) => group))]

  // After a reload the current page may be below the fold of a long menu.
  useEffect(() => {
    nav.current?.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest' })
  }, [])

  return (
    <div className="flex h-full flex-col bg-sidebar text-sidebar-foreground">
      <div className="flex h-16 shrink-0 items-center gap-3 border-b border-sidebar-border px-4">
        <Logo className="size-10 shrink-0" />
        <p className="pr-8 text-sm leading-tight font-semibold lg:pr-0">
          Student Management System
          <span className="sr-only"> {portal} portal</span>
        </p>
      </div>
      <nav ref={nav} aria-label="Main menu" className="flex-1 overflow-y-auto overscroll-contain px-3 py-4 [scrollbar-color:var(--sidebar-accent)_transparent] [scrollbar-width:thin]">
        {groups.map((group) => (
          <div key={group ?? ''} className="mb-4 grid gap-0.5">
            {group && <p className="px-3 pb-1 text-xs font-medium text-sidebar-foreground/70">{group}</p>}
            {links.filter((page) => page.group === group).map(({ path, label, icon: Icon }) => (
              <NavLink
                key={path} to={path ? `${base}/${path}` : base} end={!path} onClick={onNavigate}
                className={({ isActive }) => `flex min-h-10 items-center gap-3 rounded-lg px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-sidebar-ring lg:min-h-9 ${isActive ? 'bg-sidebar-primary font-medium text-sidebar-primary-foreground' : 'text-sidebar-foreground/90 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'}`}
              >
                {Icon && <Icon aria-hidden className="size-4 shrink-0" />} {label}
              </NavLink>
            ))}
          </div>
        ))}
      </nav>
    </div>
  )
}
