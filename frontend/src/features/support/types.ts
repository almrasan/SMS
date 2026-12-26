import type { Option } from '@/components/resource/types'

export interface TicketRow {
  id: number
  subject: string
  category: string
  status: string
  updated_at: string
}

export interface AdminTicketRow extends TicketRow { user: { name: string; email: string } }

export interface Ticket {
  id: number
  subject: string
  category: string
  status: string
  requester: { name: string; email: string }
  messages: { id: number; body: string; author: string; from_requester: boolean; created_at: string }[]
}

/** Same lists as the API's SupportTicket model. */
export const categories: Option[] = [
  { value: 'account', label: 'Account and login' },
  { value: 'registration', label: 'Registration' },
  { value: 'classes', label: 'Classes and attendance' },
  { value: 'results', label: 'Results' },
  { value: 'other', label: 'Other' },
]
export const statuses: Option[] = [
  { value: 'open', label: 'Open' },
  { value: 'in-progress', label: 'In progress' },
  { value: 'closed', label: 'Closed' },
]

export const categoryLabel = (category: string) => categories.find(({ value }) => value === category)?.label ?? category
export const timeLabel = (value: string) => new Date(value).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })
