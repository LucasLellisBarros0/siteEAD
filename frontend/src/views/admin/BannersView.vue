<script setup lang="ts">
import GearIcon from '@/admin/GearIcon.vue'
import ToggleSwitch from '@/admin/ToggleSwitch.vue'
import { reactive, ref } from 'vue'
import { ApiError, del, get, post, put } from '@/api/client'
import FormField from '@/admin/FormField.vue'
import type { Field } from '@/admin/resources'
import { useResource, useTitle } from '@/composables/page'

useTitle('Banners · Admin')
interface Slide { id: string; image: string; image_mobile: string; cta_label: string; cta_url: string; secondary_cta_label: string; secondary_cta_url: string; active: boolean; order: number }
const { data, reload } = useResource(() => get<Slide[]>('/api/admin/banners'))
const open = ref(false)
const errors = ref<Record<string, string>>({})
const form = reactive<Record<string, any>>({})

const fields: Field[] = [
  { name: 'imagePath', label: 'Imagem desktop (1920×600)', type: 'image', folder: 'slides', required: true },
  { name: 'imageMobilePath', label: 'Imagem mobile (1080×1350, opcional)', type: 'image', folder: 'slides' },
  { name: 'ctaLabel', label: 'Botão (texto)' },
  { name: 'ctaUrl', label: 'Botão (link)' },
  { name: 'secondaryCtaLabel', label: 'Botão secundário (texto)' },
  { name: 'secondaryCtaUrl', label: 'Botão secundário (link)' },
  { name: 'order', label: 'Ordem', type: 'number' },
  { name: 'active', label: 'Ativo', type: 'checkbox' },
]
const stripStorage = (u: string) => u.replace(/^\/storage\//, '')

function edit(s?: Slide) {
  for (const k of Object.keys(form)) delete form[k]
  Object.assign(form, s
    ? { id: s.id, imagePath: stripStorage(s.image), imageMobilePath: stripStorage(s.image_mobile), ctaLabel: s.cta_label, ctaUrl: s.cta_url, secondaryCtaLabel: s.secondary_cta_label, secondaryCtaUrl: s.secondary_cta_url, order: s.order, active: s.active }
    : { imagePath: '', imageMobilePath: '', ctaLabel: '', ctaUrl: '', secondaryCtaLabel: '', secondaryCtaUrl: '', order: data.value?.length ?? 0, active: true })
  errors.value = {}
  open.value = true
}

async function save() {
  try {
    await put('/api/admin/banners', { ...form })
    open.value = false
    await reload()
  } catch (e) {
    if (e instanceof ApiError) errors.value = e.errors
  }
}
async function toggle(s: Slide) { await post(`/api/admin/banners/${s.id}/toggle`, {}); await reload() }
async function setOrder(s: Slide, e: Event) { await post(`/api/admin/banners/${s.id}/order`, { order: Number((e.target as HTMLInputElement).value) }); await reload() }
async function remove(s: Slide) { if (!confirm('Excluir este banner?')) return false; await del(`/api/admin/banners/${s.id}`); await reload(); return true }
async function removeCurrent() {
  const s = data.value?.find((x) => x.id === form.id)
  if (s && (await remove(s))) open.value = false
}
</script>

<template>
  <div class="adm-row"><h1>Banners</h1><button class="adm-btn primary" @click="edit()">+ Novo banner</button></div>
  <table>
    <thead><tr><th>Arte</th><th>Botão</th><th>Ordem</th><th>Status</th><th /></tr></thead>
    <tbody>
      <tr v-for="s in data" :key="s.id">
        <td><img class="adm-thumb" :src="s.image" alt="" /></td>
        <td>{{ s.cta_label || '—' }}</td>
        <td><input class="adm-input" style="width:70px" type="number" :value="s.order" @change="setOrder(s, $event)" /></td>
        <td><ToggleSwitch :model-value="s.active" :aria-label="s.active ? 'Desativar banner' : 'Ativar banner'" @update:model-value="toggle(s)">{{ s.active ? 'Ativo' : 'Inativo' }}</ToggleSwitch></td>
        <td class="mat-gear-cell"><button class="adm-btn mat-gear" title="Editar ou excluir" aria-label="Editar ou excluir banner" @click="edit(s)"><GearIcon /></button></td>
      </tr>
      <tr v-if="data && !data.length"><td colspan="5">Nenhum banner.</td></tr>
    </tbody>
  </table>
  <div v-if="open" class="adm-modal" @mousedown.self="open = false">
    <div class="mat-dmodal">
      <h2>{{ form.id ? 'Editar' : 'Novo' }} banner</h2>
      <form class="mat-dform-wrap" @submit.prevent="save">
        <div class="adm-form mat-dform">
          <FormField v-for="f in fields" :key="f.name" :field="f" :form="form" :error="errors[f.name]" />
        </div>
        <div class="mat-dfoot">
          <button v-if="form.id" type="button" class="adm-btn danger" @click="removeCurrent">Excluir</button>
          <span class="mat-dspacer" />
          <button type="button" class="adm-btn" @click="open = false">Cancelar</button>
          <button class="adm-btn primary">Salvar</button>
        </div>
      </form>
    </div>
  </div>
</template>
