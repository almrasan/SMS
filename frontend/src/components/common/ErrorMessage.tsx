import { errorMessage } from '@/lib/api'

export function ErrorMessage({ error }: { error: unknown }) {
  if (!error) return null
  return <p role="alert" className="text-sm text-destructive">{errorMessage(error)}</p>
}
