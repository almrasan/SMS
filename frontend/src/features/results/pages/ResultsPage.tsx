import { useState } from 'react'
import { ActionButton } from '@/components/common/ActionButton'
import { Modal } from '@/components/common/Modal'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { Button } from '@/components/ui/button'
import { semesterLabel } from '@/features/academics/options'
import type { AdminClassSection } from '@/features/classes/types'
import { ResultsPreview } from '../components/ResultsPreview'

export function ResultsPage() {
  const [viewing, setViewing] = useState<AdminClassSection | null>(null)
  return (
    <>
      <ResourcePage<AdminClassSection>
        title="Results" singular="result" endpoint="/admin/class-sections"
        description="Lecturers submit, academic staff approve, then publish. Students see published results only."
        canCreate={false} canEdit={() => false} canDelete={() => false}
        filter={{ name: 'results_status', label: 'Status', options: ['draft', 'submitted', 'approved', 'published'].map((value) => ({ value, label: value })) }}
        columns={[
          { header: 'Class', cell: (row) => `${row.subject.code} – ${row.subject.name} (${row.code})` },
          { header: 'Semester', cell: (row) => semesterLabel(row.semester) },
          { header: 'Lecturer', cell: (row) => row.lecturer.user.name },
          { header: 'Status', cell: (row) => <StatusBadge status={row.results_status} /> },
        ]}
        rowActions={(row) => {
          const url = `/admin/class-sections/${row.id}/results`
          return (
            <>
              {row.results_status !== 'draft' && <Button size="sm" variant="outline" onClick={() => setViewing(row)}>View</Button>}
              {row.results_status === 'submitted' && (
                <>
                  <ActionButton label="Approve" variant="default" url={`${url}/approve`} title="Approve these results?" description="Grades are calculated with the active grade scale and locked." />
                  <ActionButton label="Return" withReason url={`${url}/return`} title="Return to the lecturer?" description="The lecturer can correct the marks and submit again." />
                </>
              )}
              {row.results_status === 'approved' && <ActionButton label="Publish" variant="default" url={`${url}/publish`} title="Publish these results?" description="Students will see them immediately. This cannot be undone." />}
            </>
          )
        }}
      />
      {viewing && (
        <Modal title={`Results for ${viewing.subject.code} (${viewing.code})`} onClose={() => setViewing(null)}>
          <ResultsPreview sectionId={viewing.id} />
        </Modal>
      )}
    </>
  )
}
