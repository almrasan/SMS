import { useEffect, useState } from 'react'
import { matchPath, Navigate, Route, Routes, useLocation } from 'react-router'
import { useUser } from '@/features/auth/hooks/useAuth'
import type { Portal } from '@/features/auth/portals'
import { Header } from './Header'
import { MobileMenu } from './MobileMenu'
import { Sidebar } from './Sidebar'
import type { PortalPage } from './types'

export function PortalLayout({ portal, pages }: { portal: Portal; pages: PortalPage[] }) {
  const { data: user } = useUser()
  const { pathname } = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)

  // Braces matter: newer browsers return a promise here, which React would take for a cleanup function.
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  if (!user) return <Navigate to="/login" replace />
  // Convenience only: the API enforces the same permission on every request.
  if (!user.permissions.includes(portal.permission)) return <Navigate to="/" replace />
  const allowed = pages.filter(({ permissions }) => !permissions || permissions.some((name) => user.permissions.includes(name)))
  const current = allowed.find(({ path, label }) => label && matchPath({ path: path ? `${portal.path}/${path}` : portal.path, end: !path }, pathname))
  const menu = { portal: portal.label, base: portal.path, pages: allowed }

  return (
    <div className="min-h-svh lg:pl-64">
      <a href="#content" className="sr-only z-50 rounded-lg bg-primary px-4 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>
      <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block"><Sidebar {...menu} /></aside>
      <MobileMenu open={menuOpen} onClose={() => setMenuOpen(false)}><Sidebar {...menu} onNavigate={() => setMenuOpen(false)} /></MobileMenu>
      <Header page={(current ?? allowed[0]).label} user={user} accountPath={`${portal.path}/account`} menuOpen={menuOpen} onOpenMenu={() => setMenuOpen(true)} />
      <main id="content" tabIndex={-1} className="mx-auto max-w-7xl px-4 py-6 outline-none sm:px-6 lg:py-8">
        <Routes>
          {allowed.map(({ path, element }) => <Route key={path} path={path} element={element} />)}
          <Route path="*" element={<Navigate to={portal.path} replace />} />
        </Routes>
      </main>
    </div>
  )
}
