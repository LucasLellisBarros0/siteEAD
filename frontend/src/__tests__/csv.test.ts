import { describe, expect, it } from 'vitest'
import { csvCell, toCsv } from '@/admin/csv'

describe('csv', () => {
  it('escapa aspas, ponto e vírgula e quebras de linha', () => {
    expect(csvCell('a;b')).toBe('"a;b"')
    expect(csvCell('diz "oi"')).toBe('"diz ""oi"""')
    expect(csvCell('x\ny')).toBe('"x\ny"')
    expect(csvCell(null)).toBe('')
    expect(csvCell(60)).toBe('60')
  })
  it('usa BOM e separador ponto e vírgula', () => {
    const t = toCsv(['A', 'B'], [[1, 'x;y']])
    expect(t.startsWith('\uFEFF')).toBe(true)
    expect(t.slice(1)).toBe('A;B\r\n1;"x;y"')
  })
})
