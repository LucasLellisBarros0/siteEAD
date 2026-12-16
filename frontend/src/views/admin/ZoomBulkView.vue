<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { ApiError, api, get, tokenStore } from '@/api/client'
import { useTitle } from '@/composables/page'

useTitle('Criar reuniões em lote · Admin')
interface Row { row: number; email: string; topico: string; status: string; mensagem: string; joinUrl: string; meetingId: string }
interface Progress { id: string; finished: boolean; resultReady: boolean; total: number; done: number; rows: Row[] }

const file = ref<File | null>(null)
const error = ref('')
const busy = ref(false)
const progress = ref<Progress | null>(null)
let timer: ReturnType<typeof setInterval> | undefined

const pct = computed(() => (progress.value?.total ? Math.round((progress.value.done / progress.value.total) * 100) : 0))
const label: Record<string, string> = { pendente: 'Pendente', processando: 'Processando…', sucesso: 'Sucesso', erro: 'Erro' }

async function poll() {
  if (!progress.value) return
  progress.value = await get<Progress>(`/api/admin/zoom/bulk/${progress.value.id}`)
  if (progress.value.finished) { clearInterval(timer); timer = undefined }
}

async function send() {
  if (!file.value) return
  busy.value = true
  error.value = ''
  try {
    const form = new FormData()
    form.append('file', file.value)
    const { id } = await api<{ id: string }>('/api/admin/zoom/bulk', { method: 'POST', body: form })
    progress.value = { id, finished: false, resultReady: false, total: 0, done: 0, rows: [] }
    await poll()
    if (!progress.value.finished) timer = setInterval(poll, 1500)
  } catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Falha no envio.'
  } finally {
    busy.value = false
  }
}

/** Downloads precisam do token, então vão por fetch (um link simples não envia o Authorization). */
async function download(path: string, name: string) {
  const res = await fetch(path, { headers: { Authorization: `Bearer ${tokenStore.get()}` } })
  if (!res.ok) { error.value = 'Falha ao baixar o arquivo.'; return }
  const url = URL.createObjectURL(await res.blob())
  const a = document.createElement('a')
  a.href = url
  a.download = name
  a.click()
  URL.revokeObjectURL(url)
}

onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="adm-row"><h1>Criar reuniões em lote</h1><RouterLink class="adm-btn" to="/admin/zoom">← Reuniões</RouterLink></div>
  <div class="adm-card adm-form">
    <p>Envie uma planilha .xlsx com as colunas <b>E-mail</b> e <b>Reunião Zoom</b> (obrigatórias), além de Curso, Professor, Reunião Recorrente e até dois anfitriões alternativos.</p>
    <div><button class="adm-btn" @click="download('/api/admin/zoom/bulk/template', 'modelo_reunioes_zoom.xlsx')">Baixar planilha modelo</button></div>
    <div class="adm-field"><label>Planilha</label><input type="file" accept=".xlsx" @change="file = ($event.target as HTMLInputElement).files?.[0] ?? null" /></div>
    <div v-if="error" class="adm-err" role="alert">{{ error }}</div>
    <div><button class="adm-btn primary" :disabled="!file || busy || (!!progress && !progress.finished)" @click="send">{{ busy ? 'Enviando…' : 'Criar reuniões' }}</button></div>
  </div>

  <div v-if="progress" class="adm-card">
    <h2>Progresso: {{ progress.done }}/{{ progress.total }} ({{ pct }}%)</h2>
    <progress :value="progress.done" :max="progress.total || 1" style="width:100%" />
    <table style="margin-top:12px">
      <thead><tr><th>Linha</th><th>E-mail</th><th>Reunião</th><th>Status</th><th>Mensagem</th></tr></thead>
      <tbody>
        <tr v-for="r in progress.rows" :key="r.row">
          <td>{{ r.row }}</td><td>{{ r.email }}</td><td>{{ r.topico }}</td>
          <td><span class="adm-badge" :class="{ on: r.status === 'sucesso', off: r.status === 'erro' }">{{ label[r.status] ?? r.status }}</span></td>
          <td>{{ r.mensagem }}<a v-if="r.joinUrl" :href="r.joinUrl" target="_blank" rel="noopener noreferrer"> convite</a></td>
        </tr>
      </tbody>
    </table>
    <div v-if="progress.resultReady" style="margin-top:12px"><button class="adm-btn primary" @click="download(`/api/admin/zoom/bulk/${progress.id}/result`, 'resultado_reunioes_zoom.xlsx')">Baixar resultado (.xlsx)</button></div>
  </div>
</template>
