import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '@/lib/api'

export interface Page<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}

type Params = Record<string, string | number>

export function useList<T>(endpoint: string, params: Params = {}) {
  return useQuery({
    queryKey: ['list', endpoint, params],
    queryFn: async () => (await api.get<Page<T>>(endpoint, { params })).data,
    placeholderData: keepPreviousData,
  })
}

export function useRecord<T>(endpoint: string) {
  return useQuery({
    queryKey: ['record', endpoint],
    queryFn: async () => (await api.get<{ data: T }>(endpoint)).data.data,
  })
}

interface Action {
  method: 'post' | 'put' | 'delete'
  url: string
  data?: unknown
}

/** Any write. Afterwards all cached records reload, because modules depend on each other. */
export function useAction<T = unknown>() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: async (action: Action) => (await api.request<{ data: T }>(action)).data?.data,
    onSuccess: () => client.invalidateQueries({ predicate: ({ queryKey }) => queryKey[0] !== 'auth' }),
  })
}
