import { useState } from 'react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { useAction } from '@/hooks/useApi'
import type { Assessment, ClassDetail } from '../types'

interface Props {
  section: ClassDetail
  assessment: Assessment
  readOnly: boolean
  onDone: () => void
}

export function MarksForm({ section, assessment, readOnly, onDone }: Props) {
  const save = useAction()
  const [marks, setMarks] = useState<Record<number, string>>(() => Object.fromEntries(
    section.students.map(({ id }) => [id, assessment.marks.find((mark) => mark.student_id === id)?.marks ?? '']),
  ))

  if (section.students.length === 0) return <p>No students have registered yet.</p>

  return (
    <form
      className="grid gap-3"
      onSubmit={(event) => {
        event.preventDefault()
        save.mutate({
          method: 'put', url: `/lecturer/classes/${section.id}/assessments/${assessment.id}/marks`,
          data: { marks: section.students.map(({ id }) => ({ student_id: id, marks: marks[id] === '' ? null : marks[id] })) },
        }, { onSuccess: onDone })
      }}
    >
      <p className="text-muted-foreground">Out of {Number(assessment.max_marks)}. Leave blank if not marked yet.</p>
      {section.students.map(({ id, name, student_number }) => (
        <label key={id} className="flex items-center justify-between gap-3">
          <span>{name} <span className="text-muted-foreground">{student_number}</span></span>
          <Input
            type="number" min="0" max={assessment.max_marks} step="0.01" className="w-28" disabled={readOnly}
            value={marks[id]} onChange={(event) => setMarks({ ...marks, [id]: event.target.value })}
          />
        </label>
      ))}
      <ErrorMessage error={save.error} />
      {!readOnly && <Button type="submit" className="justify-self-end" disabled={save.isPending}>Save marks</Button>}
    </form>
  )
}
