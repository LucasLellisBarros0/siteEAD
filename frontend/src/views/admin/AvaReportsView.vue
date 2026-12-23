<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { get } from '@/api/client'
import { downloadCsv } from '@/admin/csv'
import { loadAvaMeta, optStyle, type AvaMeta } from '@/admin/ava'
import { useTitle } from '@/composables/page'

useTitle('Relatórios · Montagem AVA · Admin')

interface Row {
  id: number; recordedId?: number; phase: number; courseName: string | null; courseCode: string | null; responsible?: string | null; disciplineName: string; moodleId: string | null
  status: string | null; contentStatus?: string | null; source?: string | null; notes?: string | null
  slot?: number; weekLabel?: string | null; date?: string | null; overdue?: boolean; daysLate?: number;
  code?: string; issue?: string; area?: string | null; offerings?: number; hasControl?: boolean; complete?: boolean
  contentsStatus?: string | null; contentsAt?: string | null; offersStatus?: string | null; offersAt?: string | null; schedulesStatus?: string | null; schedulesAt?: string | null
  linkGenerated?: string | null; linkInAva?: string | null; linkSent?: string | null; zoomUrl?: string | null; visibility?: string | null; pendingAva?: boolean; pendingSend?: boolean
}
const meta = ref<AvaMeta | null>(null)
type Tab = 'pending' | 'links' | 'recorded' | 'funnel' | 'issues'
const tab = ref<Tab>('pending')
const TABS: { key: Tab; label: string; unit: string }[] = [
  { key: 'pending', label: 'Pendências por curso', unit: 'oferta(s) não pronta(s)' },
  { key: 'links', label: 'Links a enviar', unit: 'oferta(s) com link pendente' },
  { key: 'recorded', label: 'Aulas gravadas em aberto', unit: 'interação(ões) em aberto' },
  { key: 'funnel', label: 'Funil de entrega', unit: 'curso(s)/fase(s)' },
  { key: 'issues', label: 'Inconsistências', unit: 'ponto(s) a revisar' },
]
const unit = computed(() => TABS.find((t) => t.key === tab.value)!.unit)
const fmtDate = (d: string | null | undefined) => (d ? d.slice(8, 10) + '/' + d.slice(5, 7) + '/' + d.slice(0, 4) : '—')
const onlyLate = ref(false)
const termId = ref('')
const phase = ref('')
const course = ref('')
const rows = ref<Row[]>([])
const termName = ref('')
const loading = ref(true)
const copied = ref('')

async function load() {
  loading.value = true
  try {
    const r = await get<{ term: { id: number; name: string } | null; rows: Row[] }>(`/api/admin/ava/reports/${tab.value}${termId.value ? `?termId=${termId.value}` : ''}`)
    rows.value = r.rows; termName.value = r.term?.name ?? ''
  } finally { loading.value = false }
}
onMounted(async () => { meta.value = await loadAvaMeta(); await load() })
watch([tab, termId], load)

const filtered = computed(() => rows.value.filter((r) => (!phase.value || String(r.phase) === phase.value) && (!course.value || (r.courseName ?? '(sem curso)') === course.value) && (!onlyLate.value || tab.value !== 'recorded' || r.overdue)))
const courseNames = computed(() => [...new Set(rows.value.map((r) => r.courseName ?? '(sem curso)'))].sort((a, b) => a.localeCompare(b, 'pt-BR')))
const byCourse = computed(() => {
  const m = new Map<string, number>()
  for (const r of filtered.value) m.set(r.courseName ?? '(sem curso)', (m.get(r.courseName ?? '(sem curso)') ?? 0) + 1)
  return [...m.entries()].sort((a, b) => b[1] - a[1])
})
async function copy(t: string | null) { if (t) { await navigator.clipboard.writeText(t).catch(() => {}); copied.value = t } }

