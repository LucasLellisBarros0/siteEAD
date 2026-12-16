/**
 * Insere HTML do admin (GA, GTM, VLibras, chatbots…) no <head> ou <body>.
 * Scripts inseridos via innerHTML não executam, então cada <script> é recriado.
 * É conteúdo confiável: só administradores autenticados o escrevem (igual ao Laravel).
 */
export function injectHtml(html: string, target: HTMLElement, marker: string): void {
  target.querySelectorAll(`[data-injected="${marker}"]`).forEach((n) => n.remove())
  if (!html.trim()) return
  const tpl = document.createElement('template')
  tpl.innerHTML = html
  for (const node of Array.from(tpl.content.childNodes)) {
    if (node instanceof HTMLScriptElement) {
      const s = document.createElement('script')
      for (const a of Array.from(node.attributes)) s.setAttribute(a.name, a.value)
      s.text = node.text
      s.dataset.injected = marker
      target.appendChild(s)
    } else {
      if (node instanceof HTMLElement) node.dataset.injected = marker
      target.appendChild(node)
    }
  }
}
