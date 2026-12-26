import { Link, useParams } from 'react-router'
import { QueryState } from '@/components/common/QueryState'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { useRecord } from '@/hooks/useApi'
import { curriculumLabel, subjectOptions } from '../options'
import type { Curriculum, CurriculumSubject } from '../types'

export function CurriculumSubjectsPage() {
  const id = Number(useParams().id)
  const curriculum = useRecord<Curriculum>(`/admin/curriculums/${id}`)
  return (
    <>
      <Link to="/admin/curriculums" className="mb-3 inline-block text-sm underline underline-offset-4">All curriculums</Link>
      <QueryState query={curriculum}>
        {(data) => (
          <ResourcePage<CurriculumSubject>
            title="Curriculum subjects" singular="subject" description={curriculumLabel(data)}
            endpoint="/admin/curriculum-subjects" scope={{ curriculum_id: id }}
            columns={[
              { header: 'Semester', cell: (row) => row.semester_number },
              { header: 'Code', cell: (row) => row.subject.code },
              { header: 'Subject', cell: (row) => row.subject.name },
              { header: 'Credits', cell: (row) => row.subject.credits },
              { header: 'Type', cell: (row) => (row.is_core ? 'Core' : 'Elective') },
            ]}
            fields={[
              { name: 'subject_id', label: 'Subject', type: 'select', options: subjectOptions },
              { name: 'semester_number', label: 'Semester number', type: 'number' },
              { name: 'is_core', label: 'Core subject', type: 'checkbox', defaultValue: true },
            ]}
          />
        )}
      </QueryState>
    </>
  )
}
