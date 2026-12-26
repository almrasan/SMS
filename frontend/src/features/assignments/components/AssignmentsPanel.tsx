import { useState } from 'react'
import { ActionButton } from '@/components/common/ActionButton'
import { DataTable } from '@/components/common/DataTable'
import { Modal } from '@/components/common/Modal'
import { QueryState } from '@/components/common/QueryState'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { Button } from '@/components/ui/button'
import type { ClassDetail } from '@/features/classes/types'
import { useRecord } from '@/hooks/useApi'
import { timeLabel, type Assignment } from '../types'
import { SubmissionsList } from './SubmissionsList'

export function AssignmentsPanel({ section }: { section: ClassDetail }) {
  const [editing, setEditing] = useState<Assignment | 'new' | null>(null)
  const [viewing, setViewing] = useState<Assignment | null>(null)
  const endpoint = `/lecturer/classes/${section.id}/assignments`
  const query = useRecord<Assignment[]>(endpoint)
  const row = editing === 'new' ? null : editing
  const submitted = ({ submissions }: Assignment) =>
    section.students.filter(({ id }) => submissions.some(({ student_id }) => student_id === id)).length

  return (
    <section>
      <div className="mb-4 flex flex-wrap items-center gap-2">
        <Button onClick={() => setEditing('new')}>Add assignment</Button>
        <span className="text-sm text-muted-foreground">Enter marks under Assessments and marks.</span>
      </div>
      <QueryState query={query}>
        {(assignments) => (
          <DataTable
            rows={assignments} rowKey={({ id }) => id} empty="No assignments yet."
            columns={[
              { header: 'Assignment', cell: ({ title }) => title },
              { header: 'Due', cell: ({ due_at }) => timeLabel(due_at) },
              { header: 'Submitted', cell: (item) => `${submitted(item)} / ${section.students.length}` },
              {
                header: 'Actions',
                cell: (item) => (
                  <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" onClick={() => setViewing(item)}>Submissions</Button>
                    <Button size="sm" variant="outline" onClick={() => setEditing(item)}>Edit</Button>
                    {item.submissions.length === 0 && (
                      <ActionButton label="Delete" method="delete" variant="ghost" url={`${endpoint}/${item.id}`} title={`Delete ${item.title}?`} description="This cannot be undone." />
                    )}
                  </div>
                ),
              },
            ]}
          />
        )}
      </QueryState>
      {editing && (
        <Modal title={row ? 'Edit assignment' : 'Add assignment'} onClose={() => setEditing(null)}>
          <ResourceForm
            method={row ? 'put' : 'post'} url={row ? `${endpoint}/${row.id}` : endpoint} onDone={() => setEditing(null)}
            values={{ title: row?.title ?? '', instructions: row?.instructions ?? '', due_at: row?.due_at ?? '' }}
            fields={[
              { name: 'title', label: 'Title' },
              { name: 'instructions', label: 'Instructions', type: 'textarea', required: false },
              { name: 'due_at', label: 'Due date and time (Sri Lanka time)', type: 'datetime-local' },
            ]}
          />
        </Modal>
      )}
      {viewing && (
        <Modal title={`Submissions for ${viewing.title}`} onClose={() => setViewing(null)}>
          <SubmissionsList assignment={viewing} students={section.students} endpoint={`${endpoint}/${viewing.id}`} />
        </Modal>
      )}
    </section>
  )
}
