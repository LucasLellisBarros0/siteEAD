import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/client', async (orig) => {
  const real = await orig<typeof import('@/api/client')>()
  return { ...real, get: vi.fn(), post: vi.fn() }
})
import { ApiError, get, post } from '@/api/client'
import ContactView from '@/views/ContactView.vue'
import FaqView from '@/views/FaqView.vue'
import PageView from '@/views/PageView.vue'
import SmartLink from '@/components/SmartLink.vue'

const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: { template: '<div/>' } }] })
const mountView = (c: object, opts = {}) => mount(c, { global: { plugins: [createPinia(), router] }, ...opts })

beforeEach(() => vi.resetAllMocks())

describe('FaqView', () => {
  const faq = {
    categories: [{ slug: 'geral', name: 'Geral' }, { slug: 'other', name: 'Outros' }],
    faqs: [
      { id: 1, question: 'Como acesso o AVA?', answer: 'Pelo portal', category: 'geral' },
      { id: 2, question: 'Qual o prazo?', answer: 'Dez dias', category: 'other' },
    ],
  }

  it('filtra por categoria e pela busca (busca zera a aba)', async () => {
    vi.mocked(get).mockResolvedValue(faq)
    const w = mountView(FaqView)
    await flushPromises()
    expect(w.findAll('.faq-item')).toHaveLength(2)

    await w.findAll('.faq-cat-btn')[1].trigger('click')
    expect(w.findAll('.faq-item')).toHaveLength(1)
    expect(w.find('.faq-item').text()).toContain('Como acesso')

    await w.find('.faq-search').setValue('dez dias')
    expect(w.findAll('.faq-item')).toHaveLength(1)
    expect(w.find('.faq-item').text()).toContain('Qual o prazo')
    expect(w.find('.faq-cat-btn.is-active').text()).toBe('Todas as categorias')

    await w.find('.faq-search').setValue('inexistente')
    expect(w.find('.faq-none').text()).toContain('Nenhuma pergunta encontrada')
  })

  it('mostra aviso quando não há perguntas', async () => {
    vi.mocked(get).mockResolvedValue({ categories: [], faqs: [] })
    const w = mountView(FaqView)
    await flushPromises()
    expect(w.text()).toContain('Nenhuma pergunta cadastrada')
  })
})

describe('ContactView', () => {
  const contact = {
    form: { enabled: true, title: 'Fale conosco' }, tutoriaLabel: 'Tutoria', tutorTags: ['ADS'],
    cards: [
      {
        id: 1, title: 'Secretaria', hours: '8h às 18h', showTutors: false, phones: ['(65) 3688-6000'], whatsapps: [], emails: ['a@b.com'],
        mapsEmbed: null, image: null, localImage: null,
        sections: { hours: { label: '', icon: 'bi-clock-fill', color: '#111' }, phone: { label: '', icon: 'bi-telephone-fill', color: '#222' }, whatsapp: { label: '', icon: 'bi-whatsapp', color: '#333' }, email: { label: '', icon: 'bi-envelope-fill', color: '#444' }, address: { label: '', icon: 'bi-geo-alt-fill', color: '#555' } },
      },
      { id: 2, title: 'Tutoria', showTutors: true, phones: [], whatsapps: [], emails: [], mapsEmbed: null, image: null, localImage: null, sections: {} },
    ],
    tutors: [{ id: 9, name: 'Ana Souza', courses: ['ADS'], modalities: [], photo: null }],
  }

  it('abre e fecha o detalhe do card com links de telefone', async () => {
    vi.mocked(get).mockResolvedValue(contact)
    const w = mountView(ContactView)
    await flushPromises()
    expect(w.find('.contact-detail').exists()).toBe(false)

    await w.findAll('.contact-card')[0].trigger('click')
    expect(w.find('.contact-detail').text()).toContain('Secretaria')
    expect(w.find('a[href="tel:+556536886000"]').exists()).toBe(true)
    expect(w.find('a[href="mailto:a@b.com"]').exists()).toBe(true)

    await w.findAll('.contact-card')[0].trigger('click') // clicar de novo fecha
    expect(w.find('.contact-detail').exists()).toBe(false)
  })

  it('card de tutoria abre a lista de tutores', async () => {
    vi.mocked(get).mockResolvedValue(contact)
    const w = mountView(ContactView)
    await flushPromises()
    expect(w.find('#tutoria').exists()).toBe(false)
    await w.findAll('.contact-card')[1].trigger('click')
    expect(w.find('#tutoria').text()).toContain('Ana Souza')
    expect(w.find('.tutor-card__photo span').text()).toBe('AN')
  })

  it('envia o formulário, limpa os campos e trata erros da API', async () => {
    vi.mocked(get).mockResolvedValue(contact)
    vi.mocked(post).mockResolvedValueOnce({ sent: true })
    const w = mountView(ContactView)
    await flushPromises()

    await w.find('input[placeholder="Seu nome"]').setValue('Ana')
    await w.find('input[type="email"]').setValue('ana@x.com')
    await w.find('input[placeholder="Assunto da mensagem"]').setValue('Dúvida')
    await w.find('textarea').setValue('Olá')
    await w.find('form').trigger('submit')
    await flushPromises()

    expect(post).toHaveBeenCalledWith('/api/contact', expect.objectContaining({ name: 'Ana', email: 'ana@x.com', topic: 'Dúvida', message: 'Olá' }))
    expect(w.find('.contact-alert--success').exists()).toBe(true)
    expect((w.find('input[placeholder="Seu nome"]').element as HTMLInputElement).value).toBe('')

    vi.mocked(post).mockRejectedValueOnce(new ApiError(429))
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('.contact-alert--error').text()).toContain('Muitas mensagens')

    vi.mocked(post).mockRejectedValueOnce(new ApiError(422, { email: 'Informe um endereço de e-mail válido.' }, 'Informe um endereço de e-mail válido.'))
    await w.find('form').trigger('submit')
    await flushPromises()
    expect(w.find('.contact-alert--error').text()).toContain('e-mail válido')
  })
})

describe('PageView', () => {
  it('renderiza o conteúdo rico e mostra 404 para página inexistente', async () => {
    await router.push('/page/teste')
    router.currentRoute.value.params.slug = 'teste'
    vi.mocked(get).mockResolvedValueOnce({ slug: 'teste', title: 'T', showNav: true, showFooter: true, bgColor: '#ffffff', contentHtml: '<p class="x">oi</p>', intro: '', blocks: [] })
    const w = mountView(PageView)
    await flushPromises()
    expect(w.find('.page__rich-content .x').text()).toBe('oi')

    vi.mocked(get).mockRejectedValueOnce(new ApiError(404))
    const w2 = mountView(PageView)
    await flushPromises()
    expect(w2.text()).toContain('Página não encontrada')
  })
})

describe('SmartLink', () => {
  it('usa o roteador para caminhos internos e <a> para o resto', () => {
    const internal = mountView(SmartLink, { props: { href: '/manuals' }, slots: { default: 'x' } })
    expect(internal.find('a').attributes('href')).toBe('/manuals')
    const hash = mountView(SmartLink, { props: { href: '#cursos' }, slots: { default: 'x' } })
    expect(hash.find('a').attributes('href')).toBe('#cursos')
    const protoRelative = mountView(SmartLink, { props: { href: '//evil.com' }, slots: { default: 'x' } })
    expect(protoRelative.find('a').attributes('href')).toBe('//evil.com')
  })
})
