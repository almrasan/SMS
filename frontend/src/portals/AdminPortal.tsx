import { Book, BookOpen, Building2, Calendar, CalendarRange, ClipboardList, FileCheck, FileText, GraduationCap, History, Landmark, LayoutDashboard, LifeBuoy, ListTree, Megaphone, Presentation, Scale, School, UserCog, Users } from 'lucide-react'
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
  { path: 'admissions', permissions: ['manage-admissions'], label: 'Admissions', icon: ClipboardList, element: <AdmissionsPage /> },
  { path: 'students', permissions: ['manage-admissions'], label: 'Students', icon: GraduationCap, element: <StudentsPage /> },
  { path: 'lecturers', permissions: ['manage-academics'], label: 'Lecturers', icon: Presentation, element: <LecturersPage /> },
  { path: 'faculties', permissions: ['manage-academics'], label: 'Faculties', icon: Landmark, element: <FacultiesPage /> },
  { path: 'departments', permissions: ['manage-academics'], label: 'Departments', icon: Building2, element: <DepartmentsPage /> },
  { path: 'programmes', permissions: ['manage-academics'], label: 'Programmes', icon: BookOpen, element: <ProgrammesPage /> },
  { path: 'subjects', permissions: ['manage-academics'], label: 'Subjects', icon: Book, element: <SubjectsPage /> },
  { path: 'curriculums', permissions: ['manage-academics'], label: 'Curriculums', icon: ListTree, element: <CurriculumsPage /> },
  { path: 'curriculums/:id', permissions: ['manage-academics'], element: <CurriculumSubjectsPage /> },
  { path: 'academic-years', permissions: ['manage-academics'], label: 'Academic years', icon: CalendarRange, element: <AcademicYearsPage /> },
  { path: 'semesters', permissions: ['manage-academics'], label: 'Semesters', icon: Calendar, element: <SemestersPage /> },
  { path: 'class-sections', permissions: ['manage-academics'], label: 'Class sections', icon: School, element: <ClassSectionsPage /> },
  { path: 'results', permissions: ['manage-academics'], label: 'Results', icon: FileCheck, element: <ResultsPage /> },
  { path: 'reports', permissions: ['manage-admissions', 'manage-academics', 'view-audit-log'], label: 'Reports', icon: FileText, element: <ReportsPage /> },
  { path: 'grade-scales', permissions: ['manage-academics'], label: 'Grade scales', icon: Scale, element: <GradeScalesPage /> },
  { path: 'announcements', permissions: ['manage-announcements'], label: 'Announcements', icon: Megaphone, element: <AnnouncementsPage /> },
  { path: 'tickets', permissions: ['manage-tickets'], label: 'Support tickets', icon: LifeBuoy, element: <AdminTicketsPage /> },
  { path: 'tickets/:id', permissions: ['manage-tickets'], element: <TicketPage api="/admin/tickets" back="/admin/tickets" canManage /> },
  { path: 'users', permissions: ['manage-users'], label: 'Users', icon: Users, element: <UsersPage /> },
  { path: 'audit-log', permissions: ['view-audit-log'], label: 'Audit log', icon: History, element: <AuditLogPage /> },
  { path: 'account', label: 'Account', icon: UserCog, element: <AccountPage /> },
]

export default function AdminPortal() {
  return <PortalLayout portal={portals[0]} pages={pages} />
}
