<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, del, get, post, put, api } from '@/api/client'
import { loadStatusColors, statusStyle, type MatContent, type MatMeta } from '@/admin/materials'
import { useTitle } from '@/composables/page'

useTitle('Conteúdos · Materiais · Admin')
const route = useRoute()
const router = useRouter()

const meta = ref<MatMeta>({ statuses: [], itemTypes: [], phases: [] })
const statusNames = computed(() => meta.value.statuses.map((s) => s.name))
const courses = ref<{ id: number; name: string }[]>([])
const disciplines = ref<{ id: number; courseId: number; name: string }[]>([])
const people = ref<{ id: number; name: string }[]>([])
const rows = ref<MatContent[]>([])
const total = ref(0)
const loading = ref(false)
const menu = ref<number | null>(null)
const flash = ref<{ text: string; error?: boolean } | null>(null)

const q = (k: string) => String(route.query[k] ?? '')
const filter = reactive({ courseId: q('courseId'), disciplineId: q('disciplineId'), phase: q('phase'), status: q('status'), q: q('q'), page: Number(q('page')) || 1 })
const pageSize = 50
const pages = computed(() => Math.max(1, Math.ceil(total.value / pageSize)))
const discOptions = computed(() => disciplines.value.filter((d) => !filter.courseId || String(d.courseId) === filter.courseId))

// Peças exibidas: as 8 padrão + as extras (ex.: Estudo de caso) quando houver na página.
const BASE = ['Apresentação', 'Conteúdo do Livro', 'Desafio', 'Dica do Professor', 'Exercícios', 'Infográfico', 'Na Prática', 'Saiba Mais']
const cols = computed(() => [...BASE, ...meta.value.itemTypes.filter((t) => !BASE.includes(t) && rows.value.some((r) => r.items.some((i) => i.type === t)))])
const itemOf = (r: MatContent, t: string) => r.items.find((i) => i.type === t)?.status ?? ''

/** Iniciais do nome e sobrenome (primeira e última palavra); sem nome, '?'. */
function initials(name: string | null) {
  const w = (name ?? '').trim().split(/\s+/).filter(Boolean)
  if (!w.length) return '?'
  return (w.length === 1 ? w[0].slice(0, 2) : w[0][0] + w[w.length - 1][0]).toUpperCase()
}

function notify(text: string, error = false) { flash.value = { text, error } }

async function load() {
  loading.value = true
  const p = new URLSearchParams({ page: String(filter.page), pageSize: String(pageSize) })
  for (const k of ['courseId', 'disciplineId', 'phase', 'status', 'q'] as const) if (filter[k]) p.set(k, filter[k])
  try {
    const r = await get<{ total: number; data: MatContent[] }>(`/api/admin/materials/contents?${p}`)
    rows.value = r.data; total.value = r.total
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true) } finally { loading.value = false }
}

function apply() {
  const query: Record<string, string> = {}
  for (const k of ['courseId', 'disciplineId', 'phase', 'status', 'q'] as const) if (filter[k]) query[k] = filter[k]
  if (filter.page > 1) query.page = String(filter.page)
  router.replace({ query })
}
watch(() => route.query, () => { Object.assign(filter, { courseId: q('courseId'), disciplineId: q('disciplineId'), phase: q('phase'), status: q('status'), q: q('q'), page: Number(q('page')) || 1 }); load() })
const refilter = () => { filter.page = 1; apply() }
const goto = (n: number) => { filter.page = n; apply() }

onMounted(async () => {
  const [m, c, d, p] = await Promise.all([
    get<MatMeta>('/api/admin/materials/meta'), get<typeof courses.value>('/api/admin/materials/courses'),
    get<typeof disciplines.value>('/api/admin/materials/disciplines'), get<typeof people.value>('/api/admin/materials/people'),
  ])
  await loadStatusColors()
  meta.value = m; courses.value = c; disciplines.value = d; people.value = p
  await load()
})

async function setItem(r: MatContent, type: string, status: string) {
  try {
    const u = await api<MatContent>(`/api/admin/materials/contents/${r.id}/item`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ type, status }) })
    Object.assign(r, u)
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao salvar.', true); await load() }
}

