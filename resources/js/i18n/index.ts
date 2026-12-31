import { createI18n } from 'vue-i18n'

export const locales = ['en', 'ar'] as const
export type Locale = (typeof locales)[number]

const i18n = createI18n({
  legacy: false,
  locale: 'en' as Locale,
  // Both languages have the same texts (see PageWeightTest), so there is
  // nothing to fall back to.
  fallbackLocale: false,
  messages: {} as Record<Locale, Record<string, string>>,
  // Arabic counts one, two, three to ten, and the rest differently.
  pluralRules: {
    ar: (count: number) => {
      if (count === 1 || count === 2) {
        return count - 1
      }

      return count % 100 >= 3 && count % 100 <= 10 ? 2 : 3
    }
  },
  globalInjection: true
})

const files = import.meta.glob<{ default: Record<string, string> }>('./locales/**/*.json')

const load = async (locale: Locale, path: string): Promise<void> => {
  const texts = await files[`./locales/${path}${locale}.json`]()

  i18n.global.mergeLocaleMessage(locale, texts.default)
}

/** Uses one language, and downloads its texts. Changing language reloads the page. */
export async function loadLocale(name: string): Promise<void> {
  const locale = locales.find((known) => known === name) ?? 'en'

  i18n.global.locale.value = locale
  await load(locale, '')
}

/** The landing and sign-in pages have texts (`public.*`) no other page needs. */
export async function loadPageTexts(page: string): Promise<void> {
  const locale = i18n.global.locale.value as Locale

  if (/^(Welcome$|auth\/)/.test(page) && !('public' in i18n.global.getLocaleMessage(locale))) {
    await load(locale, 'public/')
  }
}

/** For the server, which answers in either language. */
export const loadEverything = () =>
  Promise.all(locales.flatMap((locale) => [load(locale, ''), load(locale, 'public/')]))

export default i18n
