import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/client', async (orig) => {
  const real = await orig<typeof import('@/api/client')>()
  return { ...real, get: vi.fn(), post: vi.fn(), put: vi.fn(), del: vi.fn() }
})
import { ApiError, del, get, post, put, tokenStore } from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import CrudView from '@/views/admin/CrudView.vue'
import ForgotPasswordView from '@/views/admin/ForgotPasswordView.vue'
import LoginView from '@/views/admin/LoginView.vue'
import ResetPasswordView from '@/views/admin/ResetPasswordView.vue'

function makeRouter(resource = 'faqs') {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/admin', component: { template: '<div id="dash"/>' } },
      { path: '/admin/login', component: LoginView },
      { path: '/admin/faqs', component: CrudView, meta: { resource } },
    ],
  })
}

function memoryStorage() {
  const m = new Map<string, string>()
  return { getItem: (k: string) => m.get(k) ?? null, setItem: (k: string, v: string) => void m.set(k, v), removeItem: (k: string) => void m.delete(k), clear: () => m.clear() }
}

beforeEach(() => {
  vi.resetAllMocks()
  vi.stubGlobal('localStorage', memoryStorage())
  setActivePinia(createPinia())
  vi.spyOn(window, 'confirm').mockReturnValue(true)
})

describe('auth store', () => {
  it('login guarda token e usuário; logout limpa', async () => {
    vi.mocked(post).mockResolvedValue({ token: 'abc', user: { id: 1, username: 'ana', role: 'admin' } })
    const auth = useAuthStore()
    await auth.login('ana', 'x')
    expect(tokenStore.get()).toBe('abc')
    expect(auth.isAdmin).toBe(true)
    auth.logout()
    expect(tokenStore.get()).toBeNull()
    expect(auth.user).toBeNull()
  })

  it('restore falha e limpa o token quando /me recusa', async () => {
    tokenStore.set('velho')
    vi.mocked(get).mockRejectedValue(new ApiError(401))
    expect(await useAuthStore().restore()).toBe(false)
    expect(tokenStore.get()).toBeNull()
  })
})

describe('LoginView', () => {
  it('entra e redireciona ao painel; erro mostra mensagem genérica', async () => {
    const router = makeRouter()
    await router.push('/admin/login')
    await router.isReady()
    const w = mount(LoginView, { global: { plugins: [createPinia(), router] } })
    vi.mocked(post).mockRejectedValueOnce(new ApiError(401))
    await w.find('#u').setValue('ana')
    await w.find('#p').setValue('errada')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('[role=alert]').text()).toContain('inválidos')

    vi.mocked(post).mockResolvedValueOnce({ token: 't', user: { id: 1, username: 'ana', role: 'editor' } })
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(router.currentRoute.value.path).toBe('/admin')
  })
})

describe('CrudView (faqs)', () => {
  const rows = [{ id: 1, question: 'Como?', answer: 'Assim', category: 'geral', sortOrder: 0, active: true }]
  const cats = [{ slug: 'geral', name: 'Geral' }]
  async function setup() {
    vi.mocked(get).mockImplementation(async (url: string) => (url.includes('categories') ? cats : rows) as never)
    const router = makeRouter()
    await router.push('/admin/faqs')
    await router.isReady()
    const w = mount(CrudView, { global: { plugins: [createPinia(), router] } })
    await flushPromises()
    return w
  }

  /** Abre a engrenagem da primeira linha e clica no item do menu. */
  async function viaGear(w: Awaited<ReturnType<typeof setup>>, label: string) {
    await w.find('.mat-menu > button').trigger('click')
    await w.findAll('.mat-menu-pop button').find((b) => b.text() === label)!.trigger('click')
  }

  it('lista com a categoria pelo nome e alterna ativo', async () => {
    const w = await setup()
    expect(w.text()).toContain('Como?')
    expect(w.text()).toContain('Geral')
    await viaGear(w, 'Desativar')
    expect(post).toHaveBeenCalledWith('/api/admin/faqs/1/toggle', {})
  })

  it('cria: envia o formulário e mostra erros de validação do servidor', async () => {
    const w = await setup()
    await w.find('.adm-row .primary').trigger('click')
    await w.find('#f-question').setValue('Nova?')
    vi.mocked(post).mockRejectedValueOnce(new ApiError(422, { answer: 'O campo resposta é obrigatório.' }))
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('.err').text()).toContain('resposta')
    expect(vi.mocked(post).mock.calls[0][1]).toMatchObject({ question: 'Nova?', category: 'geral', active: true })

    await w.find('#f-answer').setValue('Porque sim')
    vi.mocked(post).mockResolvedValueOnce({})
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('.adm-modal').exists()).toBe(false)
    expect(w.find('.adm-flash').text()).toContain('Salvo')
  })

  it('edita via PUT e exclui com confirmação', async () => {
    const w = await setup()
    await viaGear(w, 'Editar')
    expect((w.find('#f-question').element as HTMLInputElement | HTMLTextAreaElement).value).toBe('Como?')
    vi.mocked(put).mockResolvedValueOnce({})
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(put).toHaveBeenCalledWith('/api/admin/faqs/1', expect.objectContaining({ id: 1, question: 'Como?' }))

    await viaGear(w, 'Excluir')
    expect(del).toHaveBeenCalledWith('/api/admin/faqs/1')
  })
})

describe('redefinição de senha', () => {
  it('esqueci a senha mostra a mesma confirmação e envia o e-mail', async () => {
    const router = makeRouter()
    const w = mount(ForgotPasswordView, { global: { plugins: [createPinia(), router] } })
    vi.mocked(post).mockResolvedValueOnce({ sent: true })
    await w.find('#e').setValue('ana@x.com')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(post).toHaveBeenCalledWith('/api/auth/forgot', { email: 'ana@x.com' })
    expect(w.find('[role=status]').text()).toContain('Se o e-mail estiver cadastrado')
  })

  it('redefinir valida localmente, envia o token da URL e volta ao login', async () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/admin/login', component: LoginView },
        { path: '/admin/redefinir-senha/:token', component: ResetPasswordView },
      ],
    })
    await router.push('/admin/redefinir-senha/abc123?email=ana%40x.com')
    await router.isReady()
    const w = mount(ResetPasswordView, { global: { plugins: [createPinia(), router] } })
    await w.find('#p').setValue('nova12345')
    await w.find('#c').setValue('diferente1')
    await w.find('form').trigger('submit')
    expect(w.find('[role=alert]').text()).toContain('não confere')
    expect(post).not.toHaveBeenCalled()

    vi.mocked(post).mockRejectedValueOnce(new ApiError(422))
    await w.find('#c').setValue('nova12345')
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('[role=alert]').text()).toContain('inválido ou expirado')

    vi.mocked(post).mockResolvedValueOnce({ reset: true })
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(post).toHaveBeenLastCalledWith('/api/auth/reset', { email: 'ana@x.com', token: 'abc123', password: 'nova12345', passwordConfirmation: 'nova12345' })
    expect(router.currentRoute.value.path).toBe('/admin/login')
    expect(router.currentRoute.value.query.reset).toBe('1')
  })
})
