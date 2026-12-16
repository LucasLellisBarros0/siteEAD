export class ApiError extends Error {
  constructor(
    public status: number,
    public errors: Record<string, string> = {},
    message = 'Erro na requisição',
  ) {
    super(message)
  }
}

const TOKEN_KEY = 'univag.token'
export const tokenStore = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (t: string) => localStorage.setItem(TOKEN_KEY, t),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

/** Chamado quando a API responde 401 numa rota autenticada (sessão expirada ou usuário desativado). */
let onUnauthorized: () => void = () => {}
export const setUnauthorizedHandler = (fn: () => void) => (onUnauthorized = fn)

export async function api<T = unknown>(path: string, init: RequestInit = {}): Promise<T> {
  const token = tokenStore.get()
  const isForm = init.body instanceof FormData
  const res = await fetch(path, {
    ...init,
    headers: {
      Accept: 'application/json',
      ...(init.body && !isForm ? { 'Content-Type': 'application/json' } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...init.headers,
    },
  })
  if (!res.ok) {
    let errors: Record<string, string> = {}
    let message = ''
    try {
      const body = (await res.json()) as { errors?: Record<string, string>; error?: string }
      errors = body.errors ?? {}
      message = body.error ?? ''
    } catch {
      /* corpo vazio (404, 429…) */
    }
    if (res.status === 401 && token && !path.startsWith('/api/auth/login')) onUnauthorized()
    throw new ApiError(res.status, errors, message || Object.values(errors)[0] || `HTTP ${res.status}`)
  }
  return (res.status === 204 ? undefined : await res.json()) as T
}

const json = (method: string) => <T>(path: string, body?: unknown) =>
  api<T>(path, { method, body: body === undefined ? undefined : JSON.stringify(body) })

export const get = <T>(path: string) => api<T>(path)
export const post = json('POST')
export const put = json('PUT')
export const del = <T = void>(path: string) => api<T>(path, { method: 'DELETE' })

/** Baixa um arquivo que exige o token (um link simples não enviaria o cabeçalho Authorization). */
export async function download(path: string, fallbackName: string) {
  const token = tokenStore.get()
  const res = await fetch(path, { headers: token ? { Authorization: `Bearer ${token}` } : {} })
  if (!res.ok) {
    if (res.status === 401 && token) onUnauthorized()
    throw new ApiError(res.status)
  }
  const name = /filename="?([^";]+)"?/.exec(res.headers.get('Content-Disposition') ?? '')?.[1] ?? fallbackName
  const url = URL.createObjectURL(await res.blob())
  const a = document.createElement('a')
  a.href = url
  a.download = name
  a.click()
  URL.revokeObjectURL(url)
}

export interface UploadResult {
  path: string
  filename: string
  url: string
}

/** Envia um arquivo para uma pasta conhecida; o caminho devolvido vai depois no JSON do recurso. */
export function upload(file: File, folder: string, kind: 'image' | 'pdf' = 'image') {
  const form = new FormData()
  form.append('file', file)
  form.append('folder', folder)
  form.append('kind', kind)
  return api<UploadResult>('/api/admin/uploads', { method: 'POST', body: form })
}
