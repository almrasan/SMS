export interface Option {
  value: string
  label: string
}

/** Loads select options from another admin list. */
export interface OptionSource {
  endpoint: string
  label: (row: any) => string
}

export interface Field {
  name: string
  label: string
  type?: 'text' | 'email' | 'password' | 'number' | 'date' | 'time' | 'datetime-local' | 'textarea' | 'checkbox' | 'select' | 'multiselect'
  options?: Option[] | OptionSource
  required?: boolean
  step?: string
  defaultValue?: string | boolean | string[]
}

export type FormValues = Record<string, string | boolean | string[]>
