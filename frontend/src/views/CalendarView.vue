<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { get } from '@/api/client'
import type { CalendarPayload } from '@/api/types'
import { useResource, useTitle } from '@/composables/page'
import { useSiteStore } from '@/stores/site'
import { addDays, dateBR, googleCalendarUrl, hexAlpha, parts, PT_MONTHS, PT_SHORT, todayIso } from '@/utils/format'

useTitle('Calendário Acadêmico')
const store = useSiteStore()
const { data } = useResource(() => get<CalendarPayload>('/api/calendar'))

const siteName = computed(() => store.data?.site.site_name ?? 'UNIVAG EAD')
const events = computed(() => data.value?.events ?? [])
const fallback = { label: 'Outros', color: '#6b7280' }
const catOf = (slug: string) => data.value?.categories.find((c) => c.slug === slug) ?? data.value?.categories.find((c) => c.slug === 'other') ?? fallback

const filter = ref('')
const filtered = computed(() => events.value.filter((e) => !filter.value || e.category === filter.value))
const grouped = computed(() => {
  const map = new Map<string, typeof events.value>()
  for (const e of filtered.value) {
    const key = e.start.slice(0, 7)
    map.set(key, [...(map.get(key) ?? []), e])
  }
  return [...map.entries()]
})
const today = todayIso()
const upcoming = computed(() => events.value.filter((e) => e.start >= today && e.start <= addDays(today, 60)).slice(0, 5))

// ── Destaque: carrossel vertical focado no próximo evento a partir de hoje ──
const focus = ref(0)
const Y_OFF = [0, 118, 210], SCALES = [1, 0.74, 0.56], OPACS = [1, 0.42, 0.18], BLURS = [0, 4, 8]
watch(events, (list) => {
  const i = list.findIndex((e) => e.start >= today)
  focus.value = i === -1 ? Math.max(0, list.length - 1) : i
}, { immediate: true })
const go = (d: number) => { focus.value = Math.min(events.value.length - 1, Math.max(0, focus.value + d)) }
function itemStyle(idx: number) {
  const dist = idx - focus.value, ad = Math.abs(dist), hidden = ad > 2
  const y = hidden ? Y_OFF[2] * 1.6 * Math.sign(dist || 1) : Y_OFF[ad] * Math.sign(dist)
  return {
    transform: `translateY(calc(-50% + ${y}px)) scale(${hidden ? 0.38 : SCALES[ad]})`,
    opacity: hidden ? 0 : OPACS[ad],
    filter: !hidden && BLURS[ad] > 0 ? `blur(${BLURS[ad]}px)` : '',
    zIndex: hidden ? 0 : 10 - ad,
    pointerEvents: hidden || ad !== 0 ? ('none' as const) : ('auto' as const),
  }
}
const onKey = (e: KeyboardEvent) => {
  if (e.key === 'ArrowUp') { go(-1); e.preventDefault() }
  if (e.key === 'ArrowDown') { go(1); e.preventDefault() }
}
let touchY: number | null = null
const onTouchEnd = (e: TouchEvent) => {
  if (touchY === null) return
  const dy = touchY - e.changedTouches[0].clientY
  if (Math.abs(dy) > 40) go(dy > 0 ? 1 : -1)
  touchY = null
}
onMounted(() => document.addEventListener('keydown', onKey))
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
const print = () => window.print()
const endLabel = (e: { start: string; end: string }) => (e.end && e.end !== e.start ? `até ${dateBR(e.end)}` : '')
</script>

