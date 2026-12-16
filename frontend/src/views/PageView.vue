<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { get } from '@/api/client'
import type { PagePayload } from '@/api/types'
import { useLayoutOptions, useTitle } from '@/composables/page'
import NotFoundView from './NotFoundView.vue'

const route = useRoute()
const page = ref<PagePayload | null>(null)
const missing = ref(false)

watch(() => route.params.slug, async (slug) => {
  page.value = null
  missing.value = false
  try { page.value = await get<PagePayload>(`/api/pages/${slug}`) } catch { missing.value = true }
}, { immediate: true })

useTitle(computed(() => page.value?.title))
useLayoutOptions(computed(() => ({
  showNav: page.value?.showNav ?? true,
  showFooter: page.value?.showFooter ?? true,
  bgColor: page.value?.bgColor ?? null,
})))
</script>

<template>
  <NotFoundView v-if="missing" />
  <div v-else-if="page" class="page" :style="page.bgColor !== '#ffffff' ? { background: page.bgColor } : undefined">
    <div class="container" style="padding-top:48px;padding-bottom:64px">
      <!-- Conteúdo rico do editor do admin (confiável: só administradores logados escrevem). -->
      <div v-if="page.contentHtml" class="page__rich-content" v-html="page.contentHtml"></div>
      <template v-else>
        <h1 class="section__title">{{ page.title }}</h1>
        <p v-if="page.intro" class="page__intro">{{ page.intro }}</p>
        <div v-if="page.blocks.length" class="page__blocks">
          <article v-for="(b, i) in page.blocks" :key="i" class="page-block">
            <h2>{{ b.title }}</h2>
            <p style="white-space: pre-line">{{ b.content }}</p>
          </article>
        </div>
      </template>
    </div>
  </div>
</template>
