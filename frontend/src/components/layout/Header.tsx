import { LogOut, Menu } from 'lucide-react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { useLogout } from '@/features/auth/hooks/useAuth'

interface Props {
  portal: string
  userName: string
  menuOpen: boolean
  onToggleMenu: () => void
}

export function Header({ portal, userName, menuOpen, onToggleMenu }: Props) {
  const logout = useLogout()
  return (
    <header className="flex flex-wrap items-center gap-3 border-b px-4 py-3">
      <Button variant="outline" size="icon-sm" className="md:hidden" aria-label="Menu" aria-expanded={menuOpen} onClick={onToggleMenu}>
        <Menu aria-hidden />
      </Button>
      <p className="mr-auto font-semibold">Student Management System · {portal}</p>
      <span className="text-sm">{userName}</span>
      <Button id="logout" variant="outline" size="sm" disabled={logout.isPending} onClick={() => logout.mutate()}>
        <LogOut aria-hidden /> Log out
      </Button>
      <ErrorMessage error={logout.error} />
    </header>
  )
}