function exportCsv() {
  const t = termName.value.replace('/', '-')
  if (tab.value === 'recorded')
    return downloadCsv(`ava-aulas-gravadas-${t}.csv`, ['Fase', 'Curso', 'Disciplina', 'Shortname (ID Moodle)', 'Interação', 'Semana', 'Data', 'Status', 'Dias de atraso'],
      filtered.value.map((r) => [r.phase, r.courseName, r.disciplineName, r.moodleId, r.slot, r.weekLabel, fmtDate(r.date), r.status, r.daysLate || '']))
  if (tab.value === 'funnel')
    return downloadCsv(`ava-funil-${t}.csv`, ['Fase', 'Curso', 'Área', 'Ofertas', 'Responsável', 'Conteúdos', 'Data conteúdos', 'Ofertas (status)', 'Data ofertas', 'Cronogramas', 'Data cronogramas', 'Completo'],
      filtered.value.map((r) => [r.phase, r.courseName, r.area, r.offerings, r.responsible, r.contentsStatus, fmtDate(r.contentsAt), r.offersStatus, fmtDate(r.offersAt), r.schedulesStatus, fmtDate(r.schedulesAt), r.complete ? 'Sim' : 'Não']))
  if (tab.value === 'issues')
    return downloadCsv(`ava-inconsistencias-${t}.csv`, ['Fase', 'Curso', 'Disciplina', 'Shortname (ID Moodle)', 'Status', 'Problema'], filtered.value.map((r) => [r.phase, r.courseName, r.disciplineName, r.moodleId, r.status, r.issue]))
  if (tab.value === 'pending')
    downloadCsv(`ava-pendencias-${termName.value.replace('/', '-')}.csv`, ['Fase', 'Curso', 'Disciplina', 'Shortname (ID Moodle)', 'Status', 'Conteúdo', 'Backup/Sagah', 'Responsável', 'Observação'],
      filtered.value.map((r) => [r.phase, r.courseName, r.disciplineName, r.moodleId, r.status, r.contentStatus, r.source, r.responsible, r.notes]))
  else
    downloadCsv(`ava-links-${termName.value.replace('/', '-')}.csv`, ['Fase', 'Curso', 'Disciplina', 'Shortname (ID Moodle)', 'Status', 'Gerar link', 'Link no AVA', 'Link enviado', 'Link do Zoom', 'Visibilidade'],
      filtered.value.map((r) => [r.phase, r.courseName, r.disciplineName, r.moodleId, r.status, r.linkGenerated, r.linkInAva, r.linkSent, r.zoomUrl, r.visibility]))
}
</script>

