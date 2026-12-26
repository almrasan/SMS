import { BookOpen, ClipboardList, FileCheck, GraduationCap, LifeBuoy, Presentation, ReceiptText, Wallet } from 'lucide-react'
import { QueryState } from '@/components/common/QueryState'
import { money } from '@/features/fees/types'
import { useRecord } from '@/hooks/useApi'
import { Banner } from '../components/Banner'
import { DashboardCharts } from '../components/DashboardCharts'
import { Tile } from '../components/Tile'

/** Figures outside the user's role are left out by the API. */
interface Summary {
  semester: string | null
  students?: number
  lecturers?: number
  programmes?: number
  pending_admissions?: number
  submitted_results?: number
  open_tickets?: number
  outstanding_fees?: string
  overdue_invoices?: number
}

const sections = [
  {
    title: 'Needs attention', solid: true,
    cards: [
      { name: 'pending_admissions', label: 'Admissions awaiting review', to: '/admin/admissions', icon: ClipboardList, colour: 'violet' },
      { name: 'submitted_results', label: 'Results awaiting approval', to: '/admin/results', icon: FileCheck, colour: 'teal' },
      { name: 'open_tickets', label: 'Support tickets not closed', to: '/admin/tickets', icon: LifeBuoy, colour: 'pink' },
      { name: 'overdue_invoices', label: 'Overdue invoices', to: '/admin/invoices', icon: ReceiptText, colour: 'orange' },
    ],
  },
  {
    title: 'Overview', solid: false,
    cards: [
      { name: 'students', label: 'Active students', to: '/admin/students', icon: GraduationCap, colour: 'blue' },
      { name: 'lecturers', label: 'Lecturers', to: '/admin/lecturers', icon: Presentation, colour: 'violet' },
      { name: 'programmes', label: 'Active programmes', to: '/admin/programmes', icon: BookOpen, colour: 'teal' },
      { name: 'outstanding_fees', label: 'Outstanding fees', to: '/admin/invoices', icon: Wallet, colour: 'orange' },
    ],
  },
] as const

export function AdminDashboardPage() {
  const query = useRecord<Summary>('/admin/dashboard')
  return (
    <QueryState query={query}>
      {(data) => (
        <>
          <Banner semester={data.semester} />
          {sections.map(({ title, solid, cards }) => cards.some(({ name }) => data[name] !== undefined) && (
            <section key={title} className="mb-8">
              <h2 className="mb-3 text-lg font-semibold">{title}</h2>
              <div className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                {cards.map(({ name, label, to, icon, colour }) => {
                  const value = data[name]
                  return value !== undefined && <Tile key={name} label={label} value={name === 'outstanding_fees' ? money(value) : value} to={to} icon={icon} colour={colour} solid={solid} />
                })}
              </div>
            </section>
          ))}
          <DashboardCharts />
        </>
      )}
    </QueryState>
  )
}
