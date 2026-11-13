<template>
  <ServiceHandbookFaqSections :handbook="handbook" :faq="faq" single-open />
</template>

<script setup lang="ts">
import ServiceHandbookFaqSections from '~/components/services/ServiceHandbookFaqSections.vue'
import { constructionServiceContent } from '~/data/constructionServiceContent'

const guide = constructionServiceContent.guide
const faqContent = constructionServiceContent.faq

const handbook = {
  id: 'cam-nang-thi-cong',
  titleId: 'construction-handbook-title',
  itemIdPrefix: 'construction-guide',
  eyebrow: guide.eyebrow,
  title: guide.title,
  items: guide.items.map(item => ({
    title: item.question,
    answer: item.answer,
    blocks: item.details.map(detail => ({
      heading: detail.title,
      text: detail.description,
    })),
  })),
}

const faq = {
  id: 'cau-hoi-thuong-gap',
  titleId: 'construction-faq-title',
  itemIdPrefix: 'construction-faq',
  eyebrow: faqContent.eyebrow,
  title: faqContent.title,
  headingPosition: 'right' as const,
  items: faqContent.items,
}
</script>