// ---- formulário completo ----
const editing = ref<boolean>(false)
const form = reactive<Record<string, any>>({ items: {} })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function openForm(r?: MatContent) {
  errors.value = {}
  const items: Record<string, string> = {}
  for (const i of r?.items ?? []) items[i.type] = i.status
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, r
    ? { id: r.id, disciplineId: String(r.disciplineId), title: r.title, phase: r.phase ?? '', deadlineText: r.deadlineText ?? '', status: r.status, authorId: r.authorId ? String(r.authorId) : '', notes: r.notes ?? '', folderPath: r.folderPath ?? '', sortOrder: r.sortOrder, items }
    : { disciplineId: filter.disciplineId, title: '', phase: '', deadlineText: '', status: 'Pendente', authorId: '', notes: '', folderPath: '', sortOrder: 0, items })
  editing.value = true
}

async function save() {
  saving.value = true; errors.value = {}
  const items = Object.fromEntries(Object.entries(form.items as Record<string, string>).filter(([, v]) => v))
  const body = { ...form, items }
  try {
    if (form.id) await put(`/api/admin/materials/contents/${form.id}`, body); else await post('/api/admin/materials/contents', body)
    editing.value = false; notify('Salvo com sucesso.'); await load()
  } catch (e) {
    if (e instanceof ApiError) { errors.value = e.errors; if (!Object.keys(e.errors).length) notify(e.message, true) } else notify('Falha ao salvar.', true)
  } finally { saving.value = false }
}

async function remove(r: MatContent) {
  if (!confirm(`Excluir o conteúdo "${r.title}"? Essa ação não pode ser desfeita.`)) return
  try { await del(`/api/admin/materials/contents/${r.id}`); notify('Conteúdo excluído.'); await load() } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true) }
}
</script>