<template>
  <div v-if="data">
    <div class="calendar-hero">
      <div class="container">
        <!-- Logo + ano: visível só na impressão, dentro do hero escuro -->
        <div class="cal-print-logo">
          <img v-if="data.printLogo" :src="data.printLogo" :alt="siteName" />
          <span v-else class="cal-print-logo__text">{{ siteName }}</span>
          <span class="cal-print-logo__year">Calendário Acadêmico {{ new Date().getFullYear() }}</span>
        </div>
        <h1 class="calendar-hero__title">Calendário Acadêmico</h1>
        <p class="calendar-hero__sub">Acompanhe as datas importantes do seu semestre</p>
      </div>
    </div>

    <section v-if="events.length" class="cal-spotlight-section">
      <div class="container">
        <div class="cal-spot">
          <p class="cal-spot__label"><i class="bi bi-calendar-event-fill"></i> Calendário Acadêmico EAD — evento em destaque</p>
          <button class="cal-spot__arrow" aria-label="Evento anterior" :disabled="focus <= 0" @click="go(-1)">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15" /></svg>
          </button>
          <div class="cal-spot__track" @touchstart.passive="touchY = $event.touches[0].clientY" @touchend.passive="onTouchEnd">
            <div v-for="(ev, idx) in events" :key="ev.id" class="cal-spot__item" :style="itemStyle(idx)" :data-active="idx === focus ? '1' : '0'"
                 :aria-hidden="idx !== focus" @click="focus = idx">
              <div class="cal-spot__card" :style="{ '--cc': catOf(ev.category).color, '--cc-bg': hexAlpha(catOf(ev.category).color, 0.13) }">
                <div class="cal-spot__badge">
                  <span class="cal-spot__badge-day">{{ parts(ev.start).day }}</span>
                  <span class="cal-spot__badge-mon">{{ PT_SHORT[parts(ev.start).month] }}</span>
                  <span class="cal-spot__badge-yr">{{ parts(ev.start).year }}</span>
                </div>
                <div class="cal-spot__info">
                  <span class="cal-spot__tag">{{ catOf(ev.category).label }}</span>
                  <h3 class="cal-spot__title">{{ ev.title }}</h3>
                  <p v-if="ev.description" class="cal-spot__desc">{{ ev.description }}</p>
                  <div class="cal-spot__foot">
                    <span v-if="endLabel(ev)" class="cal-spot__range">{{ endLabel(ev) }}</span><span v-else></span>
                    <a class="cal-spot__gcal-link" :href="googleCalendarUrl(ev)" target="_blank" rel="noopener">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" /><line x1="3" y1="9" x2="21" y2="9" /><line x1="8" y1="2" x2="8" y2="6" stroke-linecap="round" /><line x1="16" y1="2" x2="16" y2="6" stroke-linecap="round" /></svg>Google Agenda
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <button class="cal-spot__arrow" aria-label="Próximo evento" :disabled="focus >= events.length - 1" @click="go(1)">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9" /></svg>
          </button>
          <p class="cal-spot__counter">Evento {{ focus + 1 }} de {{ events.length }}</p>
        </div>
      </div>
    </section>

    <section class="section" style="padding-top:48px;padding-bottom:72px">
      <div class="container">
        <div class="cal-toolbar">
          <div class="cal-filter">
            <button type="button" class="cal-filter-btn" :class="{ 'is-active': !filter }" @click="filter = ''">Todos</button>
            <button v-for="c in data.categories" :key="c.slug" type="button" class="cal-filter-btn" :class="{ 'is-active': filter === c.slug }" @click="filter = c.slug">
              <span class="cal-dot" :style="{ background: c.color }"></span>{{ c.label }}
            </button>
          </div>
          <a v-if="data.pdfUrl" class="cal-pdf-btn" :href="data.pdfUrl" target="_blank" rel="noopener" download>
            <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626"></i> Baixar Calendário PDF
          </a>
          <button v-else type="button" class="cal-pdf-btn" @click="print">
            <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626"></i> Baixar Calendário PDF
          </button>
        </div>

        <div style="display:flex;gap:32px;align-items:flex-start" class="cal-layout">
          <div id="cal-main" style="flex:1;min-width:0">
            <div v-if="!events.length" class="cal-empty">
              <i class="bi bi-calendar3" style="font-size:2.4rem;display:block;margin-bottom:12px"></i>
              Nenhum evento cadastrado no momento.
            </div>
            <div v-for="[month, list] in grouped" :key="month" class="cal-month-group">
              <h2 class="cal-month-label">{{ PT_MONTHS[Number(month.slice(5))] }} {{ month.slice(0, 4) }}</h2>
              <div v-for="ev in list" :key="ev.id" class="cal-event" :style="{ borderLeftColor: catOf(ev.category).color }">
                <div class="cal-event__date" :style="{ color: catOf(ev.category).color }">
                  <span class="cal-event__day">{{ parts(ev.start).day }}</span>
                  <span class="cal-event__mon">{{ PT_SHORT[parts(ev.start).month] }}</span>
                </div>
                <div class="cal-event__body">
                  <h3 class="cal-event__title">{{ ev.title }}</h3>
                  <div class="cal-event__meta">
                    <span class="cal-event__cat" :style="{ background: catOf(ev.category).color + '22', color: catOf(ev.category).color }">{{ catOf(ev.category).label }}</span>
                    <span v-if="endLabel(ev)" class="cal-event__range">{{ endLabel(ev) }}</span>
                  </div>
                  <p v-if="ev.description" class="cal-event__desc">{{ ev.description }}</p>
                </div>
                <a class="cal-event__gcal" :href="googleCalendarUrl(ev)" target="_blank" rel="noopener" title="Adicionar ao Google Agenda">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" stroke="#1a73e8" stroke-width="2" />
                    <line x1="3" y1="9" x2="21" y2="9" stroke="#1a73e8" stroke-width="2" />
                    <line x1="8" y1="2" x2="8" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round" />
                    <line x1="16" y1="2" x2="16" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round" />
                  </svg>
                  Google Agenda
                </a>
              </div>
            </div>
          </div>

          <aside v-if="upcoming.length" class="cal-sidebar" style="width:260px;flex-shrink:0;position:sticky;top:24px">
            <div class="cal-upcoming">
              <p class="cal-upcoming__title"><i class="bi bi-alarm-fill" style="margin-right:6px"></i>Próximos eventos</p>
              <div v-for="ev in upcoming" :key="ev.id" class="cal-upcoming-item">
                <span class="cal-upcoming-item__dot" :style="{ background: catOf(ev.category).color }"></span>
                <span class="cal-upcoming-item__title">{{ ev.title }}</span>
                <span class="cal-upcoming-item__date">{{ dateBR(ev.start).slice(0, 5) }}</span>
              </div>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </div>
