import type { LucideIcon } from 'lucide-react'
import type { ReactNode } from 'react'

export interface PortalPage {
  /** Relative to the portal; empty for its home page. */
  path: string
  element: ReactNode
  /** Pages without a label are not in the menu. */
  label?: string
  /** Menu heading. */
  group?: string
  icon?: LucideIcon
  /** Any one of these opens the page; without it, everyone in the portal can. */
  permissions?: string[]
}
