import type { Option } from '@/components/resource/types'

/** Roles of the admin portal, as defined in the API's User model. */
export const staffRoles: Option[] = [
  { value: 'super-admin', label: 'Super Admin' },
  { value: 'admin', label: 'Admin' },
  { value: 'registrar', label: 'Registrar' },
  { value: 'academic-officer', label: 'Academic Officer' },
  { value: 'finance-officer', label: 'Finance Officer' },
]

export const roleLabel = (name: string) => staffRoles.find(({ value }) => value === name)?.label ?? name
