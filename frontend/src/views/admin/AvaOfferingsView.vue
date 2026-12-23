<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, del, get, post, put, api } from '@/api/client'
import GearIcon from '@/admin/GearIcon.vue'
import { OFFERING_FIELDS, loadAvaMeta, optStyle, type AvaMeta, type AvaOffering } from '@/admin/ava'
import { useTitle } from '@/composables/page'

useTitle('Ofertas · Montagem AVA · Admin')
const route = useRoute()
const router = useRouter()

const meta = ref<AvaMeta>({ terms: [], courses: [], options: {}, phases: [1, 2] })
const rows = ref<AvaOffering[]>([])
const total = ref(0)
const loading = ref(false)
const menu = ref<number | null>(null)
const flash = ref<{ text: string; error?: boolean } | null>(null)

const q = (k: string) => String(route.query[k] ?? '')
const filter = reactive({ termId: q('termId'), phase: q('phase'), courseId: q('courseId'), status: q('status'), q: q('q'), page: Number(q('page')) || 1 })
const pageSize = 50
const pages = computed(() => Math.max(1, Math.ceil(total.value / pageSize)))
const names = (kind: string) => (meta.value.options[kind] ?? []).map((o) => o.name)
const notify = (text: string, error = false) => { flash.value = { text, error } }
async function copy(t: string | null) {
  if (!t) return
  try { await navigator.clipboard.writeText(t); notify(`Shortname copiado: ${t}`) } catch { notify('Não foi possível copiar.', true) }
}
const val = (r: AvaOffering, k: string) => (r as unknown as Record<string, string | null>)[k] ?? ''

async function load() {
  loading.value = true
  const p = new URLSearchParams({ page: String(filter.page), pageSize: String(pageSize) })
  for (const k of ['termId', 'phase', 'courseId', 'status', 'q'] as const) if (filter[k]) p.set(k, filter[k])
  try {
    const r = await get<{ total: number; data: AvaOffering[] }>(`/api/admin/ava/offerings?${p}`)
    rows.value = r.data; total.value = r.total
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true) } finally { loading.value = false }
}
function apply() {
  const query: Record<string, string> = {}
  for (const k of ['termId', 'phase', 'courseId', 'status', 'q'] as const) if (filter[k]) query[k] = filter[k]
  if (filter.page > 1) query.page = String(filter.page)
  router.replace({ query })
}
watch(() => route.query, () => { Object.assign(filter, { termId: q('termId'), phase: q('phase'), courseId: q('courseId'), status: q('status'), q: q('q'), page: Number(q('page')) || 1 }); load() })
const refilter = () => { filter.page = 1; apply() }
const goto = (n: number) => { filter.page = n; apply() }

onMounted(async () => {
  meta.value = await loadAvaMeta()
  if (!filter.termId && meta.value.terms[0]) { filter.termId = String(meta.value.terms[0].id); apply() } else await load()
})

async function setField(r: AvaOffering, field: string, value: string) {
  try {
    const u = await api<AvaOffering>(`/api/admin/ava/offerings/${r.id}/field`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ field, value }) })
    Object.assign(r, u)
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao salvar.', true); await load() }
}

// ---- formulário completo ----
const editing = ref(false)
const form = reactive<Record<string, any>>({})
const errors = ref<Record<string, string>>({})
const saving = ref(false)
const TEXT = ['disciplineName', 'moodleId', 'classLetter', 'integratingCourse', 'groupLabel', 'zoomUrl', 'backupUrl', 'notes']

