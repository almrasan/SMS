import axios from 'axios'
import { api } from './api'

/** Fetches a file with the session cookie and saves it. */
export async function download(url: string, params: Record<string, string>, filename: string) {
  try {
    const { data } = await api.get<Blob>(url, { params, responseType: 'blob' })
    const href = URL.createObjectURL(data)
    const link = document.createElement('a')
    link.href = href
    link.download = filename
    link.click()
    setTimeout(() => URL.revokeObjectURL(href), 10_000)
  } catch (error) {
    // Error bodies also arrive as a blob; turn them back into JSON so the message can be shown.
    if (axios.isAxiosError(error) && error.response?.data instanceof Blob) {
      error.response.data = JSON.parse(await error.response.data.text().catch(() => '{}') || '{}')
    }
    throw error
  }
}
