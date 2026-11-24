import { onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * Composable for managing horizontally scrollable tab bars with swipe-indicator hint
 */
export function useScrollableTabs(mediaQuery = '(max-width: 600px)') {
  const containerRef = ref<HTMLElement | null>(null)
  const hasMore = ref(false)
  const canScrollLeft = ref(false)
  const canScrollRight = ref(false)

  let resizeObserver: ResizeObserver | undefined
  let mutationObserver: MutationObserver | undefined
  let mql: MediaQueryList | undefined

  function updateTabs(): void {
    const el = containerRef.value
    if (!el) {
      canScrollLeft.value = false
      canScrollRight.value = false
      hasMore.value = false
      return
    }

    const hasOverflow = el.scrollWidth > el.clientWidth + 1
    canScrollLeft.value = hasOverflow && el.scrollLeft > 1
    canScrollRight.value = hasOverflow
      && el.scrollLeft + el.clientWidth < el.scrollWidth - 1
    hasMore.value = (mql?.matches ?? false) && canScrollRight.value
  }

  function refreshTabs(): void {
    const el = containerRef.value
    if (!el) return

    resizeObserver?.observe(el)
    el.querySelectorAll('button, a').forEach(child => resizeObserver?.observe(child))
    updateTabs()
  }

  onMounted(() => {
    if (typeof window === 'undefined') return

    mql = window.matchMedia(mediaQuery)
    mql.addEventListener('change', updateTabs)
    resizeObserver = new ResizeObserver(updateTabs)
    mutationObserver = new MutationObserver(refreshTabs)

    if (containerRef.value) {
      mutationObserver.observe(containerRef.value, { childList: true, subtree: true })
    }

    window.addEventListener('resize', updateTabs, { passive: true })
    refreshTabs()
  })

  onBeforeUnmount(() => {
    if (typeof window === 'undefined') return

    mql?.removeEventListener('change', updateTabs)
    window.removeEventListener('resize', updateTabs)
    resizeObserver?.disconnect()
    mutationObserver?.disconnect()
  })

  return {
    containerRef,
    hasMore,
    canScrollLeft,
    canScrollRight,
    updateTabs,
    refreshTabs,
  }
}

