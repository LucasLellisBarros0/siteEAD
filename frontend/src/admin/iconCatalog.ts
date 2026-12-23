// Ícones do Bootstrap Icons: lista sugerida (a mesma do painel antigo) + catálogo completo carregado sob demanda.
export const CURATED_ICONS = [
        // Pessoas & comunicação
        'person', 'person-fill', 'person-circle', 'person-badge-fill', 'people', 'people-fill',
        'telephone', 'telephone-fill', 'telephone-inbound-fill', 'telephone-outbound-fill',
        'chat', 'chat-fill', 'chat-dots', 'chat-dots-fill', 'chat-left-dots-fill', 'chat-square-dots-fill',
        'envelope', 'envelope-fill', 'envelope-open-fill', 'envelope-at-fill', 'mailbox', 'mailbox2-fill', 'headset',
        // Localização & navegação
        'house', 'house-fill', 'house-door', 'house-door-fill', 'geo-alt', 'geo-alt-fill', 'map', 'map-fill',
        'pin-map', 'pin-map-fill', 'compass', 'compass-fill', 'signpost', 'signpost-fill', 'signpost-2', 'signpost-2-fill',
        'arrow-right-circle-fill', 'arrow-left-circle-fill', 'arrow-up-circle-fill', 'arrow-down-circle-fill',
        // Mídia
        'play-circle', 'play-circle-fill', 'pause-circle', 'pause-circle-fill', 'stop-circle', 'stop-circle-fill',
        'camera', 'camera-fill', 'camera-video', 'camera-video-fill', 'image', 'image-fill', 'images', 'film',
        'music-note-beamed', 'music-note-list', 'mic', 'mic-fill', 'volume-up', 'volume-up-fill', 'broadcast', 'broadcast-pin',
        // Arquivos & documentos
        'file-earmark', 'file-earmark-fill', 'file-earmark-text', 'file-earmark-text-fill', 'file-earmark-pdf',
        'file-earmark-pdf-fill', 'file-earmark-word-fill', 'file-earmark-excel-fill', 'file-earmark-zip-fill',
        'file-earmark-image-fill', 'file-earmark-play-fill', 'folder', 'folder-fill', 'folder2-open',
        'download', 'upload', 'cloud-download-fill', 'cloud-upload-fill', 'cloud-check-fill',
        // Negócios & trabalho
        'briefcase', 'briefcase-fill', 'building', 'buildings', 'bank', 'bank2',
        'calendar', 'calendar-fill', 'calendar-event-fill', 'calendar-check-fill', 'calendar-date-fill', 'calendar3',
        'clock', 'clock-fill', 'alarm', 'alarm-fill', 'stopwatch', 'stopwatch-fill',
        'graph-up', 'graph-up-arrow', 'graph-down-arrow', 'bar-chart', 'bar-chart-fill', 'pie-chart', 'pie-chart-fill',
        'clipboard', 'clipboard-fill', 'clipboard-data-fill', 'clipboard-check-fill',
        'printer', 'printer-fill', 'display', 'display-fill', 'laptop', 'laptop-fill', 'tablet', 'phone',
        // Educação
        'book', 'book-fill', 'bookmarks', 'bookmarks-fill', 'bookmark', 'bookmark-fill', 'bookmark-star-fill',
        'journal', 'journal-text', 'journal-bookmark-fill', 'mortarboard', 'mortarboard-fill',
        'pencil', 'pencil-fill', 'pencil-square', 'pen', 'pen-fill', 'eraser', 'eraser-fill', 'rulers',
        'award', 'award-fill', 'trophy', 'trophy-fill', 'patch-check', 'patch-check-fill', 'patch-star-fill',
        // UI & ações
        'star', 'star-fill', 'heart', 'heart-fill', 'hand-thumbs-up-fill', 'search', 'zoom-in',
        'plus-circle-fill', 'check-circle-fill', 'x-circle-fill', 'info-circle', 'info-circle-fill',
        'exclamation-circle-fill', 'exclamation-triangle-fill', 'question-circle', 'question-circle-fill',
        'gear', 'gear-fill', 'sliders', 'tools', 'wrench', 'lock', 'lock-fill', 'unlock', 'key', 'key-fill',
        'shield', 'shield-fill', 'shield-check', 'shield-lock-fill', 'eye', 'eye-fill', 'bell', 'bell-fill',
        'share', 'share-fill', 'link', 'link-45deg', 'box-arrow-up-right', 'globe', 'globe2', 'wifi',
        'universal-access', 'universal-access-circle',
        // Social
        'facebook', 'instagram', 'twitter-x', 'linkedin', 'youtube', 'whatsapp', 'telegram', 'tiktok',
        'threads', 'discord', 'github', 'spotify',
        // Compras & finanças
        'bag', 'bag-fill', 'cart', 'cart-fill', 'credit-card', 'credit-card-fill', 'currency-dollar',
        'cash', 'cash-stack', 'wallet', 'wallet-fill', 'piggy-bank', 'piggy-bank-fill', 'tag', 'tag-fill', 'percent', 'receipt',
        // Saúde
        'heart-pulse', 'heart-pulse-fill', 'activity', 'bandaid', 'hospital', 'capsule',
        // Diversos
        'flag', 'flag-fill', 'lightning', 'lightning-fill', 'fire', 'sun', 'moon', 'tree', 'flower1',
        'emoji-smile', 'emoji-smile-fill', 'send', 'send-fill', 'three-dots', 'grid', 'grid-fill', 'list-ul', 'list-ol',
        'newspaper', 'rss', 'qr-code', 'qr-code-scan', 'recycle', 'infinity', 'hourglass-split',
        'cpu', 'robot', 'magic', 'stars',
    ];

let all: Promise<string[]> | null = null
/** Todos os nomes de ícone (sem o prefixo "bi-"); baixa o catálogo só na primeira busca. */
export function loadAllIcons(): Promise<string[]> {
  all ??= import('bootstrap-icons/font/bootstrap-icons.json').then((m) => Object.keys((m as { default: Record<string, number> }).default ?? m)).catch(() => CURATED_ICONS)
  return all
}

/** Classe CSS do ícone para um valor guardado ("bi-phone" ou "phone"); null se não for um nome de ícone (ex.: "★"). */
export function iconClass(value: string | null | undefined): string | null {
  const v = (value ?? '').trim()
  if (!v) return null
  if (v.startsWith('bi-')) return `bi ${v}`
  return /^[a-z0-9-]+$/.test(v) ? `bi bi-${v}` : null
}
