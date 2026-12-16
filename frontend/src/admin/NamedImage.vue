<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { ApiError, api, del, get } from '@/api/client'

const props = defineProps<{ imageKey: string; label: string; help?: string; pdf?: boolean }>()
const emit = defineEmits<{ changed: [] }>()
const url = ref<string | null>(null)
const error = ref('')
const busy = ref(false)

async function load() {
  const rows = await get<{ key: string; url: string }[]>(`/api/admin/images?prefix=${encodeURIComponent(props.imageKey)}`)
  url.value = rows.find((r) => r.key === props.imageKey)?.url ?? null
}
onMounted(load)
watch(() => props.imageKey, load)

async function pick(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  busy.value = true
  error.value = ''
  try {
    const form = new FormData()
    form.append('file', file)
    await api(`/api/admin/images/${props.imageKey}`, { method: 'PUT', body: form })
    await load()
    emit('changed')
  } catch (err) {
    error.value = err instanceof ApiError ? err.message : 'Falha no envio.'
  } finally {
    busy.value = false
    input.value = ''
  }
}

async function remove() {
  if (!confirm(`Remover "${props.label}"?`)) return
  await del(`/api/admin/images/${props.imageKey}`)
  url.value = null
  emit('changed')
}
</script>

<template>
  <div class="adm-field">
    <label>{{ label }}</label>
    <template v-if="url">
      <img v-if="!pdf" class="adm-thumb" :src="url" alt="" />
      <a v-else :href="url" target="_blank" rel="noopener">Ver arquivo atual</a>
    </template>
    <input type="file" :accept="pdf ? 'application/pdf' : 'image/*'" :disabled="busy" @change="pick" />
    <button v-if="url" type="button" class="adm-btn danger" @click="remove">Remover</button>
    <div v-if="help" class="help">{{ help }}</div>
    <div v-if="error" class="err">{{ error }}</div>
  </div>
</template>
