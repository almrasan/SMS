import { useState, type FormEvent } from 'react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useAction } from '@/hooks/useApi'
import { documentTypes } from '../types'

const MAX_MB = 5

export function DocumentUploadForm({ endpoint }: { endpoint: string }) {
  const upload = useAction()
  const [tooLarge, setTooLarge] = useState(false)

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const form = event.currentTarget
    const data = new FormData(form)
    const large = (data.get('file') as File).size > MAX_MB * 1024 * 1024
    setTooLarge(large)
    if (!large) upload.mutate({ method: 'post', url: endpoint, data }, { onSuccess: () => form.reset() })
  }

  return (
    <form className="grid gap-3" onSubmit={submit}>
      <div className="grid gap-2">
        <Label htmlFor="document-type">Document type</Label>
        <NativeSelect id="document-type" name="type" className="w-full" required defaultValue="">
          <NativeSelectOption value="">Choose…</NativeSelectOption>
          {documentTypes.map(({ value, label }) => <NativeSelectOption key={value} value={value}>{label}</NativeSelectOption>)}
        </NativeSelect>
      </div>
      <div className="grid gap-2">
        <Label htmlFor="document-file">File (PDF, JPG or PNG, up to {MAX_MB} MB)</Label>
        <Input id="document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png" required />
      </div>
      {tooLarge ? <p role="alert" className="text-sm text-destructive">This file is larger than {MAX_MB} MB.</p> : <ErrorMessage error={upload.error} />}
      <Button type="submit" className="justify-self-end" disabled={upload.isPending}>{upload.isPending ? 'Uploading…' : 'Upload'}</Button>
    </form>
  )
}
