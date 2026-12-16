<script setup lang="ts">
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { ApiError, del, get, post, put } from '@/api/client'
import { useTitle } from '@/composables/page'

useTitle('Reuniões Zoom · Admin')
interface Meeting { id: number; zoomMeetingId: string; hostEmail: string; topic: string; curso: string | null; professor: string | null; recurring: boolean; joinUrl: string | null; startUrl: string | null; scheduledAt: string; alternativeHosts: string[] }
interface Backfill { running: boolean; finished: boolean; totalHosts: number; hostsProcessados: number; encontradas: number; novas: number; avisos: string[]; erroFatal: string | null }

const filters = reactive({ hostEmail: '', altHostEmail: '', curso: '', professor: '', topico: '' })
const page = ref(1)
const data = ref<{ total: number; perPage: number; items: Meeting[] }>({ total: 0, perPage: 20, items: [] })
const flash = ref<{ text: string; error?: boolean } | null>(null)
const editing = ref<Meeting | null>(null)
const form = reactive({ topic: '', curso: '', professor: '', alternativeHosts: '' })
const errors = ref<Record<string, string>>({})
const saving = ref(false)
const backfill = ref<Backfill | null>(null)
let timer: ReturnType<typeof setInterval> | undefined

const pages = computed(() => Math.max(1, Math.ceil(data.value.total / data.value.perPage)))
const notify = (text: string, error = false) => (flash.value = { text, error })

async function load() {
  const p = new URLSearchParams({ page: String(page.value) })
  for (const [k, v] of Object.entries(filters)) if (v.trim()) p.set(k, v.trim())
  data.value = await get(`/api/admin/zoom/meetings?${p}`)
}
let debounce: ReturnType<typeof setTimeout> | undefined
watch(filters, () => { page.value = 1; clearTimeout(debounce); debounce = setTimeout(load, 300) })
watch(page, load)
load().catch((e) => notify(e instanceof ApiError ? e.message : 'Falha ao carregar.', true))

function edit(m: Meeting) {
  editing.value = m
  errors.value = {}
  Object.assign(form, { topic: m.topic, curso: m.curso ?? '', professor: m.professor ?? '', alternativeHosts: m.alternativeHosts.join('\n') })
}

async function save() {
  saving.value = true
  errors.value = {}
  try {
    await put(`/api/admin/zoom/meetings/${editing.value!.id}`, { ...form })
    editing.value = null
    notify('Reunião atualizada com sucesso.')
    await load()
  } catch (e) {
    if (e instanceof ApiError) errors.value = Object.keys(e.errors).length ? e.errors : { topic: e.message }
  } finally {
    saving.value = false
  }
}

async function remove(m: Meeting) {
  if (!confirm(`Excluir "${m.topic}" no Zoom e no painel? Essa ação não pode ser desfeita.`)) return
  try { await del(`/api/admin/zoom/meetings/${m.id}`); notify('Reunião excluída.'); await load() } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao excluir.', true) }
}

async function pollBackfill() {
  backfill.value = (await get<{ status: Backfill | null }>('/api/admin/zoom/backfill')).status
  if (backfill.value && !backfill.value.running) {
    clearInterval(timer); timer = undefined
    await load()
  }
}
async function startBackfill() {
  try {
    await post('/api/admin/zoom/backfill', {})
    notify('Atualização iniciada em segundo plano.')
    timer = setInterval(pollBackfill, 2000)
    await pollBackfill()
  } catch (e) { notify(e instanceof ApiError ? e.message : 'Falha ao iniciar.', true) }
}
get<{ status: Backfill | null }>('/api/admin/zoom/backfill').then((r) => { backfill.value = r.status; if (r.status?.running) timer = setInterval(pollBackfill, 2000) })
onBeforeUnmount(() => { clearInterval(timer); clearTimeout(debounce) })

const fmt = (d: string) => new Date(d).toLocaleString('pt-BR')
</script>

