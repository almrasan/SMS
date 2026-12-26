import { useMutation } from '@tanstack/react-query'
import { Download } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { download } from '@/lib/download'
import { ErrorMessage } from './ErrorMessage'

interface Props {
  label: string
  url: string
  params?: Record<string, string>
  filename: string
}

export function DownloadButton({ label, url, params = {}, filename }: Props) {
  const save = useMutation({ mutationFn: () => download(url, params, filename) })
  return (
    <div className="grid gap-1">
      <Button variant="outline" disabled={save.isPending} onClick={() => save.mutate()}>
        <Download aria-hidden /> {save.isPending ? 'Preparing…' : label}
      </Button>
      <ErrorMessage error={save.error} />
    </div>
  )
}
