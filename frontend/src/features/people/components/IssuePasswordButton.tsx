import { useState } from 'react'
import { ErrorMessage } from '@/components/common/ErrorMessage'
import { Modal } from '@/components/common/Modal'
import { Button } from '@/components/ui/button'
import { useAction } from '@/hooks/useApi'
import type { UserRow } from '../types'

export function IssuePasswordButton({ user }: { user: UserRow }) {
  const [open, setOpen] = useState(false)
  const issue = useAction<{ password: string }>()
  const close = () => {
    setOpen(false)
    issue.reset()
  }

  return (
    <>
      <Button size="sm" variant="outline" onClick={() => setOpen(true)}>Issue password</Button>
      {open && (
        <Modal title={`Issue a password for ${user.name}`} onClose={close}>
          {issue.data ? (
            <>
              <p>Give this password to the user privately. It is shown only once, and they should change it from their Account page.</p>
              <code className="rounded-lg border p-3 text-center text-lg select-all">{issue.data.password}</code>
              <Button className="justify-self-end" onClick={close}>Done</Button>
            </>
          ) : (
            <>
              <p className="text-muted-foreground">Their current password will stop working.</p>
              <ErrorMessage error={issue.error} />
              <Button
                className="justify-self-end" disabled={issue.isPending}
                onClick={() => issue.mutate({ method: 'post', url: `/admin/users/${user.id}/reset-password` })}
              >
                Create new password
              </Button>
            </>
          )}
        </Modal>
      )}
    </>
  )
}
