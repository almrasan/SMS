import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isAxiosError } from 'axios'
import { api, fetchCsrfCookie } from '@/lib/api'

export interface User {
  id: number
  name: string
  email: string
  roles: string[]
  permissions: string[]
}

export interface Credentials {
  email: string
  password: string
}

const userKey = ['auth', 'me']

export function useUser() {
  return useQuery({
    queryKey: userKey,
    queryFn: async (): Promise<User | null> => {
      try {
        return (await api.get<{ data: User }>('/auth/me')).data.data
      } catch (error) {
        if (isAxiosError(error) && [401, 403].includes(error.response?.status ?? 0)) return null
        throw error
      }
    },
    staleTime: 5 * 60 * 1000,
  })
}

export function useLogin() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: async (credentials: Credentials) => {
      await fetchCsrfCookie()
      return (await api.post<{ data: User }>('/auth/login', credentials)).data.data
    },
    onSuccess: (user) => client.setQueryData(userKey, user),
  })
}

export function useLogout() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => api.post('/auth/logout'),
    onSuccess: () => {
      // Drop the previous user's cached records along with the session.
      client.removeQueries({ predicate: (query) => query.queryKey[0] !== 'auth' })
      client.setQueryData(userKey, null)
    },
  })
}
