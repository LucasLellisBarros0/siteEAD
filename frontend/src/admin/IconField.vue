<script setup lang="ts">
import { ref } from 'vue'
import IconPicker from './IconPicker.vue'
import { iconClass } from './iconCatalog'

/** Campo de ícone: pré-visualização + botão que abre o seletor. Guarda "bi-nome" (ou só "nome" com :prefix="false"). */
const props = withDefaults(defineProps<{ prefix?: boolean }>(), { prefix: true })
const model = defineModel<string>({ default: '' })
const open = ref(false)

function choose(name: string) {
  model.value = name ? (props.prefix ? `bi-${name}` : name) : ''
  open.value = false
}
</script>

<template>
  <div class="adm-icon-field">
    <button type="button" class="adm-icon-preview" :data-empty="model ? '' : '1'" :title="model || 'Escolher ícone'" @click="open = true">
      <i v-if="iconClass(model)" :class="iconClass(model)!" />
      <span v-else-if="model">{{ model }}</span>
    </button>
    <button type="button" class="adm-btn" title="Escolher ícone" aria-label="Escolher ícone" @click="open = true"><i class="bi bi-grid-3x3-gap-fill" /></button>
    <small>{{ model ? model.replace(/^bi-/, '') : 'sem ícone' }}</small>
    <IconPicker v-if="open" :current="model" @choose="choose" @close="open = false" />
  </div>
</template>
