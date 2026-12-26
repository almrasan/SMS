import { QueryState } from '@/components/common/QueryState'
import { FileList } from '@/components/files/FileList'
import { useRecord } from '@/hooks/useApi'
import { documentTypes, type StudentDocument } from '../types'

export function DocumentList({ endpoint, canDelete }: { endpoint: string; canDelete?: boolean }) {
  const query = useRecord<StudentDocument[]>(endpoint)
  return (
    <QueryState query={query}>
      {(files) => (
        <FileList
          files={files} endpoint={endpoint} canDelete={canDelete} empty="No documents yet."
          title={({ type }) => documentTypes.find(({ value }) => value === type)?.label ?? type}
        />
      )}
    </QueryState>
  )
}
