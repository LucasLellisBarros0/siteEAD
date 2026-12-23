<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { CURATED_ICONS, loadAllIcons } from './iconCatalog'

const props = defineProps<{ current: string }>()
const emit = defineEmits<{ choose: [name: string]; close: [] }>()

const LIMIT = 400
const query = ref('')
const all = ref<string[] | null>(null)
const search = ref<HTMLInputElement>()
const currentName = computed(() => props.current.replace(/^bi-/, ''))

onMounted(async () => {
  await nextTick()
  search.value?.focus()
  all.value = await loadAllIcons()
})

const matches = computed(() => {
  const q = query.value.trim().toLowerCase().replace(/^bi-/, '')
  if (!q) return CURATED_ICONS
  const words = q.split(/\s+/)
  return (all.value ?? CURATED_ICONS).filter((n) => words.every((w) => n.includes(w)))
})
const visible = computed(() => matches.value.slice(0, LIMIT))
const countLabel = computed(() => {
  if (!query.value.trim()) return `Sugeridos (${CURATED_ICONS.length}) — busque para ver todos os ${all.value?.length ?? '~2000'} ícones`
  const t = matches.value.length
  return t > LIMIT ? `${t} ícones (mostrando ${LIMIT} — refine a busca)` : `${t} ícone(s)`
})
</script>

<template>
  <div class="imodal" role="dialog" aria-modal="true" aria-label="Escolher ícone" @keydown.esc="emit('close')">
    <div class="imodal__backdrop" @click="emit('close')" />
    <div class="imodal__box">
      <div class="imodal__header">
        <h3 class="imodal__title">Ícone</h3>
        <div class="imodal__search-wrap">
          <i class="bi bi-search imodal__search-icon" />
          <input ref="search" v-model.trim="query" type="search" class="imodal__search" placeholder="Buscar ícone (em inglês: phone, book, person…)" autocomplete="off" />
        </div>
        <button type="button" class="imodal__close" aria-label="Fechar" @click="emit('close')"><i class="bi bi-x-lg" /></button>
      </div>
      <div class="imodal__count">{{ countLabel }}</div>
      <div class="imodal__grid">
        <button v-for="n in visible" :key="n" type="button" class="imodal-icon" :class="{ on: n === currentName }" :title="'bi-' + n" @click="emit('choose', n)">
          <i :class="'bi bi-' + n" /><span>{{ n }}</span>
        </button>
      </div>
      <div class="imodal__footer">
        <button type="button" class="adm-btn" @click="emit('choose', '')"><i class="bi bi-x-circle" /> Remover ícone</button>
      </div>
    </div>
  </div>
</template>
