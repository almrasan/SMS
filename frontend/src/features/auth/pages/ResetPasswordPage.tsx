import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { AuthCard } from '../components/AuthCard'

export function ResetPasswordPage() {
  const [params] = useSearchParams()
  const [done, setDone] = useState(false)
  const token = params.get('token')
  const email = params.get('email')

  return (
    <AuthCard title="Choose a new password">
      {done ? <p role="status">Your password was changed. You can log in now.</p>
        : token && email ? (
          <>
            <p className="text-sm text-muted-foreground">For {email}</p>
            <ResourceForm
              method="post" url="/auth/reset-password" hidden={{ token, email }} submitLabel="Change password"
              values={{ password: '', password_confirmation: '' }} onDone={() => setDone(true)}
              fields={[
                { name: 'password', label: 'New password (8+ characters, letters and numbers)', type: 'password' },
                { name: 'password_confirmation', label: 'Repeat new password', type: 'password' },
              ]}
            />
          </>
        ) : <p role="alert">This link is incomplete. Request a new one.</p>}
      <div className="flex justify-between text-sm">
        <Link to="/login" className="underline underline-offset-4">Go to login</Link>
        {!done && <Link to="/forgot-password" className="underline underline-offset-4">Request a new link</Link>}
      </div>
    </AuthCard>
  )
}
