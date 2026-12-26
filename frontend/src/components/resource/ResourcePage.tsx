import { Plus, Search } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { ActionButton } from '@/components/common/ActionButton'
import { DataTable, type Column } from '@/components/common/DataTable'
import { Modal } from '@/components/common/Modal'
import { PageHeader } from '@/components/common/PageHeader'
import { Pagination } from '@/components/common/Pagination'
import { QueryState } from '@/components/common/QueryState'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { useList } from '@/hooks/useApi'
import { ResourceForm } from './ResourceForm'
import type { Field, FormValues, Option } from './types'

interface Props<T> {
  title: string
  singular: string
  description?: string
  endpoint: string
  columns: Column<T>[]
  fields?: Field[]
  filter?: { name: string; label: string; options: Option[] }
  /** Always applied to the list and sent with every save. */
  scope?: Record<string, number>
  canCreate?: boolean
  canEdit?: (row: T) => boolean
  canDelete?: (row: T) => boolean
  toForm?: (row: T) => FormValues
  rowActions?: (row: T) => ReactNode
  /** Replaces the standard form. */
  renderForm?: (row: T | null, close: () => void) => ReactNode
}

const always = () => true

function formValues(fields: Field[], row: Record<string, unknown> | null): FormValues {
  return Object.fromEntries(fields.map(({ name, type, defaultValue }) => {
    const value = row?.[name]
    if (row && value != null) return [name, typeof value === 'boolean' ? value : String(value)]
    if (!row && defaultValue !== undefined) return [name, defaultValue]
    return [name, type === 'checkbox' ? false : type === 'multiselect' ? [] : '']
  }))
}

/** Searchable list with create, edit and delete. Most admin pages are one of these. */
export function ResourcePage<T extends { id: number }>({
  title, singular, description, endpoint, columns, fields = [], filter, scope,
  canCreate = true, canEdit = always, canDelete = always, toForm, rowActions, renderForm,
}: Props<T>) {
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [filterValue, setFilterValue] = useState('')
  const [editing, setEditing] = useState<T | 'new' | null>(null)

  const query = useList<T>(endpoint, {
    ...scope, page,
    ...(search && { search }),
    ...(filter && filterValue && { [filter.name]: filterValue }),
  })

  const row = editing === 'new' ? null : editing
  const close = () => setEditing(null)
  const values = {
    ...formValues(fields, row as Record<string, unknown> | null),
    ...(row && toForm?.(row)),
  }

  const actions: Column<T> = {
    header: 'Actions',
    cell: (item) => (
      <div className="flex flex-wrap gap-2">
        {rowActions?.(item)}
        {canEdit(item) && <Button size="sm" variant="outline" onClick={() => setEditing(item)}>Edit</Button>}
        {canDelete(item) && (
          <ActionButton
            label="Delete" method="delete" url={`${endpoint}/${item.id}`} variant="ghost"
            title={`Delete this ${singular}?`} description="This cannot be undone. Records that are in use cannot be deleted."
          />
        )}
      </div>
    ),
  }

  return (
    <>
      <PageHeader title={title} description={description}>
        {canCreate && <Button onClick={() => setEditing('new')}><Plus aria-hidden /> Add {singular}</Button>}
      </PageHeader>

      <div className="mb-4 flex flex-wrap gap-3">
        <div className="relative w-full sm:w-80">
          <Search aria-hidden className="pointer-events-none absolute top-3 left-3 size-4 text-muted-foreground" />
          <Input
            type="search" aria-label={`Search ${title.toLowerCase()}`} placeholder={`Search ${title.toLowerCase()}`} className="pl-9"
            value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }}
          />
        </div>
        {filter && (
          <NativeSelect aria-label={filter.label} value={filterValue} onChange={(event) => { setFilterValue(event.target.value); setPage(1) }}>
            <NativeSelectOption value="">{filter.label}: all</NativeSelectOption>
            {filter.options.map(({ value, label }) => <NativeSelectOption key={value} value={value}>{label}</NativeSelectOption>)}
          </NativeSelect>
        )}
      </div>

      <QueryState query={query}>
        {({ data, meta }) => (
          <>
            <DataTable
              columns={[...columns, actions]} rows={data} rowKey={({ id }) => id}
              empty={search || filterValue ? 'Nothing matches. Try another search or filter.' : `No ${title.toLowerCase()} yet.`}
            />
            <Pagination meta={meta} onChange={setPage} />
          </>
        )}
      </QueryState>

      {editing && (
        <Modal title={`${row ? 'Edit' : 'Add'} ${singular}`} onClose={close}>
          {renderForm ? renderForm(row, close) : (
            <ResourceForm
              fields={fields} values={values} hidden={scope} onDone={close}
              method={row ? 'put' : 'post'} url={row ? `${endpoint}/${row.id}` : endpoint}
            />
          )}
        </Modal>
      )}
    </>
  )
}
