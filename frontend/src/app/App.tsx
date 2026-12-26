import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { useUser } from '@/features/auth/hooks/useAuth'
import { ForgotPasswordPage } from '@/features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '@/features/auth/pages/LoginPage'
import { ResetPasswordPage } from '@/features/auth/pages/ResetPasswordPage'
import { portals } from '@/features/auth/portals'

const AdminPortal = lazy(() => import('@/portals/AdminPortal'))
const LecturerPortal = lazy(() => import('@/portals/LecturerPortal'))
const StudentPortal = lazy(() => import('@/portals/StudentPortal'))

function Home() {
  const { data: user } = useUser()
  if (!user) return <Navigate to="/login" replace />
  const portal = portals.find(({ permission }) => user.permissions.includes(permission))
  if (portal) return <Navigate to={portal.path} replace />
  return <p role="alert" className="p-6">Your account has no portal access. Contact an administrator.</p>
}

export default function App() {
  const { error, isPending, refetch } = useUser()

  if (isPending) return <p role="status" className="p-6">Loading…</p>
  if (error) {
    return (
      <div className="grid justify-items-start gap-4 p-6">
        <ErrorMessage error={error} />
        <Button onClick={() => refetch()}>Try again</Button>
      </div>
    )
  }

  return (
    <Suspense fallback={<p role="status" className="p-6">Loading…</p>}>
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="/reset-password" element={<ResetPasswordPage />} />
        <Route path="/admin/*" element={<AdminPortal />} />
        <Route path="/lecturer/*" element={<LecturerPortal />} />
        <Route path="/student/*" element={<StudentPortal />} />
        <Route path="*" element={<Home />} />
      </Routes>
    </Suspense>
  )
}
