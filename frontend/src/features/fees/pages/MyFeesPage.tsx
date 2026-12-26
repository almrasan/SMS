import { PageHeader } from '@/components/common/PageHeader'
import { QueryState } from '@/components/common/QueryState'
import { StatusBadge } from '@/components/common/StatusBadge'
import { semesterLabel } from '@/features/academics/options'
import { useRecord } from '@/hooks/useApi'
import { PaymentsTable } from '../components/PaymentsTable'
import { invoiceStatus, money, type Invoice, type Payment } from '../types'

export function MyFeesPage() {
  const query = useRecord<{ balance: string; invoices: (Invoice & { payments: Payment[] })[] }>('/student/fees')
  return (
    <>
      <PageHeader title="Fees" description="Your invoices and payments. Ask the finance office if something looks wrong." />
      <QueryState query={query}>
        {({ balance, invoices }) => (
          <>
            <p className="mb-6">Total to pay: <strong className="text-xl tabular-nums">{money(balance)}</strong></p>
            {invoices.length === 0 && <p className="text-sm text-muted-foreground">You have no invoices.</p>}
            <ul className="grid gap-4">
              {invoices.map((invoice) => (
                <li key={invoice.id} className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 shadow-xs sm:p-5">
                  <div>
                    <div className="flex flex-wrap items-center gap-2"><h2 className="font-semibold">{invoice.description}</h2><StatusBadge status={invoiceStatus(invoice)} /></div>
                    <p className="text-sm text-muted-foreground">{invoice.invoice_number} · {semesterLabel(invoice.semester)} · Due {invoice.due_on}</p>
                  </div>
                  <p className="text-sm">Amount {money(invoice.amount)} · Paid {money(invoice.paid_amount)} · <strong>Balance {money(invoice.balance)}</strong></p>
                  {invoice.cancel_reason && <p className="text-sm">Cancelled: {invoice.cancel_reason}</p>}
                  {invoice.payments.length > 0 && <PaymentsTable payments={invoice.payments} endpoint="/student/payments" />}
                </li>
              ))}
            </ul>
          </>
        )}
      </QueryState>
    </>
  )
}
