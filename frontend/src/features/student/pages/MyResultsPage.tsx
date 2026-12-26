import { DataTable } from '@/components/common/DataTable'
import { DownloadButton } from '@/components/common/DownloadButton'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatCard } from '@/components/common/StatCard'
import { useRecord } from '@/hooks/useApi'

interface Result { id: number; code: string; subject: string; credits: string; percent: string; grade: string; grade_point: string }
interface Transcript { cgpa: string | null; credits: string; semesters: { name: string; gpa: string | null; results: Result[] }[] }

export function MyResultsPage() {
  const query = useRecord<Transcript>('/student/results')
  return (
    <>
      <PageHeader title="Results" description="Only published results are shown.">
        <DownloadButton label="Download PDF" url="/student/results/pdf" filename="results.pdf" />
      </PageHeader>
      <QueryState query={query}>
        {({ cgpa, credits, semesters }) => (
          <>
            <div className="mb-8 grid gap-4 sm:grid-cols-2">
              <StatCard label="CGPA" value={cgpa ?? '–'} />
              <StatCard label="Credits attempted" value={credits} />
            </div>
            {semesters.length === 0 && <p>No results have been published yet.</p>}
            {semesters.map(({ name, gpa, results }) => (
              <section key={name} className="mb-8">
                <h2 className="mb-3 text-lg font-semibold">{name} · GPA {gpa ?? '–'}</h2>
                <DataTable
                  rows={results} rowKey={({ id }) => id}
                  columns={[
                    { header: 'Subject', cell: (row) => `${row.code} – ${row.subject}` },
                    { header: 'Credits', cell: (row) => row.credits },
                    { header: 'Mark', cell: (row) => `${row.percent}%` },
                    { header: 'Grade', cell: (row) => row.grade },
                    { header: 'Points', cell: (row) => row.grade_point },
                  ]}
                />
              </section>
            ))}
          </>
        )}
      </QueryState>
    </>
  )
}
