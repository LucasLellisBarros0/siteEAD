<script setup lang="ts">
import ToggleSwitch from './ToggleSwitch.vue'
import { computed, ref } from 'vue'
import { ApiError, upload } from '@/api/client'
import IconField from './IconField.vue'
import type { Field, Option } from './resources'

const props = defineProps<{ field: Field; form: Record<string, any>; error?: string; options?: Option[] }>()
const busy = ref(false)
const localError = ref('')
const type = computed(() => props.field.type ?? 'text')
const preview = computed(() => (props.form[props.field.name] ? `/storage/${props.form[props.field.name]}` : ''))

const lines = computed({
  get: () => (Array.isArray(props.form[props.field.name]) ? props.form[props.field.name].join('\n') : (props.form[props.field.name] ?? '')),
  set: (v: string) => (props.form[props.field.name] = v.split('\n')),
})

async function pick(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file) return
  busy.value = true
  localError.value = ''
  try {
    const r = await upload(file, props.field.folder!, type.value === 'pdf' ? 'pdf' : 'image')
    props.form[props.field.name] = r.path
    if (props.field.filenameField) props.form[props.field.filenameField] = r.filename
  } catch (err) {
    localError.value = err instanceof ApiError ? err.message : 'Falha no envio.'
  } finally {
    busy.value = false
    ;(e.target as HTMLInputElement).value = ''
  }
}

function clear() {
  props.form[props.field.name] = ''
  if (props.field.filenameField) props.form[props.field.filenameField] = ''
}
</script>

<template>
  <div class="adm-field" :class="{ chk: type === 'checkbox' }">
    <template v-if="type === 'checkbox'">
      <ToggleSwitch v-model="form[field.name]">{{ field.label }}</ToggleSwitch>
    </template>
    <template v-else>
      <label :for="`f-${field.name}`">{{ field.label }}<span v-if="field.required"> *</span></label>
      <IconField v-if="type === 'icon'" v-model="form[field.name]" :prefix="!field.noPrefix" />
      <textarea v-else-if="type === 'textarea'" :id="`f-${field.name}`" v-model="form[field.name]" />
      <textarea v-else-if="type === 'lines'" :id="`f-${field.name}`" v-model="lines" />
      <select v-else-if="type === 'select'" :id="`f-${field.name}`" v-model="form[field.name]">
        <option v-for="o in options ?? field.options ?? []" :key="o.value" :value="o.value">{{ o.label }}</option>
      </select>
      <div v-else-if="type === 'image' || type === 'pdf'">
        <img v-if="preview && type === 'image'" class="adm-thumb" :src="preview" alt="" />
        <a v-else-if="preview" :href="preview" target="_blank" rel="noopener">{{ form[field.filenameField ?? ''] || 'Arquivo atual' }}</a>
        <input :id="`f-${field.name}`" type="file" :accept="type === 'pdf' ? 'application/pdf' : 'image/*'" :disabled="busy" @change="pick" />
        <button v-if="preview" type="button" class="adm-btn danger" @click="clear">Remover</button>
        <span v-if="busy"> Enviando…</span>
      </div>
      <input v-else-if="type === 'number'" :id="`f-${field.name}`" v-model.number="form[field.name]" type="number" />
      <input v-else-if="type === 'color'" :id="`f-${field.name}`" v-model="form[field.name]" type="color" />
      <input v-else :id="`f-${field.name}`" v-model="form[field.name]" :type="type" :autocomplete="type === 'password' ? 'new-password' : undefined" />
    </template>
    <div v-if="field.help" class="help">{{ field.help }}</div>
    <div v-if="error || localError" class="err">{{ error || localError }}</div>
  </div>
</template>
