import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { DataTable } from '@/components/common/DataTable'
import { DownloadButton } from '@/components/common/DownloadButton'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { QueryState } from '@/components/common/QueryState'
import { api } from '@/lib/api'
import type { ReportData } from '../types'

export function ReportPreview({ reportKey, params }: { reportKey: string; params: Record<string, string> }) {
  const url = `/admin/reports/${reportKey}`
  const query = useQuery({
    queryKey: ['report', reportKey, params],
    queryFn: async () => (await api.get<{ data: ReportData }>(url, { params })).data.data,
    placeholderData: keepPreviousData,
  })

  if (query.error) return <ErrorMessage error={query.error} />

  return (
    <QueryState query={query}>
      {({ columns, rows, total }) => (
        <>
          <div className="mb-4 flex flex-wrap items-center gap-3">
            <DownloadButton label="Download PDF" url={`${url}/export`} params={{ ...params, format: 'pdf' }} filename={`${reportKey}.pdf`} />
            <DownloadButton label="Download Excel" url={`${url}/export`} params={{ ...params, format: 'xlsx' }} filename={`${reportKey}.xlsx`} />
            <span className="text-sm text-muted-foreground">
              {total} rows{total > rows.length && `, first ${rows.length} shown. Downloads include all rows.`}
            </span>
          </div>
          <DataTable<{ cells: ReportData['rows'][number]; index: number }>
            rows={rows.map((cells, index) => ({ cells, index }))} rowKey={({ index }) => index} empty="No records match these filters."
            columns={columns.map((header, position) => ({ header, cell: ({ cells }) => cells[position] }))}
          />
        </>
      )}
    </QueryState>
  )
}
