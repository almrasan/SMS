import { ActionButton } from '@/components/common/ActionButton'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourcePage } from '@/components/resource/ResourcePage'
import { useUser } from '@/features/auth/hooks/useAuth'
import { IssuePasswordButton } from '../components/IssuePasswordButton'
import { roleLabel, staffRoles } from '../roles'
import type { UserRow } from '../types'

const isStaff = (row: UserRow) => row.roles.some(({ name }) => staffRoles.some(({ value }) => value === name))

export function UsersPage() {
  const { data: me } = useUser()
  const canManageStaff = !!me?.permissions.includes('manage-staff')
  const isSuperAdmin = !!me?.roles.includes('super-admin')
  /** The API refuses the rest: only a super admin can manage another one. */
  const canManage = (row: UserRow) =>
    row.id !== me?.id && (!isStaff(row) || (canManageStaff && (isSuperAdmin || !row.roles.some(({ name }) => name === 'super-admin'))))
  return (
    <ResourcePage<UserRow>
      title="Users" singular="staff account" endpoint="/admin/users" 
      description="Add office staff and admins here, then issue their password. Add lecturers on the Lecturers page; students get an account when their admission is approved."
      canCreate={canManageStaff} canEdit={(row) => isStaff(row) && canManage(row)} canDelete={() => false}
      fields={[
        { name: 'name', label: 'Full name' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'role', label: 'Role', type: 'select', options: staffRoles.filter(({ value }) => isSuperAdmin || value !== 'super-admin') },
      ]}
      toForm={(row) => ({ role: row.roles[0]?.name ?? '' })}
      columns={[
        { header: 'Name', cell: (row) => row.name },
        { header: 'Email', cell: (row) => row.email },
        { header: 'Role', cell: (row) => <span className="capitalize">{row.roles.map(({ name }) => roleLabel(name)).join(', ')}</span> },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : 'inactive'} /> },
      ]}
      rowActions={(row) => canManage(row) && (
        <>
          <IssuePasswordButton user={row} />
          <ActionButton
            label={row.is_active ? 'Deactivate' : 'Activate'} method="put" url={`/admin/users/${row.id}/status`}
            data={{ is_active: !row.is_active }} title={`${row.is_active ? 'Deactivate' : 'Activate'} ${row.name}?`}
            description={row.is_active ? 'They will not be able to sign in. Their records are kept.' : 'They will be able to sign in again.'}
          />
        </>
      )}
    />
  )
}
