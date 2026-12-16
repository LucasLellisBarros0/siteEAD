import { describe, expect, it } from 'vitest'
import { addDays, dateBR, dateLong, googleCalendarUrl, heroUrl, parts, telHref, todayIso, waHref } from '@/utils/format'

describe('format', () => {
  it('formata datas sem deslocamento de fuso', () => {
    expect(dateBR('2026-05-09')).toBe('09/05/2026')
    expect(dateLong('2026-02-01')).toBe('01 Fev 2026')
    expect(parts('2026-12-31')).toEqual({ year: '2026', month: 12, day: '31' })
    expect(todayIso(new Date(2026, 0, 5))).toBe('2026-01-05')
  })

  it('soma dias atravessando mês e ano', () => {
    expect(addDays('2026-12-31', 1)).toBe('2027-01-01')
    expect(addDays('2026-02-28', 1)).toBe('2026-03-01')
  })

  it('monta o link do Google Agenda com fim exclusivo (+1 dia)', () => {
    const one = new URL(googleCalendarUrl({ title: 'Prova', start: '2026-05-10', end: '2026-05-10' }))
    expect(one.searchParams.get('dates')).toBe('20260510/20260511')
    const range = new URL(googleCalendarUrl({ title: 'Férias', description: 'x', start: '2026-07-01', end: '2026-07-15' }))
    expect(range.searchParams.get('dates')).toBe('20260701/20260716')
    expect(range.searchParams.get('details')).toBe('x')
  })

  it.each([
    ['0800 646 1210', 'tel:08006461210'],
    ['(65) 3688-6000', 'tel:+556536886000'],
    ['(65) 99999-8888', 'tel:+5565999998888'],
    ['+55 (65) 3688-6000', 'tel:+556536886000'],
    ['556536886000', 'tel:+556536886000'],
  ])('telefone %s', (input, expected) => expect(telHref(input)).toBe(expected))

  it('WhatsApp acrescenta 55 só quando falta o DDI', () => {
    expect(waHref('(65) 99999-8888')).toBe('https://wa.me/5565999998888')
    expect(waHref('+55 65 99999-8888')).toBe('https://wa.me/5565999998888')
  })

  it('url do banner: relativo vira raiz; absoluto e data: ficam', () => {
    expect(heroUrl('slides/a.png')).toBe('/slides/a.png')
    expect(heroUrl('/storage/a.png')).toBe('/storage/a.png')
    expect(heroUrl('https://x.com/a.png')).toBe('https://x.com/a.png')
    expect(heroUrl(undefined)).toBe('')
  })
})
