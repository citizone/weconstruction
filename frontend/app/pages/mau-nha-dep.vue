<template>
  <main class="beautiful-homes-page">
    <EditorialPageHero
      title-id="beautiful-homes-title"
      compact
      breadcrumb-home="Trang chủ"
      breadcrumb-label="Mẫu nhà đẹp"
      title="Mẫu nhà đẹp"
      description="Khám phá các mẫu thiết kế nhà phố, biệt thự, tòa nhà, khách sạn và resort tiêu biểu do WECONS tuyển chọn."
      image="/images/pg.webp"
      image-mobile="/images/pg-mobile.webp"
      image-alt="Mẫu nhà đẹp với kiến trúc hiện đại và không gian sống sang trọng"
    />

    <!-- <section class="beautiful-homes-intro" aria-label="Giới thiệu bộ sưu tập mẫu nhà đẹp">
      <p>
        Bộ sưu tập mẫu nhà đẹp của WECONS tổng hợp ý tưởng kiến trúc cho nhiều loại hình công trình.
        Tham khảo các thiết kế nhà phố, biệt thự, tòa nhà, khách sạn và resort để tìm cảm hứng cho công trình của bạn.
      </p>
    </section> -->

    <FeaturedProjectsSlider
      v-for="slider in sliders"
      :key="slider.id"
      :section-id="slider.id"
      :title="slider.title"
      :projects="slider.items"
      view-all-url="/du-an"
      button-text="Xem tất cả dự án"
    />
  </main>
</template>

<script setup lang="ts">
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import FeaturedProjectsSlider from '~/components/project/FeaturedProjectsSlider.vue'
import { useNavigation } from '~/composables/useNavigation'
import { useContent } from '~/composables/useContent'
import { normalizeImageUrl } from '~/utils/imageHelper'
import type { HomeImageItem } from '~/types/content'

const { siteUrl } = useNavigation()
const canonicalUrl = `${siteUrl.replace(/\/+$/, '')}/mau-nha-dep`
const heroImage = `${siteUrl.replace(/\/+$/, '')}/images/pg.webp`

// SEO is managed in admin (Frontend Pages > "Mẫu nhà", slug "models");
// the literals below remain only as fallbacks.
const { getPage } = useContent()
const { data: modelsPage } = await useAsyncData('frontend-page-models', async () => {
  const response = await getPage('models')
  return response?.success ? response.data : null
})
const cmsSeo = computed(() => (modelsPage.value?.seo || {}) as Record<string, string>)
const seoTitle = computed(() => cmsSeo.value.title || 'Mẫu nhà đẹp: Nhà phố, biệt thự, khách sạn & resort | WECONS')
const seoDescription = computed(() => cmsSeo.value.description || 'Khám phá bộ sưu tập mẫu nhà đẹp và công trình tiêu biểu: nhà phố, biệt thự, tòa nhà, khách sạn và resort do WECONS tuyển chọn.')
const seoCanonical = computed(() => {
  const raw = cmsSeo.value.canonical_url || canonicalUrl
  return raw.startsWith('http') ? raw : `${siteUrl.replace(/\/+$/, '')}${raw.startsWith('/') ? raw : `/${raw}`}`
})
const seoOgImage = computed(() => normalizeImageUrl(cmsSeo.value.og_image) || heroImage)

