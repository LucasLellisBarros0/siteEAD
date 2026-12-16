import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { get, post, tokenStore } from '@/api/client'

export interface AuthUser {
  id: number
  username: string
  name: string | null
  email: string | null
  role: 'admin' | 'editor'
  avatar: string | null
  uiColor: string | null
  uiColor2: string | null
  uiGradDeg: number
  uiFont: string | null
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const isAdmin = computed(() => user.value?.role === 'admin')

  async function login(username: string, password: string) {
    const r = await post<{ token: string; user: AuthUser }>('/api/auth/login', { username, password })
    tokenStore.set(r.token)
    user.value = r.user
  }

  /** Restaura a sessão a partir do token salvo; devolve false se não houver ou tiver expirado. */
  async function restore() {
    if (user.value) return true
    if (!tokenStore.get()) return false
    try {
      user.value = await get<AuthUser>('/api/auth/me')
      return true
    } catch {
      logout()
      return false
    }
  }

  function logout() {
    tokenStore.clear()
    user.value = null
  }

  return { user, isAdmin, login, restore, logout }
})
