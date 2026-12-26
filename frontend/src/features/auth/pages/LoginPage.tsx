import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Link, Navigate } from 'react-router'
import { z } from 'zod'
import { useLogin, useUser } from '@/features/auth/hooks/useAuth'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { errorMessage } from '@/lib/api'
import { AuthCard } from '../components/AuthCard'

const schema = z.object({
  email: z.email('Enter a valid email address.'),
  password: z.string().min(1, 'Enter your password.'),
})

export function LoginPage() {
  const { data: user } = useUser()
  const login = useLogin()
  const { register, handleSubmit, formState: { errors } } = useForm({
    resolver: zodResolver(schema),
    defaultValues: { email: '', password: '' },
  })

  if (user) return <Navigate to="/" replace />

  return (
    <AuthCard title="Log in to your account">
      <form noValidate className="grid gap-4" onSubmit={handleSubmit((values) => login.mutate(values))}>
        <div className="grid gap-2">
          <Label htmlFor="email">Email</Label>
          <Input id="email" type="email" autoComplete="username" aria-invalid={!!errors.email} aria-describedby="email-error" {...register('email')} />
          <p id="email-error" className="text-sm text-destructive empty:hidden">{errors.email?.message}</p>
        </div>
        <div className="grid gap-2">
          <Label htmlFor="password">Password</Label>
          <Input id="password" type="password" autoComplete="current-password" aria-invalid={!!errors.password} aria-describedby="password-error" {...register('password')} />
          <p id="password-error" className="text-sm text-destructive empty:hidden">{errors.password?.message}</p>
        </div>
        {login.isError && <p role="alert" className="text-sm text-destructive">{errorMessage(login.error)}</p>}
        <Button type="submit" disabled={login.isPending}>{login.isPending ? 'Logging in…' : 'Log in'}</Button>
      </form>
      <Link to="/forgot-password" className="text-sm font-medium text-primary underline-offset-4 hover:underline">Forgot password?</Link>
    </AuthCard>
  )
}
