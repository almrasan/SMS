import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { FileList } from '@/components/files/FileList'
import { useRecord } from '@/hooks/useApi'
import type { LearningMaterial } from '../types'

interface ClassMaterials {
  id: number
  code: string
  subject: string
  section: string
  semester: string
  lecturer: string
  materials: LearningMaterial[]
}

export function MyMaterialsPage() {
  const query = useRecord<ClassMaterials[]>('/student/materials')
  return (
    <>
      <PageHeader title="Learning materials" description="Files from the lecturers of your registered classes." />
      <QueryState query={query}>
        {(classes) => (classes.length === 0 ? <p className="text-sm text-muted-foreground">You have not registered for any subjects.</p> : (
          <div className="grid gap-8">
            {classes.map(({ id, code, subject, section, semester, lecturer, materials }) => (
              <section key={id}>
                <h2 className="text-lg font-semibold">{code} – {subject} ({section})</h2>
                <p className="mb-3 text-sm text-muted-foreground">{semester} · {lecturer}</p>
                <FileList files={materials} endpoint="/student/materials" title={({ title }) => title} empty="No materials yet." />
              </section>
            ))}
          </div>
        ))}
      </QueryState>
    </>
  )
}
