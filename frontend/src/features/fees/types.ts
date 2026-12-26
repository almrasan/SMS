import type { Named, Semester } from '@/features/academics/types'
import type { Option } from '@/components/resource/types'

export interface FeeStructure { id: number; name: string; category: string; amount: string; is_active: boolean; programme: Named | null }

export interface Payment {
  id: number
  receipt_number: string
  amount: string
  method: string
  reference: string | null
  paid_on: string
  reversed_at: string | null
  reversal_reason: string | null
}

export interface Invoice {
  id: number
  invoice_number: string
  description: string
  amount: string
  paid_amount: string
  balance: string
  status: string
  is_overdue: boolean
  due_on: string
  cancel_reason: string | null
  semester: Semester
}
export interface StaffInvoice extends Invoice { student: { student_number: string; user: { name: string } } }
export interface InvoiceDetail extends StaffInvoice { payments: Payment[] }

/** Same lists as the API's FeeStructure and Payment models. */
export const feeCategories: Option[] = [
  { value: 'registration', label: 'Registration' },
  { value: 'tuition', label: 'Tuition' },
  { value: 'examination', label: 'Examination' },
  { value: 'library', label: 'Library' },
  { value: 'other', label: 'Other' },
]
export const paymentMethods: Option[] = [
  { value: 'cash', label: 'Cash' },
  { value: 'bank-transfer', label: 'Bank transfer' },
  { value: 'card', label: 'Card' },
  { value: 'cheque', label: 'Cheque' },
]

export const optionLabel = (options: Option[], value: string) => options.find((option) => option.value === value)?.label ?? value
/** Display only; the API does all calculations. */
export const money = (amount: string | number) =>
  `LKR ${Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
export const invoiceStatus = ({ status, is_overdue }: Invoice) => (is_overdue ? 'overdue' : status === 'partial' ? 'part paid' : status)
