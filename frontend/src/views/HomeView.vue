<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { get } from '@/api/client'
import type { HomePayload, NewsCard } from '@/api/types'
import SmartLink from '@/components/SmartLink.vue'
import { useResource, useTitle } from '@/composables/page'
import { dateBR, heroUrl, isExternal } from '@/utils/format'

const { data } = useResource(() => get<HomePayload>('/api/home'))
useTitle(computed(() => data.value?.content.site?.site_name ?? 'UNIVAG EAD'))

const content = computed(() => data.value?.content ?? {})
const slides = computed(() => data.value?.heroSlides ?? [])
const scholarshipItems = computed(() => ((content.value.scholarships?.items ?? []) as { label?: string; url?: string }[]).filter((i) => i.label))
const scholarshipsCover = computed(() => data.value?.images.scholarships_cover)
const showScholarships = computed(() => content.value.scholarships?.enabled && (scholarshipItems.value.length || scholarshipsCover.value))

// ── Hero (troca automática a cada 6s, setas, pontos e deslize no toque) ──
const current = ref(0)
let timer: number | undefined
const move = (dir: number) => { current.value = (current.value + dir + slides.value.length) % slides.value.length }
const restart = () => { window.clearInterval(timer); timer = window.setInterval(() => move(1), 6000) }
const go = (dir: number) => { move(dir); restart() }
let touchX = 0
const onTouchEnd = (e: TouchEvent) => {
  const diff = touchX - e.changedTouches[0].clientX
  if (Math.abs(diff) >= 40) go(diff > 0 ? 1 : -1)
}
onMounted(restart)
onBeforeUnmount(() => window.clearInterval(timer))

const cardUrl = (c: { url?: string; slug?: string }) => c.url || (c.slug === 'manuais' ? '/manuals' : c.slug ? `/page/${c.slug}` : '#')

// ── Modalidades: "Leia Mais" ──
const expanded = ref<Set<number>>(new Set())
const texts = ref<Record<number, HTMLElement | null>>({})
function toggleModality(id: number) {
  const next = new Set(expanded.value)
  next.has(id) ? next.delete(id) : next.add(id)
  expanded.value = next
}
const textStyle = (id: number) => ({ maxHeight: expanded.value.has(id) ? `${texts.value[id]?.scrollHeight ?? 1000}px` : '160px' })

// ── Notícias: grade (até 4) ou carrossel (mais de 4) ──
const track = ref<HTMLElement | null>(null)
const carousel = computed(() => (data.value?.newsRegular.length ?? 0) > 4)
function step(dir: number) {
  const card = track.value?.querySelector<HTMLElement>('.news-card')
  if (card) track.value!.scrollBy({ left: dir * (card.offsetWidth + 24), behavior: 'smooth' })
}
const newsLinkAttrs = (n: NewsCard) => (n.link && isExternal(n.link) ? { target: '_blank', rel: 'noopener' } : {})
</script>

