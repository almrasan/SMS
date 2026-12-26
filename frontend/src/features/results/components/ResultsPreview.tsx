import { DataTable } from '@/components/common/DataTable'
import { QueryState } from '@/components/common/QueryState'
import { useRecord } from '@/hooks/useApi'

interface ResultRow {
  student_id: number
  student_number: string
  name: string
  percent: string
  grade: string | null
  grade_point: string | null
}

export function ResultsPreview({ sectionId }: { sectionId: number }) {
  const query = useRecord<ResultRow[]>(`/admin/class-sections/${sectionId}/results`)
  return (
    <QueryState query={query}>
      {(rows) => (
        <DataTable
          rows={rows} rowKey={({ student_id }) => student_id}
          columns={[
            { header: 'Student no.', cell: (row) => row.student_number },
            { header: 'Name', cell: (row) => row.name },
            { header: 'Mark', cell: (row) => `${row.percent}%` },
            { header: 'Grade', cell: (row) => row.grade ?? 'No active scale' },
            { header: 'Points', cell: (row) => row.grade_point ?? '–' },
          ]}
        />
      )}
    </QueryState>
  )
}
