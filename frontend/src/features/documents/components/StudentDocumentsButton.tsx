import { useState } from 'react'
import { Modal } from '@/components/common/Modal'
import { Button } from '@/components/ui/button'
import type { Student } from '@/features/people/types'
import { DocumentList } from './DocumentList'
import { DocumentUploadForm } from './DocumentUploadForm'

export function StudentDocumentsButton({ student }: { student: Student }) {
  const [open, setOpen] = useState(false)
  const endpoint = `/admin/students/${student.id}/documents`
  return (
    <>
      <Button size="sm" variant="outline" onClick={() => setOpen(true)}>Documents</Button>
      {open && (
        <Modal title={`Documents of ${student.user.name}`} onClose={() => setOpen(false)}>
          <DocumentList endpoint={endpoint} canDelete />
          <DocumentUploadForm endpoint={endpoint} />
        </Modal>
      )}
    </>
  )
}
