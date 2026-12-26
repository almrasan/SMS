import { errorMessage } from '@/lib/api'

export function ErrorMessage({ error }: { error: unknown }) {
  if (!error) return null
  return <p role="alert" className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">{errorMessage(error)}</p>
}
