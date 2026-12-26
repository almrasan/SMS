import type { StoredFile } from '@/components/files/FileList'
import type { Option } from '@/components/resource/types'

export interface StudentDocument extends StoredFile { type: string }

/** Same list as the API's StudentDocument model. */
export const documentTypes: Option[] = [
  { value: 'national-id', label: 'National ID' },
  { value: 'birth-certificate', label: 'Birth certificate' },
  { value: 'photo', label: 'Photo' },
  { value: 'education-certificate', label: 'Education certificate' },
  { value: 'other', label: 'Other' },
]
