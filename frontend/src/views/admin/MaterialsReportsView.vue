<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { get } from '@/api/client'
import { downloadCsv } from '@/admin/csv'
import { useResource, useTitle } from '@/composables/page'
import { useAuthStore } from '@/stores/auth'

useTitle('Relatórios · Materiais · Admin')

interface Disc {
  id: number; courseId: number; courseName: string | null; name: string; phase: string | null; workloadHours: number | null
  authorName: string | null; designerName: string | null; contents: number; done: number; pct: number; delivered: number; proportional: number; state: string
}
interface Person { id: number; name: string; role: string; disciplines: number; contents: number; done: number; hours: number; delivered: number; proportional: number }
interface Report { totals: { hours: number; delivered: number; proportional: number; disciplines: number; withoutWorkload: number; withoutContents: number }; disciplines: Disc[]; people: Person[] }

const { data, loading } = useResource(() => get<Report>('/api/admin/materials/reports/workload'))
const auth = useAuthStore()
const tab = ref<'hours' | 'people' | 'items' | 'deadlines' | 'contracts'>('hours')

interface ContractAuthor { id: number; name: string; email: string | null; cpf: string | null; active: boolean; disciplines: number; withoutContract: boolean; contracts: { id: number; courseName: string | null; disciplineName: string; year: number | null }[] }
interface ContractsReport { totals: { authors: number; withContract: number; withoutContract: number; withoutCpf: number; contracts: number }; rows: ContractAuthor[] }
const contracts = ref<ContractsReport | null>(null)
const contractFilter = ref('')
const contractRows = computed(() => (contracts.value?.rows ?? []).filter((a) => contractFilter.value === 'sem' ? a.withoutContract : contractFilter.value === 'cpf' ? !a.cpf : contractFilter.value === 'com' ? a.contracts.length > 0 : true))
function exportContracts() {
  downloadCsv('contratos-de-autores.csv', ['Autor(a)', 'CPF', 'E-mail', 'Disciplinas', 'Contratos', 'Curso', 'Disciplina contratada', 'Ano'],
    contractRows.value.flatMap((a) => a.contracts.length
      ? a.contracts.map((c) => [a.name, a.cpf, a.email, a.disciplines, a.contracts.length, c.courseName, c.disciplineName, c.year])
      : [[a.name, a.cpf, a.email, a.disciplines, 0, '', '', '']]))
}

interface ItemType { type: string; total: number; done: number; pending: number; pct: number; byStatus: Record<string, number> }
interface ItemsReport { totals: { items: number; done: number }; types: ItemType[]; statuses: { name: string; color: string; isDone: boolean }[] }
interface DeadlineRow { id: number; courseName: string | null; discipline: string; title: string; phase: string | null; deadlineText: string | null; status: string; period: string | null; overdue: boolean; daysLate: number }
interface DeadlinesReport { totals: { open: number; overdue: number; noDeadline: number; total: number }; byPeriod: { period: string; count: number; overdue: boolean }[]; rows: DeadlineRow[] }
const items = ref<ItemsReport | null>(null)
const deadlines = ref<DeadlinesReport | null>(null)
const onlyOverdue = ref(false)
watch(tab, async (t) => {
  if (t === 'items' && !items.value) items.value = await get<ItemsReport>('/api/admin/materials/reports/items')
  if (t === 'contracts' && !contracts.value) contracts.value = await get<ContractsReport>('/api/admin/materials/reports/contracts')
  if (t === 'deadlines' && !deadlines.value) deadlines.value = await get<DeadlinesReport>('/api/admin/materials/reports/deadlines')
})
const deadlineRows = computed(() => (deadlines.value?.rows ?? []).filter((r) => !onlyOverdue.value || r.overdue))
function exportItems() {
  downloadCsv('gargalo-por-peca.csv', ['Peça', 'Total', 'Concluídas', 'Pendentes', '% concluído'], (items.value?.types ?? []).map((t) => [t.type, t.total, t.done, t.pending, t.pct]))
}
function exportDeadlines() {
  downloadCsv('prazos-em-aberto.csv', ['Curso', 'Disciplina', 'Conteúdo', 'Fase', 'Prazo', 'Período lido', 'Status', 'Vencido', 'Dias de atraso'],
    deadlineRows.value.map((r) => [r.courseName, r.discipline, r.title, r.phase, r.deadlineText, r.period, r.status, r.overdue ? 'Sim' : 'Não', r.daysLate || '']))
}

