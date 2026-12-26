import { ActionButton } from '@/components/common/ActionButton'
import { DownloadButton } from '@/components/common/DownloadButton'
import { QueryState } from '@/components/common/QueryState'
import { useRecord } from '@/hooks/useApi'
import { documentTypes, type StudentDocument } from '../types'

const fileSize = (bytes: number) => (bytes < 1024 * 1024 ? `${Math.ceil(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`)

export function DocumentList({ endpoint, canDelete = false }: { endpoint: string; canDelete?: boolean }) {
  const query = useRecord<StudentDocument[]>(endpoint)
  return (
    <QueryState query={query}>
      {(documents) => (documents.length === 0 ? <p className="text-sm text-muted-foreground">No documents yet.</p> : (
        <ul className="divide-y rounded-lg border">
          {documents.map(({ id, type, original_name, size, created_at }) => (
            <li key={id} className="flex flex-wrap items-center gap-2 p-3">
              <div className="min-w-0 flex-1 basis-48">
                <p className="font-medium">{documentTypes.find(({ value }) => value === type)?.label ?? type}</p>
                <p className="text-sm break-all text-muted-foreground">
                  {original_name} · {fileSize(size)} · {new Date(created_at).toLocaleDateString()}
                </p>
              </div>
              <DownloadButton label="Download" url={`${endpoint}/${id}/download`} filename={original_name} />
              {canDelete && (
                <ActionButton
                  label="Delete" method="delete" url={`${endpoint}/${id}`} variant="ghost"
                  title="Delete this document?" description={`${original_name} will be removed permanently.`}
                />
              )}
            </li>
          ))}
        </ul>
      ))}
    </QueryState>
  )
}
