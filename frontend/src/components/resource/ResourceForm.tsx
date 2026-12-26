import { useQueries } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { useAction, type Page } from '@/hooks/useApi'
import { api, fieldErrors } from '@/lib/api'
import { FieldInput } from './FieldInput'
import type { Field, FormValues, Option, OptionSource } from './types'

interface Props {
  fields: Field[]
  values: FormValues
  method: 'post' | 'put'
  url: string
  /** Values sent with every save but not shown. */
  hidden?: Record<string, unknown>
  submitLabel?: string
  onDone: () => void
}

/** Loads select options first, so saved values are selected when the form appears. */
export function ResourceForm(props: Props) {
  const sources = props.fields.filter((field) => field.options && !Array.isArray(field.options))
  const results = useQueries({
    queries: sources.map(({ options }) => {
      const { endpoint } = options as OptionSource
      return {
        queryKey: ['list', endpoint, { per_page: 500 }],
        queryFn: async () => (await api.get<Page<{ id: number }>>(endpoint, { params: { per_page: 500 } })).data,
      }
    }),
  })

  const failed = results.find(({ error, data }) => error && !data)
  if (failed) return <ErrorMessage error={failed.error} />
  if (results.some(({ data }) => !data)) return <p role="status">Loading…</p>

  const options: Record<string, Option[]> = {}
  for (const field of props.fields) if (Array.isArray(field.options)) options[field.name] = field.options
  sources.forEach((field, index) => {
    const { label } = field.options as OptionSource
    options[field.name] = results[index].data!.data.map((row) => ({ value: String(row.id), label: label(row) }))
  })

  return <LoadedForm {...props} options={options} />
}

function LoadedForm({ fields, values, method, url, hidden, submitLabel = 'Save', onDone, options }: Props & { options: Record<string, Option[]> }) {
  const { register, handleSubmit } = useForm<FormValues>({ defaultValues: values })
  const save = useAction()
  const errors = fieldErrors(save.error)
  const shown = fields.some(({ name }) => errors[name])

  return (
    <form
      className="grid gap-4"
      onSubmit={handleSubmit((data) => save.mutate({ method, url, data: { ...data, ...hidden } }, { onSuccess: onDone }))}
    >
      {fields.map((field) => (
        <FieldInput key={field.name} field={field} options={options[field.name] ?? []} error={errors[field.name]} register={register} />
      ))}
      {!shown && <ErrorMessage error={save.error} />}
      <Button type="submit" className="justify-self-end" disabled={save.isPending}>{save.isPending ? 'Working…' : submitLabel}</Button>
    </form>
  )
}
