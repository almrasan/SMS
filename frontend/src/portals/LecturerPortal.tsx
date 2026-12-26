import { LifeBuoy, School, UserCog } from 'lucide-react'
import { PortalLayout } from '@/components/layout/PortalLayout'
import type { PortalPage } from '@/components/layout/types'
import { AccountPage } from '@/features/auth/pages/AccountPage'
import { portals } from '@/features/auth/portals'
import { ClassDetailPage } from '@/features/classes/pages/ClassDetailPage'
import { MyClassesPage } from '@/features/classes/pages/MyClassesPage'
import { MyTicketsPage } from '@/features/support/pages/MyTicketsPage'
import { TicketPage } from '@/features/support/pages/TicketPage'

const pages: PortalPage[] = [
  { path: '', label: 'My classes', icon: School, element: <MyClassesPage /> },
  { path: 'classes/:id', element: <ClassDetailPage /> },
  { path: 'support', group: 'Help and settings', label: 'Support', icon: LifeBuoy, element: <MyTicketsPage /> },
  { path: 'support/:id', element: <TicketPage api="/tickets" back="/lecturer/support" /> },
  { path: 'account', group: 'Help and settings', label: 'Account', icon: UserCog, element: <AccountPage /> },
]

export default function LecturerPortal() {
  return <PortalLayout portal={portals[1]} pages={pages} />
}