<template>
  <div v-if="data">
    <section class="hero">
      <div class="hero__track" @touchstart.passive="touchX = $event.touches[0].clientX" @touchend.passive="onTouchEnd">
        <article v-for="(s, i) in slides" :key="i" class="hero__slide" :class="{ 'is-active': i === current }">
          <picture v-if="heroUrl(s.image) || heroUrl(s.image_mobile)">
            <source v-if="heroUrl(s.image_mobile)" media="(max-width:768px)" :srcset="heroUrl(s.image_mobile)" />
            <img class="hero__bg" :src="heroUrl(s.image) || heroUrl(s.image_mobile)" alt="banner" :loading="i ? 'lazy' : undefined" />
          </picture>
          <div v-if="(s.cta_label && s.cta_url) || (s.secondary_cta_label && s.secondary_cta_url)" class="hero__buttons">
            <SmartLink v-if="s.cta_label && s.cta_url" class="hero__btn hero__btn--primary" :href="s.cta_url">{{ s.cta_label }}</SmartLink>
            <SmartLink v-if="s.secondary_cta_label && s.secondary_cta_url" class="hero__btn hero__btn--secondary" :href="s.secondary_cta_url">{{ s.secondary_cta_label }}</SmartLink>
          </div>
        </article>
      </div>
      <button class="hero__arrow hero__arrow--prev" type="button" @click="go(-1)">&#8249;</button>
      <button class="hero__arrow hero__arrow--next" type="button" @click="go(1)">&#8250;</button>
      <div class="hero__dots">
        <button v-for="(_, i) in slides" :key="i" type="button" :class="{ 'is-active': i === current }" @click="current = i; restart()"></button>
      </div>
    </section>

    <section v-if="content.why_univag?.cards?.length" id="porque-univag" class="section section--dark">
      <div class="container">
        <h2 class="section__title section__title--light">{{ content.why_univag.title }}</h2>
        <div class="card-grid card-grid--4">
          <SmartLink v-for="(c, i) in content.why_univag.cards" :key="i" class="feature-card" :href="cardUrl(c)"
                     :style="c.filter_color ? { '--fc-filter': c.filter_color } : undefined">
            <div v-if="c.image" class="feature-card__img-wrap"><img :src="c.image" :alt="c.title" /></div>
            <span class="feature-card__icon">
              <i v-if="String(c.icon ?? '').startsWith('bi-')" class="bi" :class="c.icon" aria-hidden="true"></i>
              <template v-else>{{ c.icon }}</template>
            </span>
            <h3>{{ c.title }}</h3>
          </SmartLink>
        </div>
      </div>
    </section>

    <section v-if="content.courses?.items?.length" id="cursos" class="section">
      <div class="container">
        <div class="card-grid card-grid--courses">
          <template v-for="(c, i) in content.courses.items" :key="i">
            <SmartLink v-if="c.title" class="course-card" :href="c.url || '#'"
                       :style="c.image ? { backgroundImage: `linear-gradient(rgba(10,20,90,.78),rgba(10,20,90,.78)), url('${c.image}')` } : { background: '#1a2a6c' }">
              <h3>{{ c.title }}</h3>
              <div v-if="c.tags?.length" class="course-card__tags"><span v-for="t in c.tags" :key="t">{{ t }}</span></div>
            </SmartLink>
          </template>
        </div>
      </div>
    </section>

    <section v-if="data.modalities.length" id="modalidades" class="section section--soft">
      <div class="container">
        <h2 class="section__title">{{ content.modalities?.title ?? 'Modalidades' }}</h2>
        <div class="modality-list">
          <article v-for="(m, i) in data.modalities" :key="m.id" class="modality" :class="{ 'modality--reverse': i % 2 === 1 }">
            <img v-if="m.image" :src="m.image" :alt="m.title" />
            <div class="modality__content">
              <h3>{{ m.title }}</h3>
              <template v-if="m.content">
                <div :ref="(el) => (texts[m.id] = el as HTMLElement)" class="modality__text" :class="{ 'is-expanded': expanded.has(m.id) }" :style="textStyle(m.id)">
                  <p style="white-space: pre-line">{{ m.content }}</p>
                </div>
                <button class="modality__read-more" :aria-expanded="expanded.has(m.id)" @click="toggleModality(m.id)">
                  {{ expanded.has(m.id) ? 'Leia Menos' : 'Leia Mais' }}
                </button>
              </template>
              <SmartLink v-if="m.ctaLabel && m.ctaUrl" class="btn" :href="m.ctaUrl">{{ m.ctaLabel }}</SmartLink>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section v-if="showScholarships" id="bolsas" class="bolsas">
      <div class="bolsas__inner">
        <div v-if="scholarshipsCover" class="bolsas__img"><img :src="scholarshipsCover" alt="" /></div>
        <div class="bolsas__content" :class="{ 'bolsas__content--full': !scholarshipsCover }">
          <h2 v-if="content.scholarships.title" class="bolsas__title">{{ content.scholarships.title }}</h2>
          <div v-if="scholarshipItems.length" class="bolsas__grid">
            <SmartLink v-for="(s, i) in scholarshipItems" :key="i" class="bolsas__item" :href="s.url || '#'"><span class="bolsas__tri"></span>{{ s.label }}</SmartLink>
          </div>
        </div>
      </div>
    </section>

    <section v-if="data.newsFeatured || data.newsRegular.length" id="noticias" class="section">
      <div class="container">
        <h2 class="section__title">{{ content.news?.title ?? 'Notícias' }}</h2>

        <component :is="data.newsFeatured.link ? 'a' : 'div'" v-if="data.newsFeatured" class="news-featured"
                   :href="data.newsFeatured.link ?? undefined" v-bind="newsLinkAttrs(data.newsFeatured)">
          <template v-if="data.newsFeatured.image">
            <div class="news-featured__bg" :style="{ backgroundImage: `url('${data.newsFeatured.image}')` }"></div>
            <div class="news-featured__img-col"><img :src="data.newsFeatured.image" :alt="data.newsFeatured.title" /></div>
          </template>
          <div v-else class="news-featured__img-col"></div>
          <div class="news-featured__body">
            <span>{{ dateBR(data.newsFeatured.publishedAt) }}</span>
            <h3>{{ data.newsFeatured.title }}</h3>
            <p v-if="data.newsFeatured.excerpt">{{ data.newsFeatured.excerpt }}</p>
          </div>
        </component>

        <div v-if="data.newsRegular.length" :class="carousel ? 'news-carousel' : undefined">
          <button v-if="carousel" type="button" class="news-carousel__btn news-carousel__btn--prev" aria-label="Anterior" @click="step(-1)"><i class="bi bi-chevron-left"></i></button>
          <div ref="track" :class="carousel ? 'news-carousel__track' : 'news-grid'">
            <component :is="n.link ? 'a' : 'div'" v-for="n in data.newsRegular" :key="n.id" class="news-card" :href="n.link ?? undefined" v-bind="newsLinkAttrs(n)">
              <img v-if="n.image" :src="n.image" :alt="n.title" loading="lazy" />
              <div v-else style="height:220px;background:#e0e4f0"></div>
              <span>{{ dateBR(n.publishedAt) }}</span>
              <h3>{{ n.title }}</h3>
            </component>
          </div>
          <button v-if="carousel" type="button" class="news-carousel__btn news-carousel__btn--next" aria-label="Próxima" @click="step(1)"><i class="bi bi-chevron-right"></i></button>
        </div>
      </div>
    </section>
  </div>
</template>
