<template>
  <ServiceHandbookFaqSections
    :handbook="handbook"
    :faq="faq"
    :show-handbook="props.showHandbook"
    :show-faq="props.showFaq"
    single-open
  />
</template>

<script setup lang="ts">
import ServiceHandbookFaqSections from '~/components/services/ServiceHandbookFaqSections.vue'
import { useConstructionContent } from '~/composables/useConstructionContent'

interface GuideDetail {
  title?: string
  description?: string
}

interface GuideItem {
  question?: string
  answer?: string
  details?: GuideDetail[]
}

interface GuideContent {
  eyebrow?: string
  title?: string
  items?: GuideItem[]
}

interface FaqItem {
  question?: string
  answer?: string
}

interface FaqContent {
  eyebrow?: string
  title?: string
  items?: FaqItem[]
}

const props = withDefaults(defineProps<{
  showHandbook?: boolean
  showFaq?: boolean
}>(), {
  showHandbook: true,
  showFaq: true,
})

const { constructionContent } = useConstructionContent()
const guide = computed(() => constructionContent.value.guide as GuideContent | undefined)
const faqContent = computed(() => constructionContent.value.faq as FaqContent | undefined)

const handbook = computed(() => ({
  id: 'cam-nang-thi-cong',
  titleId: 'construction-handbook-title',
  itemIdPrefix: 'construction-guide',
  eyebrow: guide.value?.eyebrow || '',
  title: guide.value?.title || '',
  items: (Array.isArray(guide.value?.items) ? guide.value.items : []).map(item => ({
    title: item.question || '',
    answer: item.answer || '',
    blocks: (Array.isArray(item.details) ? item.details : []).map(detail => ({
      heading: detail.title || '',
      text: detail.description || '',
    })),
  })),
}))

const faq = computed(() => ({
  id: 'cau-hoi-thuong-gap',
  titleId: 'construction-faq-title',
  itemIdPrefix: 'construction-faq',
  eyebrow: faqContent.value?.eyebrow || '',
  title: faqContent.value?.title || '',
  headingPosition: 'right' as const,
  items: Array.isArray(faqContent.value?.items)
    ? faqContent.value.items.map(item => ({
      question: item.question || '',
      answer: item.answer || '',
    }))
    : [],
}))
</script>
