<script setup lang="ts">
import { computed } from 'vue'
import { get } from '@/api/client'
import type { AvaGuidePayload } from '@/api/types'
import { useResource, useTitle } from '@/composables/page'
import { useSiteStore } from '@/stores/site'
import NotFoundView from './NotFoundView.vue'

const store = useSiteStore()
const { data: guide, error } = useResource(() => get<AvaGuidePayload>('/api/ava-guide'))
useTitle(computed(() => guide.value?.title || 'Como Acessar o AVA'))
// Imagem opcional por passo: ava_step_img_{img_key ou índice}
const stepImage = (s: { img_key?: string }, i: number) => store.image(`ava_step_img_${s.img_key ?? i}`)
</script>

<template>
  <NotFoundView v-if="error" />
  <div v-else-if="guide">
    <div class="ava-guide-hero">
      <div class="container">
        <h1 class="ava-guide-hero__title">{{ guide.title || 'Como Acessar o AVA' }}</h1>
        <p v-if="guide.subtitle" class="ava-guide-hero__sub">{{ guide.subtitle }}</p>
      </div>
    </div>
    <section class="section" style="padding-top:64px;padding-bottom:72px">
      <div class="container">
        <div v-if="guide.steps?.length" class="ava-guide-steps">
          <div v-for="(s, i) in guide.steps" :key="i" class="ava-step" :class="{ 'ava-step--no-media': !stepImage(s, i) }">
            <span class="ava-step__num">{{ i + 1 }}</span>
            <div class="ava-step__content">
              <h3 class="ava-step__title">{{ s.title }}</h3>
              <p class="ava-step__desc">{{ s.description }}</p>
              <a v-if="s.cta_label && s.cta_url" :href="s.cta_url" class="ava-step__cta" target="_blank" rel="noopener">
                {{ s.cta_label }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
              </a>
            </div>
            <div class="ava-step__media">
              <img v-if="stepImage(s, i)" :src="stepImage(s, i)" :alt="s.title" class="ava-step__img" />
              <i v-else-if="s.icon" class="bi" :class="`bi-${s.icon}`" aria-hidden="true" style="font-size:4.5rem;color:var(--brand);opacity:.3"></i>
            </div>
          </div>
        </div>
        <p v-else style="text-align:center;opacity:.5">Passos em breve.</p>
      </div>
    </section>
  </div>
</template>
