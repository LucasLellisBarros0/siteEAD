<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import { get } from '@/api/client'
import type { NivelamentoPayload } from '@/api/types'
import { useResource, useTitle } from '@/composables/page'
import { dateLong, parts, PT_SHORT } from '@/utils/format'

useTitle('Cursos de Nivelamento')
const { data } = useResource(() => get<NivelamentoPayload>('/api/nivelamento'))
const open = ref<Set<number>>(new Set())
const toggle = (id: number) => { const n = new Set(open.value); n.has(id) ? n.delete(id) : n.add(id); open.value = n }

// Efeito 3D do certificado (vanilla-tilt), aplicado depois que os cursos aparecem.
watch(data, async (d) => {
  if (!d?.courses.length) return
  await nextTick()
  const { default: VanillaTilt } = await import('vanilla-tilt')
  VanillaTilt.init(Array.from(document.querySelectorAll<HTMLElement>('.js-tilt')), { max: 8, perspective: 1000, glare: true, 'max-glare': 0.18, scale: 1.02, speed: 500 })
})
const rangeText = (s: string, e: string) => (s && e ? '' : s ? `A partir de ${dateLong(s)}` : `Até ${dateLong(e)}`)
</script>

<template>
  <div v-if="data">
    <div class="nivel-hero">
      <div class="nivel-hero__bg" :style="data.heroCover ? { backgroundImage: `url('${data.heroCover}')` } : undefined"></div>
      <div class="nivel-hero__overlay"></div>
      <div class="nivel-hero__body container">
        <p class="nivel-hero__label">UNIVAG EAD</p>
        <h1 class="nivel-hero__title">{{ data.heroTitle }}</h1>
        <p class="nivel-hero__sub" style="white-space: pre-line">{{ data.heroSubtitle }}</p>
        <div v-if="data.courses.length > 1" class="nivel-hero__tabs">
          <a v-for="c in data.courses" :key="c.id" class="nivel-hero__tab" :href="`#curso-${c.id}`">{{ c.title }}</a>
        </div>
      </div>
    </div>

    <div v-if="!data.courses.length" style="text-align:center;padding:80px 24px;color:#9ca3af">Nenhum curso disponível no momento.</div>

    <section v-for="(c, i) in data.courses" :id="`curso-${c.id}`" :key="c.id" class="nivel-detail" :class="{ 'nivel-detail--alt': i % 2 === 1 }">
      <div class="container">
        <h2 class="nivel-course__title">{{ c.title }}</h2>
        <div class="nivel-detail__grid">
          <div class="nivel-col-cert">
            <div class="nivel-tilt js-tilt">
              <img v-if="c.certificate" :src="c.certificate" :alt="`Certificado – ${c.title}`" class="nivel-cert-img" />
              <div v-else class="nivel-cert-ph"><i class="bi bi-award-fill"></i><span>Certificado</span></div>
            </div>
            <div class="nivel-cert-card">
              <div class="nivel-cert-card__icon"><i class="bi bi-patch-check-fill"></i></div>
              <div class="nivel-cert-card__body">
                <span class="nivel-cert-card__label">Incluso no curso</span>
                <span class="nivel-cert-card__title">Certificado de Conclusão</span>
              </div>
            </div>
          </div>

          <div class="nivel-col-info">
            <div class="nivel-info-boxes">
              <div v-if="c.cargaHoraria" class="nivel-info-box">
                <div class="nivel-info-box__badge nivel-info-box__badge--blue"><i class="bi bi-clock-fill nivel-info-box__badge-icon"></i></div>
                <div class="nivel-info-box__content"><span class="nivel-info-box__label">Carga Horária</span><span class="nivel-info-box__value">{{ c.cargaHoraria }}</span></div>
              </div>

              <div v-if="c.registrationStart || c.registrationEnd" class="nivel-info-box">
                <div class="nivel-info-box__badge nivel-info-box__badge--pink">
                  <template v-if="c.registrationStart">
                    <span class="nivel-info-box__badge-day">{{ parts(c.registrationStart).day }}</span>
                    <span class="nivel-info-box__badge-mon">{{ PT_SHORT[parts(c.registrationStart).month] }}</span>
                    <span class="nivel-info-box__badge-yr">{{ parts(c.registrationStart).year }}</span>
                  </template>
                  <i v-else class="bi bi-calendar-check-fill nivel-info-box__badge-icon"></i>
                </div>
                <div class="nivel-info-box__content">
                  <span class="nivel-info-box__label">Período de Inscrição</span>
                  <span class="nivel-info-box__value">
                    <template v-if="c.registrationStart && c.registrationEnd">{{ dateLong(c.registrationStart) }} <em>até</em> {{ dateLong(c.registrationEnd) }}</template>
                    <template v-else>{{ rangeText(c.registrationStart, c.registrationEnd) }}</template>
                  </span>
                </div>
              </div>

              <div v-if="c.classesStart" class="nivel-info-box">
                <div class="nivel-info-box__badge nivel-info-box__badge--light-blue">
                  <span class="nivel-info-box__badge-day">{{ parts(c.classesStart).day }}</span>
                  <span class="nivel-info-box__badge-mon">{{ PT_SHORT[parts(c.classesStart).month] }}</span>
                  <span class="nivel-info-box__badge-yr">{{ parts(c.classesStart).year }}</span>
                </div>
                <div class="nivel-info-box__content"><span class="nivel-info-box__label">Início das Aulas</span><span class="nivel-info-box__value">{{ dateLong(c.classesStart) }}</span></div>
              </div>
            </div>

            <div class="nivel-inst">
              <img v-if="c.instructorPhoto" :src="c.instructorPhoto" :alt="c.instructorName" class="nivel-inst__photo" />
              <div v-else class="nivel-inst__avatar"><i class="bi bi-person-fill"></i></div>
              <div class="nivel-inst__body">
                <div class="nivel-inst__role">Instrutor(a)</div>
                <div class="nivel-inst__name">{{ c.instructorName || 'A definir' }}</div>
                <a v-if="c.instructorEmail" :href="`mailto:${c.instructorEmail}`" class="nivel-inst__email"><i class="bi bi-envelope-fill"></i>{{ c.instructorEmail }}</a>
              </div>
            </div>

            <div class="nivel-btns">
              <a v-if="c.edital" :href="c.edital" target="_blank" rel="noopener" class="nivel-btn nivel-btn--edital"><i class="bi bi-file-earmark-pdf-fill"></i><span>Acessar Edital</span></a>
              <span v-else class="nivel-btn nivel-btn--disabled" aria-disabled="true"><i class="bi bi-file-earmark-pdf"></i><span>Edital em breve</span></span>

              <a v-if="c.enrollmentUrl?.trim()" :href="c.enrollmentUrl.trim()" target="_blank" rel="noopener" class="nivel-btn nivel-btn--enroll"><i class="bi bi-pencil-square"></i><span>Fazer Inscrição</span></a>
              <span v-else class="nivel-btn nivel-btn--disabled" aria-disabled="true"><i class="bi bi-pencil-square"></i><span>Fazer Inscrição</span></span>

              <button v-if="c.hasEmenta" type="button" class="nivel-btn nivel-btn--ementa" :class="{ 'is-active': open.has(c.id) }"
                      :aria-expanded="open.has(c.id)" :aria-controls="`ementa-${c.id}`" @click="toggle(c.id)">
                <i class="bi bi-list-columns-reverse"></i><span>Conteúdo Programático</span>
                <i class="bi bi-chevron-down nivel-btn__chev" :style="open.has(c.id) ? 'transform:rotate(180deg)' : ''"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Texto rico do editor do admin (confiável, igual a notícias/páginas). -->
        <div v-if="c.hasEmenta && open.has(c.id)" :id="`ementa-${c.id}`" class="nivel-ementa-wrap nivel-ementa-wrap--in">
          <p class="nivel-ementa-lbl"><i class="bi bi-list-columns-reverse"></i> Conteúdo Programático</p>
          <div class="nivel-ementa-body" v-html="c.ementaHtml"></div>
        </div>
      </div>
    </section>
  </div>
</template>
