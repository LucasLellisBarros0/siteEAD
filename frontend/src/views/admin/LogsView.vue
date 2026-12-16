<script setup lang="ts">
import { ref, watch } from 'vue'
import { get } from '@/api/client'
import { useTitle } from '@/composables/page'

useTitle('Logs · Admin')
interface Log { id: number; eventType: string; user: string | null; description: string | null; severity: string; createdAt: string }
const q = ref('')
const severity = ref('')
const page = ref(1)
const data = ref<{ total: number; perPage: number; items: Log[] }>({ total: 0, perPage: 50, items: [] })

async function load() {
  const p = new URLSearchParams({ page: String(page.value) })
  if (q.value) p.set('q', q.value)
  if (severity.value) p.set('severity', severity.value)
  data.value = await get(`/api/admin/logs?${p}`)
}
watch([q, severity], () => { page.value = 1; load() })
watch(page, load)
load()
</script>

<template>
  <h1>Logs de auditoria</h1>
  <div class="adm-row">
    <input v-model.lazy="q" class="adm-input" style="max-width:320px" placeholder="Buscar evento, usuário ou descrição" />
    <select v-model="severity" class="adm-input" style="max-width:180px"><option value="">Todas</option><option value="info">info</option><option value="warning">warning</option><option value="error">error</option></select>
  </div>
  <table>
    <thead><tr><th>Quando</th><th>Evento</th><th>Usuário</th><th>Descrição</th><th>Nível</th></tr></thead>
    <tbody>
      <tr v-for="l in data.items" :key="l.id"><td>{{ new Date(l.createdAt).toLocaleString('pt-BR') }}</td><td>{{ l.eventType }}</td><td>{{ l.user }}</td><td>{{ l.description }}</td><td>{{ l.severity }}</td></tr>
    </tbody>
  </table>
  <div class="adm-actions" style="margin-top:12px">
    <button class="adm-btn" :disabled="page <= 1" @click="page--">Anterior</button>
    <span>Página {{ page }} de {{ Math.max(1, Math.ceil(data.total / data.perPage)) }}</span>
    <button class="adm-btn" :disabled="page * data.perPage >= data.total" @click="page++">Próxima</button>
  </div>
</template>
