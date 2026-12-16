<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps<{ embedUrl: string | null; title: string }>()
const emit = defineEmits<{ close: [] }>()

const box = ref<HTMLElement | null>(null)
const closeBtn = ref<HTMLElement | null>(null)
const isFs = ref(false)
const src = computed(() => (props.embedUrl ? `${props.embedUrl}?autoplay=1&rel=0` : ''))

const fsElement = () => document.fullscreenElement ?? (document as unknown as { webkitFullscreenElement?: Element }).webkitFullscreenElement ?? null
function toggleFullscreen() {
  const doc = document as Document & { webkitExitFullscreen?: () => void }
  const el = box.value as (HTMLElement & { webkitRequestFullscreen?: () => void }) | null
  if (fsElement() === el) (doc.exitFullscreen ? doc.exitFullscreen() : doc.webkitExitFullscreen?.())
  else if (el) (el.requestFullscreen ? el.requestFullscreen() : el.webkitRequestFullscreen?.())
}
const sync = () => { isFs.value = fsElement() === box.value }
function close() {
  if (fsElement() === box.value) document.exitFullscreen?.()
  emit('close')
}
const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape' && props.embedUrl && fsElement() !== box.value) close() }

onMounted(() => {
  document.addEventListener('keydown', onKey)
  document.addEventListener('fullscreenchange', sync)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKey)
  document.removeEventListener('fullscreenchange', sync)
  document.body.style.overflow = ''
})
watch(() => props.embedUrl, (u) => {
  document.body.style.overflow = u ? 'hidden' : ''
  if (u) setTimeout(() => closeBtn.value?.focus())
})
</script>

<template>
  <div class="vmodal" role="dialog" aria-modal="true" aria-label="Vídeo" :hidden="!embedUrl">
    <div class="vmodal__backdrop" @click="close"></div>
    <div ref="box" class="vmodal__box">
      <div class="vmodal__header">
        <p class="vmodal__title">{{ title }}</p>
        <div class="vmodal__header-actions">
          <button class="vmodal__fullscreen" :aria-label="isFs ? 'Sair da tela cheia' : 'Tela cheia'" @click="toggleFullscreen">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
              <path v-if="!isFs" d="M4 9h2V5h4V3H4v6zm2 10H4v-6h2v4h4v2H4zm14-6h-2v4h-4v2h6v-6zm-6-10v2h4v4h2V3h-6z" />
              <path v-else d="M14 10h6V8h-4V4h-2v6zM4 16h4v4h2v-6H4v2zm6-12H8v4H4v2h6V4zm4 16h2v-4h4v-2h-6v6z" />
            </svg>
          </button>
          <button ref="closeBtn" class="vmodal__close" aria-label="Fechar" @click="close">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" /></svg>
          </button>
        </div>
      </div>
      <div class="vmodal__frame">
        <iframe v-if="embedUrl" :src="src" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
      </div>
    </div>
  </div>
</template>
