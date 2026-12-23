import { reactive } from 'vue'
import { get } from '@/api/client'

export interface MatStatus { name: string; color: string; isDone: boolean }

/** Cores dos status vêm do cadastro (tela Status); fica em cache para o painel inteiro. */
const colors = reactive<Record<string, string>>({})
export async function loadStatusColors() {
  const meta = await get<{ statuses: MatStatus[] }>('/api/admin/materials/meta')
  for (const k of Object.keys(colors)) delete colors[k]
  for (const s of meta.statuses) colors[s.name] = s.color
  return meta.statuses
}

/** Estilo inline de um status: a cor do cadastro vira fundo claro + texto escuro (CSS .st). */
export function statusStyle(name: string | null | undefined) {
  return { '--sc': (name && colors[name]) || '#6b7280' }
}

export interface MatItem { type: string; status: string }
export interface MatContent {
  id: number; disciplineId: number; disciplineName: string; courseId: number; courseName: string
  authorId: number | null; authorName: string | null; designerName: string | null
  title: string; phase: string | null; deadlineText: string | null; status: string
  notes: string | null; folderPath: string | null; sortOrder: number; items: MatItem[]
}
export interface MatMeta { statuses: MatStatus[]; itemTypes: string[]; phases: string[] }
