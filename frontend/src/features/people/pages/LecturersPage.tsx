import { Link } from 'react-router'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { departmentOptions } from '@/features/academics/options'
import { useUser } from '@/features/auth/hooks/useAuth'
import { buttonVariants } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import type { Lecturer } from '../types'

export function LecturersPage() {
  const { data: me } = useUser()
  // Lecturers have sign-in accounts, so changing them needs account access.
  const canManage = !!me?.permissions.includes('manage-users')
  return (
    <ResourcePage<Lecturer>
      title="Lecturers" singular="lecturer" endpoint="/admin/lecturers"
      columns={[
        { header: 'Staff no.', cell: (row) => row.staff_number },
        { header: 'Name', cell: (row) => [row.title, row.user.name].filter(Boolean).join(' ') },
        { header: 'Email', cell: (row) => row.user.email },
        { header: 'Department', cell: (row) => row.department.name },
      ]}
      fields={[
        { name: 'staff_number', label: 'Staff number' },
        { name: 'title', label: 'Title', required: false },
        { name: 'name', label: 'Full name' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'phone', label: 'Phone', required: false },
        { name: 'department_id', label: 'Department', type: 'select', options: departmentOptions },
      ]}
      description={canManage ? 'After adding a lecturer, issue their password from the Users page.' : 'An administrator adds and changes lecturers.'}
      canCreate={canManage} canEdit={() => canManage} canDelete={() => canManage}
      rowActions={(row) => <Link className={cn(buttonVariants({ size: 'sm', variant: 'outline' }))} to={String(row.id)}>Qualifications</Link>}
      toForm={(row) => ({ name: row.user.name, email: row.user.email })}
    />
  )
}
