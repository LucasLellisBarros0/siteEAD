import { defineStore } from 'pinia'
import { ref } from 'vue'
import { get } from '@/api/client'
import type { SitePayload } from '@/api/types'

export const useSiteStore = defineStore('site', () => {
  const data = ref<SitePayload | null>(null)
  async function load() {
    if (!data.value) data.value = await get<SitePayload>('/api/site')
    return data.value
  }
  const image = (key: string) => data.value?.images[key]
  return { data, load, image }
})
