import { DataTable } from '@/components/common/DataTable'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { useRecord } from '@/hooks/useApi'

interface Attendance { id: number; code: string; subject: string; sessions: number; present: number; late: number; excused: number; absent: number }

export function AttendancePage() {
  const query = useRecord<Attendance[]>('/student/attendance')
  return (
    <>
      <PageHeader title="Attendance" />
      <QueryState query={query}>
        {(rows) => (
          <DataTable
            rows={rows} rowKey={({ id }) => id} empty="No attendance has been recorded yet."
            columns={[
              { header: 'Subject', cell: (row) => `${row.code} – ${row.subject}` },
              { header: 'Sessions', cell: (row) => row.sessions },
              { header: 'Present', cell: (row) => row.present },
              { header: 'Late', cell: (row) => row.late },
              { header: 'Excused', cell: (row) => row.excused },
              { header: 'Absent', cell: (row) => row.absent },
            ]}
          />
        )}
      </QueryState>
    </>
  )
}
