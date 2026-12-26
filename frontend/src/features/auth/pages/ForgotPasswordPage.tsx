import { useState } from 'react'
import { Link } from 'react-router'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { AuthCard } from '../components/AuthCard'

export function ForgotPasswordPage() {
  const [sent, setSent] = useState(false)
  return (
    <AuthCard title="Reset your password">
      {sent ? (
        <p role="status">If an active account uses this email, a reset link is on its way. It works for 60 minutes. Check your spam folder too.</p>
      ) : (
        <>
          <p className="text-sm text-muted-foreground">Enter your account email and we will send you a link.</p>
          <ResourceForm
            method="post" url="/auth/forgot-password" values={{ email: '' }} submitLabel="Send link"
            fields={[{ name: 'email', label: 'Email', type: 'email' }]} onDone={() => setSent(true)}
          />
        </>
      )}
      <Link to="/login" className="text-sm underline underline-offset-4">Back to login</Link>
    </AuthCard>
  )
}
