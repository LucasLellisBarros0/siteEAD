<script setup lang="ts">
import { computed, nextTick, reactive, ref } from 'vue'
import { ApiError, get, post } from '@/api/client'
import type { ContactPayload } from '@/api/types'
import { useResource, useTitle } from '@/composables/page'
import { telHref, waHref } from '@/utils/format'

useTitle('Atendimento')
const { data } = useResource(() => get<ContactPayload>('/api/contact'))

const selected = ref<number | null>(null)
const tutoria = ref<HTMLElement | null>(null)
const detail = ref<HTMLElement | null>(null)
const tutorFilter = ref('all')
const cards = computed(() => data.value?.cards ?? [])
const tutorsOpen = computed(() => cards.value.some((c) => c.id === selected.value && c.showTutors))
const visibleTutors = computed(() => (data.value?.tutors ?? []).filter((t) => tutorFilter.value === 'all' || [...t.courses, ...t.modalities].includes(tutorFilter.value)))
const initials = (name: string) => name.slice(0, 2).toUpperCase()

// Clicar de novo no card aberto fecha (comportamento legado).
async function open(id: number) {
  selected.value = selected.value === id ? null : id
  await nextTick()
  if (selected.value === null) return
  const el = tutorsOpen.value ? tutoria.value : detail.value
  el?.scrollIntoView({ behavior: 'smooth', block: tutorsOpen.value ? 'start' : 'nearest' })
}
const active = computed(() => cards.value.find((c) => c.id === selected.value && !c.showTutors))
const colClass = computed(() => {
  const c = active.value
  const n = (c?.localImage ? 1 : 0) + (c?.mapsEmbed ? 1 : 0)
  return n === 2 ? 'contact-detail__cols-3' : n === 1 ? 'contact-detail__cols-2' : ''
})

// ── Formulário ──
const form = reactive({ name: '', lastName: '', email: '', registration: '', topic: '', message: '' })
const sending = ref(false)
const sent = ref(false)
const error = ref('')
async function send() {
  sending.value = true
  sent.value = false
  error.value = ''
  try {
    await post('/api/contact', { ...form })
    sent.value = true
    Object.assign(form, { name: '', lastName: '', email: '', registration: '', topic: '', message: '' })
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 429
      ? 'Muitas mensagens enviadas em sequência. Tente novamente em alguns minutos.'
      : e instanceof ApiError && Object.keys(e.errors).length ? e.message : 'Não foi possível enviar sua mensagem. Tente novamente.'
  } finally { sending.value = false }
}
</script>

