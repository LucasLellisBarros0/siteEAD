<script setup lang="ts">
import ToggleSwitch from '@/admin/ToggleSwitch.vue'
import { reactive, ref } from 'vue'
import { ApiError, del, get, put } from '@/api/client'
import { useResource, useTitle } from '@/composables/page'

useTitle('Páginas · Admin')
interface Row { slug: string; title: string; showNav: boolean; showFooter: boolean }
const { data, reload } = useResource(() => get<Row[]>('/api/admin/pages'))
const open = ref(false)
const errors = ref<Record<string, string>>({})
const flash = ref('')
const form = reactive({ oldSlug: '' as string | null, slug: '', title: '', showNav: true, showFooter: true, bgColor: '#ffffff', contentHtml: '' })
let slugTouched = false

const slugify = (v: string) => v.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')

function onTitle() {
  if (!form.oldSlug && !slugTouched) form.slug = slugify(form.title)
}

async function edit(slug?: string) {
  errors.value = {}
  slugTouched = !!slug
  if (slug) {
    const r = await get<{ slug: string; page: any }>(`/api/admin/pages/${slug}`)
    Object.assign(form, { oldSlug: slug, slug, title: r.page.title, showNav: r.page.show_nav, showFooter: r.page.show_footer, bgColor: r.page.bg_color, contentHtml: r.page.content_html })
  } else Object.assign(form, { oldSlug: null, slug: '', title: '', showNav: true, showFooter: true, bgColor: '#ffffff', contentHtml: '' })
  open.value = true
}

async function save() {
  try {
    const r = await put<{ slug: string }>('/api/admin/pages', { ...form })
    flash.value = `Página salva. URL: /page/${r.slug}`
    open.value = false
    await reload()
  } catch (e) {
    if (e instanceof ApiError) errors.value = e.errors
  }
}

async function remove(slug: string) {
  if (!confirm(`Excluir a página "${slug}"?`)) return
  await del(`/api/admin/pages/${slug}`)
  await reload()
}
</script>

<template>
  <div class="adm-row"><h1>Páginas</h1><button class="adm-btn primary" @click="edit()">+ Nova página</button></div>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <table>
    <thead><tr><th>Título</th><th>URL</th><th /></tr></thead>
    <tbody>
      <tr v-for="p in data" :key="p.slug">
        <td>{{ p.title }}</td>
        <td><a :href="`/page/${p.slug}`" target="_blank" rel="noopener">/page/{{ p.slug }}</a></td>
        <td><div class="adm-actions"><button class="adm-btn" @click="edit(p.slug)">Editar</button><button class="adm-btn danger" @click="remove(p.slug)">Excluir</button></div></td>
      </tr>
      <tr v-if="data && !data.length"><td colspan="3">Nenhuma página.</td></tr>
    </tbody>
  </table>
  <div v-if="open" class="adm-modal" @mousedown.self="open = false">
    <div>
      <h2>{{ form.oldSlug ? 'Editar' : 'Nova' }} página</h2>
      <form class="adm-form" @submit.prevent="save">
        <div class="adm-field"><label>Título *</label><input v-model="form.title" type="text" @input="onTitle" /><div v-if="errors.title" class="err">{{ errors.title }}</div></div>
        <div class="adm-field"><label>Slug *</label><input v-model="form.slug" type="text" @input="slugTouched = true" /><div v-if="errors.slug" class="err">{{ errors.slug }}</div></div>
        <div class="adm-field chk"><ToggleSwitch v-model="form.showNav">Mostrar menu</ToggleSwitch></div>
        <div class="adm-field chk"><ToggleSwitch v-model="form.showFooter">Mostrar rodapé</ToggleSwitch></div>
        <div class="adm-field"><label>Cor de fundo</label><input v-model="form.bgColor" type="color" /><div v-if="errors.bgColor" class="err">{{ errors.bgColor }}</div></div>
        <div class="adm-field"><label>Conteúdo (HTML)</label><textarea v-model="form.contentHtml" rows="14" /></div>
        <div class="adm-actions"><button type="button" class="adm-btn" @click="open = false">Cancelar</button><button class="adm-btn primary">Salvar</button></div>
      </form>
    </div>
  </div>
</template>