<template>
  <div class="adm-row">
    <h1>Conteúdos</h1>
    <button class="adm-btn primary" @click="openForm()">+ Novo conteúdo</button>
  </div>
  <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>

  <div class="adm-card mat-filters">
    <select v-model="filter.courseId" class="adm-input" @change="filter.disciplineId = ''; refilter()"><option value="">Todos os cursos</option><option v-for="c in courses" :key="c.id" :value="String(c.id)">{{ c.name }}</option></select>
    <select v-model="filter.disciplineId" class="adm-input" @change="refilter"><option value="">Todas as disciplinas</option><option v-for="d in discOptions" :key="d.id" :value="String(d.id)">{{ d.name }}</option></select>
    <select v-model="filter.phase" class="adm-input" @change="refilter"><option value="">Todas as fases</option><option v-for="p in meta.phases" :key="p">{{ p }}</option></select>
    <select v-model="filter.status" class="adm-input" @change="refilter"><option value="">Todos os status</option><option v-for="s in statusNames" :key="s">{{ s }}</option></select>
    <input v-model="filter.q" class="adm-input" type="search" placeholder="Buscar aula, disciplina ou observação…" @keyup.enter="refilter" />
    <button class="adm-btn mat-search" title="Filtrar" aria-label="Filtrar" @click="refilter"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg></button>
  </div>

  <p v-if="!loading" class="mat-total"><b>{{ total }}</b> conteúdo(s)</p>
  <p v-if="loading">Carregando…</p>
  <div v-else class="mat-list" @click="menu = null">
    <article v-for="r in rows" :key="r.id" class="mat-card">
      <header>
        <div class="mat-due" title="Prazo"><small>Prazo</small><b>{{ r.deadlineText || '—' }}</b></div>
        <div class="mat-due mat-phase" title="Fase"><small>Fase</small><b>{{ r.phase || '—' }}</b></div>
        <div class="mat-people">
          <span class="adm-ava mat-ava" :class="{ empty: !r.authorName }" :data-tip="r.authorName ? `Autor(a): ${r.authorName}` : 'Sem autor(a)'" :aria-label="r.authorName ? `Autor(a): ${r.authorName}` : 'Sem autor(a)'" tabindex="0">{{ initials(r.authorName) }}</span>
          <span class="adm-ava mat-ava designer" :class="{ empty: !r.designerName }" :data-tip="r.designerName ? `Designer: ${r.designerName}` : 'Sem designer'" :aria-label="r.designerName ? `Designer: ${r.designerName}` : 'Sem designer'" tabindex="0">{{ initials(r.designerName) }}</span>
        </div>
        <div class="mat-title">
          <b>{{ r.title }}</b>
          <small>{{ r.courseName }} · {{ r.disciplineName }}</small>
          <small v-if="r.notes" class="mat-notes">{{ r.notes }}</small>
        </div>
        <div class="mat-menu" @click.stop>
          <button class="adm-btn" aria-label="Ações da aula" title="Ações" :aria-expanded="menu === r.id" @click="menu = menu === r.id ? null : r.id"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" /></svg></button>
          <div v-if="menu === r.id" class="mat-menu-pop">
            <button @click="menu = null; openForm(r)">Editar</button>
            <button class="danger" @click="menu = null; remove(r)">Excluir</button>
          </div>
        </div>
      </header>
      <div class="mat-pieces">
        <label class="mat-status">Status
          <select class="mat-sel st" :style="statusStyle(r.status)" :value="r.status" @change="setItem(r, '_status', ($event.target as HTMLSelectElement).value)"><option v-for="s in statusNames" :key="s">{{ s }}</option></select>
        </label>
        <label v-for="t in cols" :key="t">{{ t }}
          <select class="mat-sel" :class="itemOf(r, t) ? 'st' : 'st-none'" :style="statusStyle(itemOf(r, t))" :value="itemOf(r, t)" @change="setItem(r, t, ($event.target as HTMLSelectElement).value)">
            <option value="" disabled>—</option><option v-for="s in statusNames" :key="s">{{ s }}</option>
          </select>
        </label>
      </div>
    </article>
    <p v-if="!rows.length">Nenhum conteúdo encontrado.</p>
  </div>
  <div class="adm-row mat-pager">
    <span />
    <div class="adm-actions">
      <button class="adm-btn" :disabled="filter.page <= 1" @click="goto(filter.page - 1)">‹ Anterior</button>
      <span>Página {{ filter.page }} de {{ pages }}</span>
      <button class="adm-btn" :disabled="filter.page >= pages" @click="goto(filter.page + 1)">Próxima ›</button>
    </div>
  </div>

  <div v-if="editing" class="adm-modal" @mousedown.self="editing = false">
    <div class="mat-modal">
      <h2>{{ form.id ? 'Editar' : 'Novo' }} conteúdo</h2>
      <form class="adm-form" @submit.prevent="save">
        <div class="adm-field"><label>Disciplina *</label>
          <select v-model="form.disciplineId"><option value="" disabled>Selecione…</option><option v-for="d in disciplines" :key="d.id" :value="String(d.id)">{{ courses.find((c) => c.id === d.courseId)?.name }} · {{ d.name }}</option></select>
          <div v-if="errors.disciplineId" class="err">{{ errors.disciplineId }}</div></div>
        <div class="adm-field"><label>Conteúdo / aula *</label><input v-model="form.title" type="text" /><div v-if="errors.title" class="err">{{ errors.title }}</div></div>
        <div class="mat-grid">
          <div class="adm-field"><label>Fase</label><select v-model="form.phase"><option value="">—</option><option v-for="p in meta.phases" :key="p">{{ p }}</option></select></div>
          <div class="adm-field"><label>Prazo</label><input v-model="form.deadlineText" type="text" placeholder="ex.: 2026/2" /><div v-if="errors.deadlineText" class="err">{{ errors.deadlineText }}</div></div>
          <div class="adm-field"><label>Status</label><select v-model="form.status"><option v-for="s in statusNames" :key="s">{{ s }}</option></select></div>
          <div class="adm-field"><label>Autor(a) desta aula</label><select v-model="form.authorId"><option value="">(o da disciplina)</option><option v-for="p in people" :key="p.id" :value="String(p.id)">{{ p.name }}</option></select></div>
        </div>
        <fieldset class="mat-items"><legend>Peças</legend>
          <div v-for="t in meta.itemTypes" :key="t" class="adm-field">
            <label>{{ t }}</label>
            <select v-model="form.items[t]"><option value="">— não se aplica —</option><option v-for="s in statusNames" :key="s">{{ s }}</option></select>
            <div v-if="errors['items.' + t]" class="err">{{ errors['items.' + t] }}</div>
          </div>
        </fieldset>
        <div class="adm-field"><label>Observações</label><textarea v-model="form.notes" /></div>
        <div class="adm-field"><label>Pasta dos arquivos</label><input v-model="form.folderPath" type="text" /></div>
        <div class="adm-actions"><button type="button" class="adm-btn" @click="editing = false">Cancelar</button><button class="adm-btn primary" :disabled="saving">{{ saving ? 'Salvando…' : 'Salvar' }}</button></div>
      </form>
    </div>
  </div>
</template>
