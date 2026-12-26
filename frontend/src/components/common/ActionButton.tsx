import { useState, type ComponentProps } from 'react'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { useAction } from '@/hooks/useApi'
import { ErrorMessage } from './ErrorMessage'
import { Modal } from './Modal'

interface Props {
  label: string
  title: string
  description: string
  method?: 'post' | 'put' | 'delete'
  url: string
  data?: Record<string, unknown>
  /** Ask for a written reason and send it with the request. */
  withReason?: boolean
  variant?: ComponentProps<typeof Button>['variant']
}

/** A button that asks for confirmation before calling the API. */
export function ActionButton({ label, title, description, method = 'post', url, data, withReason, variant = 'outline' }: Props) {
  const [open, setOpen] = useState(false)
  const [reason, setReason] = useState('')
  const action = useAction()
  const close = () => {
    setOpen(false)
    setReason('')
    action.reset()
  }

  return (
    <>
      <Button size="sm" variant={variant} onClick={() => setOpen(true)}>{label}</Button>
      {open && (
        <Modal title={title} onClose={close}>
          <p className="text-muted-foreground">{description}</p>
          {withReason && (
            <div className="grid gap-2">
              <Label htmlFor="action-reason">Reason</Label>
              <Textarea id="action-reason" value={reason} maxLength={1000} onChange={(event) => setReason(event.target.value)} />
            </div>
          )}
          <ErrorMessage error={action.error} />
          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={close}>Cancel</Button>
            <Button
              variant={method === 'delete' ? 'destructive' : 'default'}
              disabled={action.isPending || (withReason && !reason.trim())}
              onClick={() => action.mutate({ method, url, data: withReason ? { ...data, reason } : data }, { onSuccess: close })}
            >
              {action.isPending ? 'Working…' : label}
            </Button>
          </div>
        </Modal>
      )}
    </>
  )
}
