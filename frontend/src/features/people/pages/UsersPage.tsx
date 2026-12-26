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
  return (
    <ResourcePage<UserRow>
      title="Users" singular="staff account" endpoint="/admin/users" description={`Sign-in accounts for all portals.${canManageStaff ? ' After adding a staff account, issue its password here.' : ' Only a Super Admin can change staff accounts.'}`}
      canCreate={canManageStaff} canEdit={(row) => canManageStaff && isStaff(row) && row.id !== me?.id} canDelete={() => false}
      fields={[
        { name: 'name', label: 'Full name' },
        { name: 'email', label: 'Email', type: 'email' },
        { name: 'role', label: 'Role', type: 'select', options: staffRoles },
      ]}
      toForm={(row) => ({ role: row.roles[0]?.name ?? '' })}
      columns={[
        { header: 'Name', cell: (row) => row.name },
        { header: 'Email', cell: (row) => row.email },
        { header: 'Role', cell: (row) => <span className="capitalize">{row.roles.map(({ name }) => roleLabel(name)).join(', ')}</span> },
        { header: 'Status', cell: (row) => <StatusBadge status={row.is_active ? 'active' : 'inactive'} /> },
      ]}
      rowActions={(row) => row.id !== me?.id && (canManageStaff || !isStaff(row)) && (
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