<template>
  <div class="adm-row">
    <h1>Relatórios · Montagem AVA</h1>
    <select v-model="termId" class="adm-input" aria-label="Período">
      <option value="">Período mais recente</option>
      <option v-for="t in meta?.terms" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
    </select>
  </div>
  <div class="adm-actions ava-tabs">
    <button v-for="t in TABS" :key="t.key" class="adm-btn" :class="{ primary: tab === t.key }" @click="tab = t.key">{{ t.label }}</button>
  </div>

  <div class="adm-card mat-filters">
    <select v-model="phase" class="adm-input"><option value="">Todas as fases</option><option value="1">1ª fase</option><option value="2">2ª fase</option></select>
    <select v-model="course" class="adm-input"><option value="">Todos os cursos</option><option v-for="c in courseNames" :key="c">{{ c }}</option></select>
    <label v-if="tab === 'recorded'" class="adm-input"><input v-model="onlyLate" type="checkbox" /> só vencidas</label>
    <span v-else />
    <button class="adm-btn" :disabled="!filtered.length" @click="exportCsv">Exportar CSV</button>
  </div>

  <p v-if="loading">Carregando…</p>
  <template v-else>
    <p class="mat-total"><b>{{ filtered.length }}</b> {{ unit }}<template v-if="termName"> · período {{ termName }}</template></p>
    <div v-if="tab === 'pending' && byCourse.length" class="adm-card mat-chips">
      <button v-for="[c, n] in byCourse" :key="c" class="mat-chip" type="button" @click="course = c">{{ c }} · {{ n }}</button>
    </div>
    <table v-if="filtered.length && tab === 'funnel'" class="ava-rt">
      <thead><tr><th>Curso</th><th>Fase</th><th>Ofertas</th><th>Responsável</th><th>Conteúdos</th><th>Ofertas (recebimento)</th><th>Cronogramas</th></tr></thead>
      <tbody>
        <tr v-for="r in filtered" :key="`${r.courseName}-${r.phase}`">
          <td>{{ r.courseName }} <small v-if="r.code">({{ r.code }})</small></td><td>{{ r.phase }}ª</td><td>{{ r.offerings }}</td><td>{{ r.responsible || '—' }}</td>
          <td><span v-if="r.contentsStatus" class="mat-chip sm st" :style="optStyle('delivery', r.contentsStatus)">{{ r.contentsStatus }}</span><span v-else>—</span> <small>{{ fmtDate(r.contentsAt) !== '—' ? fmtDate(r.contentsAt) : '' }}</small></td>
          <td><span v-if="r.offersStatus" class="mat-chip sm st" :style="optStyle('delivery', r.offersStatus)">{{ r.offersStatus }}</span><span v-else>—</span> <small>{{ fmtDate(r.offersAt) !== '—' ? fmtDate(r.offersAt) : '' }}</small></td>
          <td><span v-if="r.schedulesStatus" class="mat-chip sm st" :style="optStyle('delivery', r.schedulesStatus)">{{ r.schedulesStatus }}</span><span v-else>—</span> <small>{{ fmtDate(r.schedulesAt) !== '—' ? fmtDate(r.schedulesAt) : '' }}</small></td>
        </tr>
      </tbody>
    </table>
    <table v-else-if="filtered.length" class="ava-rt">
      <thead v-if="tab === 'pending'"><tr><th>Curso</th><th>Fase</th><th>Disciplina</th><th>Shortname</th><th>Status</th><th>Conteúdo</th><th>Responsável</th><th>Observação</th></tr></thead>
      <thead v-else-if="tab === 'recorded'"><tr><th>Curso</th><th>Fase</th><th>Disciplina</th><th>Shortname</th><th>Semana</th><th>Data</th><th>Status</th><th>Atraso</th></tr></thead>
      <thead v-else-if="tab === 'issues'"><tr><th>Curso</th><th>Fase</th><th>Disciplina</th><th>Shortname</th><th>Status</th><th>Problema</th></tr></thead>
      <thead v-else><tr><th>Curso</th><th>Fase</th><th>Disciplina</th><th>Shortname</th><th>Link no AVA</th><th>Link enviado</th><th>Zoom</th></tr></thead>
      <tbody>
        <tr v-for="(r, i) in filtered" :key="`${r.id ?? r.recordedId}-${r.slot ?? r.code ?? i}`">
          <td>{{ r.courseName || '—' }}</td><td>{{ r.phase }}ª</td>
          <td><RouterLink :to="{ path: '/admin/ava/offerings', query: { q: r.disciplineName, phase: String(r.phase) } }">{{ r.disciplineName }}</RouterLink></td>
          <td><button v-if="r.moodleId" type="button" class="ava-short" title="Copiar" @click="copy(r.moodleId)">{{ r.moodleId }}</button></td>
          <template v-if="tab === 'pending'">
            <td><span v-if="r.status" class="mat-chip sm st" :style="optStyle('status', r.status)">{{ r.status }}</span><span v-else>—</span></td>
            <td><span v-if="r.contentStatus" class="mat-chip sm st" :style="optStyle('content', r.contentStatus)">{{ r.contentStatus }}</span><span v-else>—</span></td>
            <td>{{ r.responsible || '—' }}</td><td>{{ r.notes || '' }}</td>
          </template>
          <template v-else-if="tab === 'recorded'">
            <td>{{ r.weekLabel || `Interação ${r.slot}` }}</td><td>{{ fmtDate(r.date) }}</td>
            <td><span class="mat-chip sm st" :style="optStyle('recorded', r.status)">{{ r.status }}</span></td>
            <td><span v-if="r.overdue" class="mat-chip sm st" style="--sc:#dc2626">{{ r.daysLate }} dia(s)</span><span v-else>—</span></td>
          </template>
          <template v-else-if="tab === 'issues'">
            <td><span v-if="r.status" class="mat-chip sm st" :style="optStyle('status', r.status)">{{ r.status }}</span><span v-else>—</span></td><td>{{ r.issue }}</td>
          </template>
          <template v-else>
            <td><span class="mat-chip sm st" :style="optStyle('check', r.linkInAva)">{{ r.linkInAva || 'Sem informação' }}</span></td>
            <td><span class="mat-chip sm st" :style="optStyle('linksent', r.linkSent)">{{ r.linkSent || 'Sem informação' }}</span></td>
            <td><a v-if="r.zoomUrl" :href="r.zoomUrl" target="_blank" rel="noopener noreferrer">Abrir</a><span v-else>—</span></td>
          </template>
        </tr>
      </tbody>
    </table>
    <p v-else>Nenhuma pendência encontrada.</p>
    <p v-if="copied" class="mat-total"><small>Shortname copiado: {{ copied }}</small></p>
  </template>
</template>