function openForm(r?: AvaOffering) {
  errors.value = {}
  for (const k of Object.keys(form)) delete form[k]
  const base: Record<string, any> = { termId: r?.termId ?? filter.termId, phase: String(r?.phase ?? (filter.phase || 1)), courseId: r?.courseId ? String(r.courseId) : '', classType: r?.classType ?? '' }
  for (const k of TEXT) base[k] = r ? (r as any)[k] ?? '' : ''
  for (const f of OFFERING_FIELDS) base[f.key] = r ? (r as any)[f.key] ?? '' : ''
  if (r) base.id = r.id
  Object.assign(form, base)
  editing.value = true
}
async function save() {
  saving.value = true; errors.value = {}
  const body = { ...form, termId: Number(form.termId), phase: Number(form.phase), courseId: form.courseId ? Number(form.courseId) : null }
  try {
    if (form.id) await put(`/api/admin/ava/offerings/${form.id}`, body); else await post('/api/admin/ava/offerings', body)
    editing.value = false; notify('Salvo com sucesso.'); await load()
  } catch (e) {
    if (e instanceof ApiError) { errors.value = e.errors; if (!Object.keys(e.errors).length) notify(e.message, true) } else notify('Falha ao salvar.', true)
  } finally { saving.value = false }
}
async function remove(r: AvaOffering) {
  if (!confirm(`Excluir a oferta "${r.disciplineName}"? Essa ação não pode ser desfeita.`)) return
  try { await del(`/api/admin/ava/offerings/${r.id}`); notify('Oferta excluída.'); await load() } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true) }
}
async function removeFromForm() {
  const r = rows.value.find((x) => x.id === form.id)
  if (r) { editing.value = false; await remove(r) }
}
</script>

