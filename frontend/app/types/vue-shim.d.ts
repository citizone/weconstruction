declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<{}, {}, any>
  export default component
}

// Nuxt global helpers shim for IDE TypeScript language servers
declare global {
  const useAsyncData: any
  const useCookie: any
  const useState: any
  const useHead: any
  const useRuntimeConfig: any
  const $fetch: any
  const navigateTo: any
  const useRoute: any
  const useRouter: any
}

export {}
