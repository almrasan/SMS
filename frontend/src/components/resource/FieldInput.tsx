import type { UseFormRegister } from 'react-hook-form'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Textarea } from '@/components/ui/textarea'
import type { Field, FormValues, Option } from './types'

interface Props {
  field: Field
  options: Option[]
  error?: string
  register: UseFormRegister<FormValues>
}

export function FieldInput({ field, options, error, register }: Props) {
  const { name, label, type = 'text', required = true, step } = field
  const id = `field-${name}`
  const common = { id, 'aria-invalid': !!error, 'aria-describedby': error ? `${id}-error` : undefined, ...register(name) }
  const message = error && <p id={`${id}-error`} className="text-sm text-destructive">{error}</p>

  if (type === 'checkbox') {
    return (
      <div>
        <label className="flex items-center gap-2 text-sm font-medium"><input type="checkbox" {...common} /> {label}</label>
        {message}
      </div>
    )
  }

  if (type === 'multiselect') {
    return (
      <fieldset className="grid gap-2">
        <legend className="mb-2 text-sm font-medium">{label}</legend>
        <div className="grid max-h-36 gap-1 overflow-y-auto rounded-lg border p-2">
          {options.map((option) => (
            <label key={option.value} className="flex items-center gap-2 text-sm">
              <input type="checkbox" value={option.value} {...register(name)} /> {option.label}
            </label>
          ))}
          {options.length === 0 && <span className="text-sm text-muted-foreground">No options yet.</span>}
        </div>
        {message}
      </fieldset>
    )
  }

  return (
    <div className="grid gap-2">
      <Label htmlFor={id}>{label}{!required && <span className="font-normal text-muted-foreground"> (optional)</span>}</Label>
      {type === 'select' ? (
        <NativeSelect className="w-full" required={required} {...common}>
          <NativeSelectOption value="">Choose…</NativeSelectOption>
          {options.map((option) => <NativeSelectOption key={option.value} value={option.value}>{option.label}</NativeSelectOption>)}
        </NativeSelect>
      ) : type === 'textarea' ? (
        <Textarea required={required} {...common} />
      ) : (
        <Input type={type} step={step} required={required} {...common} />
      )}
      {message}
    </div>
  )
}
