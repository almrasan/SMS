import { useState } from 'react'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOptGroup, NativeSelectOption } from '@/components/ui/native-select'
import { useRecord } from '@/hooks/useApi'
import { ReportFilters } from '../components/ReportFilters'
import { ReportPreview } from '../components/ReportPreview'
import type { Filters, ReportDefinition } from '../types'

export function ReportsPage() {
  const query = useRecord<ReportDefinition[]>('/admin/reports')
  const [key, setKey] = useState('students')
  const [filters, setFilters] = useState<Filters>({})

  return (
    <>
      <PageHeader title="Reports" description="Choose a report, narrow it with filters, then download it." />
      <QueryState query={query}>
        {(reports) => {
          const report = reports.find((item) => item.key === key) ?? reports[0]
          // Values chosen for another report stay out of this one.
          const params = Object.fromEntries(report.filters.flatMap((name) => (filters[name] ? [[name, filters[name]]] : [])))
          return (
            <>
              <div className="mb-6 flex flex-wrap gap-4">
                <div className="grid content-start gap-2">
                  <Label htmlFor="report">Report</Label>
                  <NativeSelect id="report" value={report.key} onChange={(event) => setKey(event.target.value)}>
                    {[...new Set(reports.map(({ group }) => group))].map((group) => (
                      <NativeSelectOptGroup key={group} label={group}>
                        {reports.filter((item) => item.group === group).map((item) => <NativeSelectOption key={item.key} value={item.key}>{item.title}</NativeSelectOption>)}
                      </NativeSelectOptGroup>
                    ))}
                  </NativeSelect>
                </div>
                <ReportFilters names={report.filters} filters={filters} onChange={setFilters} />
              </div>
              <ReportPreview key={report.key} reportKey={report.key} params={params} />
            </>
          )
        }}
      </QueryState>
    </>
  )
}
