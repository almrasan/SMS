import { CalendarCheck, ClipboardList, FileCheck, GraduationCap, History, ListChecks, School, Wallet } from 'lucide-react'
import { lazy, Suspense } from 'react'
import { Link } from 'react-router'
import { QueryState } from '@/components/common/QueryState'
import { money } from '@/features/fees/types'
import { useRecord } from '@/hooks/useApi'
import type { Charts } from '../types'
import { AttendanceRing } from './AttendanceRing'
import { BarList } from './BarList'
import { ChartCard } from './ChartCard'
import { ResultSteps } from './ResultSteps'

const ColumnChart = lazy(() => import('./ColumnChart'))

/** Blue and orange are told apart by colour-blind readers too, so the only chart with two series uses them. */
const colour = { blue: '#2a78d6', orange: '#eb6834', violet: '#6a4ce2', teal: '#0b7480', pink: '#c2286b', green: '#0b7a3b', slate: '#475569' }

const sum = (values: (string | number)[]) => values.reduce<number>((total, value) => total + Number(value), 0)
const month = (label: string) => label.slice(0, 3)

/** Rendered in reading order; a card is skipped when the API left out its data. */
function Cards({ data, wide }: { data: Charts; wide: boolean }) {
  const { fees_by_month: fees, attendance, students_by_programme: students, applications_by_month: applications, grades, results_progress: progress, fullest_classes: classes, recent_activity: activity } = data
  const semester = data.teaching_semester ?? 'No semester has started yet'
  const invoiced = sum(fees?.map((row) => row.invoiced) ?? [])
  const collected = sum(fees?.map((row) => row.collected) ?? [])
  return (
    <>
      {fees && (
        <ChartCard
          title="Fees invoiced and collected" icon={Wallet} colour={colour.blue} className="lg:col-span-2" description={`Last 6 months: ${money(collected)} collected of ${money(invoiced)} invoiced`}
          empty={!invoiced && !collected && 'No invoices or payments in the last 6 months.'}
          table={{ columns: ['Month', 'Invoiced', 'Collected'], rows: fees.map((row) => [row.label, money(row.invoiced), money(row.collected)]) }}
        >
          <ColumnChart rows={fees} format={money} shortLabel={month} series={[{ key: 'invoiced', label: 'Invoiced', colour: colour.blue }, { key: 'collected', label: 'Collected', colour: colour.orange }]} />
        </ChartCard>
      )}
      {attendance && (
        <ChartCard title="Attendance" icon={CalendarCheck} colour={colour.green} description={semester} empty={!sum(attendance.map(({ value }) => value)) && 'No attendance has been recorded yet.'}>
          <AttendanceRing rows={attendance} />
        </ChartCard>
      )}
      {students && (
        <ChartCard title="Active students" icon={GraduationCap} colour={colour.violet} description="By programme" empty={students.length === 0 && 'There are no active students yet.'}>
          <BarList rows={students} unit="students" colour={colour.violet} />
        </ChartCard>
      )}
      {applications && (
        <ChartCard
          title="Admission applications" icon={ClipboardList} colour={colour.pink} description="Received in the last 6 months"
          empty={!sum(applications.map((row) => row.applications)) && 'No applications in the last 6 months.'}
          table={{ columns: ['Month', 'Applications'], rows: applications.map((row) => [row.label, row.applications]) }}
        >
          <ColumnChart area rows={applications} shortLabel={month} series={[{ key: 'applications', label: 'Applications', colour: colour.pink }]} />
        </ChartCard>
      )}
      {grades && (
        <ChartCard
          title="Grades" icon={FileCheck} colour={colour.teal} description="Published results this semester" empty={grades.length === 0 && 'No results have been published yet.'}
          table={{ columns: ['Grade', 'Results'], rows: grades.map(({ label, students: count }) => [label, count]) }}
        >
          <ColumnChart rows={grades} series={[{ key: 'students', label: 'Results', colour: colour.teal }]} />
        </ChartCard>
      )}
      {progress && (
        <ChartCard title="Results progress" icon={ListChecks} colour={colour.blue} description="Classes at each step" empty={!sum(progress.map(({ value }) => value)) && 'There are no classes yet.'}>
          <ResultSteps rows={progress} />
        </ChartCard>
      )}
      {classes && (
        <ChartCard title="Fullest classes" icon={School} colour={colour.orange} description="Places taken" empty={classes.length === 0 && 'There are no classes yet.'}>
          <BarList rows={classes} unit="places taken" colour={colour.orange} />
        </ChartCard>
      )}
      {activity && (
        <ChartCard title="Recent activity" icon={History} colour={colour.slate} className={wide ? 'lg:col-span-2 xl:col-span-1' : ''} empty={activity.length === 0 && 'Nothing has been changed yet.'}>
          <ul className="divide-y text-sm">
            {activity.map(({ id, action, user, created_at }) => (
              <li key={id} className="py-2 first:pt-0">
                <span className="font-medium">{action}</span> <span className="text-muted-foreground">by {user}</span>
                <time dateTime={created_at} className="block text-xs text-muted-foreground">{new Date(created_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}</time>
              </li>
            ))}
          </ul>
          <Link to="/admin/audit-log" className="mt-2 inline-block text-sm font-medium text-primary underline-offset-4 hover:underline">Open audit log</Link>
        </ChartCard>
      )}
    </>
  )
}

export function DashboardCharts() {
  const query = useRecord<Charts>('/admin/dashboard/charts')
  return (
    <QueryState query={query}>
      {(data) => {
        // Three columns fill up only for people who get every chart.
        const wide = !!data.fees_by_month && !!data.attendance && !!data.students_by_programme
        return (
          <Suspense fallback={<p role="status" className="text-sm text-muted-foreground">Loading charts…</p>}>
            <h2 className="mb-3 text-lg font-semibold">Details</h2>
            <div className={`grid gap-4 lg:grid-cols-2 ${wide ? 'xl:grid-cols-3' : ''}`}><Cards data={data} wide={wide} /></div>
          </Suspense>
        )
      }}
    </QueryState>
  )
}
