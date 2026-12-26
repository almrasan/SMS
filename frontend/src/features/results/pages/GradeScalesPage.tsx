import { ActionButton } from '@/components/common/ActionButton'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { GradeScaleForm } from '../components/GradeScaleForm'
import type { GradeScale } from '../types'

const isDraft = (row: GradeScale) => !row.approved_at

export function GradeScalesPage() {
  return (
    <ResourcePage<GradeScale>
      title="Grade scales" singular="grade scale" endpoint="/admin/grade-scales"
      description="Activate a scale only after the institute has approved it. Approved scales are locked."
      canEdit={isDraft} canDelete={isDraft}
      columns={[
        { header: 'Name', cell: (row) => row.name },
        { header: 'Grades', cell: (row) => <span className="whitespace-normal">{row.bands.map(({ grade, min_percent, grade_point }) => `${grade} ≥ ${Number(min_percent)}% (${Number(grade_point).toFixed(1)})`).join(', ')}</span> },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : row.approved_at ? 'replaced' : 'draft'} /> },
      ]}
      rowActions={(row) => !row.is_active && (
        <ActionButton
          label={row.approved_at ? 'Use again' : 'Approve and use'} variant="default" url={`/admin/grade-scales/${row.id}/approve`}
          title={`Use ${row.name}?`} description="Confirm that the institute has formally approved this scale. It applies to results approved from now on."
        />
      )}
      renderForm={(row, close) => <GradeScaleForm scale={row} onDone={close} />}
    />
  )
}
