import { computed } from 'vue'
import { useContent } from './useContent'

export interface SiteSettings {
  hotline?: string
  phone_secondary?: string
  contact_email?: string
  email_support?: string
  address?: string
  working_hours?: string
  map_iframe?: string
  social_zalo?: string
  social_facebook?: string
  social_tiktok?: string
  social_youtube?: string
  logo?: string
  logo_dark?: string
  favicon?: string
  header_cta_text?: string
  header_cta_link?: string
  header_nav?: Array<{ label: string; pageHref: string }>
  footer_company_name?: string
  footer_tax_id?: string
  footer_about_text?: string
  footer_copyright?: string
  footer_explore_links?: Array<{ label: string; url: string }>
  footer_services_links?: Array<{ label: string; url: string }>
  site_title?: string
  site_description?: string
  hero_title?: string
  hero_subtitle?: string
  hero_banner_image?: string | null
  metrics?: Array<{ value: string; label: string }>
  featured_project_slugs?: string[]
  featured_post_slugs?: string[]
}

const defaultSettings: SiteSettings = {
  hotline: '+84 353 34 93 92',
  phone_secondary: '0903006985',
  contact_email: 'chanh.pth76@gmail.com',
  email_support: 'chanh.pth76@gmail.com',
  address: '148-B Cống Quỳnh, Phường Phạm Ngũ Lão, Quận 1, TP. Hồ Chí Minh',
  working_hours: 'Thứ 2 - Thứ 7: 8:00 - 17:30',
  map_iframe: 'https://maps.google.com/maps?q=148-B%20Cong%20Quynh%2C%20Ho%20Chi%20Minh%20City&t=&z=15&ie=UTF8&iwloc=&output=embed',
  social_zalo: 'https://zalo.me/0903006985',
  social_facebook: 'https://www.facebook.com/',
  social_tiktok: 'https://www.tiktok.com/',
  social_youtube: '',
  logo: '/images/logo.png',
  logo_dark: '/images/logo.png',
  favicon: '/favicon.ico',
  header_cta_text: 'Nhận tư vấn',
  header_cta_link: '/lien-he#consultation-form',
  header_nav: [
    { label: 'Giới thiệu', pageHref: '/gioi-thieu' },
    { label: 'Dịch vụ', pageHref: '/dich-vu' },
    { label: 'Sản phẩm', pageHref: '/danh-muc-san-pham' },
    { label: 'Báo giá', pageHref: '/bao-gia' },
    { label: 'Bài viết', pageHref: '/bai-viet' },
    { label: 'Liên hệ', pageHref: '/lien-he' },
  ],
  footer_company_name: 'CÔNG TY CỔ PHẦN XÂY DỰNG WECONS',
  footer_tax_id: '0305361561',
  footer_about_text: 'WECONS - Đơn vị thiết kế & thi công xây dựng chuyên nghiệp. Minh bạch pháp lý, chất lượng bền vững.',
  footer_copyright: '© 2026 WECONS JSC. Tất cả quyền được bảo lưu.',
  footer_explore_links: [
    { label: 'Giới thiệu', url: '/gioi-thieu' },
    { label: 'Dịch vụ', url: '/dich-vu' },
    { label: 'Dự án', url: '/du-an' },
    { label: 'Sản phẩm', url: '/danh-muc-san-pham' },
    { label: 'Bài viết', url: '/bai-viet' },
    { label: 'Liên hệ', url: '/lien-he' },
  ],
  footer_services_links: [
    { label: 'Báo giá', url: '/bao-gia' },
    { label: 'Quy trình', url: '/process' },
    { label: 'Nhận tư vấn', url: '/lien-he#consultation-form' },
  ],
  site_title: 'WECONS - Thiết kế & Thi công xây dựng uy tín',
  site_description: 'Chuyên gia thiết kế kiến trúc, nội thất & thi công xây dựng trọn gói',
  hero_title: 'Kiến tạo không gian sống - Vững bền cùng thời gian',
  hero_subtitle: 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.',
  hero_banner_image: null,
  metrics: [
    { value: '17+', label: 'NĂM KINH NGHIỆM (TỪ 2007)' },
    { value: '99 TỶ', label: 'VỐN ĐIỀU LỆ' },
    { value: '0305361561', label: 'MST / GPKD TP.HCM' },
    { value: '100%', label: 'MINH BẠCH PHÁP LÝ' },
  ],
}

