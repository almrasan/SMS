import { useFieldArray, useForm } from 'react-hook-form'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useAction } from '@/hooks/useApi'
import type { GradeScale } from '../types'

const blank = { grade: '', min_percent: '', grade_point: '' }

export function GradeScaleForm({ scale, onDone }: { scale: GradeScale | null; onDone: () => void }) {
  const save = useAction()
  const { control, register, handleSubmit } = useForm({
    defaultValues: {
      name: scale?.name ?? '',
      bands: scale?.bands.map(({ grade, min_percent, grade_point }) => ({ grade, min_percent, grade_point })) ?? [blank, { ...blank, grade: 'F', min_percent: '0', grade_point: '0' }],
    },
  })
  const { fields, append, remove } = useFieldArray({ control, name: 'bands' })

  return (
    <form
      className="grid gap-3"
      onSubmit={handleSubmit((data) => save.mutate({
        method: scale ? 'put' : 'post', url: scale ? `/admin/grade-scales/${scale.id}` : '/admin/grade-scales', data,
      }, { onSuccess: onDone }))}
    >
      <Label htmlFor="scale-name">Name</Label>
      <Input id="scale-name" required {...register('name')} />
      <div className="grid grid-cols-[1fr_1fr_1fr_auto] items-center gap-2">
        <span className="font-medium">Grade</span><span className="font-medium">From %</span><span className="font-medium">Points</span><span />
        {fields.map((field, index) => (
          <div key={field.id} className="contents">
            <Input aria-label={`Grade ${index + 1}`} required maxLength={5} {...register(`bands.${index}.grade`)} />
            <Input aria-label={`Minimum percent ${index + 1}`} required type="number" min="0" max="100" step="0.01" {...register(`bands.${index}.min_percent`)} />
            <Input aria-label={`Grade point ${index + 1}`} required type="number" min="0" max="4" step="0.01" {...register(`bands.${index}.grade_point`)} />
            <Button type="button" size="sm" variant="ghost" aria-label={`Remove grade ${index + 1}`} onClick={() => remove(index)}>Remove</Button>
          </div>
        ))}
      </div>
      <Button type="button" variant="outline" className="justify-self-start" onClick={() => append(blank)}>Add grade</Button>
      <ErrorMessage error={save.error} />
      <Button type="submit" className="justify-self-end" disabled={save.isPending}>Save</Button>
    </form>
  )
}
