import { useState, type FormEvent, type ReactNode } from 'react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useAction } from '@/hooks/useApi'

interface Props {
  endpoint: string
  /** Extensions with a dot. The API checks them again, together with the size. */
  accept: string[]
  maxMb: number
  /** Extra named inputs sent with the file. */
  children?: ReactNode
  onDone?: () => void
}

export function FileUploadForm({ endpoint, accept, maxMb, children, onDone }: Props) {
  const upload = useAction()
  const [tooLarge, setTooLarge] = useState(false)

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const form = event.currentTarget
    const data = new FormData(form)
    const large = (data.get('file') as File).size > maxMb * 1024 * 1024
    setTooLarge(large)
    if (!large) upload.mutate({ method: 'post', url: endpoint, data }, {
      onSuccess: () => {
        form.reset()
        onDone?.()
      },
    })
  }

  return (
    <form className="grid gap-3" onSubmit={submit}>
      {children}
      <div className="grid gap-2">
        <Label htmlFor="upload-file">File</Label>
        <Input id="upload-file" name="file" type="file" accept={accept.join()} required aria-describedby="upload-help" />
        <p id="upload-help" className="text-sm text-muted-foreground">{accept.join(', ')}, up to {maxMb} MB</p>
      </div>
      {tooLarge ? <p role="alert" className="text-sm text-destructive">This file is larger than {maxMb} MB.</p> : <ErrorMessage error={upload.error} />}
      <Button type="submit" className="justify-self-end" disabled={upload.isPending}>{upload.isPending ? 'Uploading…' : 'Upload'}</Button>
    </form>
  )
}