export const useSiteSettings = () => {
  const { getSettings } = useContent()
  const settingsState = useState<SiteSettings>('site_settings', () => defaultSettings)
  const isLoaded = useState<boolean>('site_settings_loaded', () => false)

  const fetchSettings = async () => {
    try {
      const res = await getSettings()
      if (res && res.success && res.data) {
        settingsState.value = { ...defaultSettings, ...res.data }
        isLoaded.value = true
      }
    } catch (e) {
      console.warn('[useSiteSettings] Failed to fetch settings, using defaults.', e)
    }
  }

  // Load immediately on SSR or first use
  if (!isLoaded.value) {
    fetchSettings()
  }

  const hotline = computed(() => settingsState.value.hotline || defaultSettings.hotline!)
  const phoneSecondary = computed(() => settingsState.value.phone_secondary || defaultSettings.phone_secondary!)
  const contactEmail = computed(() => settingsState.value.contact_email || defaultSettings.contact_email!)
  const address = computed(() => settingsState.value.address || defaultSettings.address!)
  const workingHours = computed(() => settingsState.value.working_hours || defaultSettings.working_hours!)
  const mapIframe = computed(() => settingsState.value.map_iframe || defaultSettings.map_iframe!)
  const socialZalo = computed(() => settingsState.value.social_zalo || defaultSettings.social_zalo!)
  const socialFacebook = computed(() => settingsState.value.social_facebook || defaultSettings.social_facebook!)
  const socialTiktok = computed(() => settingsState.value.social_tiktok || defaultSettings.social_tiktok!)
  const socialYoutube = computed(() => settingsState.value.social_youtube || defaultSettings.social_youtube!)
  const logo = computed(() => settingsState.value.logo || defaultSettings.logo!)
  const logoDark = computed(() => settingsState.value.logo_dark || defaultSettings.logo_dark!)
  const headerCtaText = computed(() => settingsState.value.header_cta_text || defaultSettings.header_cta_text!)
  const headerCtaLink = computed(() => settingsState.value.header_cta_link || defaultSettings.header_cta_link!)
  const headerNav = computed(() => settingsState.value.header_nav || defaultSettings.header_nav!)
  const footerCompanyName = computed(() => settingsState.value.footer_company_name || defaultSettings.footer_company_name!)
  const footerTaxId = computed(() => settingsState.value.footer_tax_id || defaultSettings.footer_tax_id!)
  const footerAboutText = computed(() => settingsState.value.footer_about_text || defaultSettings.footer_about_text!)
  const footerCopyright = computed(() => settingsState.value.footer_copyright || defaultSettings.footer_copyright!)
  const footerExploreLinks = computed(() => settingsState.value.footer_explore_links || defaultSettings.footer_explore_links!)
  const footerServicesLinks = computed(() => settingsState.value.footer_services_links || defaultSettings.footer_services_links!)
  const siteTitle = computed(() => settingsState.value.site_title || defaultSettings.site_title!)
  const siteDescription = computed(() => settingsState.value.site_description || defaultSettings.site_description!)
  const heroTitle = computed(() => settingsState.value.hero_title || defaultSettings.hero_title!)
  const heroSubtitle = computed(() => settingsState.value.hero_subtitle || defaultSettings.hero_subtitle!)
  const heroBannerImage = computed(() => settingsState.value.hero_banner_image || null)
  const metrics = computed(() => settingsState.value.metrics || defaultSettings.metrics!)

  return {
    settings: settingsState,
    isLoaded,
    fetchSettings,
    hotline,
    phoneSecondary,
    contactEmail,
    address,
    workingHours,
    mapIframe,
    socialZalo,
    socialFacebook,
    socialTiktok,
    socialYoutube,
    logo,
    logoDark,
    headerCtaText,
    headerCtaLink,
    headerNav,
    footerCompanyName,
    footerTaxId,
    footerAboutText,
    footerCopyright,
    footerExploreLinks,
    footerServicesLinks,
    siteTitle,
    siteDescription,
    heroTitle,
    heroSubtitle,
    heroBannerImage,
    metrics,
  }
}
