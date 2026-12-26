import { useState } from 'react'
import { PageHeader } from '@/components/common/PageHeader'
import { ResourceForm } from '@/components/resource/ResourceForm'
import type { Field } from '@/components/resource/types'

const fields = [
  { name: 'current_password', label: 'Current password' },
  { name: 'password', label: 'New password (8+ characters, letters and numbers)' },
  { name: 'password_confirmation', label: 'Repeat new password' },
].map((field): Field => ({ ...field, type: 'password' }))

export function AccountPage() {
  const [saved, setSaved] = useState(0)
  return (
    <div className="max-w-md">
      <PageHeader title="Account" description="Change your password." />
      {saved > 0 && <p role="status" className="mb-4 text-sm">Your password was changed.</p>}
      <ResourceForm
        key={saved} fields={fields} values={{}} method="put" url="/auth/password"
        onDone={() => setSaved(saved + 1)}
      />
    </div>
  )
}
