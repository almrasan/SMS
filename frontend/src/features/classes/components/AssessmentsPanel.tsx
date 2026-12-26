import { useState } from 'react'
import { ActionButton } from '@/components/common/ActionButton'
import { DataTable } from '@/components/common/DataTable'
import { Modal } from '@/components/common/Modal'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { Button } from '@/components/ui/button'
import type { ClassDetail } from '../types'
import { MarksForm } from './MarksForm'

export function AssessmentsPanel({ section }: { section: ClassDetail }) {
  const [adding, setAdding] = useState(false)
  const [assessmentId, setAssessmentId] = useState<number | null>(null)
  const assessment = section.assessments.find(({ id }) => id === assessmentId)
  const url = `/lecturer/classes/${section.id}`
  const isDraft = section.results_status === 'draft'
  const totalWeight = section.assessments.reduce((sum, { weight }) => sum + Number(weight), 0)

  return (
    <section>
      {section.results_note && <p role="note" className="mb-4 rounded-lg border p-3 text-sm"><strong>Returned for correction:</strong> {section.results_note}</p>}
      {isDraft ? (
        <div className="mb-4 flex flex-wrap items-center gap-2">
          <Button onClick={() => setAdding(true)}>Add assessment</Button>
          <ActionButton label="Submit results" url={`${url}/results/submit`} title="Submit results for approval?" description="Marks are locked after you submit. An administrator can return them for correction." />
          <span className="text-sm text-muted-foreground">Total weight: {totalWeight}% of 100%</span>
        </div>
      ) : <p className="mb-4 text-sm text-muted-foreground">Results are {section.results_status}, so marks are locked.</p>}

      <DataTable
        rows={section.assessments} rowKey={({ id }) => id} empty="No assessments yet."
        columns={[
          { header: 'Assessment', cell: (row) => row.name },
          { header: 'Weight', cell: (row) => `${Number(row.weight)}%` },
          { header: 'Out of', cell: (row) => Number(row.max_marks) },
          { header: 'Marked', cell: (row) => `${row.marks.length} / ${section.students.length}` },
          {
            header: 'Actions',
            cell: (row) => (
              <div className="flex gap-2">
                <Button size="sm" variant="outline" onClick={() => setAssessmentId(row.id)}>{isDraft ? 'Enter marks' : 'View marks'}</Button>
                {isDraft && <ActionButton label="Delete" method="delete" variant="ghost" url={`${url}/assessments/${row.id}`} title={`Delete ${row.name}?`} description="Its marks are deleted too." />}
              </div>
            ),
          },
        ]}
      />
      {adding && (
        <Modal title="Add assessment" onClose={() => setAdding(false)}>
          <ResourceForm
            method="post" url={`${url}/assessments`} onDone={() => setAdding(false)} values={{ name: '', weight: '', max_marks: '100' }}
            fields={[
              { name: 'name', label: 'Name' },
              { name: 'weight', label: 'Weight (%)', type: 'number', step: '0.01' },
              { name: 'max_marks', label: 'Marked out of', type: 'number', step: '0.01' },
            ]}
          />
        </Modal>
      )}
      {assessment && (
        <Modal title={`Marks for ${assessment.name}`} onClose={() => setAssessmentId(null)}>
          <MarksForm section={section} assessment={assessment} readOnly={!isDraft} onDone={() => setAssessmentId(null)} />
        </Modal>
      )}
    </section>
  )
}
