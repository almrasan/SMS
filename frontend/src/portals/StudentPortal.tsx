import { BookOpen, CalendarCheck, ClipboardList, FileCheck, Files, FileUp, LayoutDashboard, LifeBuoy, UserCog, Wallet } from 'lucide-react'
import { PortalLayout } from '@/components/layout/PortalLayout'
import type { PortalPage } from '@/components/layout/types'
import { MyAssignmentsPage } from '@/features/assignments/pages/MyAssignmentsPage'
import { AccountPage } from '@/features/auth/pages/AccountPage'
import { portals } from '@/features/auth/portals'
import { MyDocumentsPage } from '@/features/documents/pages/MyDocumentsPage'
import { MyMaterialsPage } from '@/features/materials/pages/MyMaterialsPage'
import { MyFeesPage } from '@/features/fees/pages/MyFeesPage'
import { AttendancePage } from '@/features/student/pages/AttendancePage'
import { MyResultsPage } from '@/features/student/pages/MyResultsPage'
import { ProfilePage } from '@/features/student/pages/ProfilePage'
import { RegistrationPage } from '@/features/student/pages/RegistrationPage'
import { MyTicketsPage } from '@/features/support/pages/MyTicketsPage'
import { TicketPage } from '@/features/support/pages/TicketPage'

const pages: PortalPage[] = [
  { path: '', label: 'Home', icon: LayoutDashboard, element: <ProfilePage /> },
  { path: 'registration', group: 'Studies', label: 'Registration', icon: ClipboardList, element: <RegistrationPage /> },
  { path: 'materials', group: 'Studies', label: 'Materials', icon: BookOpen, element: <MyMaterialsPage /> },
  { path: 'assignments', group: 'Studies', label: 'Assignments', icon: FileUp, element: <MyAssignmentsPage /> },
  { path: 'attendance', group: 'Studies', label: 'Attendance', icon: CalendarCheck, element: <AttendancePage /> },
  { path: 'results', group: 'Studies', label: 'Results', icon: FileCheck, element: <MyResultsPage /> },
  { path: 'fees', group: 'Services', label: 'Fees', icon: Wallet, element: <MyFeesPage /> },
  { path: 'documents', group: 'Services', label: 'Documents', icon: Files, element: <MyDocumentsPage /> },
  { path: 'support', group: 'Services', label: 'Support', icon: LifeBuoy, element: <MyTicketsPage /> },
  { path: 'support/:id', element: <TicketPage api="/tickets" back="/student/support" /> },
  { path: 'account', group: 'My settings', label: 'Account', icon: UserCog, element: <AccountPage /> },
]

export default function StudentPortal() {
  return <PortalLayout portal={portals[2]} pages={pages} />
}
