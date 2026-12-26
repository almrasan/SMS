import { ErrorMessage } from '@/components/common/ErrorMessage'
import type { OptionSource } from '@/components/resource/types'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { programmeOptions, semesterOptions, yearOptions } from '@/features/academics/options'
import { useList } from '@/hooks/useApi'
import type { FilterName, Filters } from '../types'

const config: Record<FilterName, { label: string; source?: OptionSource; values?: string[] }> = {
  programme_id: { label: 'Programme', source: programmeOptions },
  academic_year_id: { label: 'Intake', source: yearOptions },
  semester_id: { label: 'Semester', source: semesterOptions },
  student_status: { label: 'Status', values: ['active', 'suspended', 'graduated', 'withdrawn'] },
  admission_status: { label: 'Status', values: ['pending', 'approved', 'rejected'] },
  from: { label: 'From' },
  to: { label: 'To' },
}

interface ControlProps {
  id: string
  value: string
  onChange: (value: string) => void
}

function SourceSelect({ source, id, value, onChange }: ControlProps & { source: OptionSource }) {
  const { data, error } = useList<{ id: number }>(source.endpoint, { per_page: 500 })
  return (
    <>
      <NativeSelect id={id} value={value} onChange={(event) => onChange(event.target.value)}>
        <NativeSelectOption value="">All</NativeSelectOption>
        {data?.data.map((row) => <NativeSelectOption key={row.id} value={row.id}>{source.label(row)}</NativeSelectOption>)}
      </NativeSelect>
      <ErrorMessage error={error} />
    </>
  )
}

interface Props {
  names: FilterName[]
  filters: Filters
  onChange: (filters: Filters) => void
}

export function ReportFilters({ names, filters, onChange }: Props) {
  return names.map((name) => {
    const { label, source, values } = config[name]
    const control: ControlProps = {
      id: `filter-${name}`,
      value: filters[name] ?? '',
      onChange: (value) => onChange({ ...filters, [name]: value }),
    }
    return (
      <div key={name} className="grid content-start gap-2">
        <Label htmlFor={control.id}>{label}</Label>
        {source ? <SourceSelect source={source} {...control} /> : values ? (
          <NativeSelect id={control.id} value={control.value} onChange={(event) => control.onChange(event.target.value)}>
            <NativeSelectOption value="">All</NativeSelectOption>
            {values.map((value) => <NativeSelectOption key={value} value={value}>{value}</NativeSelectOption>)}
          </NativeSelect>
        ) : <Input id={control.id} type="date" value={control.value} onChange={(event) => control.onChange(event.target.value)} />}
      </div>
    )
  })
}