const sliders: Array<{ id: string; title: string; items: HomeImageItem[] }> = [
  {
    id: 'townhouse-projects',
    title: 'Các công trình nhà phố tiêu biểu',
    items: [
      {
        title: 'Nhà phố hiện đại đón sáng tự nhiên',
        category: 'NHÀ PHỐ · THIẾT KẾ HIỆN ĐẠI',
        image: '/images/image-1.webp',
        alt: 'Mẫu nhà phố hiện đại với mặt tiền nhiều lớp và cây xanh',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Nhà phố tối giản với không gian mở',
        category: 'NHÀ PHỐ · PHONG CÁCH TỐI GIẢN',
        image: '/images/image-4.webp',
        alt: 'Thiết kế nhà phố tối giản với không gian sống mở',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Nhà phố đương đại kết nối thiên nhiên',
        category: 'NHÀ PHỐ · KIẾN TRÚC ĐƯƠNG ĐẠI',
        image: '/images/image-5.webp',
        alt: 'Mẫu nhà phố đương đại kết hợp cây xanh',
        detail: 'Gợi ý thiết kế',
      },
    ],
  },
  {
    id: 'villa-projects',
    title: 'Các công trình biệt thự tiêu biểu',
    items: [
      {
        title: 'Biệt thự hiện đại với mặt kính lớn',
        category: 'BIỆT THỰ · THIẾT KẾ HIỆN ĐẠI',
        image: '/images/pg.webp',
        alt: 'Biệt thự hiện đại với hình khối kiến trúc và mặt kính lớn',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Biệt thự sân vườn đương đại',
        category: 'BIỆT THỰ · KHÔNG GIAN XANH',
        image: '/images/image-2.webp',
        alt: 'Biệt thự sân vườn giữa cảnh quan xanh',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Biệt thự thanh lịch với vật liệu tự nhiên',
        category: 'BIỆT THỰ · KIẾN TRÚC THANH LỊCH',
        image: '/images/image-3.webp',
        alt: 'Biệt thự thanh lịch sử dụng vật liệu tự nhiên',
        detail: 'Gợi ý thiết kế',
      },
    ],
  },
  {
    id: 'building-projects',
    title: 'Các công trình toà nhà trình tiêu biểu',
    items: [
      {
        title: 'Tòa nhà văn phòng hiện đại',
        category: 'TÒA NHÀ · VĂN PHÒNG',
        image: '/images/image-6.webp',
        alt: 'Thiết kế tòa nhà văn phòng hiện đại',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Tòa nhà đa năng với kiến trúc đương đại',
        category: 'TÒA NHÀ · KIẾN TRÚC ĐƯƠNG ĐẠI',
        image: '/images/image-7.webp',
        alt: 'Tòa nhà đa năng với kiến trúc đương đại',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Không gian thương mại nhiều ánh sáng',
        category: 'TÒA NHÀ · KHÔNG GIAN THƯƠNG MẠI',
        image: '/images/bg-3.webp',
        alt: 'Không gian thương mại hiện đại nhiều ánh sáng',
        detail: 'Gợi ý thiết kế',
      },
    ],
  },
  {
    id: 'hotel-projects',
    title: 'Các công trình khách sạn trình tiêu biểu',
    items: [
      {
        title: 'Khách sạn hiện đại giữa lòng thành phố',
        category: 'KHÁCH SẠN · KIẾN TRÚC HIỆN ĐẠI',
        image: '/images/image-2.webp',
        alt: 'Thiết kế khách sạn hiện đại với không gian xanh',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Khách sạn nghỉ dưỡng thanh lịch',
        category: 'KHÁCH SẠN · NGHỈ DƯỠNG',
        image: '/images/image-3.webp',
        alt: 'Khách sạn nghỉ dưỡng với kiến trúc thanh lịch',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Khách sạn đương đại kết nối thiên nhiên',
        category: 'KHÁCH SẠN · PHONG CÁCH ĐƯƠNG ĐẠI',
        image: '/images/imae-home-1.webp',
        alt: 'Khách sạn đương đại trong khung cảnh thiên nhiên',
        detail: 'Gợi ý thiết kế',
      },
    ],
  },
  {
    id: 'resort-projects',
    title: 'Các công trình resort tiêu biểu',
    items: [
      {
        title: 'Resort hòa mình cùng cảnh quan xanh',
        category: 'RESORT · KHÔNG GIAN NGHỈ DƯỠNG',
        image: '/images/image-slider-1.webp',
        alt: 'Khu resort nghỉ dưỡng hướng ra cảnh quan xanh',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Resort đương đại bên triền xanh',
        category: 'RESORT · KIẾN TRÚC ĐƯƠNG ĐẠI',
        image: '/images/imae-home-1.webp',
        alt: 'Kiến trúc resort đương đại giữa triền xanh',
        detail: 'Gợi ý thiết kế',
      },
      {
        title: 'Biệt thự nghỉ dưỡng giữa thiên nhiên',
        category: 'RESORT · BIỆT THỰ NGHỈ DƯỠNG',
        image: '/images/image-7.webp',
        alt: 'Biệt thự nghỉ dưỡng với không gian mở gần gũi thiên nhiên',
        detail: 'Gợi ý thiết kế',
      },
    ],
  },
]

const breadcrumbSchema = {
  '@context': 'https://schema.org',
  '@type': 'BreadcrumbList',
  itemListElement: [
    {
      '@type': 'ListItem',
      position: 1,
      name: 'Trang chủ',
      item: `${siteUrl.replace(/\/+$/, '')}/`,
    },
    {
      '@type': 'ListItem',
      position: 2,
      name: 'Mẫu nhà đẹp',
      item: canonicalUrl,
    },
  ],
}

useHead({
  title: seoTitle,
  meta: [
    {
      name: 'description',
      content: seoDescription,
    },
    { name: 'keywords', content: computed(() => cmsSeo.value.keywords || '') },
    { name: 'robots', content: computed(() => cmsSeo.value.robots || 'index,follow') },
    { property: 'og:type', content: 'website' },
    { property: 'og:title', content: computed(() => cmsSeo.value.og_title || seoTitle.value) },
    {
      property: 'og:description',
      content: computed(() => cmsSeo.value.og_description || 'Tham khảo ý tưởng thiết kế nhà phố, biệt thự, tòa nhà, khách sạn và resort trong bộ sưu tập công trình WECONS.'),
    },
    { property: 'og:url', content: seoCanonical },
    { property: 'og:image', content: seoOgImage },
    { name: 'twitter:card', content: computed(() => cmsSeo.value.twitter_card || 'summary_large_image') },
    { name: 'twitter:title', content: computed(() => cmsSeo.value.twitter_title || seoTitle.value) },
    {
      name: 'twitter:description',
      content: computed(() => cmsSeo.value.twitter_description || 'Tham khảo các mẫu thiết kế nhà phố, biệt thự, tòa nhà, khách sạn và resort tiêu biểu.'),
    },
    { name: 'twitter:image', content: computed(() => normalizeImageUrl(cmsSeo.value.twitter_image) || seoOgImage.value) },
  ],
  link: [{ rel: 'canonical', href: seoCanonical }],
  script: [{
    type: 'application/ld+json',
    textContent: JSON.stringify(breadcrumbSchema),
  }],
})
</script>

<style scoped>
.beautiful-homes-page {
  overflow: clip;
  background: #292929;
}

#townhouse-projects, #building-projects, #resort-projects {
  background: #292929;
}

#resort-projects {
  margin-bottom: 0;
  padding-bottom: 80px;
}

.beautiful-homes-intro {
  max-width: 900px;
  margin: 0 auto;
  padding: clamp(44px, 6vw, 72px) 24px 0;
  color: var(--color-muted);
  font-size: 14px;
  line-height: 1.9;
  text-align: center;
}

.beautiful-homes-intro p {
  margin: 0;
}
</style>
