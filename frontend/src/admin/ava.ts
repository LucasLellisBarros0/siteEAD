import { reactive } from 'vue'
import { get } from '@/api/client'

export interface AvaOpt { name: string; color: string; isDone: boolean }
export interface AvaMeta {
  terms: { id: number; name: string; active: boolean }[]
  courses: { id: number; code: string | null; name: string; area: string | null }[]
  options: Record<string, AvaOpt[]>
  phases: number[]
}
export interface AvaOffering {
  id: number; termId: number; phase: number; groupLabel: string | null; courseId: number | null; courseCode: string | null; courseName: string | null
  disciplineName: string; moodleId: string | null; classType: string | null; classLetter: string | null; integratingCourse: string | null
  source: string | null; status: string | null; contentStatus: string | null; scheduleReceived: string | null; schedulePdf: string | null; restrictDate: string | null
  feedbackDate: string | null; visibility: string | null; linkGenerated: string | null; linkInAva: string | null; linkSent: string | null
  zoomUrl: string | null; backupUrl: string | null; notes: string | null; sortOrder: number
}
export interface AvaSlot { slot: number; weekLabel: string | null; interactionDate: string | null; status: string | null }
export interface AvaRecorded { id: number; termId: number; phase: number; disciplineName: string; courseName: string | null; moodleId: string | null; notes: string | null; slots: AvaSlot[] }

/** Campos de lista da oferta: chave JSON → rótulo e lista de opções. */
export const OFFERING_FIELDS: { key: keyof AvaOffering; label: string; kind: string }[] = [
  { key: 'status', label: 'Status', kind: 'status' },
  { key: 'contentStatus', label: 'Conteúdo', kind: 'content' },
  { key: 'source', label: 'Backup / Sagah', kind: 'source' },
  { key: 'scheduleReceived', label: 'Cronograma recebido', kind: 'check' },
  { key: 'schedulePdf', label: 'Cronograma PDF', kind: 'check' },
  { key: 'restrictDate', label: 'Restringir data', kind: 'check' },
  { key: 'feedbackDate', label: 'Data de feedback', kind: 'check' },
  { key: 'visibility', label: 'Oculto / Mostrar', kind: 'visibility' },
  { key: 'linkGenerated', label: 'Gerar link', kind: 'check' },
  { key: 'linkInAva', label: 'Link no AVA', kind: 'check' },
  { key: 'linkSent', label: 'Link enviado', kind: 'linksent' },
]

const colors = reactive<Record<string, string>>({})
export const colorKey = (kind: string, name: string) => `${kind}:${name}`

export async function loadAvaMeta() {
  const meta = await get<AvaMeta>('/api/admin/ava/meta')
  for (const k of Object.keys(colors)) delete colors[k]
  for (const [kind, list] of Object.entries(meta.options)) for (const o of list) colors[colorKey(kind, o.name)] = o.color
  return meta
}

/** Estilo inline (cor da opção vira fundo claro + texto escuro, classe .st). */
export function optStyle(kind: string, name: string | null | undefined) {
  return { '--sc': (name && colors[colorKey(kind, name)]) || '#6b7280' }
}
