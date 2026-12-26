import type { ReactNode } from 'react'
import { DataTable } from '@/components/common/DataTable'
import { DownloadButton } from '@/components/common/DownloadButton'
import { StatusBadge } from '@/components/common/StatusBadge'
import { money, optionLabel, paymentMethods, type Payment } from '../types'

interface Props {
  payments: Payment[]
  /** Receipts are at `{endpoint}/{id}/receipt`. */
  endpoint: string
  actions?: (payment: Payment) => ReactNode
}

export function PaymentsTable({ payments, endpoint, actions }: Props) {
  return (
    <DataTable
      rows={payments} rowKey={({ id }) => id} empty="No payments yet."
      columns={[
        { header: 'Receipt', cell: (row) => row.receipt_number },
        { header: 'Date', cell: (row) => row.paid_on },
        { header: 'Amount', cell: (row) => money(row.amount) },
        { header: 'Method', cell: (row) => [optionLabel(paymentMethods, row.method), row.reference].filter(Boolean).join(' · ') },
        {
          header: 'Status',
          cell: (row) => (
            <>
              <StatusBadge status={row.reversed_at ? 'reversed' : 'received'} />
              {row.reversal_reason && <p className="mt-1 text-xs whitespace-normal text-muted-foreground">{row.reversal_reason}</p>}
            </>
          ),
        },
        {
          header: 'Actions',
          cell: (row) => (
            <div className="flex flex-wrap items-center gap-2">
              <DownloadButton label="Receipt" url={`${endpoint}/${row.id}/receipt`} filename={`${row.receipt_number}.pdf`} />
              {actions?.(row)}
            </div>
          ),
        },
      ]}
    />
  )
}
