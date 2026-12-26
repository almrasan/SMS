import axios from 'axios'

// Session cookies are HttpOnly; no auth token is ever stored in the browser.
export const api = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

export const fetchCsrfCookie = () => axios.get('/sanctum/csrf-cookie', { withCredentials: true })

export function errorMessage(error: unknown): string {
  if (axios.isAxiosError<{ message?: string }>(error)) {
    if (error.response?.status === 429) return 'Too many attempts. Please wait a minute and try again.'
    if (error.response && error.response.status < 500 && error.response.data?.message) {
      return error.response.data.message
    }
  }
  return 'Could not reach the server. Please try again.'
}

// 419 means the CSRF token expired, for example on a page left open overnight. Renew it and retry once.
api.interceptors.response.use(undefined, async (error: unknown) => {
  if (axios.isAxiosError(error) && error.response?.status === 419 && error.config && !error.config.headers.has('X-Csrf-Retry')) {
    await fetchCsrfCookie()
    error.config.headers.set('X-Csrf-Retry', '1')
    return api.request(error.config)
  }
  throw error
})

/** Laravel validation errors as { field: first message }. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!axios.isAxiosError<{ errors?: Record<string, string[]> }>(error)) return {}
  return Object.fromEntries(
    Object.entries(error.response?.data?.errors ?? {}).map(([field, messages]) => [field, messages[0]]),
  )
}
