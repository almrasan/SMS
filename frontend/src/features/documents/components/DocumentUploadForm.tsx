import { FileUploadForm } from '@/components/files/FileUploadForm'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { documentTypes } from '../types'

export function DocumentUploadForm({ endpoint }: { endpoint: string }) {
  return (
    <FileUploadForm endpoint={endpoint} accept={['.pdf', '.jpg', '.jpeg', '.png']} maxMb={5}>
      <div className="grid gap-2">
        <Label htmlFor="document-type">Document type</Label>
        <NativeSelect id="document-type" name="type" className="w-full" required defaultValue="">
          <NativeSelectOption value="">Choose…</NativeSelectOption>
          {documentTypes.map(({ value, label }) => <NativeSelectOption key={value} value={value}>{label}</NativeSelectOption>)}
        </NativeSelect>
      </div>
    </FileUploadForm>
  )
}