const groupBy = ref<'course' | 'phase' | 'state'>('course')
const role = ref('')

const STATE: Record<string, string> = { entregue: 'Entregue', 'em-producao': 'Em produção', 'nao-iniciada': 'Não iniciada', 'sem-conteudos': 'Sem conteúdos' }
const ROLE: Record<string, string> = { autor: 'Autor(a)', designer: 'Designer', redator: 'Redator(a)' }
const h = (n: number) => `${Number.isInteger(n) ? n : n.toFixed(1).replace('.', ',')} h`
const pct = (part: number, whole: number) => (whole ? Math.round((part / whole) * 100) : 0)
const stateColor: Record<string, string> = { entregue: '#16a34a', 'em-producao': '#d97706', 'nao-iniciada': '#6b7280', 'sem-conteudos': '#9ca3af' }

const groups = computed(() => {
  const by = new Map<string, { name: string; disciplines: number; hours: number; delivered: number; proportional: number }>()
  for (const d of data.value?.disciplines ?? []) {
    const key = groupBy.value === 'course' ? d.courseName ?? '(sem curso)' : groupBy.value === 'phase' ? d.phase ?? '(sem fase)' : STATE[d.state]
    const g = by.get(key) ?? { name: key, disciplines: 0, hours: 0, delivered: 0, proportional: 0 }
    g.disciplines++; g.hours += d.workloadHours ?? 0; g.delivered += d.delivered; g.proportional += d.proportional
    by.set(key, g)
  }
  return [...by.values()].sort((a, b) => a.name.localeCompare(b.name, 'pt-BR'))
})
const people = computed(() => (data.value?.people ?? []).filter((p) => !role.value || p.role === role.value))
const label = computed(() => ({ course: 'Curso', phase: 'Fase', state: 'Situação' })[groupBy.value])

function exportGroups() {
  downloadCsv(`carga-horaria-por-${groupBy.value}.csv`, [label.value, 'Disciplinas', 'Carga total (h)', 'Entregue (h)', 'Proporcional (h)', 'Pendente (h)', '% produzido'],
    groups.value.map((g) => [g.name, g.disciplines, g.hours, g.delivered, g.proportional.toFixed(1), (g.hours - g.proportional).toFixed(1), pct(g.proportional, g.hours)]))
}
function exportDisciplines() {
  downloadCsv('carga-horaria-disciplinas.csv', ['Curso', 'Disciplina', 'Fase', 'Autor(a)', 'Designer', 'Carga (h)', 'Conteúdos', 'Concluídos', '% concluído', 'Situação', 'Entregue (h)', 'Proporcional (h)'],
    (data.value?.disciplines ?? []).map((d) => [d.courseName, d.name, d.phase, d.authorName, d.designerName, d.workloadHours, d.contents, d.done, d.pct, STATE[d.state], d.delivered, d.proportional]))
}
function exportPeople() {
  downloadCsv('producao-por-pessoa.csv', ['Nome', 'Função', 'Disciplinas', 'Conteúdos', 'Concluídos', '% concluído', 'Carga (h)', 'Entregue (h)', 'Proporcional (h)'],
    people.value.map((p) => [p.name, ROLE[p.role] ?? p.role, p.disciplines, p.contents, p.done, pct(p.done, p.contents), p.hours, p.delivered, p.proportional]))
}
</script>

