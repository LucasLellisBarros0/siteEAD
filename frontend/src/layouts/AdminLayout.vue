<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import '@/admin/admin.css'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const u = computed(() => auth.user)

// Modo escuro: escolha salva no navegador; sem escolha, segue o tema do sistema.
const THEME_KEY = 'adm-theme'
const stored = localStorage.getItem(THEME_KEY)
const dark = ref(stored ? stored === 'dark' : window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false)
function toggleTheme() {
  dark.value = !dark.value
  localStorage.setItem(THEME_KEY, dark.value ? 'dark' : 'light')
}

type Item = { label: string; to: string; exact?: boolean }
type Group = { label: string; items: Item[] }
type Module = { key: string; label: string; groups: Group[] }

const modules = computed<Module[]>(() => [
  {
    key: 'site',
    label: 'Site',
    groups: [
      { label: 'Home', items: [
        { label: 'Conteúdo da home', to: '/admin/site-content' },
        { label: 'Modalidades', to: '/admin/modalities' },
        { label: 'Notícias', to: '/admin/news' },
        { label: 'Guia do AVA', to: '/admin/ava-guide' },
      ] },
      { label: 'Atendimento', items: [
        { label: 'Cartões', to: '/admin/contact-cards' },
        { label: 'Tutores', to: '/admin/tutors' },
        { label: 'FAQ', to: '/admin/faqs' },
        { label: 'Categorias de FAQ', to: '/admin/faq-categories' },
      ] },
      { label: 'Banners', items: [{ label: 'Banners', to: '/admin/banners' }] },
      { label: 'Nivelamento', items: [{ label: 'Nivelamento', to: '/admin/nivelamento' }] },
      { label: 'Páginas', items: [{ label: 'Páginas', to: '/admin/pages' }] },
      { label: 'Sobre', items: [{ label: 'Sobre', to: '/admin/sobre' }] },
      { label: 'Calendário', items: [
        { label: 'Eventos', to: '/admin/calendar-events' },
        { label: 'Categorias', to: '/admin/calendar-categories' },
      ] },
      { label: 'Manuais', items: [
        { label: 'Manuais', to: '/admin/manuals' },
        { label: 'Vídeos', to: '/admin/manual-videos' },
        { label: 'Categorias', to: '/admin/manual-categories' },
      ] },
    ],
  },
  {
    key: 'materiais',
    label: 'Materiais',
    groups: [
      { label: 'Painel de produção', items: [{ label: 'Painel de produção', to: '/admin/materials', exact: true }] },
      { label: 'Conteúdos', items: [{ label: 'Conteúdos', to: '/admin/materials/contents' }] },
      { label: 'Disciplinas', items: [{ label: 'Disciplinas', to: '/admin/materials/disciplines' }] },
      { label: 'Relatórios', items: [{ label: 'Relatórios', to: '/admin/materials/reports' }] },
      { label: 'Cursos', items: [{ label: 'Cursos', to: '/admin/materials/courses' }] },
      { label: 'Status', items: [{ label: 'Status', to: '/admin/materials/statuses' }] },
      { label: 'Autores e equipe', items: [{ label: 'Autores e equipe', to: '/admin/materials/people' }] },
    ],
  },
  {
    key: 'ava',
    label: 'Montagem AVA',
    groups: [
      { label: 'Painel', items: [{ label: 'Painel', to: '/admin/ava', exact: true }] },
      { label: 'Ofertas', items: [{ label: 'Ofertas', to: '/admin/ava/offerings' }] },
      { label: 'Aulas gravadas', items: [{ label: 'Aulas gravadas', to: '/admin/ava/recorded' }] },
      { label: 'Relatórios', items: [{ label: 'Relatórios', to: '/admin/ava/reports' }] },
      { label: 'Controle por curso', items: [{ label: 'Controle por curso', to: '/admin/ava/controls' }] },
      { label: 'Calendário e formatos', items: [
        { label: 'Início das aulas', to: '/admin/ava/term-dates' },
        { label: 'Formato de oferta', to: '/admin/ava/offer-formats' },
      ] },
      { label: 'Cadastros', items: [
        { label: 'Períodos', to: '/admin/ava/terms' },
        { label: 'Cursos', to: '/admin/ava/courses' },
        { label: 'Listas de opções', to: '/admin/ava/options' },
      ] },
    ],
  },
  {
    key: 'zoom',
    label: 'Zoom',
    groups: [
      { label: 'Reuniões', items: [{ label: 'Reuniões', to: '/admin/zoom', exact: true }] },
      { label: 'Criar em lote', items: [{ label: 'Criar em lote', to: '/admin/zoom/bulk' }] },
    ],
  },
  {
    key: 'conta',
    label: 'Conta',
    groups: [
      { label: 'Meu perfil', items: [{ label: 'Meu perfil', to: '/admin/profile' }] },
      ...(auth.isAdmin
        ? [
            { label: 'Usuários', items: [{ label: 'Usuários', to: '/admin/users' }] },
            { label: 'Código personalizado', items: [{ label: 'Código personalizado', to: '/admin/custom-code' }] },
            { label: 'Logs', items: [{ label: 'Logs', to: '/admin/logs' }] },
            { label: 'Backup', items: [{ label: 'Backup', to: '/admin/backup' }] },
          ]
        : []),
    ],
  },
])

