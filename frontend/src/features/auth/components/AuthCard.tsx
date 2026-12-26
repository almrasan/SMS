import type { ReactNode } from 'react'
import { Logo } from '@/components/common/Logo'
import { useDocumentTitle } from '@/hooks/useDocumentTitle'

/** Layout of every signed-out page: the system's name beside the form, or above it on phones. */
export function AuthCard({ title, children }: { title: string; children: ReactNode }) {
  useDocumentTitle(title)
  return (
    <div className="grid min-h-svh grid-rows-[auto_1fr] bg-card lg:grid-cols-2 lg:grid-rows-1">
      <div className="flex flex-col justify-center gap-4 bg-sidebar px-6 py-8 text-sidebar-foreground lg:gap-6 lg:px-16">
        <Logo className="size-14 lg:size-24" />
        <p className="max-w-md text-2xl font-semibold tracking-tight text-balance lg:text-4xl">Student Management System</p>
        <p className="hidden max-w-md text-sidebar-foreground/85 lg:block">Classes, attendance, results, fees and support for students, lecturers and staff.</p>
      </div>
      <main className="grid place-items-start px-6 py-10 lg:place-items-center">
        <div className="mx-auto grid w-full max-w-sm gap-6">
          <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
          <div className="grid gap-4">{children}</div>
        </div>
      </main>
    </div>
  )
}
