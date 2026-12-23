<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, del, get, post, put } from '@/api/client'
import GearIcon from '@/admin/GearIcon.vue'
import { loadAvaMeta, optStyle, type AvaMeta, type AvaRecorded, type AvaSlot } from '@/admin/ava'
import { useTitle } from '@/composables/page'

useTitle('Aulas gravadas · Montagem AVA · Admin')
const route = useRoute()
const router = useRouter()

const meta = ref<AvaMeta>({ terms: [], courses: [], options: {}, phases: [1, 2] })
const rows = ref<AvaRecorded[]>([])
const total = ref(0)
const loading = ref(false)
const menu = ref<number | null>(null)
const flash = ref<{ text: string; error?: boolean } | null>(null)
const q = (k: string) => String(route.query[k] ?? '')
const filter = reactive({ termId: q('termId'), phase: q('phase'), q: q('q'), page: Number(q('page')) || 1 })
const pageSize = 50
const pages = computed(() => Math.max(1, Math.ceil(total.value / pageSize)))
const statuses = computed(() => (meta.value.options.recorded ?? []).map((o) => o.name))
const notify = (text: string, error = false) => { flash.value = { text, error } }
async function copy(t: string | null) {
  if (!t) return
  try { await navigator.clipboard.writeText(t); notify(`Shortname copiado: ${t}`) } catch { notify('Não foi possível copiar.', true) }
}
const slotOf = (r: AvaRecorded, n: number) => r.slots.find((s) => s.slot === n)
const fmt = (d: string | null | undefined) => (d ? d.slice(8, 10) + '/' + d.slice(5, 7) : '')

async function load() {
  loading.value = true
  const p = new URLSearchParams({ page: String(filter.page), pageSize: String(pageSize) })
  for (const k of ['termId', 'phase', 'q'] as const) if (filter[k]) p.set(k, filter[k])
  try {
    const r = await get<{ total: number; data: AvaRecorded[] }>(`/api/admin/ava/recorded?${p}`)
    rows.value = r.data; total.value = r.total
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true) } finally { loading.value = false }
}
function apply() {
  const query: Record<string, string> = {}
  for (const k of ['termId', 'phase', 'q'] as const) if (filter[k]) query[k] = filter[k]
  if (filter.page > 1) query.page = String(filter.page)
  router.replace({ query })
}
watch(() => route.query, () => { Object.assign(filter, { termId: q('termId'), phase: q('phase'), q: q('q'), page: Number(q('page')) || 1 }); load() })
const refilter = () => { filter.page = 1; apply() }
const goto = (n: number) => { filter.page = n; apply() }
onMounted(async () => {
  meta.value = await loadAvaMeta()
  if (!filter.termId && meta.value.terms[0]) { filter.termId = String(meta.value.terms[0].id); apply() } else await load()
})

// ---- formulário ----
const editing = ref(false)
const form = reactive<Record<string, any>>({ slots: [] })
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function openForm(r?: AvaRecorded) {
  errors.value = {}
  for (const k of Object.keys(form)) delete form[k]
  const slots = [1, 2, 3, 4, 5, 6].map((n) => {
    const s = r ? slotOf(r, n) : undefined
    return { slot: n, weekLabel: s?.weekLabel ?? '', interactionDate: s?.interactionDate?.slice(0, 10) ?? '', status: s?.status ?? '' }
  })
  Object.assign(form, { id: r?.id, termId: String(r?.termId ?? filter.termId), phase: String(r?.phase ?? (filter.phase || 1)), disciplineName: r?.disciplineName ?? '', courseName: r?.courseName ?? '', moodleId: r?.moodleId ?? '', notes: r?.notes ?? '', slots })
  editing.value = true
}
async function save() {
  saving.value = true; errors.value = {}
  const body = { ...form, termId: Number(form.termId), phase: Number(form.phase), slots: (form.slots as AvaSlot[]).map((s) => ({ ...s, interactionDate: s.interactionDate || null })) }
  try {
    if (form.id) await put(`/api/admin/ava/recorded/${form.id}`, body); else await post('/api/admin/ava/recorded', body)
    editing.value = false; notify('Salvo com sucesso.'); await load()
  } catch (e) {
    if (e instanceof ApiError) { errors.value = e.errors; if (!Object.keys(e.errors).length) notify(e.message, true) } else notify('Falha ao salvar.', true)
  } finally { saving.value = false }
}
async function remove(r: AvaRecorded) {
  if (!confirm(`Excluir as aulas gravadas de "${r.disciplineName}"? Essa ação não pode ser desfeita.`)) return
  try { await del(`/api/admin/ava/recorded/${r.id}`); notify('Registro excluído.'); await load() } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true) }
}
async function removeFromForm() {
  const r = rows.value.find((x) => x.id === form.id)
  if (r) { editing.value = false; await remove(r) }
}
</script>

