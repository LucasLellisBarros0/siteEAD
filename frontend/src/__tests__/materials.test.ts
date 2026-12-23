import { describe, expect, it } from 'vitest'
import { statusStyle } from '@/admin/materials'

describe('statusStyle', () => {
  it('usa cinza quando o status não tem cor cadastrada', () => {
    expect(statusStyle('Qualquer')).toEqual({ '--sc': '#6b7280' })
    expect(statusStyle(null)).toEqual({ '--sc': '#6b7280' })
  })
})
