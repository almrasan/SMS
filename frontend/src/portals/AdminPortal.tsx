import { Book, BookOpen, Building2, Calendar, CalendarRange, ClipboardList, FileCheck, FileText, GraduationCap, History, Landmark, LayoutDashboard, LifeBuoy, ListTree, Megaphone, Presentation, ReceiptText, Scale, School, UserCog, Users, Wallet } from 'lucide-react'
import { PortalLayout } from '@/components/layout/PortalLayout'
import type { PortalPage } from '@/components/layout/types'
import { AcademicYearsPage } from '@/features/academics/pages/AcademicYearsPage'
import { CurriculumSubjectsPage } from '@/features/academics/pages/CurriculumSubjectsPage'
import { CurriculumsPage } from '@/features/academics/pages/CurriculumsPage'
import { DepartmentsPage } from '@/features/academics/pages/DepartmentsPage'
import { FacultiesPage } from '@/features/academics/pages/FacultiesPage'
import { ProgrammesPage } from '@/features/academics/pages/ProgrammesPage'
import { SemestersPage } from '@/features/academics/pages/SemestersPage'
import { SubjectsPage } from '@/features/academics/pages/SubjectsPage'
import { AdmissionsPage } from '@/features/admissions/pages/AdmissionsPage'
import { AnnouncementsPage } from '@/features/announcements/pages/AnnouncementsPage'
import { AuditLogPage } from '@/features/audit/pages/AuditLogPage'
import { AccountPage } from '@/features/auth/pages/AccountPage'
import { portals } from '@/features/auth/portals'
import { ClassSectionsPage } from '@/features/classes/pages/ClassSectionsPage'
import { AdminDashboardPage } from '@/features/dashboard/pages/AdminDashboardPage'
import { FeeStructuresPage } from '@/features/fees/pages/FeeStructuresPage'
import { InvoicePage } from '@/features/fees/pages/InvoicePage'
import { InvoicesPage } from '@/features/fees/pages/InvoicesPage'
import { LecturerQualificationsPage } from '@/features/people/pages/LecturerQualificationsPage'
import { LecturersPage } from '@/features/people/pages/LecturersPage'
import { StudentsPage } from '@/features/people/pages/StudentsPage'
import { UsersPage } from '@/features/people/pages/UsersPage'
import { ReportsPage } from '@/features/reports/pages/ReportsPage'
import { GradeScalesPage } from '@/features/results/pages/GradeScalesPage'
import { ResultsPage } from '@/features/results/pages/ResultsPage'
import { AdminTicketsPage } from '@/features/support/pages/AdminTicketsPage'
import { TicketPage } from '@/features/support/pages/TicketPage'

const pages: PortalPage[] = [
  { path: '', label: 'Dashboard', icon: LayoutDashboard, element: <AdminDashboardPage /> },
  { path: 'admissions', permissions: ['manage-admissions'], group: 'People', label: 'Admissions', icon: ClipboardList, element: <AdmissionsPage /> },
  { path: 'students', permissions: ['manage-admissions'], group: 'People', label: 'Students', icon: GraduationCap, element: <StudentsPage /> },
  { path: 'lecturers', permissions: ['manage-academics'], group: 'People', label: 'Lecturers', icon: Presentation, element: <LecturersPage /> },
  { path: 'lecturers/:id', permissions: ['manage-academics'], element: <LecturerQualificationsPage /> },
  { path: 'users', permissions: ['manage-users'], group: 'People', label: 'Users', icon: Users, element: <UsersPage /> },
  { path: 'class-sections', permissions: ['manage-academics'], group: 'Teaching', label: 'Class sections', icon: School, element: <ClassSectionsPage /> },
  { path: 'results', permissions: ['manage-academics'], group: 'Teaching', label: 'Results', icon: FileCheck, element: <ResultsPage /> },
  { path: 'semesters', permissions: ['manage-academics'], group: 'Teaching', label: 'Semesters', icon: Calendar, element: <SemestersPage /> },
  { path: 'academic-years', permissions: ['manage-academics'], group: 'Teaching', label: 'Academic years', icon: CalendarRange, element: <AcademicYearsPage /> },
  { path: 'invoices', permissions: ['manage-fees'], group: 'Fees', label: 'Invoices', icon: ReceiptText, element: <InvoicesPage /> },
  { path: 'invoices/:id', permissions: ['manage-fees'], element: <InvoicePage /> },
  { path: 'fee-structures', permissions: ['manage-fees'], group: 'Fees', label: 'Fee structures', icon: Wallet, element: <FeeStructuresPage /> },
  { path: 'announcements', permissions: ['manage-announcements'], group: 'Communication', label: 'Announcements', icon: Megaphone, element: <AnnouncementsPage /> },
  { path: 'tickets', permissions: ['manage-tickets'], group: 'Communication', label: 'Support tickets', icon: LifeBuoy, element: <AdminTicketsPage /> },
  { path: 'tickets/:id', permissions: ['manage-tickets'], element: <TicketPage api="/admin/tickets" back="/admin/tickets" canManage /> },
  { path: 'reports', permissions: ['manage-admissions', 'manage-academics', 'manage-fees', 'view-audit-log'], group: 'Records', label: 'Reports', icon: FileText, element: <ReportsPage /> },
  { path: 'audit-log', permissions: ['view-audit-log'], group: 'Records', label: 'Audit log', icon: History, element: <AuditLogPage /> },
  { path: 'programmes', permissions: ['manage-academics'], group: 'Academic setup', label: 'Programmes', icon: BookOpen, element: <ProgrammesPage /> },
  { path: 'curriculums', permissions: ['manage-academics'], group: 'Academic setup', label: 'Curriculums', icon: ListTree, element: <CurriculumsPage /> },
  { path: 'curriculums/:id', permissions: ['manage-academics'], element: <CurriculumSubjectsPage /> },
  { path: 'subjects', permissions: ['manage-academics'], group: 'Academic setup', label: 'Subjects', icon: Book, element: <SubjectsPage /> },
  { path: 'faculties', permissions: ['manage-academics'], group: 'Academic setup', label: 'Faculties', icon: Landmark, element: <FacultiesPage /> },
  { path: 'departments', permissions: ['manage-academics'], group: 'Academic setup', label: 'Departments', icon: Building2, element: <DepartmentsPage /> },
  { path: 'grade-scales', permissions: ['manage-academics'], group: 'Academic setup', label: 'Grade scales', icon: Scale, element: <GradeScalesPage /> },
  { path: 'account', group: 'My settings', label: 'Account', icon: UserCog, element: <AccountPage /> },
]

export default function AdminPortal() {
  return <PortalLayout portal={portals[0]} pages={pages} />
}
