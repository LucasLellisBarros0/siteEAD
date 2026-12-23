import { describe, expect, it } from 'vitest'
import { colorKey, optStyle, OFFERING_FIELDS } from '@/admin/ava'

describe('ava helpers', () => {
  it('usa cinza quando a opção não tem cor cadastrada', () => {
    expect(optStyle('status', 'Inexistente')['--sc']).toBe('#6b7280')
    expect(optStyle('status', null)['--sc']).toBe('#6b7280')
  })
  it('monta a chave por lista + nome', () => expect(colorKey('check', 'Certo')).toBe('check:Certo'))
  it('cobre os 11 campos de lista da oferta', () => expect(OFFERING_FIELDS).toHaveLength(11))
})
