export interface GradeBand { grade: string; min_percent: string; grade_point: string }
export interface GradeScale { id: number; name: string; is_active: boolean; approved_at: string | null; bands: GradeBand[] }
