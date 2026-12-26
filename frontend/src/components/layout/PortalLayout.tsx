import { useState } from 'react'
import { Navigate, Route, Routes } from 'react-router'
import { useUser } from '@/features/auth/hooks/useAuth'
import type { Portal } from '@/features/auth/portals'
import { Header } from './Header'
import { Sidebar } from './Sidebar'
import type { PortalPage } from './types'

export function PortalLayout({ portal, pages }: { portal: Portal; pages: PortalPage[] }) {
  const { data: user } = useUser()
  const [menuOpen, setMenuOpen] = useState(false)

  if (!user) return <Navigate to="/login" replace />
  // Convenience only: the API enforces the same permission on every request.
  if (!user.permissions.includes(portal.permission)) return <Navigate to="/" replace />
  const allowed = pages.filter(({ permissions }) => !permissions || permissions.some((name) => user.permissions.includes(name)))

  return (
    <div className="flex min-h-svh flex-col">
      <Header portal={portal.label} userName={user.name} menuOpen={menuOpen} onToggleMenu={() => setMenuOpen(!menuOpen)} />
      <div className="flex flex-1 flex-col md:flex-row">
        <aside className={`${menuOpen ? 'block' : 'hidden'} border-b md:block md:w-56 md:shrink-0 md:border-r md:border-b-0`}>
          <Sidebar base={portal.path} pages={allowed} onNavigate={() => setMenuOpen(false)} />
        </aside>
        <main className="min-w-0 flex-1 p-6">
          <Routes>
            {allowed.map(({ path, element }) => <Route key={path} path={path} element={element} />)}
            <Route path="*" element={<Navigate to={portal.path} replace />} />
          </Routes>
        </main>
      </div>
    </div>
  )
}
