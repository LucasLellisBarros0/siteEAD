<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { get } from '@/api/client'
import type { SobrePayload } from '@/api/types'
import { useLayoutOptions, useResource, useTitle } from '@/composables/page'

const { data } = useResource(() => get<SobrePayload>('/api/sobre'))
const title = computed(() => data.value?.sobre.title || 'Sobre o UNIVAG EAD')
useTitle(title)
useLayoutOptions({ bodyClass: 'sobre-page', headerClass: 'sobre-header', headerId: 'sobre-header' })

const split = ref<HTMLElement | null>(null)
const slide = ref(0)
let timer: number | undefined

// Navbar transparente → sólida ao rolar
const onScroll = () => document.getElementById('sobre-header')?.classList.toggle('sobre-header--scrolled', window.scrollY > 60)
onMounted(() => {
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
  timer = window.setInterval(() => { if (data.value && data.value.slideUrls.length > 1) slide.value = (slide.value + 1) % data.value.slideUrls.length }, 5000)
})
onBeforeUnmount(() => { window.removeEventListener('scroll', onScroll); window.clearInterval(timer) })
</script>

<template>
  <div v-if="data">
    <section id="sobre-hero" class="sobre-hero">
      <div class="sobre-hero__bg-wrap">
        <div v-if="data.heroUrl" class="sobre-hero__bg" :style="{ backgroundImage: `url('${data.heroUrl}')` }"></div>
        <div v-else class="sobre-hero__bg sobre-hero__bg--fallback"></div>
      </div>
      <div class="sobre-hero__overlay"></div>
      <div class="sobre-hero__content">
        <p class="sobre-hero__eyebrow"><span class="sobre-hero__eyebrow-line"></span>{{ data.siteName }}<span class="sobre-hero__eyebrow-line"></span></p>
        <h1 class="sobre-hero__title" style="white-space: pre-line">{{ title }}</h1>
        <div class="sobre-hero__accent"></div>
        <p v-if="data.sobre.subtitle" class="sobre-hero__subtitle">{{ data.sobre.subtitle }}</p>
      </div>
      <button id="sobre-scroll-hint" class="sobre-scroll-hint" aria-label="Rolar para o conteúdo" @click="split?.scrollIntoView({ behavior: 'smooth' })">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9" /></svg>
      </button>
    </section>

    <section id="sobre-split" ref="split" class="sobre-split">
      <div class="sobre-split__left">
        <div id="sobre-slideshow" class="sobre-slideshow">
          <template v-if="data.slideUrls.length">
            <div v-for="(u, i) in data.slideUrls" :key="u" class="sobre-slide" :class="{ 'is-active': i === slide }" :style="{ backgroundImage: `url('${u}')` }"></div>
          </template>
          <div v-else-if="data.heroUrl" class="sobre-slide is-active" :style="{ backgroundImage: `url('${data.heroUrl}')` }"></div>
          <div v-else class="sobre-slide is-active" style="background:linear-gradient(145deg,#0d1266 0%,#1a237e 50%,#6a0572 100%)"></div>
        </div>
        <div class="sobre-split__overlay"></div>
        <div class="sobre-split__label">
          <span class="sobre-split__eyebrow">{{ data.siteName }}</span>
          <h2 class="sobre-split__title" style="white-space: pre-line">{{ title }}</h2>
          <div class="sobre-split__accent"></div>
          <p v-if="data.sobre.subtitle" class="sobre-split__subtitle">{{ data.sobre.subtitle }}</p>
        </div>
      </div>
      <div class="sobre-split__right">
        <div class="sobre-split__panel">
          <!-- Conteúdo rico do editor do admin (confiável: só administradores logados escrevem). -->
          <div v-if="data.sobre.content_html" class="sobre-panel-rich" v-html="data.sobre.content_html"></div>
          <div v-else style="display:flex;align-items:center;justify-content:center;padding:80px 0;opacity:.3;flex-direction:column;gap:12px">
            <i class="bi bi-file-text" style="font-size:3rem"></i>
            <p style="margin:0;font-size:.9rem">Conteúdo ainda não cadastrado.</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
