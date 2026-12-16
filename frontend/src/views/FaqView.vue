<script setup lang="ts">
import { computed, ref } from 'vue'
import { get } from '@/api/client'
import type { FaqPayload } from '@/api/types'
import { useResource, useTitle } from '@/composables/page'

useTitle('Dúvidas Frequentes')
const { data } = useResource(() => get<FaqPayload>('/api/faq'))

const cat = ref('')
const query = ref('')

const visible = (f: FaqPayload['faqs'][number]) => {
  const q = query.value.trim().toLowerCase()
  return q ? `${f.question} ${f.answer}`.toLowerCase().includes(q) : !cat.value || f.category === cat.value
}
const groups = computed(() =>
  (data.value?.categories ?? [])
    .map((c) => ({ ...c, faqs: (data.value?.faqs ?? []).filter((f) => f.category === c.slug && visible(f)) }))
    .filter((g) => g.faqs.length),
)
const noResult = computed(() => !!data.value?.faqs.length && !!query.value.trim() && groups.value.length === 0)

// A busca zera a aba de categoria (como na página legada); trocar de aba limpa a busca.
const pick = (slug: string) => { cat.value = slug; query.value = '' }
const onSearch = () => { cat.value = '' }
</script>

<template>
  <div v-if="data">
    <div class="faq-hero">
      <div class="container">
        <h1 class="faq-hero__title">Dúvidas Frequentes</h1>
        <p class="faq-hero__sub">Encontre respostas rápidas para as perguntas mais comuns</p>
        <div class="faq-search-wrap">
          <i class="bi bi-search faq-search-icon" aria-hidden="true"></i>
          <input v-model="query" type="search" class="faq-search" placeholder="Buscar pergunta..." autocomplete="off" @input="onSearch" />
        </div>
      </div>
    </div>

    <section class="section" style="padding-top:52px;padding-bottom:72px">
      <div class="container" style="max-width:780px">
        <div v-if="data.categories.length > 1" class="faq-cats">
          <button type="button" class="faq-cat-btn" :class="{ 'is-active': !cat }" @click="pick('')">Todas as categorias</button>
          <button v-for="c in data.categories" :key="c.slug" type="button" class="faq-cat-btn" :class="{ 'is-active': cat === c.slug }" @click="pick(c.slug)">{{ c.name }}</button>
        </div>

        <div v-if="!data.faqs.length" class="faq-none">
          <i class="bi bi-question-circle" style="font-size:2.4rem;display:block;margin-bottom:12px"></i>
          Nenhuma pergunta cadastrada no momento.
        </div>

        <div v-for="g in groups" :key="g.slug" class="faq-group">
          <h2 class="faq-group-title">{{ g.name }}</h2>
          <details v-for="f in g.faqs" :key="f.id" class="faq-item">
            <summary class="faq-item__q"><span>{{ f.question }}</span><i class="bi bi-chevron-down faq-item__chevron" aria-hidden="true"></i></summary>
            <div class="faq-item__a" style="white-space: pre-line">{{ f.answer }}</div>
          </details>
        </div>

        <div v-if="noResult" class="faq-none">
          <i class="bi bi-search" style="font-size:2rem;display:block;margin-bottom:10px"></i>
          Nenhuma pergunta encontrada para sua busca.
        </div>
      </div>
    </section>
  </div>
</template>
