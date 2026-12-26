import { Link } from 'react-router'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'

export function StatCard({ label, value, to }: { label: string; value: string | number; to?: string }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{to ? <Link to={to} className="underline-offset-4 hover:underline">{label}</Link> : label}</CardTitle>
      </CardHeader>
      <CardContent className="text-3xl font-semibold tabular-nums">{value}</CardContent>
    </Card>
  )
}
