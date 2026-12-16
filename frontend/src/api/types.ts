// Formatos devolvidos pela API pública (backend/src/Univag.Api/Controllers/PublicController.cs).
export interface Link { label: string; url: string; icon?: string }
export interface SiteConfig {
  site_name?: string; logo_text?: string
  top_links?: Link[]; main_menu?: Link[]; footer_ctas?: Link[]
  footer_columns?: { title: string; title_color?: string; links: Link[] }[]
  addresses?: { title: string; description: string; url: string }[]
  social_links?: { label?: string; url?: string; icon?: string; color?: string }[]
  privacy_text?: string; privacy_url?: string; copyright?: string
  campus_cta_text?: string; campus_cta_color?: string
  emec_qr_url?: string; emec_qr_label?: string
  whatsapp_button?: { enabled?: boolean; phone?: string; color?: string; icon?: string }
  cookie_banner?: { enabled?: boolean; text?: string; policy_url?: string; policy_text?: string; button_text?: string }
}
export interface SitePayload {
  site: SiteConfig
  images: Record<string, string>
  customHeadHtml: string
  customBodyHtml: string
  hasCustomCss: boolean
}
export interface NewsCard {
  id: number; title: string; excerpt?: string | null; publishedAt: string; featured: boolean
  author: string; image: string | null; link: string | null
}
export interface HomePayload {
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  content: Record<string, any>
  heroSlides: { image?: string; image_mobile?: string; cta_label?: string; cta_url?: string; secondary_cta_label?: string; secondary_cta_url?: string }[]
  images: Record<string, string>
  modalities: { id: number; title: string; content?: string; ctaLabel?: string; ctaUrl?: string; image: string | null }[]
  newsFeatured: NewsCard | null
  newsRegular: NewsCard[]
}
export interface CalendarPayload {
  categories: { slug: string; label: string; color: string }[]
  events: { id: number; title: string; description: string; category: string; start: string; end: string }[]
  pdfUrl?: string; printLogo?: string
}
export interface ContactCardDto {
  id: number; title: string; hours?: string; address?: string; showTutors: boolean
  phones: string[]; whatsapps: string[]; emails: string[]; mapsEmbed: string | null
  image: string | null; localImage: string | null
  sections: Record<'hours' | 'phone' | 'whatsapp' | 'email' | 'address', { label: string; icon: string; color: string }>
}
export interface TutorDto {
  id: number; name: string; email?: string; avaChatUrl?: string; schedule?: string; photo: string | null
  courses: string[]; modalities: string[]
}
export interface ContactPayload {
  form: { enabled?: boolean; title?: string; subtitle?: string }
  tutoriaLabel: string; cards: ContactCardDto[]; tutors: TutorDto[]; tutorTags: string[]
}
export interface FaqPayload {
  categories: { slug: string; name: string }[]
  faqs: { id: number; question: string; answer: string; category: string }[]
}
export interface ManualsPayload {
  pageTitle: string; pageIntro: string; banner?: string
  categories: {
    key: string; title: string; manualsTitle?: string; videosTitle?: string
    manuals: { id: number; title: string; description?: string; mediaType: string; image: string | null; pdf: string | null; embedUrl: string | null }[]
    videos: { id: number; title: string; embedUrl: string; thumbnail: string | null }[]
  }[]
}
export interface NivelamentoCourse {
  id: number; title: string; cargaHoraria: string; ementaHtml: string; hasEmenta: boolean
  instructorName: string; instructorEmail: string
  registrationStart: string; registrationEnd: string; classesStart: string
  enrollmentUrl?: string; cover: string | null; certificate: string | null; instructorPhoto: string | null; edital: string | null
}
export interface NivelamentoPayload { heroTitle: string; heroSubtitle: string; heroCover: string | null; courses: NivelamentoCourse[] }
export interface SobrePayload {
  sobre: { title?: string; subtitle?: string; content_html?: string }
  siteName: string; heroUrl?: string; slideUrls: string[]
}
export interface AvaGuidePayload {
  title?: string; subtitle?: string
  steps?: { img_key?: string; icon?: string; title?: string; description?: string; cta_label?: string; cta_url?: string }[]
}
export interface PagePayload {
  slug: string; title: string; showNav: boolean; showFooter: boolean; bgColor: string
  contentHtml: string; intro: string; blocks: { title?: string; content?: string }[]
}
export interface NewsDetail { id: number; title: string; author: string; publishedAt: string; image: string | null; contentHtml: string | null }
