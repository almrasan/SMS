import { PageHeader } from '@/components/common/PageHeader'
import { DocumentList } from '../components/DocumentList'

export function MyDocumentsPage() {
  return (
    <>
      <PageHeader title="Documents" description="Documents the institute holds for you. Contact the registrar to add or replace one." />
      <DocumentList endpoint="/student/documents" />
    </>
  )
}
