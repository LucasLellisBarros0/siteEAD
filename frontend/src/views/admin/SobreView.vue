<script setup lang="ts">
import { reactive, ref } from 'vue'
import { ApiError, api, del, get, put } from '@/api/client'
import NamedImage from '@/admin/NamedImage.vue'
import { useResource, useTitle } from '@/composables/page'

useTitle('Sobre · Admin')
const form = reactive({ title: '', subtitle: '', contentHtml: '' })
const errors = ref<Record<string, string>>({})
const flash = ref('')
const slideError = ref('')
const { data: slides, reload: reloadSlides } = useResource(() => get<{ key: string; url: string }[]>('/api/admin/images?prefix=sobre_slide_'))
useResource(async () => Object.assign(form, await get('/api/admin/sobre')))

async function save() {
  errors.value = {}
  try {
    await put('/api/admin/sobre', { ...form })
    flash.value = 'Conteúdo salvo.'
  } catch (e) {
    if (e instanceof ApiError) errors.value = e.errors
  }
}

async function addSlide(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  slideError.value = ''
  const f = new FormData()
  f.append('file', file)
  try { await api('/api/admin/sobre/slides', { method: 'POST', body: f }); await reloadSlides() } catch (err) { slideError.value = err instanceof ApiError ? err.message : 'Falha no envio.' }
  input.value = ''
}
async function removeSlide(key: string) { await del(`/api/admin/images/${key}`); await reloadSlides() }
</script>

<template>
  <h1>Página Sobre</h1>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <form class="adm-card adm-form" @submit.prevent="save">
    <div class="adm-field"><label>Título *</label><input v-model="form.title" type="text" /><div v-if="errors.title" class="err">{{ errors.title }}</div></div>
    <div class="adm-field"><label>Subtítulo</label><input v-model="form.subtitle" type="text" /></div>
    <div class="adm-field"><label>Conteúdo (HTML)</label><textarea v-model="form.contentHtml" rows="12" /></div>
    <div class="adm-actions"><button class="adm-btn primary">Salvar texto</button></div>
  </form>
  <div class="adm-card">
    <NamedImage image-key="sobre_hero" label="Imagem de fundo" />
  </div>
  <div class="adm-card">
    <h2>Slides (máx. 10)</h2>
    <div v-for="s in slides" :key="s.key" class="adm-list-item"><img class="adm-thumb" :src="s.url" alt="" /><button class="adm-btn danger" @click="removeSlide(s.key)">Remover {{ s.key }}</button></div>
    <input type="file" accept="image/*" @change="addSlide" />
    <div v-if="slideError" class="adm-err">{{ slideError }}</div>
  </div>
</template>