<template>
  <div v-if="data">
    <div class="contact-hero">
      <div class="container">
        <h1 class="contact-hero__title">Atendimento</h1>
        <p class="contact-hero__sub">Escolha o canal de atendimento mais próximo de você</p>
      </div>
    </div>

    <section class="section" style="padding-top:56px;padding-bottom:60px">
      <div class="container">
        <template v-if="cards.length">
          <div class="contact-grid">
            <div v-for="c in cards" :key="c.id" class="contact-card" :class="{ 'is-selected': selected === c.id }" role="button" tabindex="0"
                 @click="open(c.id)" @keydown.enter.prevent="open(c.id)" @keydown.space.prevent="open(c.id)">
              <img v-if="c.image" :src="c.image" :alt="c.title" class="contact-card__bg" />
              <div v-else class="contact-card__bg contact-card__bg--placeholder"></div>
              <div class="contact-card__overlay"></div>
              <div class="contact-card__body">
                <span class="contact-card__title">{{ c.title }}</span>
                <span class="contact-card__cta">{{ c.showTutors ? data.tutoriaLabel : 'Ver detalhes' }} <i class="bi bi-arrow-right"></i></span>
              </div>
            </div>
          </div>

          <div v-if="active" ref="detail">
            <div class="contact-detail is-open">
              <div class="contact-detail__header">
                <div class="contact-detail__header-left">
                  <div class="contact-detail__header-icon"><i class="bi bi-building"></i></div>
                  <div>
                    <div class="contact-detail__name">{{ active.title }}</div>
                    <div class="contact-detail__name-sub">Informações de Atendimento</div>
                  </div>
                </div>
                <button type="button" class="contact-detail__close" aria-label="Fechar" @click.stop="selected = null"><i class="bi bi-x-lg"></i></button>
              </div>
              <div class="contact-detail__grid" :class="colClass">
                <div class="contact-detail__info">
                  <div v-if="active.hours" class="tutor-card__info">
                    <div class="tutor-card__info-icon" :style="{ background: active.sections.hours.color }"><i class="bi" :class="active.sections.hours.icon"></i></div>
                    <div class="tutor-card__info-text">
                      <span class="tutor-card__info-label">Horário de Atendimento</span>
                      <span class="tutor-card__info-value" style="white-space: pre-line">{{ active.hours }}</span>
                    </div>
                  </div>
                  <div v-if="active.phones.length" class="tutor-card__info">
                    <div class="tutor-card__info-icon" :style="{ background: active.sections.phone.color }"><i class="bi" :class="active.sections.phone.icon"></i></div>
                    <div class="tutor-card__info-text">
                      <span class="tutor-card__info-label">Telefone{{ active.phones.length > 1 ? 's' : '' }}</span>
                      <a v-for="p in active.phones" :key="p" :href="telHref(p)" class="tutor-card__info-value">{{ p }}</a>
                    </div>
                  </div>
                  <div v-if="active.whatsapps.length" class="tutor-card__info">
                    <div class="tutor-card__info-icon" :style="{ background: active.sections.whatsapp.color }"><i class="bi" :class="active.sections.whatsapp.icon"></i></div>
                    <div class="tutor-card__info-text">
                      <span class="tutor-card__info-label">WhatsApp{{ active.whatsapps.length > 1 ? 's' : '' }}</span>
                      <a v-for="w in active.whatsapps" :key="w" :href="waHref(w)" target="_blank" rel="noopener" class="tutor-card__info-value" style="color:#15803d">{{ w }}</a>
                    </div>
                  </div>
                  <div v-if="active.emails.length" class="tutor-card__info">
                    <div class="tutor-card__info-icon" :style="{ background: active.sections.email.color }"><i class="bi" :class="active.sections.email.icon"></i></div>
                    <div class="tutor-card__info-text">
                      <span class="tutor-card__info-label">E-mail{{ active.emails.length > 1 ? 's' : '' }}</span>
                      <a v-for="m in active.emails" :key="m" :href="`mailto:${m}`" class="tutor-card__info-value">{{ m }}</a>
                    </div>
                  </div>
                  <div v-if="active.address" class="tutor-card__info">
                    <div class="tutor-card__info-icon" :style="{ background: active.sections.address.color }"><i class="bi" :class="active.sections.address.icon"></i></div>
                    <div class="tutor-card__info-text">
                      <span class="tutor-card__info-label">Localização</span>
                      <span class="tutor-card__info-value" style="white-space: pre-line">{{ active.address }}</span>
                    </div>
                  </div>
                </div>
                <div v-if="active.localImage" class="contact-detail__photo"><img :src="active.localImage" :alt="active.title" /></div>
                <div v-if="active.mapsEmbed" class="contact-detail__map">
                  <iframe :src="active.mapsEmbed" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" :title="`Mapa — ${active.title}`"></iframe>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </section>

    <section v-if="data.tutors.length && tutorsOpen" id="tutoria" ref="tutoria" class="section" style="padding-top:64px;padding-bottom:80px">
      <div class="container">
        <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem);margin-bottom:8px">{{ data.tutoriaLabel }}</h2>
        <p style="text-align:center;color:#6b7280;margin:0 0 36px">Encontre seu tutor e tire suas dúvidas</p>
        <div v-if="data.tutorTags.length > 1" class="tutor-filters">
          <button type="button" class="tutor-filter" :class="{ 'is-active': tutorFilter === 'all' }" @click="tutorFilter = 'all'">Todos</button>
          <button v-for="t in data.tutorTags" :key="t" type="button" class="tutor-filter" :class="{ 'is-active': tutorFilter === t }" @click="tutorFilter = t">{{ t }}</button>
        </div>
        <div class="tutor-grid">
          <div v-for="t in visibleTutors" :key="t.id" class="tutor-card">
            <div class="tutor-card__photo">
              <img v-if="t.photo" :src="t.photo" :alt="t.name" />
              <span v-else>{{ initials(t.name) }}</span>
            </div>
            <div class="tutor-card__body">
              <div class="tutor-card__info tutor-card__info--name"><strong class="tutor-card__name">{{ t.name }}</strong></div>
              <div class="tutor-card__infos">
                <div v-if="t.schedule" class="tutor-card__info">
                  <div class="tutor-card__info-icon"><i class="bi bi-clock-fill"></i></div>
                  <div class="tutor-card__info-text"><span class="tutor-card__info-label">Horário de Tutoria</span><span class="tutor-card__info-value">{{ t.schedule }}</span></div>
                </div>
                <div v-if="t.email" class="tutor-card__info">
                  <div class="tutor-card__info-icon" style="background:#fd429f"><i class="bi bi-envelope-fill"></i></div>
                  <div class="tutor-card__info-text"><span class="tutor-card__info-label">E-mail</span><a :href="`mailto:${t.email}`" class="tutor-card__info-value">{{ t.email }}</a></div>
                </div>
              </div>
              <div v-if="t.courses.length || t.modalities.length" class="tutor-card__info tutor-card__info--tags">
                <div class="tutor-card__info-icon" style="background:#7c3aed"><i class="bi bi-tag-fill"></i></div>
                <div class="tutor-card__tags">
                  <span v-for="c in t.courses" :key="'c' + c" class="tutor-card__tag tutor-card__tag--course">{{ c }}</span>
                  <span v-for="m in t.modalities" :key="'m' + m" class="tutor-card__tag tutor-card__tag--mod">{{ m }}</span>
                </div>
              </div>
              <div v-if="t.avaChatUrl" class="tutor-card__info tutor-card__info--ava">
                <a :href="t.avaChatUrl" target="_blank" rel="noopener" class="tutor-card__ava-btn"><i class="bi bi-chat-dots-fill"></i> Chat AVA</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section v-if="data.form.enabled ?? true" id="contato-form" class="section section--soft" style="padding-top:64px;padding-bottom:80px">
      <div class="container">
        <div class="contact-form-wrap">
          <div class="contact-form-head">
            <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem);margin-bottom:8px">{{ data.form.title || 'Envie uma mensagem' }}</h2>
            <p v-if="data.form.subtitle" style="text-align:center;opacity:.65;margin:0 0 32px">{{ data.form.subtitle }}</p>
            <div v-else style="margin-bottom:32px"></div>
          </div>
          <div v-if="sent" class="contact-alert contact-alert--success"><i class="bi bi-check-circle-fill"></i> Mensagem enviada com sucesso! Em breve entraremos em contato.</div>
          <div v-else-if="error" class="contact-alert contact-alert--error"><i class="bi bi-exclamation-circle-fill"></i> {{ error }}</div>

          <form class="contact-form" novalidate @submit.prevent="send">
            <div class="contact-form__row">
              <div class="contact-form__field"><label>Nome <span class="contact-form__req">*</span></label><input v-model="form.name" type="text" placeholder="Seu nome" required /></div>
              <div class="contact-form__field"><label>Sobrenome</label><input v-model="form.lastName" type="text" placeholder="Seu sobrenome" /></div>
            </div>
            <div class="contact-form__row">
              <div class="contact-form__field"><label>E-mail <span class="contact-form__req">*</span></label><input v-model="form.email" type="email" placeholder="seu@email.com" required /></div>
              <div class="contact-form__field"><label>Matrícula</label><input v-model="form.registration" type="text" placeholder="Número de matrícula" /></div>
            </div>
            <div class="contact-form__field"><label>Assunto <span class="contact-form__req">*</span></label><input v-model="form.topic" type="text" placeholder="Assunto da mensagem" required /></div>
            <div class="contact-form__field"><label>Mensagem <span class="contact-form__req">*</span></label><textarea v-model="form.message" rows="5" placeholder="Escreva sua mensagem aqui…" required></textarea></div>
            <button type="submit" class="contact-form__btn" :disabled="sending"><i class="bi bi-send-fill"></i> Enviar</button>
          </form>
        </div>
      </div>
    </section>
  </div>
</template>
