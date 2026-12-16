<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { get } from '@/api/client'
import type { ManualsPayload } from '@/api/types'
import VideoModal from '@/components/VideoModal.vue'
import { useLayoutOptions, useResource, useTitle } from '@/composables/page'
import '@/assets/css/manuals.css'

const { data } = useResource(() => get<ManualsPayload>('/api/manuals'))
useTitle(computed(() => data.value?.pageTitle))
useLayoutOptions({ bodyClass: 'manuals-page' })

const activeKey = ref('')
watch(data, (d) => { if (d && !activeKey.value) activeKey.value = d.categories[0]?.key ?? '' })
const active = computed(() => data.value?.categories.find((c) => c.key === activeKey.value))

const modal = ref<{ url: string | null; title: string }>({ url: null, title: '' })
const play = (url: string | null, title: string) => { modal.value = { url, title } }
</script>

<template>
  <div v-if="data">
    <section class="manuals-hero">
      <div v-if="data.banner" class="manuals-hero__img">
        <img :src="data.banner" :alt="data.pageTitle" />
        <div class="manuals-hero__overlay"></div>
      </div>
      <div class="container manuals-hero__content">
        <h1 class="manuals-hero__title">{{ data.pageTitle }}</h1>
        <p v-if="data.pageIntro" class="manuals-hero__intro">{{ data.pageIntro }}</p>
      </div>
    </section>

    <div v-if="data.categories.length" class="manuals-nav-wrap">
      <div class="container">
        <div class="manuals-tabs" role="tablist" aria-label="Categorias de manuais">
          <button v-for="c in data.categories" :key="c.key" type="button" class="manuals-tab" :class="{ 'is-active': activeKey === c.key }"
                  role="tab" :aria-selected="activeKey === c.key" :aria-controls="`panel-${c.key}`" @click="activeKey = c.key">{{ c.title }}</button>
        </div>
      </div>
    </div>

    <div class="manuals-main">
      <div class="container">
        <div v-if="active" :id="`panel-${active.key}`" class="manuals-panel" role="tabpanel">
          <template v-if="active.manuals.length">
            <h2 v-if="active.manualsTitle" class="manuals-section-title">{{ active.manualsTitle }}</h2>
            <div class="manuals-grid">
              <article v-for="m in active.manuals" :key="m.id" class="manual-card" :class="{ 'manual-card--video': m.mediaType === 'video' }">
                <div v-if="m.image" class="manual-card__bg"><img :src="m.image" :alt="m.title" /></div>
                <div v-else class="manual-card__bg manual-card__bg--placeholder">
                  <svg v-if="m.mediaType === 'video'" width="64" height="64" viewBox="0 0 80 80" fill="none"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.12)" stroke="rgba(255,255,255,.3)" stroke-width="2" /><polygon points="32,24 60,40 32,56" fill="rgba(255,255,255,.9)" /></svg>
                  <svg v-else width="52" height="52" viewBox="0 0 24 24" fill="none"><rect x="4" y="2" width="12" height="18" rx="2" fill="rgba(255,255,255,.15)" stroke="rgba(255,255,255,.5)" stroke-width="1.5" /><path d="M8 7h6M8 10h6M8 13h4" stroke="rgba(255,255,255,.7)" stroke-width="1.5" stroke-linecap="round" /><path d="M14 2l4 4h-4V2z" fill="rgba(255,255,255,.4)" /></svg>
                </div>

                <div class="manual-card__play-badge">
                  <svg v-if="m.mediaType === 'video'" width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true"><circle cx="14" cy="14" r="13" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5" /><polygon points="11,8 22,14 11,20" fill="white" /></svg>
                  <svg v-else width="28" height="30" viewBox="0 0 28 30" fill="none" aria-hidden="true">
                    <rect x="1" y="1" width="18" height="22" rx="3" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5" />
                    <line x1="5" y1="11" x2="15" y2="11" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round" />
                    <line x1="5" y1="14" x2="15" y2="14" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round" />
                    <rect x="8" y="19" width="19" height="10" rx="3" fill="#e53935" />
                    <text x="17.5" y="27" font-family="Arial,sans-serif" font-weight="800" font-size="6.5" fill="white" text-anchor="middle">PDF</text>
                  </svg>
                </div>

                <div class="manual-card__overlay">
                  <div class="manual-card__hover-icon">
                    <svg v-if="m.mediaType === 'video'" width="80" height="80" viewBox="0 0 80 80" fill="none" aria-hidden="true"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2.5" /><polygon points="32,22 62,40 32,58" fill="white" /></svg>
                    <svg v-else width="72" height="80" viewBox="0 0 72 80" fill="none" aria-hidden="true">
                      <rect x="4" y="2" width="48" height="60" rx="5" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2" />
                      <line x1="13" y1="30" x2="43" y2="30" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round" />
                      <line x1="13" y1="38" x2="43" y2="38" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round" />
                      <rect x="0" y="54" width="72" height="26" rx="6" fill="#e53935" />
                    </svg>
                  </div>
                  <div class="manual-card__overlay-inner">
                    <h3>{{ m.title }}</h3>
                    <p v-if="m.description">{{ m.description }}</p>
                    <button v-if="m.mediaType === 'video' && m.embedUrl" type="button" class="btn-manual btn-manual--video" @click="play(m.embedUrl, m.title)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="11" fill="rgba(255,255,255,.2)" /><polygon points="10,7.5 18,12 10,16.5" fill="currentColor" /></svg>
                      Assista já
                    </button>
                    <span v-else-if="m.mediaType === 'video'" class="btn-manual btn-manual--na">Vídeo não disponível</span>
                    <a v-else-if="m.pdf" class="btn-manual" :href="m.pdf" target="_blank" rel="noopener">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" /></svg>
                      Baixar Manual
                    </a>
                    <span v-else class="btn-manual btn-manual--na">Arquivo não disponível</span>
                  </div>
                </div>
                <div class="manual-card__footer"><span>{{ m.title }}</span></div>
              </article>
            </div>
          </template>

          <div v-if="active.videos.length" class="manuals-videos-section">
            <h2 class="manuals-section-title">{{ active.videosTitle || 'Vídeos Tutoriais' }}</h2>
            <div class="manuals-videos-grid">
              <article v-for="v in active.videos" :key="v.id" class="manual-video-card">
                <div class="manual-video-frame">
                  <button type="button" class="manual-video-frame--clickable" :aria-label="`Assistir: ${v.title}`" @click="play(v.embedUrl, v.title)">
                    <img v-if="v.thumbnail" :src="v.thumbnail" alt="" class="manual-video-frame__thumb" />
                    <div v-else class="manual-video-frame__placeholder"></div>
                    <span class="manual-video-frame__play">
                      <svg width="56" height="56" viewBox="0 0 80 80" fill="none" aria-hidden="true"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2.5" /><polygon points="32,22 62,40 32,58" fill="white" /></svg>
                    </span>
                  </button>
                </div>
                <p v-if="v.title" class="manual-video-card__title">{{ v.title }}</p>
              </article>
            </div>
          </div>

          <div v-if="!active.manuals.length && !active.videos.length" class="manuals-empty"><span>&#128196;</span><p>Nenhum conteúdo disponível nesta categoria ainda.</p></div>
        </div>
        <div v-else class="manuals-empty"><span>&#128196;</span><p>Nenhuma categoria de manuais cadastrada ainda.</p></div>
      </div>
    </div>

    <VideoModal :embed-url="modal.url" :title="modal.title" @close="play(null, '')" />
  </div>
</template>
