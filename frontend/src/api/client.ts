export class ApiError extends Error {
  constructor(
    public status: number,
    public errors: Record<string, string> = {},
    message = 'Erro na requisição',
  ) {
    super(message)
  }
}

export async function api<T = unknown>(path: string, init: RequestInit = {}): Promise<T> {
  const res = await fetch(path, {
    ...init,
    headers: { Accept: 'application/json', ...(init.body ? { 'Content-Type': 'application/json' } : {}), ...init.headers },
  })
  if (!res.ok) {
    let errors: Record<string, string> = {}
    try {
      errors = ((await res.json()) as { errors?: Record<string, string> }).errors ?? {}
    } catch {
      /* corpo vazio (404, 429…) */
    }
    throw new ApiError(res.status, errors, Object.values(errors)[0] ?? `HTTP ${res.status}`)
  }
  return (res.status === 204 ? undefined : await res.json()) as T
}

export const get = <T>(path: string) => api<T>(path)
export const post = <T>(path: string, body: unknown) => api<T>(path, { method: 'POST', body: JSON.stringify(body) })
