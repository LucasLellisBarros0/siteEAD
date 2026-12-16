<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { get } from '@/api/client'
import type { NewsDetail } from '@/api/types'
import { useTitle } from '@/composables/page'
import { dateBR } from '@/utils/format'
import NotFoundView from './NotFoundView.vue'

const route = useRoute()
const news = ref<NewsDetail | null>(null)
const missing = ref(false)

watch(() => route.params.id, async (id) => {
  news.value = null
  missing.value = false
  try { news.value = await get<NewsDetail>(`/api/news/${id}`) } catch { missing.value = true }
}, { immediate: true })
useTitle(computed(() => news.value?.title))
</script>

<template>
  <NotFoundView v-if="missing" />
  <div v-else-if="news" class="page">
    <div class="container" style="padding-top:48px;padding-bottom:64px">
      <article class="news-article">
        <h1 class="section__title" style="text-align:left">{{ news.title }}</h1>
        <p class="news-article__meta">{{ dateBR(news.publishedAt) }}<template v-if="news.author"> · {{ news.author }}</template></p>
        <img v-if="news.image" class="news-article__cover" :src="news.image" :alt="news.title" />
        <!-- Conteúdo rico do editor do admin (confiável), igual às páginas do CMS. -->
        <div class="page__rich-content" v-html="news.contentHtml ?? ''"></div>
        <p style="margin-top:40px"><RouterLink :to="{ path: '/', hash: '#noticias' }" class="news-article__back"><i class="bi bi-arrow-left"></i> Voltar para as notícias</RouterLink></p>
      </article>
    </div>
  </div>
</template>
