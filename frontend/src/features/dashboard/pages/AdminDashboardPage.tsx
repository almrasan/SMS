import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatCard } from '@/components/common/StatCard'
import { useRecord } from '@/hooks/useApi'

/** Figures outside the user's role are left out by the API. */
interface Summary {
  semester: string | null
  students?: number
  lecturers?: number
  programmes?: number
  pending_admissions?: number
  submitted_results?: number
  open_tickets?: number
}

const cards = [
  { name: 'pending_admissions', label: 'Admissions awaiting review', to: '/admin/admissions' },
  { name: 'submitted_results', label: 'Results awaiting approval', to: '/admin/results' },
  { name: 'open_tickets', label: 'Support tickets not closed', to: '/admin/tickets' },
  { name: 'students', label: 'Active students', to: '/admin/students' },
  { name: 'lecturers', label: 'Lecturers', to: '/admin/lecturers' },
  { name: 'programmes', label: 'Active programmes', to: '/admin/programmes' },
] as const

export function AdminDashboardPage() {
  const query = useRecord<Summary>('/admin/dashboard')
  return (
    <QueryState query={query}>
      {(data) => (
        <>
          <PageHeader title="Dashboard" description={data.semester ? `Current semester: ${data.semester}` : 'No semester is running today.'} />
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {cards.map(({ name, label, to }) => {
              const value = data[name]
              return value !== undefined && <StatCard key={name} label={label} value={value} to={to} />
            })}
          </div>
        </>
      )}
    </QueryState>
  )
}
