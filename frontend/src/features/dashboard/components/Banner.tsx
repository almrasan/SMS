import { ArrowRight, CalendarDays } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { useUser } from '@/features/auth/hooks/useAuth'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

function greeting(hour: number) {
  if (hour < 12) return 'Good morning'
  return hour < 17 ? 'Good afternoon' : 'Good evening'
}

export function Banner({ semester }: { semester: string | null }) {
  const { data: user } = useUser()
  const [now] = useState(() => new Date())
  useDocumentTitle('Dashboard')
  return (
    <div className="relative mb-8 overflow-hidden rounded-2xl bg-linear-to-r from-[#1d4fb8] to-[#6a4ce2] px-5 py-6 text-white sm:px-8 sm:py-8">
      <div aria-hidden className="absolute -top-24 right-24 size-56 rounded-full bg-white/10" />
      <div aria-hidden className="absolute -right-10 -bottom-28 size-64 rounded-full bg-white/10" />
      <div className="relative flex flex-wrap items-center justify-between gap-5">
        <div className="min-w-0">
          <h1 className="text-2xl font-semibold tracking-tight text-balance sm:text-3xl">{greeting(now.getHours())}, {user?.name}</h1>
          <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
            <CalendarDays aria-hidden className="size-4" />
            <span>{now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</span>
            <span aria-hidden>·</span>
            <span>{semester ?? 'No semester is running today'}</span>
          </p>
        </div>
        <Link to="/admin/reports" className="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-[#1d4fb8] outline-none hover:bg-white/90 focus-visible:ring-3 focus-visible:ring-white/60">
          Open reports <ArrowRight aria-hidden className="size-4" />
        </Link>
      </div>
    </div>
  )
}
