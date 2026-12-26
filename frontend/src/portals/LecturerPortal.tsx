import { School, UserCog } from 'lucide-react'
import { PortalLayout } from '@/components/layout/PortalLayout'
import type { PortalPage } from '@/components/layout/types'
import { AccountPage } from '@/features/auth/pages/AccountPage'
import { portals } from '@/features/auth/portals'
import { ClassDetailPage } from '@/features/classes/pages/ClassDetailPage'
import { MyClassesPage } from '@/features/classes/pages/MyClassesPage'

const pages: PortalPage[] = [
  { path: '', label: 'My classes', icon: School, element: <MyClassesPage /> },
  { path: 'classes/:id', element: <ClassDetailPage /> },
  { path: 'account', label: 'Account', icon: UserCog, element: <AccountPage /> },
]

export default function LecturerPortal() {
  return <PortalLayout portal={portals[1]} pages={pages} />
}