</template>

<style>
/* Tela: logo de impressão oculto */
.cal-print-logo { display: none; }
@media print {
  * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  .topbar, .header, .nav, .cal-spotlight-section, .cal-toolbar, .cal-sidebar, footer, .wa-float, .cal-event__gcal, #cookie-banner { display: none !important; }
  body { background: #fff !important; color: #111 !important; margin: 0; padding: 0 !important; }
  main { padding: 0 !important; }
  .cal-layout { flex-direction: column !important; }
  #cal-main { width: 100% !important; padding-top: 20px !important; }
  @page { margin: 14mm 0 18mm; }
  .calendar-hero { background: #0d0f5e !important; padding: 32px 40px 28px !important; margin: 0 !important; text-align: center; }
  .calendar-hero__title, .calendar-hero__sub { display: none !important; }
  .cal-print-logo { display: flex !important; flex-direction: column; align-items: center; gap: 0; }
  .cal-print-logo img { height: 52px; width: auto; margin-bottom: 20px; }
  .cal-print-logo__text { color: #fff; font-weight: 900; font-size: 20px; }
  .cal-print-logo__year { color: rgba(255,255,255,.95); font-size: 20px; font-weight: 800; letter-spacing: .22em; text-transform: uppercase; border-top: 1px solid rgba(255,255,255,.25); margin-top: 20px; padding-top: 16px; width: 100%; text-align: center; }
  .section { padding: 0 !important; }
  .container { padding: 0 40px !important; max-width: 100% !important; }
  .cal-month-label { background: #0d0f5e !important; color: #fff !important; padding: 5px 12px !important; border-radius: 6px !important; font-size: 11px !important; margin: 0 0 8px !important; }
  .cal-month-group { background: transparent !important; border-radius: 0 !important; box-shadow: none !important; margin-bottom: 16px !important; break-inside: avoid; page-break-inside: avoid; }
  .cal-event { padding: 8px 10px !important; border-left-width: 3px !important; break-inside: avoid; page-break-inside: avoid; box-shadow: none !important; }
  .cal-event__title { font-size: 13px !important; }
  .cal-event__day { font-size: 20px !important; }
  .cal-event__mon, .cal-event__cat { font-size: 10px !important; }
  .cal-event__cat { padding: 2px 7px !important; }
  .cal-event__desc { font-size: 11px !important; }
}
</style>
