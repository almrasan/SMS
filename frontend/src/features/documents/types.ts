import type { Option } from '@/components/resource/types'

export interface StudentDocument {
  id: number
  type: string
  original_name: string
  size: number
  created_at: string
}

/** Same list as the API's StudentDocument model. */
export const documentTypes: Option[] = [
  { value: 'national-id', label: 'National ID' },
  { value: 'birth-certificate', label: 'Birth certificate' },
  { value: 'photo', label: 'Photo' },
  { value: 'education-certificate', label: 'Education certificate' },
  { value: 'other', label: 'Other' },
]
