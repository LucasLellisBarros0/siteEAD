export const PT_MONTHS = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']
export const PT_SHORT = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez']

/** 'yyyy-MM-dd' → 'dd/MM/yyyy' (sem Date: evita deslocamento de fuso). */
export function dateBR(iso: string): string {
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d}/${m}/${y}`
}

/** 'yyyy-MM-dd' → '05 Mai 2026' (cartões do nivelamento). */
export function dateLong(iso: string): string {
  if (!iso) return ''
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d} ${PT_SHORT[Number(m)]} ${y}`
}

export function parts(iso: string) {
  const [y, m, d] = iso.slice(0, 10).split('-')
  return { year: y, month: Number(m), day: d }
}

/** Soma dias a 'yyyy-MM-dd' em UTC. */
export function addDays(iso: string, days: number): string {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(Date.UTC(y, m - 1, d + days)).toISOString().slice(0, 10)
}

export function todayIso(now = new Date()): string {
  const p = (n: number) => String(n).padStart(2, '0')
  return `${now.getFullYear()}-${p(now.getMonth() + 1)}-${p(now.getDate())}`
}

/** Link "adicionar ao Google Agenda": dia inteiro, fim exclusivo (+1 dia), como a página legada. */
export function googleCalendarUrl(e: { title: string; description?: string; start: string; end: string }): string {
  const end = e.end && e.end !== e.start ? e.end : e.start
  const c = (iso: string) => iso.replace(/-/g, "")
  const q = new URLSearchParams({ action: 'TEMPLATE', text: e.title, dates: `${c(e.start)}/${c(addDays(end, 1))}`, details: e.description ?? '' })
  return `https://calendar.google.com/calendar/render?${q}`
}

/** 0800/0300 discam como estão; DDD+número (≤11 dígitos) ganha +55; já com DDI ganha "+". */
export function telHref(phone: string): string {
  const digits = phone.replace(/\D/g, '')
  if (phone.trim().startsWith('+')) return `tel:+${digits}`
  if (digits.startsWith('0')) return `tel:${digits}`
  return digits.length <= 11 ? `tel:+55${digits}` : `tel:+${digits}`
}

export function waHref(wa: string): string {
  const digits = wa.replace(/\D/g, '')
  return `https://wa.me/${!wa.trim().startsWith('+') && digits.length <= 11 ? '55' + digits : digits}`
}

export function hexAlpha(color: string, pct: number): string {
  return color + Math.round(pct * 255).toString(16).padStart(2, '0')
}

/** Banners do hero: caminho relativo vira absoluto na raiz (HeroBannerService::url do Laravel). */
export function heroUrl(path?: string): string {
  const p = (path ?? '').trim()
  if (!p || /^(https?:)?\/\//i.test(p) || p.startsWith('/') || p.startsWith('data:')) return p
  return '/' + p
}

export const isExternal = (url: string) => /^https?:\/\//i.test(url)
