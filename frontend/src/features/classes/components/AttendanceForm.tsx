import { useState } from 'react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useAction } from '@/hooks/useApi'
import type { ClassDetail, ClassSession } from '../types'

export function AttendanceForm({ section, session, onDone }: { section: ClassDetail; session: ClassSession; onDone: () => void }) {
  const save = useAction()
  const [statuses, setStatuses] = useState<Record<number, string>>(() => Object.fromEntries(
    section.students.map(({ id }) => [id, session.attendance_records.find((record) => record.student_id === id)?.status ?? '']),
  ))
  const records = Object.entries(statuses).filter(([, status]) => status).map(([id, status]) => ({ student_id: Number(id), status }))

  if (section.students.length === 0) return <p>No students have registered yet.</p>

  return (
    <form
      className="grid gap-3"
      onSubmit={(event) => {
        event.preventDefault()
        save.mutate({ method: 'put', url: `/lecturer/classes/${section.id}/sessions/${session.id}/attendance`, data: { records } }, { onSuccess: onDone })
      }}
    >
      <Button
        type="button" variant="outline" className="justify-self-start"
        onClick={() => setStatuses(Object.fromEntries(section.students.map(({ id }) => [id, statuses[id] || 'present'])))}
      >
        Mark the rest present
      </Button>
      {section.students.map(({ id, name, student_number }) => (
        <label key={id} className="flex items-center justify-between gap-3">
          <span>{name} <span className="text-muted-foreground">{student_number}</span></span>
          <NativeSelect required value={statuses[id]} onChange={(event) => setStatuses({ ...statuses, [id]: event.target.value })}>
            <NativeSelectOption value="">Choose…</NativeSelectOption>
            {['present', 'late', 'absent', 'excused'].map((status) => <NativeSelectOption key={status} value={status}>{status}</NativeSelectOption>)}
          </NativeSelect>
        </label>
      ))}
      <ErrorMessage error={save.error} />
      <Button type="submit" className="justify-self-end" disabled={save.isPending}>Save attendance</Button>
    </form>
  )
}
