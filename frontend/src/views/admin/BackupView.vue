<script setup lang="ts">
import { ref } from 'vue'
import { ApiError, api, download } from '@/api/client'
import { useTitle } from '@/composables/page'

useTitle('Backup · Admin')
interface Result { createdAt: string | null; tables: Record<string, number>; files: number; skippedFiles: number }

const file = ref<File | null>(null)
const includeUsers = ref(false)
const confirmed = ref(false)
const busy = ref(false)
const error = ref('')
const result = ref<Result | null>(null)

async function exportBackup() {
  busy.value = true
  error.value = ''
  try {
    await download('/api/admin/backup', 'univag_backup.zip')
  } catch {
    error.value = 'Não foi possível gerar o backup.'
  } finally {
    busy.value = false
  }
}

async function restore() {
  if (!file.value) return void (error.value = 'Escolha o arquivo .zip do backup.')
  if (!confirmed.value) return void (error.value = 'Confirme que entende que o conteúdo atual será substituído.')
  busy.value = true
  error.value = ''
  result.value = null
  try {
    const form = new FormData()
    form.append('file', file.value)
    form.append('includeUsers', String(includeUsers.value))
    form.append('confirmed', 'true')
    result.value = await api<Result>('/api/admin/backup/restore', { method: 'POST', body: form })
    confirmed.value = false
  } catch (e) {
    error.value = e instanceof ApiError && e.message ? e.message : 'Erro no restore.'
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <h1>Backup</h1>
  <div v-if="error" class="adm-err" role="alert">{{ error }}</div>

  <section class="adm-card">
    <h2>Exportar</h2>
    <p>Baixa um ZIP com todas as tabelas do CMS e do Zoom e os arquivos enviados (imagens e PDFs).</p>
    <button class="adm-btn primary" :disabled="busy" @click="exportBackup">Baixar backup</button>
  </section>

  <section class="adm-card">
    <h2>Restaurar</h2>
    <p>O conteúdo atual das tabelas do backup é <strong>substituído</strong>. Aceita backups feitos por este sistema ou pelo CMS em Laravel (formato 2.x).</p>
    <form @submit.prevent="restore">
      <div class="adm-field">
        <label for="f">Arquivo de backup (.zip, até 512 MB)</label>
        <input id="f" type="file" accept=".zip,application/zip" @change="file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
      </div>
      <label class="adm-check"><input v-model="includeUsers" type="checkbox" /> Restaurar também os usuários (inclui senhas e pode remover o seu acesso)</label>
      <label class="adm-check"><input v-model="confirmed" type="checkbox" /> Entendo que o conteúdo atual será substituído</label>
      <button class="adm-btn danger" :disabled="busy">{{ busy ? 'Restaurando…' : 'Restaurar backup' }}</button>
    </form>
    <div v-if="result" role="status">
      Restore concluído (backup de {{ result.createdAt ?? 'data desconhecida' }}):
      {{ Object.values(result.tables).reduce((a, b) => a + b, 0) }} registros e {{ result.files }} arquivos restaurados<span v-if="result.skippedFiles">; {{ result.skippedFiles }} ignorados (tipo não permitido)</span>.
    </div>
  </section>
</template>
