import { computed } from 'vue'
import vi from '../locales/vi.json'
import en from '../locales/en.json'

export type Locale = 'vi' | 'en'

const dictionaries: Record<Locale, any> = { vi, en }

function isLocale(value: unknown): value is Locale {
  return value === 'vi' || value === 'en'
}

export const useI18n = () => {
  const localeCookie = useCookie<Locale | null>('we_locale', {
    default: () => null,
    path: '/',
    sameSite: 'lax',
  })
  const currentLocale = useState<Locale>('we-locale', () =>
    isLocale(localeCookie.value) ? localeCookie.value : 'vi',
  )

  const setLocale = (lang: Locale) => {
    if (dictionaries[lang]) {
      currentLocale.value = lang
      localeCookie.value = lang
      if (typeof window !== 'undefined') {
        try {
          localStorage.setItem('we_locale', lang)
        } catch {
          // Ignore localStorage errors
        }
      }
    }
  }

  const initLocale = () => {
    if (isLocale(localeCookie.value)) {
      currentLocale.value = localeCookie.value
      return
    }

    if (typeof window !== 'undefined') {
      try {
        const storedLocale = localStorage.getItem('we_locale')
        if (isLocale(storedLocale)) {
          currentLocale.value = storedLocale
          localeCookie.value = storedLocale
        }
      } catch {
        currentLocale.value = 'vi'
      }
    }
  }

  const t = (path: string, params: Record<string, string | number> = {}): string => {
    const keys = path.split('.')
    let current: any = dictionaries[currentLocale.value] || dictionaries.vi

    for (const key of keys) {
      if (current && typeof current === 'object' && key in current) {
        current = current[key]
      } else {
        // Fallback to vi
        let fallback: any = dictionaries.vi
        for (const fbKey of keys) {
          if (fallback && typeof fallback === 'object' && fbKey in fallback) {
            fallback = fallback[fbKey]
          } else {
            return path
          }
        }
        current = fallback
        break
      }
    }

    if (typeof current !== 'string') return path

    let text = current
    for (const [pKey, pVal] of Object.entries(params)) {
      text = text.replace(new RegExp(`\\{${pKey}\\}`, 'g'), String(pVal))
    }
    return text
  }

  return {
    locale: computed(() => currentLocale.value),
    setLocale,
    initLocale,
    t,
    availableLocales: ['vi', 'en'] as Locale[],
  }
}
