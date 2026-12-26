import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { Button } from '@/components/ui/button'
import { AssignmentsPanel } from '@/features/assignments/components/AssignmentsPanel'
import { MaterialsPanel } from '@/features/materials/components/MaterialsPanel'
import { useRecord } from '@/hooks/useApi'
import { AssessmentsPanel } from '../components/AssessmentsPanel'
import { AttendancePanel } from '../components/AttendancePanel'
import { StudentList } from '../components/StudentList'
import type { ClassDetail } from '../types'

const panels = { Students: StudentList, Materials: MaterialsPanel, Assignments: AssignmentsPanel, Attendance: AttendancePanel, 'Assessments and marks': AssessmentsPanel }
type PanelName = keyof typeof panels

export function ClassDetailPage() {
  const { id } = useParams()
  const query = useRecord<ClassDetail>(`/lecturer/classes/${id}`)
  const [active, setActive] = useState<PanelName>('Students')
  const Panel = panels[active]

  return (
    <>
      <Link to="/lecturer" className="mb-3 inline-block text-sm underline underline-offset-4">My classes</Link>
      <QueryState query={query}>
        {(data) => (
          <>
            <PageHeader title={`${data.subject.code} – ${data.subject.name} (${data.code})`} description={data.timetable ?? undefined}>
              <StatusBadge status={data.results_status} />
            </PageHeader>
            <div className="mb-6 flex flex-wrap gap-2">
              {(Object.keys(panels) as PanelName[]).map((name) => (
                <Button key={name} variant={name === active ? 'default' : 'outline'} aria-pressed={name === active} onClick={() => setActive(name)}>{name}</Button>
              ))}
            </div>
            <Panel section={data} />
          </>
        )}
      </QueryState>
    </>
  )
}
