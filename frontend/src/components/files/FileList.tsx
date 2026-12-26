import { ActionButton } from '@/components/common/ActionButton'
import { DownloadButton } from '@/components/common/DownloadButton'

export interface StoredFile {
  id: number
  original_name: string
  size: number
  created_at: string
}

interface Props<T> {
  files: T[]
  /** Files are at `{endpoint}/{id}`. */
  endpoint: string
  title: (file: T) => string
  empty: string
  canDelete?: boolean
}

const fileSize = (bytes: number) => (bytes < 1024 * 1024 ? `${Math.ceil(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`)

export function FileList<T extends StoredFile>({ files, endpoint, title, empty, canDelete = false }: Props<T>) {
  if (files.length === 0) return <p className="text-sm text-muted-foreground">{empty}</p>
  return (
    <ul className="divide-y rounded-xl border bg-card">
      {files.map((file) => (
        <li key={file.id} className="flex flex-wrap items-center gap-2 p-3">
          <div className="min-w-0 flex-1 basis-48">
            <p className="font-medium break-words">{title(file)}</p>
            <p className="text-sm break-all text-muted-foreground">
              {file.original_name} · {fileSize(file.size)} · {new Date(file.created_at).toLocaleDateString()}
            </p>
          </div>
          <DownloadButton label="Download" url={`${endpoint}/${file.id}/download`} filename={file.original_name} />
          {canDelete && (
            <ActionButton
              label="Delete" method="delete" url={`${endpoint}/${file.id}`} variant="ghost"
              title="Delete this file?" description={`${file.original_name} will be removed permanently.`}
            />
          )}
        </li>
      ))}
    </ul>
  )
}
