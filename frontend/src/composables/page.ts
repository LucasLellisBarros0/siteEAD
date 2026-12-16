import { onBeforeUnmount, onMounted, ref, watchEffect, type Ref } from 'vue'

export interface LayoutOptions {
  showNav: boolean; showFooter: boolean; bgColor: string | null
  bodyClass: string; headerClass: string; headerId: string
}
const DEFAULTS: LayoutOptions = { showNav: true, showFooter: true, bgColor: null, bodyClass: '', headerClass: '', headerId: '' }

/** Opções do layout público definidas pela tela atual (equivale ao ->layoutData() do Livewire). */
export const layoutOptions = ref<LayoutOptions>({ ...DEFAULTS })

export function useLayoutOptions(opts: Partial<LayoutOptions> | Ref<Partial<LayoutOptions>>) {
  watchEffect(() => {
    layoutOptions.value = { ...DEFAULTS, ...(('value' in opts ? opts.value : opts) as Partial<LayoutOptions>) }
  })
  onBeforeUnmount(() => { layoutOptions.value = { ...DEFAULTS } })
}

export function useTitle(title: string | Ref<string | undefined>) {
  watchEffect(() => {
    const t = typeof title === 'string' ? title : title.value
    if (t) document.title = t
  })
}

/** Carrega um recurso da API ao montar; expõe data/erro/carregando e reload(). */
export function useResource<T>(loader: () => Promise<T>) {
  const data = ref<T | null>(null) as Ref<T | null>
  const error = ref<number | null>(null)
  const loading = ref(true)
  async function reload() {
    try { data.value = await loader(); error.value = null } catch (e) { error.value = (e as { status?: number }).status ?? 500 } finally { loading.value = false }
  }
  onMounted(reload)
  return { data, error, loading, reload }
}
