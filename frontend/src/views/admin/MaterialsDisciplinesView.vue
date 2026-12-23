<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { ApiError, del, get, post, put } from '@/api/client'
import FormField from '@/admin/FormField.vue'
import { loadStatusColors, statusStyle } from '@/admin/materials'
import { resources, type Option } from '@/admin/resources'
import { useTitle } from '@/composables/page'

useTitle('Disciplinas · Materiais · Admin')
const cfg = resources['mat-disciplines']

interface Disc {
  id: number; courseId: number; courseName: string; name: string; workloadHours: number | null; phase: string | null; deadlineText: string | null
  status: string; authorId: number | null; authorName: string | null; designerId: number | null; designerName: string | null
  plannedContents: number | null; folderPath: string | null; notes: string | null; contents: number
}
const courses = ref<{ id: number; name: string }[]>([])
const rows = ref<Disc[]>([])
const optionSets = reactive<Record<string, Option[]>>({})
const open = ref(new Set<number>())
const flash = ref<{ text: string; error?: boolean } | null>(null)
const loading = ref(true)

const groups = computed(() => courses.value.map((c) => ({ ...c, items: rows.value.filter((d) => d.courseId === c.id) })))
const notify = (text: string, error = false) => (flash.value = { text, error })

async function load() {
  try {
    await loadStatusColors()
    const [c, d] = await Promise.all([get<typeof courses.value>('/api/admin/materials/courses'), get<Disc[]>('/api/admin/materials/disciplines/summary')])
    courses.value = c; rows.value = d
    for (const f of cfg.fields) {
      if (!f.optionsFrom) continue
      const src = await get<Record<string, any>[]>(f.optionsFrom.url)
      optionSets[f.name] = [...(f.optionsFrom.blank ? [{ value: '', label: f.optionsFrom.blank }] : []), ...src.map((r) => ({ value: String(r[f.optionsFrom!.value]), label: String(r[f.optionsFrom!.label]) }))]
    }
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true) } finally { loading.value = false }
}
onMounted(load)

