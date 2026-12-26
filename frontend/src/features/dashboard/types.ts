export interface Bar { label: string; value: number; max?: number }

/** Charts outside the user's role are left out by the API. */
export interface Charts {
  students_by_programme?: Bar[]
  applications_by_month?: { label: string; applications: number }[]
  teaching_semester?: string | null
  attendance?: Bar[]
  grades?: { label: string; students: number }[]
  results_progress?: Bar[]
  fullest_classes?: Bar[]
  /** Amounts are LKR with two decimals. */
  fees_by_month?: { label: string; invoiced: string; collected: string }[]
  recent_activity?: { id: number; action: string; user: string; created_at: string }[]
}