<template>
  <div class="adm-row">
    <h1>Reuniões Zoom</h1>
    <div class="adm-actions">
      <RouterLink class="adm-btn" to="/admin/zoom/bulk">Criar em lote</RouterLink>
      <button class="adm-btn" :disabled="backfill?.running" @click="startBackfill">{{ backfill?.running ? 'Atualizando…' : 'Importar do Zoom' }}</button>
    </div>
  </div>
  <div v-if="flash" class="adm-flash" :class="{ error: flash.error }">{{ flash.text }}</div>
  <div v-if="backfill" class="adm-card">
    <b>Importação:</b>
    <span v-if="backfill.erroFatal" class="adm-err"> {{ backfill.erroFatal }}</span>
    <span v-else> hosts {{ backfill.hostsProcessados }}/{{ backfill.totalHosts }} · encontradas {{ backfill.encontradas }} · novas {{ backfill.novas }}<template v-if="backfill.finished"> · concluída</template></span>
    <div v-for="a in backfill.avisos" :key="a" class="adm-err">{{ a }}</div>
  </div>

  <div class="adm-card adm-form" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
    <input v-model="filters.topico" class="adm-input" placeholder="Tópico" />
    <input v-model="filters.hostEmail" class="adm-input" placeholder="Host (e-mail)" />
    <input v-model="filters.altHostEmail" class="adm-input" placeholder="Anfitrião alternativo" />
    <input v-model="filters.curso" class="adm-input" placeholder="Curso" />
    <input v-model="filters.professor" class="adm-input" placeholder="Professor" />
  </div>

  <table>
    <thead><tr><th>Tópico</th><th>Host</th><th>Curso / Professor</th><th>Criada em</th><th /></tr></thead>
    <tbody>
      <tr v-for="m in data.items" :key="m.id">
        <td>{{ m.topic }}<div v-if="m.alternativeHosts.length" class="help">Alt.: {{ m.alternativeHosts.join(', ') }}</div></td>
        <td>{{ m.hostEmail }}</td>
        <td>{{ m.curso }}<div class="help">{{ m.professor }}</div></td>
        <td>{{ fmt(m.scheduledAt) }}</td>
        <td><div class="adm-actions">
          <a v-if="m.joinUrl" class="adm-btn" :href="m.joinUrl" target="_blank" rel="noopener noreferrer">Convite</a>
          <button class="adm-btn" @click="edit(m)">Editar</button>
          <button class="adm-btn danger" @click="remove(m)">Excluir</button>
        </div></td>
      </tr>
      <tr v-if="!data.items.length"><td colspan="5">Nenhuma reunião encontrada.</td></tr>
    </tbody>
  </table>
  <div class="adm-actions" style="margin-top:12px">
    <button class="adm-btn" :disabled="page <= 1" @click="page--">Anterior</button>
    <span>Página {{ page }} de {{ pages }} ({{ data.total }})</span>
    <button class="adm-btn" :disabled="page >= pages" @click="page++">Próxima</button>
  </div>

  <div v-if="editing" class="adm-modal" @mousedown.self="editing = null">
    <div>
      <h2>Editar reunião</h2>
      <form class="adm-form" @submit.prevent="save">
        <div class="adm-field"><label>Tópico *</label><input v-model="form.topic" type="text" /><div v-if="errors.topic" class="err">{{ errors.topic }}</div></div>
        <div class="adm-field"><label>Curso</label><input v-model="form.curso" type="text" /></div>
        <div class="adm-field"><label>Professor</label><input v-model="form.professor" type="text" /></div>
        <div class="adm-field"><label>Anfitriões alternativos</label><textarea v-model="form.alternativeHosts" /><div class="help">Um e-mail por linha.</div><div v-if="errors.alternativeHosts" class="err">{{ errors.alternativeHosts }}</div></div>
        <div class="adm-actions"><button type="button" class="adm-btn" @click="editing = null">Cancelar</button><button class="adm-btn primary" :disabled="saving">{{ saving ? 'Salvando…' : 'Salvar' }}</button></div>
      </form>
    </div>
  </div>
</template>
