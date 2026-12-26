import { useState } from 'react'
import { DataTable } from '@/components/common/DataTable'
import { Modal } from '@/components/common/Modal'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { Button } from '@/components/ui/button'
import type { ClassDetail } from '../types'
import { AttendanceForm } from './AttendanceForm'

export function AttendancePanel({ section }: { section: ClassDetail }) {
  const [adding, setAdding] = useState(false)
  const [sessionId, setSessionId] = useState<number | null>(null)
  const session = section.sessions.find(({ id }) => id === sessionId)
  const count = (records: ClassDetail['sessions'][number]['attendance_records'], ...statuses: string[]) =>
    records.filter(({ status }) => statuses.includes(status)).length

  return (
    <section>
      <Button className="mb-4" onClick={() => setAdding(true)}>Add session</Button>
      <DataTable
        rows={section.sessions} rowKey={({ id }) => id} empty="No sessions yet. Add one to take attendance."
        columns={[
          { header: 'Date', cell: (row) => `${row.held_on} ${row.starts_at.slice(0, 5)}` },
          { header: 'Topic', cell: (row) => row.topic ?? '–' },
          { header: 'Present or late', cell: (row) => count(row.attendance_records, 'present', 'late') },
          { header: 'Absent', cell: (row) => count(row.attendance_records, 'absent') },
          { header: 'Actions', cell: (row) => <Button size="sm" variant="outline" onClick={() => setSessionId(row.id)}>{row.attendance_records.length ? 'Correct attendance' : 'Take attendance'}</Button> },
        ]}
      />
      {adding && (
        <Modal title="Add session" onClose={() => setAdding(false)}>
          <ResourceForm
            method="post" url={`/lecturer/classes/${section.id}/sessions`} onDone={() => setAdding(false)}
            values={{ held_on: '', starts_at: '', topic: '' }}
            fields={[
              { name: 'held_on', label: 'Date', type: 'date' },
              { name: 'starts_at', label: 'Start time', type: 'time' },
              { name: 'topic', label: 'Topic', required: false },
            ]}
          />
        </Modal>
      )}
      {session && (
        <Modal title={`Attendance for ${session.held_on}`} onClose={() => setSessionId(null)}>
          <AttendanceForm section={section} session={session} onDone={() => setSessionId(null)} />
        </Modal>
      )}
    </section>
  )
}
