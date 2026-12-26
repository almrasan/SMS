import { useState } from 'react'
import { DownloadButton } from '@/components/common/DownloadButton'
import { Modal } from '@/components/common/Modal'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { FileUploadForm } from '@/components/files/FileUploadForm'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { useRecord } from '@/hooks/useApi'
import { submissionTypes, timeLabel, type StudentAssignment } from '../types'

function status({ submission, is_open }: StudentAssignment) {
  if (submission) return <Badge>Submitted</Badge>
  return is_open ? <Badge variant="secondary">Open</Badge> : <Badge variant="destructive">Missed</Badge>
}

export function MyAssignmentsPage() {
  const query = useRecord<StudentAssignment[]>('/student/assignments')
  const [submitting, setSubmitting] = useState<StudentAssignment | null>(null)
  return (
    <>
      <PageHeader title="Assignments" description="You can replace your file until the due date. Late work is not accepted. Times are Sri Lanka time." />
      <QueryState query={query}>
        {(assignments) => (assignments.length === 0 ? <p className="text-sm text-muted-foreground">No assignments yet.</p> : (
          <ul className="grid gap-4">
            {assignments.map((assignment) => {
              const { id, title, instructions, due_at, is_open, submission } = assignment
              return (
                <li key={id} className="grid gap-3 rounded-xl border bg-card p-4 shadow-xs sm:p-5">
                  <div>
                    <div className="flex flex-wrap items-center gap-2"><h2 className="font-semibold break-words">{title}</h2>{status(assignment)}</div>
                    <p className="text-sm text-muted-foreground">{assignment.class} · Due {timeLabel(due_at)}</p>
                  </div>
                  {instructions && <p className="text-sm break-words whitespace-pre-line">{instructions}</p>}
                  {submission && <p className="text-sm break-all">{submission.original_name}, submitted {timeLabel(submission.updated_at)}</p>}
                  <div className="flex flex-wrap gap-2">
                    {is_open && <Button onClick={() => setSubmitting(assignment)}>{submission ? 'Replace file' : 'Submit work'}</Button>}
                    {submission && <DownloadButton label="Download my file" url={`/student/assignments/${id}/submission/download`} filename={submission.original_name} />}
                  </div>
                </li>
              )
            })}
          </ul>
        ))}
      </QueryState>
      {submitting && (
        <Modal title={`${submitting.submission ? 'Replace file' : 'Submit work'} for ${submitting.title}`} onClose={() => setSubmitting(null)}>
          {submitting.submission && <p className="text-sm text-muted-foreground">Your earlier file will be removed.</p>}
          <FileUploadForm endpoint={`/student/assignments/${submitting.id}/submission`} accept={submissionTypes} maxMb={20} onDone={() => setSubmitting(null)} />
        </Modal>
      )}
    </>
  )
}
