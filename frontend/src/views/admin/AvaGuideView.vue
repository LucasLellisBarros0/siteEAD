<script setup lang="ts">
import IconField from '@/admin/IconField.vue'
import ToggleSwitch from '@/admin/ToggleSwitch.vue'
import { reactive, ref } from 'vue'
import { ApiError, get, put } from '@/api/client'
import NamedImage from '@/admin/NamedImage.vue'
import { useResource, useTitle } from '@/composables/page'

useTitle('Guia do AVA · Admin')
interface Step { imgKey: string; title: string; description: string; ctaLabel: string; ctaUrl: string; icon: string }
const form = reactive<{ enabled: boolean; title: string; subtitle: string; steps: Step[] }>({ enabled: true, title: '', subtitle: '', steps: [] })
const errors = ref<Record<string, string>>({})
const flash = ref('')
const imgVersion = ref(0)
useResource(async () => Object.assign(form, await get('/api/admin/ava-guide')))

function add() {
  const keys = form.steps.map((s) => Number(s.imgKey)).filter((n) => !Number.isNaN(n))
  form.steps.push({ imgKey: String(keys.length ? Math.max(...keys) + 1 : 0), title: '', description: '', ctaLabel: '', ctaUrl: '', icon: '' })
}
function move(i: number, d: number) {
  const j = i + d
  if (j < 0 || j >= form.steps.length) return
  ;[form.steps[i], form.steps[j]] = [form.steps[j], form.steps[i]]
}

async function save() {
  errors.value = {}
  try {
    Object.assign(form, await put('/api/admin/ava-guide', { ...form }))
    flash.value = 'Guia do AVA salvo.'
    imgVersion.value++
  } catch (e) {
    if (e instanceof ApiError) errors.value = e.errors
  }
}
</script>

<template>
  <h1>Como acessar o AVA</h1>
  <div v-if="flash" class="adm-flash">{{ flash }}</div>
  <form class="adm-form" @submit.prevent="save">
    <div class="adm-card adm-form">
      <div class="adm-field chk"><ToggleSwitch v-model="form.enabled">Exibir no site</ToggleSwitch></div>
      <div class="adm-field"><label>Título *</label><input v-model="form.title" type="text" /><div v-if="errors.title" class="err">{{ errors.title }}</div></div>
      <div class="adm-field"><label>Subtítulo</label><input v-model="form.subtitle" type="text" /></div>
    </div>
    <div v-for="(s, i) in form.steps" :key="s.imgKey" class="adm-card adm-form">
      <div class="adm-row"><b>Passo {{ i + 1 }}</b>
        <div class="adm-actions"><button type="button" class="adm-btn" @click="move(i, -1)">↑</button><button type="button" class="adm-btn" @click="move(i, 1)">↓</button><button type="button" class="adm-btn danger" @click="form.steps.splice(i, 1)">Remover</button></div>
      </div>
      <div class="adm-field"><label>Título *</label><input v-model="s.title" type="text" /><div v-if="errors[`steps.${i}.title`]" class="err">{{ errors[`steps.${i}.title`] }}</div></div>
      <div class="adm-field"><label>Descrição</label><textarea v-model="s.description" /></div>
      <div class="adm-field"><label>Ícone</label><IconField v-model="s.icon" :prefix="false" /></div>
      <div class="adm-field"><label>Botão (texto)</label><input v-model="s.ctaLabel" type="text" /></div>
      <div class="adm-field"><label>Botão (link)</label><input v-model="s.ctaUrl" type="text" /></div>
      <NamedImage :key="imgVersion" :image-key="`ava_step_img_${s.imgKey}`" label="Imagem do passo" help="Salve o guia antes de enviar a imagem de um passo novo." />
    </div>
    <div class="adm-actions"><button type="button" class="adm-btn" @click="add">+ Passo</button><button class="adm-btn primary">Salvar</button></div>
  </form>
</template>