<template>
  <div class="adm-row">
    <h1>Aulas gravadas</h1>
    <button class="adm-btn primary" @click="openForm()">+ Nova disciplina</button>
  </div>
  <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>

  <div class="adm-card mat-filters">
    <select v-model="filter.termId" class="adm-input" aria-label="Período" @change="refilter"><option v-for="t in meta.terms" :key="t.id" :value="String(t.id)">Período {{ t.name }}</option></select>
    <select v-model="filter.phase" class="adm-input" @change="refilter"><option value="">Todas as fases</option><option v-for="p in meta.phases" :key="p" :value="String(p)">{{ p }}ª fase</option></select>
    <input v-model="filter.q" class="adm-input" type="search" placeholder="Buscar disciplina, curso ou ID Moodle…" @keyup.enter="refilter" />
    <button class="adm-btn mat-search" title="Filtrar" aria-label="Filtrar" @click="refilter"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg></button>
  </div>

  <p v-if="!loading" class="mat-total"><b>{{ total }}</b> disciplina(s)</p>
  <p v-if="loading">Carregando…</p>
  <div v-else class="mat-list" @click="menu = null">
    <article v-for="r in rows" :key="r.id" class="mat-card">
      <header>
        <div class="mat-due mat-phase" title="Fase"><small>Fase</small><b>{{ r.phase }}ª</b></div>
        <div class="mat-title">
          <b>{{ r.disciplineName }}</b>
          <small>{{ r.courseName || '(sem curso)' }}</small>
          <small v-if="r.notes" class="mat-notes">{{ r.notes }}</small>
        </div>
        <button v-if="r.moodleId" type="button" class="ava-short" title="Shortname (ID Moodle) — clique para copiar" @click.stop="copy(r.moodleId)">{{ r.moodleId }}</button>
        <div class="mat-menu" @click.stop>
          <button class="adm-btn" aria-label="Ações" title="Ações" :aria-expanded="menu === r.id" @click="menu = menu === r.id ? null : r.id"><GearIcon /></button>
          <div v-if="menu === r.id" class="mat-menu-pop">
            <button @click="menu = null; openForm(r)">Editar</button>
            <button class="danger" @click="menu = null; remove(r)">Excluir</button>
          </div>
        </div>
      </header>
      <div class="mat-pieces">
        <div v-for="n in 6" :key="n" class="ava-slot">
          <small>{{ slotOf(r, n)?.weekLabel || `Interação ${n}` }}<template v-if="slotOf(r, n)?.interactionDate"> · {{ fmt(slotOf(r, n)?.interactionDate) }}</template></small>
          <span v-if="slotOf(r, n)?.status" class="mat-chip sm st" :style="optStyle('recorded', slotOf(r, n)?.status)">{{ slotOf(r, n)?.status }}</span>
          <span v-else class="mat-chip sm st-none">—</span>
        </div>
      </div>
    </article>
    <p v-if="!rows.length">Nenhuma disciplina encontrada.</p>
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
      <h2>{{ form.id ? 'Editar' : 'Nova' }} disciplina gravada</h2>
      <form class="mat-dform-wrap" @submit.prevent="save">
        <div class="adm-form mat-dform">
          <div class="adm-field"><label>Disciplina *</label><input v-model="form.disciplineName" type="text" /><div v-if="errors.disciplineName" class="err">{{ errors.disciplineName }}</div></div>
          <div class="adm-field"><label>Curso</label><input v-model="form.courseName" type="text" /></div>
          <div class="adm-field"><label>Período *</label><select v-model="form.termId"><option v-for="t in meta.terms" :key="t.id" :value="String(t.id)">{{ t.name }}</option></select></div>
          <div class="adm-field"><label>Fase *</label><select v-model="form.phase"><option v-for="p in meta.phases" :key="p" :value="String(p)">{{ p }}ª fase</option></select></div>
          <div class="adm-field"><label>ID Moodle</label><input v-model="form.moodleId" type="text" /></div>
          <div class="adm-field"><label>Observação</label><input v-model="form.notes" type="text" /></div>
          <template v-for="s in form.slots" :key="s.slot">
            <div class="adm-field"><label>Semana {{ s.slot }}</label><input v-model="s.weekLabel" type="text" placeholder="ex.: Semana 1 e 2" /><div v-if="errors[`slots.${s.slot}.weekLabel`]" class="err">{{ errors[`slots.${s.slot}.weekLabel`] }}</div></div>
            <div class="adm-field ava-slot-row">
              <div><label>Data {{ s.slot }}</label><input v-model="s.interactionDate" type="date" /></div>
              <div><label>Status {{ s.slot }}</label>
                <select v-model="s.status"><option value="">—</option><option v-for="o in statuses" :key="o">{{ o }}</option></select>
                <div v-if="errors[`slots.${s.slot}.status`]" class="err">{{ errors[`slots.${s.slot}.status`] }}</div></div>
            </div>
          </template>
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
