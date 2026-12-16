<script setup lang="ts">
import { reactive, ref } from 'vue'
import { ApiError, get, put } from '@/api/client'
import { useResource, useTitle } from '@/composables/page'

useTitle('Código personalizado · Admin')
const form = reactive({ head: '', body: '', scss: '' })
const errors = ref<Record<string, string>>({})
const flash = ref('')
useResource(async () => Object.assign(form, await get('/api/admin/custom-code')))

async function save() {
  errors.value = {}
  try { await put('/api/admin/custom-code', { ...form }); flash.value = 'Código personalizado salvo.' } catch (e) { if (e instanceof ApiError) errors.value = e.errors }
}
</script>

<template>
  <h1>Código personalizado</h1>
  <p>Roda em todas as páginas públicas — só administradores editam.</p>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <form class="adm-card adm-form" @submit.prevent="save">
    <div class="adm-field"><label>HTML no &lt;head&gt;</label><textarea v-model="form.head" rows="6" spellcheck="false" /></div>
    <div class="adm-field"><label>HTML no final do &lt;body&gt;</label><textarea v-model="form.body" rows="6" spellcheck="false" /></div>
    <div class="adm-field"><label>SCSS</label><textarea v-model="form.scss" rows="12" spellcheck="false" /><div v-if="errors.scss" class="err">{{ errors.scss }}</div></div>
    <div class="adm-actions"><button class="adm-btn primary">Salvar</button></div>
  </form>
</template>
