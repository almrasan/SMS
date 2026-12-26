import { useParams } from 'react-router'
import { BackLink } from '@/components/common/BackLink'
import { QueryState } from '@/components/common/QueryState'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { useUser } from '@/features/auth/hooks/useAuth'
import { useRecord } from '@/hooks/useApi'
import type { Lecturer } from '../types'

interface Qualification { id: number; title: string; institution: string; year: number }

export function LecturerQualificationsPage() {
  const id = Number(useParams().id)
  const { data: me } = useUser()
  const canManage = !!me?.permissions.includes('manage-users')
  const lecturer = useRecord<Lecturer>(`/admin/lecturers/${id}`)
  return (
    <>
      <BackLink to="/admin/lecturers">All lecturers</BackLink>
      <QueryState query={lecturer}>
        {({ user, staff_number }) => (
          <ResourcePage<Qualification>
            title="Qualifications" singular="qualification" description={`${user.name} (${staff_number})`}
            endpoint="/admin/lecturer-qualifications" scope={{ lecturer_id: id }}
            canCreate={canManage} canEdit={() => canManage} canDelete={() => canManage}
            columns={[
              { header: 'Qualification', cell: (row) => row.title },
              { header: 'Institution', cell: (row) => row.institution },
              { header: 'Year', cell: (row) => row.year },
            ]}
            fields={[
              { name: 'title', label: 'Qualification' },
              { name: 'institution', label: 'Institution' },
              { name: 'year', label: 'Year', type: 'number' },
            ]}
          />
        )}
      </QueryState>
    </>
  )
}