function toggle(id: number) {
  const s = new Set(open.value)
  s.has(id) ? s.delete(id) : s.add(id)
  open.value = s
}
async function pick(id: number) {   // clique no quadrado: abre o curso e rola até a lista dele
  open.value = new Set(open.value).add(id)
  await nextTick()
  document.getElementById(`mat-c-${id}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

// ---- formulário ----
const editing = ref(false)
const form = reactive<Record<string, any>>({})
const errors = ref<Record<string, string>>({})
const saving = ref(false)

function openForm(row?: Disc, courseId?: number) {
  for (const k of Object.keys(form)) delete form[k]
  const base = row
    ? { id: row.id, courseId: String(row.courseId), name: row.name, authorId: row.authorId ? String(row.authorId) : '', designerId: row.designerId ? String(row.designerId) : '', workloadHours: row.workloadHours ?? '', phase: row.phase ?? '', deadlineText: row.deadlineText ?? '', status: row.status, plannedContents: row.plannedContents ?? '', folderPath: row.folderPath ?? '', notes: row.notes ?? '' }
    : { ...cfg.defaults, courseId: courseId ? String(courseId) : '', name: '', authorId: '', designerId: '', workloadHours: '', phase: '', deadlineText: '', plannedContents: '', folderPath: '', notes: '' }
  Object.assign(form, base)
  errors.value = {}
  editing.value = true
}

async function save() {
  saving.value = true; errors.value = {}
  try {
    if (form.id) await put(`${cfg.endpoint}/${form.id}`, { ...form }); else await post(cfg.endpoint, { ...form })
    editing.value = false; notify('Salvo com sucesso.'); await load()
  } catch (e) {
    if (e instanceof ApiError) { errors.value = e.errors; if (!Object.keys(e.errors).length) notify(e.message, true) } else notify('Falha ao salvar.', true)
  } finally { saving.value = false }
}

async function removeCurrent() {
  const d = rows.value.find((x) => x.id === form.id)
  if (!d) return
  await remove(d)
  if (!rows.value.some((x) => x.id === d.id)) editing.value = false
}

async function remove(d: Disc) {
  const extra = d.contents ? ` Os ${d.contents} conteúdo(s) dela também serão excluídos.` : ''
  if (!confirm(`Excluir a disciplina "${d.name}"?${extra} Essa ação não pode ser desfeita.`)) return
  try { await del(`${cfg.endpoint}/${d.id}`); notify('Disciplina excluída.'); await load() } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true) }
}
</script>

<template>
  <div class="adm-row">
    <h1>Disciplinas</h1>
    <button class="adm-btn primary" @click="openForm()">+ Nova disciplina</button>
  </div>
  <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>
  <p v-if="loading">Carregando…</p>
  <template v-else>
    <div class="mat-tiles">
      <button v-for="g in groups" :key="g.id" class="mat-tile" :class="{ open: open.has(g.id) }" @click="pick(g.id)">
        <b>{{ g.name }}</b>
        <small>{{ g.items.length }} disciplina(s)</small>
      </button>
    </div>

    <div v-for="g in groups" :id="`mat-c-${g.id}`" :key="g.id" class="mat-acc" :class="{ open: open.has(g.id) }">
      <button :aria-expanded="open.has(g.id)" @click="toggle(g.id)">
        <span>{{ g.name }} <small class="mat-count">· {{ g.items.length }} disciplina(s)</small></span><i class="adm-chev" />
      </button>
      <div v-show="open.has(g.id)" class="mat-acc-body">
        <table class="mat-dtable">
          <thead><tr><th>Disciplina</th><th>Autor(a)</th><th>Designer</th><th>Carga</th><th>Fase</th><th>Prazo</th><th>Status</th><th>Conteúdos</th><th /></tr></thead>
          <tbody>
            <tr v-for="d in g.items" :key="d.id">
              <td><b>{{ d.name }}</b></td>
              <td>{{ d.authorName }}</td>
              <td>{{ d.designerName }}</td>
              <td>{{ d.workloadHours ? d.workloadHours + ' h' : '' }}</td>
              <td>{{ d.phase }}</td>
              <td>{{ d.deadlineText }}</td>
              <td><span class="mat-chip sm st" :style="statusStyle(d.status)">{{ d.status }}</span></td>
              <td><RouterLink :to="{ path: '/admin/materials/contents', query: { disciplineId: d.id } }">{{ d.contents }}</RouterLink></td>
              <td class="mat-gear-cell"><button class="adm-btn mat-gear" title="Editar ou excluir" aria-label="Editar ou excluir disciplina" @click="openForm(d)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" /></svg></button></td>
            </tr>
            <tr v-if="!g.items.length"><td colspan="9">Nenhuma disciplina neste curso.</td></tr>
          </tbody>
        </table>
        <div class="adm-actions" style="margin-top:10px"><button class="adm-btn" @click="openForm(undefined, g.id)">+ Disciplina em {{ g.name }}</button></div>
      </div>
    </div>
  </template>

  <div v-if="editing" class="adm-modal" @mousedown.self="editing = false">
    <div class="mat-dmodal">
      <h2>{{ form.id ? 'Editar' : 'Nova' }} {{ cfg.singular }}</h2>
      <form class="mat-dform-wrap" @submit.prevent="save">
        <div class="adm-form mat-dform">
          <FormField v-for="f in cfg.fields" :key="f.name" :field="f" :form="form" :error="errors[f.name]" :options="optionSets[f.name]" />
        </div>
        <div class="mat-dfoot">
          <button v-if="form.id" type="button" class="adm-btn danger" @click="removeCurrent">Excluir</button>
          <span class="mat-dspacer" />
          <button type="button" class="adm-btn" @click="editing = false">Cancelar</button>
          <button class="adm-btn primary" :disabled="saving">{{ saving ? 'Salvando…' : 'Salvar' }}</button>
        </div>
      </form>
    </div>
  </div>
</template>
