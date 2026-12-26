import { LogOut, Menu } from 'lucide-react'
import { Link } from 'react-router'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { useLogout, type User } from '@/features/auth/hooks/useAuth'
import { NotificationBell } from '@/features/notifications/NotificationBell'

interface Props {
  /** Name of the open page. */
  page?: string
  user: User
  accountPath: string
  menuOpen: boolean
  onOpenMenu: () => void
}

const initials = (name: string) => name.trim().split(/\s+/).map((word) => word[0]).filter((_, index, all) => index === 0 || index === all.length - 1).join('').toUpperCase()

export function Header({ page, user, accountPath, menuOpen, onOpenMenu }: Props) {
  const logout = useLogout()
  return (
    <header className="sticky top-0 z-30 border-b bg-card">
      <div className="flex h-16 items-center gap-2 px-4 sm:gap-3 sm:px-6">
        <Button variant="outline" size="icon" className="lg:hidden" aria-label="Menu" aria-expanded={menuOpen} onClick={onOpenMenu}>
          <Menu aria-hidden />
        </Button>
        <p className="mr-auto min-w-0 truncate font-medium">{page}</p>
        <NotificationBell />
        <Link to={accountPath} aria-label={`My account, ${user.name}`} className="flex items-center gap-2 rounded-lg p-1 outline-none hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/50">
          <span aria-hidden className="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-semibold text-primary">{initials(user.name)}</span>
          <span className="hidden pr-1 text-left leading-tight sm:block">
            <span className="block max-w-48 truncate text-sm font-medium">{user.name}</span>
            <span className="block text-xs text-muted-foreground capitalize">{user.roles[0]?.replace('-', ' ')}</span>
          </span>
        </Link>
        <Button id="logout" variant="outline" aria-label="Log out" disabled={logout.isPending} onClick={() => logout.mutate()}>
          <LogOut aria-hidden /> <span className="hidden md:inline">Log out</span>
        </Button>
      </div>
      {logout.error && <div className="px-4 pb-3 sm:px-6"><ErrorMessage error={logout.error} /></div>}
    </header>
  )
}