<template>
  <div class="adm-row"><h1>Relatórios · Materiais</h1></div>
  <p v-if="loading">Carregando…</p>
  <template v-else-if="data">
    <div class="adm-cards">
      <div class="adm-stat"><b>{{ h(data.totals.hours) }}</b>Carga cadastrada</div>
      <div class="adm-stat"><b>{{ h(data.totals.delivered) }}</b>Entregue ({{ pct(data.totals.delivered, data.totals.hours) }}%)</div>
      <div class="adm-stat"><b>{{ h(data.totals.proportional) }}</b>Produzida, proporcional ({{ pct(data.totals.proportional, data.totals.hours) }}%)</div>
      <div class="adm-stat"><b>{{ h(data.totals.hours - data.totals.proportional) }}</b>Falta produzir</div>
    </div>
    <p v-if="data.totals.withoutWorkload" class="adm-flash error">
      {{ data.totals.withoutWorkload }} de {{ data.totals.disciplines }} disciplina(s) estão sem carga horária; os totais ficam subestimados até o preenchimento.
      <RouterLink to="/admin/materials/disciplines">Completar nas disciplinas</RouterLink>
    </p>

    <div class="adm-actions ava-tabs">
      <button class="adm-btn" :class="{ primary: tab === 'hours' }" @click="tab = 'hours'">Carga horária produzida</button>
      <button class="adm-btn" :class="{ primary: tab === 'people' }" @click="tab = 'people'">Produção por pessoa</button>
      <button class="adm-btn" :class="{ primary: tab === 'items' }" @click="tab = 'items'">Gargalo por peça</button>
      <button class="adm-btn" :class="{ primary: tab === 'deadlines' }" @click="tab = 'deadlines'">Prazos</button>
      <button v-if="auth.isAdmin" class="adm-btn" :class="{ primary: tab === 'contracts' }" @click="tab = 'contracts'">Contratos de autores</button>
    </div>

    <template v-if="tab === 'hours'">
      <div class="adm-row">
        <h2>Resumo por
          <select v-model="groupBy" class="adm-input" aria-label="Agrupar por"><option value="course">curso</option><option value="phase">fase</option><option value="state">situação</option></select>
        </h2>
        <button class="adm-btn" @click="exportGroups">Exportar CSV</button>
      </div>
      <table>
        <thead><tr><th>{{ label }}</th><th>Disciplinas</th><th>Carga total</th><th>Entregue</th><th>Proporcional</th><th>Falta</th><th>Produzido</th></tr></thead>
        <tbody>
          <tr v-for="g in groups" :key="g.name">
            <td>{{ g.name }}</td><td>{{ g.disciplines }}</td><td>{{ h(g.hours) }}</td><td>{{ h(g.delivered) }}</td><td>{{ h(g.proportional) }}</td><td>{{ h(g.hours - g.proportional) }}</td>
            <td class="mat-progress-cell"><div class="mat-progress"><span :style="{ width: pct(g.proportional, g.hours) + '%' }" /></div>{{ pct(g.proportional, g.hours) }}%</td>
          </tr>
        </tbody>
      </table>
      <p class="mat-total"><small><b>Entregue</b>: carga das disciplinas com todos os conteúdos concluídos. <b>Proporcional</b>: carga × conteúdos concluídos ÷ total de conteúdos.</small></p>

      <div class="adm-row"><h2>Disciplinas</h2><button class="adm-btn" @click="exportDisciplines">Exportar CSV</button></div>
      <table>
        <thead><tr><th>Curso</th><th>Disciplina</th><th>Fase</th><th>Autor(a)</th><th>Carga</th><th>Conteúdos</th><th>Situação</th><th>Proporcional</th></tr></thead>
        <tbody>
          <tr v-for="d in data.disciplines" :key="d.id">
            <td>{{ d.courseName }}</td><td>{{ d.name }}</td><td>{{ d.phase || '—' }}</td><td>{{ d.authorName || '—' }}</td>
            <td>{{ d.workloadHours ? h(d.workloadHours) : '—' }}</td><td>{{ d.done }}/{{ d.contents }}</td>
            <td><span class="mat-chip sm st" :style="{ '--sc': stateColor[d.state] }">{{ STATE[d.state] }}</span></td><td>{{ h(d.proportional) }}</td>
          </tr>
        </tbody>
      </table>
    </template>

    <template v-else-if="tab === 'items'">
      <div class="adm-row"><h2>Gargalo por peça</h2><button class="adm-btn" :disabled="!items" @click="exportItems">Exportar CSV</button></div>
      <p v-if="!items">Carregando…</p>
      <template v-else>
        <p class="mat-total"><b>{{ items.totals.items - items.totals.done }}</b> peça(s) pendente(s) de {{ items.totals.items }} · ordenado por mais pendências</p>
        <table>
          <thead><tr><th>Peça</th><th>Total</th><th>Concluídas</th><th>Pendentes</th><th>Andamento</th><th>Situação</th></tr></thead>
          <tbody>
            <tr v-for="t in items.types" :key="t.type">
              <td>{{ t.type }}</td><td>{{ t.total }}</td><td>{{ t.done }}</td><td><b>{{ t.pending }}</b></td>
              <td class="mat-progress-cell"><div class="mat-progress"><span :style="{ width: t.pct + '%' }" /></div>{{ t.pct }}%</td>
              <td><span v-for="st in items.statuses.filter((x) => t.byStatus[x.name])" :key="st.name" class="mat-chip sm st" :style="{ '--sc': st.color }">{{ st.name }} · {{ t.byStatus[st.name] }}</span></td>
            </tr>
          </tbody>
        </table>
      </template>
    </template>

    <template v-else-if="tab === 'contracts' && auth.isAdmin">
      <div class="adm-row">
        <h2>Contratos de autores
          <select v-model="contractFilter" class="adm-input" aria-label="Filtro"><option value="">todos</option><option value="com">com contrato</option><option value="sem">autores de disciplina sem contrato</option><option value="cpf">sem CPF</option></select>
        </h2>
        <button class="adm-btn" :disabled="!contracts" @click="exportContracts">Exportar CSV</button>
      </div>
      <p class="adm-flash">Contém CPF (dado pessoal, LGPD): visível só para administradores, e cada consulta fica registrada no log. O arquivo exportado também leva o CPF; trate-o com cuidado.</p>
      <p v-if="!contracts">Carregando…</p>
      <template v-else>
        <div class="adm-cards">
          <div class="adm-stat"><b>{{ contracts.totals.authors }}</b>Autores</div>
          <div class="adm-stat"><b>{{ contracts.totals.withContract }}</b>Com contrato ({{ contracts.totals.contracts }} no total)</div>
          <div class="adm-stat"><b>{{ contracts.totals.withoutContract }}</b>Sem contrato, mas com disciplina</div>
          <div class="adm-stat"><b>{{ contracts.totals.withoutCpf }}</b>Sem CPF</div>
        </div>
        <table>
          <thead><tr><th>Autor(a)</th><th>CPF</th><th>Disciplinas</th><th>Contratos</th></tr></thead>
          <tbody>
            <tr v-for="a in contractRows" :key="a.id">
              <td>{{ a.name }}<br /><small v-if="a.email">{{ a.email }}</small></td>
              <td>{{ a.cpf || '—' }}</td><td>{{ a.disciplines }}</td>
              <td>
                <span v-if="a.withoutContract" class="mat-chip sm st" style="--sc:#dc2626">sem contrato</span>
                <div v-for="c in a.contracts" :key="c.id"><small>{{ c.year ?? 's/ ano' }} · {{ c.courseName || '—' }} · {{ c.disciplineName }}</small></div>
                <span v-if="!a.contracts.length && !a.withoutContract">—</span>
              </td>
            </tr>
            <tr v-if="!contractRows.length"><td colspan="4">Nenhum autor neste filtro.</td></tr>
          </tbody>
        </table>
      </template>
    </template>

    <template v-else-if="tab === 'deadlines'">
      <div class="adm-row">
        <h2>Prazos em aberto</h2>
        <div class="adm-actions">
          <label class="adm-input"><input v-model="onlyOverdue" type="checkbox" /> só vencidos</label>
          <button class="adm-btn" :disabled="!deadlines" @click="exportDeadlines">Exportar CSV</button>
        </div>
      </div>
      <p v-if="!deadlines">Carregando…</p>
      <template v-else>
        <div class="adm-cards">
          <div class="adm-stat"><b>{{ deadlines.totals.open }}</b>Conteúdos em aberto</div>
          <div class="adm-stat"><b>{{ deadlines.totals.overdue }}</b>Com prazo vencido</div>
          <div class="adm-stat"><b>{{ deadlines.totals.noDeadline }}</b>Sem prazo informado</div>
        </div>
        <div class="adm-card mat-chips"><span v-for="p in deadlines.byPeriod" :key="p.period" class="mat-chip st" :style="{ '--sc': p.overdue ? '#dc2626' : '#2563eb' }">{{ p.period }} · {{ p.count }}</span></div>
        <table>
          <thead><tr><th>Curso</th><th>Disciplina</th><th>Conteúdo</th><th>Prazo</th><th>Status</th><th>Atraso</th></tr></thead>
          <tbody>
            <tr v-for="r in deadlineRows" :key="r.id">
              <td>{{ r.courseName }}</td><td>{{ r.discipline }}</td><td>{{ r.title }}</td><td>{{ r.deadlineText || '—' }}</td><td>{{ r.status }}</td>
              <td><span v-if="r.overdue" class="mat-chip sm st" style="--sc:#dc2626">{{ r.daysLate }} dia(s)</span><span v-else>—</span></td>
            </tr>
            <tr v-if="!deadlineRows.length"><td colspan="6">Nada em aberto.</td></tr>
          </tbody>
        </table>
        <p class="mat-total"><small>O prazo é texto livre; o relatório lê o ano e o semestre (“2025/1” vence em 30/06/2025, “2025/2” e “2027” em 31/12). Conteúdos sem prazo reconhecível ficam fora dos vencidos.</small></p>
      </template>
    </template>

    <template v-else>
      <div class="adm-row">
        <h2>Produção por pessoa
          <select v-model="role" class="adm-input" aria-label="Função"><option value="">todas as funções</option><option value="autor">autores</option><option value="designer">designers</option><option value="redator">redatores</option></select>
        </h2>
        <button class="adm-btn" @click="exportPeople">Exportar CSV</button>
      </div>
      <table>
        <thead><tr><th>Nome</th><th>Função</th><th>Disciplinas</th><th>Conteúdos</th><th>Concluídos</th><th>Carga</th><th>Entregue</th><th>Proporcional</th></tr></thead>
        <tbody>
          <tr v-for="p in people" :key="p.id">
            <td>{{ p.name }}</td><td>{{ ROLE[p.role] ?? p.role }}</td><td>{{ p.disciplines }}</td><td>{{ p.contents }}</td>
            <td class="mat-progress-cell"><div class="mat-progress"><span :style="{ width: pct(p.done, p.contents) + '%' }" /></div>{{ p.done }}/{{ p.contents }} · {{ pct(p.done, p.contents) }}%</td>
            <td>{{ h(p.hours) }}</td><td>{{ h(p.delivered) }}</td><td>{{ h(p.proportional) }}</td>
          </tr>
          <tr v-if="!people.length"><td colspan="8">Nenhuma pessoa com produção.</td></tr>
        </tbody>
      </table>
      <p class="mat-total"><small>Horas contam na disciplina do autor e na do designer. Os conteúdos contam para o autor da aula (ou, se não houver, o da disciplina). Os dados de CPF não aparecem nem na exportação.</small></p>
    </template>
  </template>
</template>
