import { useState } from 'react'
import { useParams } from 'react-router'
import { BackLink } from '@/components/common/BackLink'
import { ActionButton } from '@/components/common/ActionButton'
import { Modal } from '@/components/common/Modal'
import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { ResourceForm } from '@/components/resource/ResourceForm'
import { Button } from '@/components/ui/button'
import { semesterLabel } from '@/features/academics/options'
import { useRecord } from '@/hooks/useApi'
import { PaymentsTable } from '../components/PaymentsTable'
import { invoiceStatus, money, paymentMethods, type InvoiceDetail } from '../types'

export function InvoicePage() {
  const endpoint = `/admin/invoices/${useParams().id}`
  const query = useRecord<InvoiceDetail>(endpoint)
  const [paying, setPaying] = useState(false)

  return (
    <>
      <BackLink to="/admin/invoices">All invoices</BackLink>
      <QueryState query={query}>
        {(invoice) => {
          const details = {
            Student: `${invoice.student.user.name} (${invoice.student.student_number})`, Semester: semesterLabel(invoice.semester), 'Due date': invoice.due_on,
            Amount: money(invoice.amount), Paid: money(invoice.paid_amount), Balance: money(invoice.balance),
          }
          return (
            <>
              <PageHeader title={`${invoice.invoice_number} – ${invoice.description}`}>
                <StatusBadge status={invoiceStatus(invoice)} />
              </PageHeader>
              <dl className="mb-6 grid gap-4 rounded-xl border bg-card p-4 shadow-xs sm:p-5 sm:grid-cols-2 lg:grid-cols-3">
                {Object.entries(details).map(([label, value]) => (
                  <div key={label}><dt className="text-sm text-muted-foreground">{label}</dt><dd className="font-medium">{value}</dd></div>
                ))}
              </dl>
              {invoice.cancel_reason && <p className="mb-6 text-sm"><strong>Cancelled:</strong> {invoice.cancel_reason}</p>}
              <div className="mb-3 flex flex-wrap items-center gap-2">
                <h2 className="mr-auto text-lg font-semibold">Payments</h2>
                {['unpaid', 'partial'].includes(invoice.status) && <Button onClick={() => setPaying(true)}>Record payment</Button>}
                {invoice.status === 'unpaid' && (
                  <ActionButton label="Cancel invoice" withReason url={`${endpoint}/cancel`} title={`Cancel ${invoice.invoice_number}?`} description="The student no longer owes it. The invoice and reason are kept on record." />
                )}
              </div>
              <PaymentsTable
                payments={invoice.payments} endpoint="/admin/payments"
                actions={(payment) => !payment.reversed_at && (
                  <ActionButton label="Reverse" variant="ghost" withReason url={`/admin/payments/${payment.id}/reverse`} title={`Reverse ${payment.receipt_number}?`} description={`${money(payment.amount)} is added back to the balance. The payment and reason are kept on record.`} />
                )}
              />
              {paying && (
                <Modal title="Record payment" onClose={() => setPaying(false)}>
                  <ResourceForm
                    method="post" url={`${endpoint}/payments`} submitLabel="Record payment" onDone={() => setPaying(false)}
                    values={{ amount: invoice.balance, method: 'cash', reference: '', paid_on: '' }}
                    fields={[
                      { name: 'amount', label: 'Amount (LKR), part payments are allowed', type: 'number', step: '0.01' },
                      { name: 'paid_on', label: 'Payment date', type: 'date' },
                      { name: 'method', label: 'Method', type: 'select', options: paymentMethods },
                      { name: 'reference', label: 'Reference, needed unless cash', required: false },
                    ]}
                  />
                </Modal>
              )}
            </>
          )
        }}
      </QueryState>
    </>
  )
}
