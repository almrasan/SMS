import { ErrorMessage } from '@/components/common/ErrorMessage'
import type { OptionSource } from '@/components/resource/types'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { departmentOptions, programmeOptions, semesterLabel, semesterOptions, subjectOptions, yearOptions } from '@/features/academics/options'
import type { ClassSection } from '@/features/classes/types'
import { useList } from '@/hooks/useApi'
import type { FilterName, Filters } from '../types'

const classOptions: OptionSource = {
  endpoint: '/admin/class-sections',
  label: (row: ClassSection) => `${row.subject.code} (${row.code}) – ${semesterLabel(row.semester)}`,
}

const config: Record<FilterName, { label: string; source?: OptionSource; values?: string[]; placeholder?: string }> = {
  programme_id: { label: 'Programme', source: programmeOptions },
  department_id: { label: 'Department', source: departmentOptions },
  subject_id: { label: 'Subject', source: subjectOptions },
  class_section_id: { label: 'Class', source: classOptions },
  student_number: { label: 'Student number', placeholder: 'All students' },
  academic_year_id: { label: 'Intake', source: yearOptions },
  semester_id: { label: 'Semester', source: semesterOptions },
  student_status: { label: 'Status', values: ['active', 'suspended', 'graduated', 'withdrawn'] },
  admission_status: { label: 'Status', values: ['pending', 'approved', 'rejected'] },
  ticket_status: { label: 'Status', values: ['open', 'in-progress', 'closed'] },
  account_status: { label: 'Status', values: ['active', 'inactive'] },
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
    const { label, source, values, placeholder } = config[name]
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
            {values.map((value) => <NativeSelectOption key={value} value={value}>{value[0].toUpperCase() + value.slice(1).replace('-', ' ')}</NativeSelectOption>)}
          </NativeSelect>
        ) : <Input id={control.id} type={placeholder ? 'search' : 'date'} placeholder={placeholder} value={control.value} onChange={(event) => control.onChange(event.target.value)} />}
      </div>
    )
  })
}
