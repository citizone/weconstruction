import { computed } from 'vue'
import defaultSettingsJson from '~/data/defaultSettings.json'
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
  seo_keywords?: string
  seo_og_image?: string
  hero_title?: string
  hero_subtitle?: string
  hero_banner_image?: string | null
  metrics?: Array<{ value: string; label: string }>
  featured_project_slugs?: string[]
  featured_post_slugs?: string[]
}

const defaultSettings: SiteSettings = defaultSettingsJson as SiteSettings

export const useSiteSettings = () => {
  const { getSettings } = useContent()
  const settingsState = useState<SiteSettings>('site_settings', () => defaultSettings)
  const isLoaded = useState<boolean>('site_settings_loaded', () => false)
  const isFetching = useState<boolean>('site_settings_fetching', () => false)

  const fetchSettings = async () => {
    if (isLoaded.value || isFetching.value) return
    isFetching.value = true
    try {
      const res = await getSettings()
      console.log('[useSiteSettings] Fetched settings:', res)
      if (res && res.success && res.data) {
        settingsState.value = { ...defaultSettings, ...res.data }
        isLoaded.value = true
      }
    } catch (e) {
      console.warn('[useSiteSettings] Failed to fetch settings, using defaults.', e)
    } finally {
      isFetching.value = false
    }
  }

  // Load immediately on SSR or first use without duplicate calls
  if (!isLoaded.value && !isFetching.value) {
    void fetchSettings()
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
  const seoKeywords = computed(() => settingsState.value.seo_keywords || defaultSettings.seo_keywords!)
  const seoOgImage = computed(() => settingsState.value.seo_og_image || defaultSettings.seo_og_image!)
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
    seoKeywords,
    seoOgImage,
    heroTitle,
    heroSubtitle,
    heroBannerImage,
    metrics,
  }
}