<template>
  <div class="adm-row">
    <h1>Ofertas</h1>
    <button class="adm-btn primary" @click="openForm()">+ Nova oferta</button>
  </div>
  <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>

  <div class="adm-card mat-filters">
    <select v-model="filter.termId" class="adm-input" aria-label="Período" @change="refilter"><option v-for="t in meta.terms" :key="t.id" :value="String(t.id)">Período {{ t.name }}</option></select>
    <select v-model="filter.phase" class="adm-input" @change="refilter"><option value="">Todas as fases</option><option v-for="p in meta.phases" :key="p" :value="String(p)">{{ p }}ª fase</option></select>
    <select v-model="filter.courseId" class="adm-input" @change="refilter"><option value="">Todos os cursos</option><option v-for="c in meta.courses" :key="c.id" :value="String(c.id)">{{ c.name }}</option></select>
    <select v-model="filter.status" class="adm-input" @change="refilter"><option value="">Todos os status</option><option v-for="s in names('status')" :key="s">{{ s }}</option></select>
    <input v-model="filter.q" class="adm-input" type="search" placeholder="Buscar disciplina, ID Moodle ou observação…" @keyup.enter="refilter" />
    <button class="adm-btn mat-search" title="Filtrar" aria-label="Filtrar" @click="refilter"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg></button>
  </div>

  <p v-if="!loading" class="mat-total"><b>{{ total }}</b> oferta(s)</p>
  <p v-if="loading">Carregando…</p>
  <div v-else class="mat-list" @click="menu = null">
    <article v-for="r in rows" :key="r.id" class="mat-card">
      <header>
        <div class="mat-due" title="Curso"><small>Curso</small><b>{{ r.courseCode || '—' }}</b></div>
        <div class="mat-due mat-phase" title="Fase"><small>Fase</small><b>{{ r.phase }}ª</b></div>
        <div class="mat-people">
          <span v-if="r.classType" class="mat-chip sm st" :style="optStyle('classtype', r.classType)">{{ r.classType }}{{ r.classLetter ? ' · ' + r.classLetter : '' }}</span>
        </div>
        <div class="mat-title">
          <b>{{ r.disciplineName }}</b>
          <small>{{ r.courseName || '(sem curso)' }}<template v-if="r.integratingCourse"> · integra {{ r.integratingCourse }}</template></small>
          <small v-if="r.notes" class="mat-notes">{{ r.notes }}</small>
        </div>
        <button v-if="r.moodleId" type="button" class="ava-short" title="Shortname (ID Moodle) — clique para copiar" @click.stop="copy(r.moodleId)">{{ r.moodleId }}</button>
        <div class="mat-menu" @click.stop>
          <button class="adm-btn" aria-label="Ações da oferta" title="Ações" :aria-expanded="menu === r.id" @click="menu = menu === r.id ? null : r.id"><GearIcon /></button>
          <div v-if="menu === r.id" class="mat-menu-pop">
            <button @click="menu = null; openForm(r)">Editar</button>
            <button class="danger" @click="menu = null; remove(r)">Excluir</button>
          </div>
        </div>
      </header>
      <div class="mat-pieces">
        <label v-for="f in OFFERING_FIELDS" :key="f.key">{{ f.label }}
          <select class="mat-sel" :class="val(r, f.key) ? 'st' : 'st-none'" :style="optStyle(f.kind, val(r, f.key))" :value="val(r, f.key)" @change="setField(r, f.key, ($event.target as HTMLSelectElement).value)">
            <option value="">—</option><option v-for="s in names(f.kind)" :key="s">{{ s }}</option>
          </select>
        </label>
      </div>
    </article>
    <p v-if="!rows.length">Nenhuma oferta encontrada.</p>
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
    <div class="mat-dmodal">
      <h2>{{ form.id ? 'Editar' : 'Nova' }} oferta</h2>
      <form class="mat-dform-wrap" @submit.prevent="save">
        <div class="adm-form mat-dform">
        <div class="adm-field"><label>Disciplina *</label><input v-model="form.disciplineName" type="text" /><div v-if="errors.disciplineName" class="err">{{ errors.disciplineName }}</div></div>
        <div class="adm-field"><label>Período *</label><select v-model="form.termId"><option v-for="t in meta.terms" :key="t.id" :value="String(t.id)">{{ t.name }}</option></select><div v-if="errors.termId" class="err">{{ errors.termId }}</div></div>
        <div class="adm-field"><label>Fase *</label><select v-model="form.phase"><option v-for="p in meta.phases" :key="p" :value="String(p)">{{ p }}ª fase</option></select></div>
        <div class="adm-field"><label>Curso</label><select v-model="form.courseId"><option value="">— nenhum —</option><option v-for="c in meta.courses" :key="c.id" :value="String(c.id)">{{ c.name }}</option></select></div>
        <div class="adm-field"><label>ID Moodle</label><input v-model="form.moodleId" type="text" /></div>
        <div class="adm-field"><label>Tipo de turma</label><select v-model="form.classType"><option value="">—</option><option v-for="s in names('classtype')" :key="s">{{ s }}</option></select><div v-if="errors.classType" class="err">{{ errors.classType }}</div></div>
        <div class="adm-field"><label>Turma</label><input v-model="form.classLetter" type="text" placeholder="A, B, Percorre…" /></div>
        <div class="adm-field"><label>Curso integrante</label><input v-model="form.integratingCourse" type="text" /></div>
        <div class="adm-field"><label>Grupo</label><input v-model="form.groupLabel" type="text" placeholder="Saúde/Humanas, Tecnológo…" /></div>
        <div v-for="f in OFFERING_FIELDS" :key="f.key" class="adm-field">
          <label>{{ f.label }}</label>
          <select v-model="form[f.key]"><option value="">—</option><option v-for="s in names(f.kind)" :key="s">{{ s }}</option></select>
          <div v-if="errors[f.key]" class="err">{{ errors[f.key] }}</div>
        </div>
        <div class="adm-field"><label>Link do Zoom</label><input v-model="form.zoomUrl" type="text" /></div>
        <div class="adm-field"><label>URL do backup</label><input v-model="form.backupUrl" type="text" /></div>
        <div class="adm-field"><label>Observação</label><textarea v-model="form.notes" /></div>
        </div>
        <div class="mat-dfoot">
          <button v-if="form.id" type="button" class="adm-btn danger" @click="removeFromForm">Excluir</button>
          <span class="mat-dspacer" />
          <button type="button" class="adm-btn" @click="editing = false">Cancelar</button>
          <button class="adm-btn primary" :disabled="saving">{{ saving ? 'Salvando…' : 'Salvar' }}</button>
        </div>
      </form>
    </div>
  </div>
</template>
