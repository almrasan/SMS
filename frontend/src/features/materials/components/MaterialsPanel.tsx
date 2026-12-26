import { useState } from 'react'
import { Modal } from '@/components/common/Modal'
import { QueryState } from '@/components/common/QueryState'
import { FileList } from '@/components/files/FileList'
import { FileUploadForm } from '@/components/files/FileUploadForm'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { ClassDetail } from '@/features/classes/types'
import { useRecord } from '@/hooks/useApi'
import type { LearningMaterial } from '../types'

export function MaterialsPanel({ section }: { section: ClassDetail }) {
  const [adding, setAdding] = useState(false)
  const endpoint = `/lecturer/classes/${section.id}/materials`
  const query = useRecord<LearningMaterial[]>(endpoint)
  return (
    <section>
      <div className="mb-4 flex flex-wrap items-center gap-2">
        <Button onClick={() => setAdding(true)}>Add material</Button>
        <span className="text-sm text-muted-foreground">Students registered for this class can download these files.</span>
      </div>
      <QueryState query={query}>
        {(files) => <FileList files={files} endpoint={endpoint} title={({ title }) => title} empty="No materials yet." canDelete />}
      </QueryState>
      {adding && (
        <Modal title="Add material" onClose={() => setAdding(false)}>
          <FileUploadForm
            endpoint={endpoint} accept={['.pdf', '.docx', '.pptx', '.xlsx', '.jpg', '.jpeg', '.png']} maxMb={20}
            onDone={() => setAdding(false)}
          >
            <div className="grid gap-2">
              <Label htmlFor="material-title">Title</Label>
              <Input id="material-title" name="title" maxLength={255} required />
            </div>
          </FileUploadForm>
        </Modal>
      )}
    </section>
  )
}