// Accordion: abre o módulo e o grupo da rota atual; o usuário pode abrir/fechar à vontade.
const open = ref(new Set<string>())
const isOpen = (k: string) => open.value.has(k)
function toggle(k: string) {
  const s = new Set(open.value)
  s.has(k) ? s.delete(k) : s.add(k)
  open.value = s
}
function openForRoute(path: string) {
  const s = new Set(open.value)
  for (const m of modules.value)
    for (const g of m.groups)
      if (g.items.some((i) => (i.exact ? path === i.to : path === i.to || path.startsWith(i.to + '/')))) {
        s.add(m.key)
        s.add(m.key + g.label)
      }
  open.value = s
}
watch(() => route.path, openForRoute, { immediate: true })

function logout() {
  auth.logout()
  router.replace('/admin/login')
}
</script>

<template>
  <div class="adm" :class="{ dark }">
    <nav class="adm-side">
      <div class="adm-brand">UNIVAG EAD · Admin</div>
      <RouterLink to="/admin" exact-active-class="router-link-active">Painel</RouterLink>

      <template v-for="m in modules" :key="m.key">
        <button class="adm-acc adm-acc-top" :class="{ open: isOpen(m.key) }" :aria-expanded="isOpen(m.key)" @click="toggle(m.key)">
          <span>{{ m.label }}</span><i class="adm-chev" />
        </button>
        <div v-show="isOpen(m.key)" class="adm-acc-body">
          <template v-for="g in m.groups" :key="g.label">
            <RouterLink v-if="g.items.length === 1" :to="g.items[0].to" :exact-active-class="g.items[0].exact ? 'router-link-active' : ''">{{ g.label }}</RouterLink>
            <template v-else>
              <button class="adm-acc adm-acc-sub" :class="{ open: isOpen(m.key + g.label) }" :aria-expanded="isOpen(m.key + g.label)" @click="toggle(m.key + g.label)">
                <span>{{ g.label }}</span><i class="adm-chev" />
              </button>
              <div v-show="isOpen(m.key + g.label)" class="adm-acc-sub-body">
                <RouterLink v-for="i in g.items" :key="i.to" :to="i.to" :exact-active-class="i.exact ? 'router-link-active' : ''">{{ i.label }}</RouterLink>
              </div>
            </template>
          </template>
        </div>
      </template>
    </nav>
    <div class="adm-main">
      <header class="adm-top">
        <a href="/" target="_blank" rel="noopener">Ver site ↗</a>
        <div class="who">
          <button class="adm-btn adm-theme" :title="dark ? 'Modo claro' : 'Modo escuro'" :aria-label="dark ? 'Ativar modo claro' : 'Ativar modo escuro'" :aria-pressed="dark" @click="toggleTheme">
            <svg v-if="dark" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" /></svg>
            <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" /></svg>
          </button>
          <img v-if="u?.avatar" :src="u.avatar" alt="" />
          <span v-else class="adm-ava">{{ (u?.username ?? '?').slice(0, 2).toUpperCase() }}</span>
          <span>{{ u?.name || u?.username }}</span>
          <button class="adm-btn" @click="logout">Sair</button>
        </div>
      </header>
      <main class="adm-body" :class="{ wide: route.meta.wide }"><RouterView /></main>
    </div>
  </div>
</template>
