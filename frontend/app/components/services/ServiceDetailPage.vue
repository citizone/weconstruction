<template>
  <main class="service-detail-page">
    <EditorialPageHero
      title-id="service-detail-title"
      compact
      :breadcrumb-home="t('nav.home')"
      :breadcrumb-parent="{ label: t('services_page.banner_title'), to: parentTo }"
      :breadcrumb-label="currentService.title"
      :eyebrow="t('services_page.hero_eyebrow')"
      :title="currentService.title"
      :description="currentService.description"
      :image="heroImage"
      :image-mobile="heroImageMobile"
      :image-alt="currentService.alt || currentService.title"
      :cta-label="t('services_page.contact_service_cta')"
      :cta-to="heroContactUrl"
      :caption="t('services_page.hero_caption')"
    />

    <HomeServiceCards
      :eyebrow="t('home.services.eyebrow')"
      :title="t('home.services.title')"
      :explore-label="t('home.services.explore')"
      :services="homeServices"
      default-service-path="/dich-vu"
    />

    <section class="service-section process-section">
      <div class="section-shell process-layout">
        <header class="section-copy">
          <p class="section-kicker">TỪ Ý TƯỞNG ĐẾN HỒ SƠ</p>
          <h2>Quy trình 6 bước<br>triển khai dịch vụ</h2>
          <p class="section-lead">
            Lộ trình rõ ràng giúp bạn chủ động theo dõi từng giai đoạn và thống nhất phương án trước khi triển khai.
          </p>
        </header>
        <ProcessTimeline :steps="serviceSteps" />
      </div>
    </section>

    <section class="service-section gallery-section">
      <div class="section-shell">
        <header class="section-heading">
          <div>
            <p class="section-kicker">DẤU ẤN WECONS</p>
            <h2>Hình ảnh dự án nổi bật của Wecons</h2>
          </div>
          <p class="section-lead">
            Tham khảo những không gian được phát triển từ nhu cầu sống thực tế, chỉn chu trong từng chi tiết.
          </p>
        </header>
        <div class="featured-gallery">
          <NuxtLink class="gallery-featured" :to="projectLink(featuredProjects[0])">
            <img :src="featuredProjects[0]?.image || '/images/pg.webp'" :alt="featuredProjects[0]?.alt || 'Dự án nổi bật của WECONS'" loading="lazy" width="1200" height="900" @error="onImageError">
            <span class="gallery-overlay">
              <span class="gallery-label">{{ featuredProjects[0]?.category || 'DỰ ÁN WECONS' }}</span>
              <strong>{{ featuredProjects[0]?.title || 'Không gian sống WECONS' }}</strong>
            </span>
          </NuxtLink>
          <div class="gallery-small-grid">
            <NuxtLink v-for="project in featuredProjects.slice(1, 5)" :key="project.idProject || project.title" class="gallery-tile" :to="projectLink(project)">
              <img :src="project.image" :alt="project.alt" loading="lazy" width="720" height="520" @error="onImageError">
              <span>{{ project.title }}</span>
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>

    <section class="service-section reasons-section">
      <div class="section-shell">
        <header class="center-heading">
          <p class="section-kicker">GIÁ TRỊ WECONS</p>
          <h2>Vì sao chọn WECONS</h2>
        </header>
        <div class="reasons-list">
          <article v-for="(reason, index) in reasons" :key="reason.title" class="reason-card">
            <span class="reason-icon" aria-hidden="true"><i :class="reason.icon"></i></span>
            <div>
              <span class="reason-number">{{ formatIndex(index) }}</span>
              <h3>{{ reason.title }}</h3>
              <p>{{ reason.description }}</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <HomeCompletedProjects :projects="featuredProjects" />

    <section class="service-section knowledge-section">
      <div class="section-shell">
        <header class="section-heading">
          <div>
            <p class="section-kicker">GÓC CHIA SẺ WECONS</p>
            <h2>Kiến thức &amp; Kinh nghiệm</h2>
          </div>
          <NuxtLink class="text-link" to="/tin-tuc">Xem tất cả <span aria-hidden="true">↗</span></NuxtLink>
        </header>
        <div class="articles-list">
          <NuxtLink v-for="(post, index) in visiblePosts" :key="post.id" class="article-card" :to="`/tin-tuc/${post.slug || post.id}`">
            <div class="article-image">
              <img :src="post.image || fallbackArticleImages[index % fallbackArticleImages.length]" :alt="post.title" loading="lazy" width="720" height="500" @error="onImageError">
              <span class="article-date">{{ formatPostDate(post.createdAt) }}</span>
            </div>
            <div class="article-copy">
              <span>{{ post.category || 'KIẾN THỨC THIẾT KẾ' }}</span>
              <h3>{{ post.title }}</h3>
              <span class="article-more">Đọc thêm <span aria-hidden="true">→</span></span>
            </div>
          </NuxtLink>
        </div>
      </div>
    </section>

    <section class="estimator-section">
      <div class="section-shell">
        <header class="center-heading">
          <p class="section-kicker">BẮT ĐẦU TỪ MỘT CON SỐ THAM KHẢO</p>
          <h2>Dự toán xây nhà</h2>
        </header>
        <HomeEstimateCalculator />
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EditorialPageHero from '~/components/EditorialPageHero.vue'
import HomeCompletedProjects from '~/components/home/HomeCompletedProjects.vue'
import HomeServiceCards from '~/components/home/HomeServiceCards.vue'
import HomeEstimateCalculator from '~/components/home/HomeEstimateCalculator.vue'
import ProcessTimeline from '~/components/process/ProcessTimeline.vue'
import homeData from '~/data/homeContent.json'
import pageData from '~/data/pageContent.json'
import type { HomeImageItem, ProcessDetail, ServiceHighlight } from '~/types/content'
import { useBlog } from '~/composables/useBlog'
import { useI18n } from '~/composables/useI18n'
import { useNavigation } from '~/composables/useNavigation'
import { useSiteSettings } from '~/composables/useSiteSettings'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { buildOrganizationJsonLd } from '~/utils/seoHelper'

interface ServiceArticle {
  id: number | string
  title: string
  slug?: string
  description?: string
  image?: string
  category?: string
  createdAt?: string
}

const props = withDefaults(defineProps<{
  slug: string
  parentTo?: string
}>(), {
  parentTo: '/dich-vu',
})

const { t } = useI18n()
const { siteUrl } = useNavigation()
const { getPosts } = useBlog()
const {
  serviceHighlights: siteServices,
  footerCompanyName,
  hotline,
  address,
  footerTaxId,
  logo,
  servicesBanner,
  defaultPageBannerMobile,
} = useSiteSettings()
const fallbackProjects = homeData.projects as Array<HomeImageItem & { idProject: string }>
const homeServices = homeData.services as HomeImageItem[]

function slugify(text: string): string {
  return text.toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[đĐ]/g, 'd')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

const allServices = computed<ServiceHighlight[]>(() =>
  (siteServices.value?.length ? siteServices.value : pageData.serviceHighlights) as ServiceHighlight[],
)

const currentService = computed<ServiceHighlight>(() => {
  const service = allServices.value.find(item => item.slug === props.slug || slugify(item.title) === props.slug)
  if (service) return service

  return {
    title: props.slug.replace(/-/g, ' ').replace(/\b\w/g, letter => letter.toUpperCase()),
    description: t('services_page.hero_desc'),
    image: '/images/pg.webp',
    alt: props.slug,
    category: '01',
    slug: props.slug,
  }
})

const heroImage = computed(() => normalizeImageUrl(currentService.value.image) || servicesBanner.value || '/images/pg.webp')
const heroImageMobile = computed(() => defaultPageBannerMobile.value || '/images/pg-mobile.webp')
const heroContactUrl = computed(() => `/lien-he?service=${encodeURIComponent(currentService.value.title)}#consultation-form`)

const serviceSteps: ProcessDetail[] = [
  { title: 'Tiếp nhận nhu cầu và tư vấn', description: 'Lắng nghe mong muốn, thói quen sinh hoạt, phong cách yêu thích và ngân sách dự kiến để xác định định hướng phù hợp cho công trình.' },
  { title: 'Báo giá và ký hợp đồng thiết kế', description: 'Thống nhất phạm vi công việc, sản phẩm bàn giao, tiến độ thực hiện và chi phí trước khi bắt đầu.' },
  { title: 'Khảo sát hiện trạng', description: 'Đo đạc, ghi nhận đặc điểm khu đất hoặc công trình và các yếu tố kỹ thuật cần lưu ý trong quá trình thiết kế.' },
  { title: 'Mặt bằng bố trí và concept', description: 'Đề xuất phương án bố trí công năng, giao thông và ngôn ngữ thiết kế để khách hàng duyệt trước khi phát triển chi tiết.' },
  { title: 'Phối cảnh 3D và hồ sơ kỹ thuật', description: 'Hoàn thiện phối cảnh trực quan cùng hồ sơ kỹ thuật, vật liệu và các thông số phục vụ triển khai.' },
  { title: 'Hoàn tất hồ sơ và báo giá thi công', description: 'Bàn giao bộ hồ sơ thống nhất, tư vấn các bước tiếp theo và lập dự toán thi công theo nhu cầu.' },
]

const reasons = [
  { icon: 'fa-solid fa-award', title: 'Kinh nghiệm và chất lượng', description: 'Đội ngũ giàu kinh nghiệm, chú trọng tiêu chuẩn kỹ thuật và độ hoàn thiện trong từng hạng mục.' },
  { icon: 'fa-solid fa-comments', title: 'Tư vấn đúng nhu cầu', description: 'Giải pháp được phát triển theo hiện trạng, mong muốn và mức đầu tư của từng khách hàng.' },
  { icon: 'fa-solid fa-people-arrows-left-right', title: 'Giao tiếp minh bạch', description: 'Thông tin, phương án và thay đổi được trao đổi rõ ràng trong suốt quá trình triển khai.' },
  { icon: 'fa-solid fa-handshake-angle', title: 'Đồng hành và bảo hành', description: 'Hỗ trợ khách hàng trong quá trình thi công, nghiệm thu và chăm sóc sau bàn giao.' },
  { icon: 'fa-solid fa-coins', title: 'Tối ưu chi phí', description: 'Cân đối vật liệu, công năng và phạm vi để đầu tư hiệu quả, hạn chế các khoản phát sinh không cần thiết.' },
  { icon: 'fa-solid fa-pen-ruler', title: 'Phong cách riêng', description: 'Mỗi phương án tôn trọng gu thẩm mỹ và nhịp sống riêng, không áp đặt một công thức thiết kế.' },
]

const featuredProjects = computed(() => fallbackProjects.slice(0, 8))

function projectLink(project: HomeImageItem | undefined): string {
  return project?.slug ? `/du-an/${project.slug}` : '/du-an'
}

const fallbackArticleImages = ['/images/image-4.webp', '/images/image-5.webp', '/images/image-6.webp', '/images/image-7.webp']
const fallbackArticles: ServiceArticle[] = [
  { id: 'interior-planning', title: 'Cách bố trí công năng để không gian sống luôn tiện nghi', image: '/images/image-4.webp', category: 'TƯ VẤN THIẾT KẾ' },
  { id: 'material-guide', title: 'Lựa chọn vật liệu hoàn thiện phù hợp với ngân sách', image: '/images/image-5.webp', category: 'KINH NGHIỆM' },
  { id: 'lighting-design', title: 'Ánh sáng tự nhiên trong thiết kế nhà ở hiện đại', image: '/images/image-6.webp', category: 'KIẾN THỨC' },
  { id: 'design-process', title: 'Những điều cần chuẩn bị trước khi thiết kế nội thất', image: '/images/image-7.webp', category: 'CẨM NANG' },
]

const { data: articleData } = await useAsyncData<ServiceArticle[]>(
  `service-articles-${props.slug}`,
  async () => {
    try {
      const response = await getPosts({ per_page: 4 })
      if (response.success && Array.isArray(response.data) && response.data.length) {
        return response.data.map(post => {
          const rawImage = typeof post.image === 'string'
            ? post.image
            : post.image?.url || post.image?.thumb || ''
          const rawDate = post.published_at || post.created_at
          return {
            id: post.id,
            title: post.name || post.title || '',
            slug: post.slug || post.slugable?.key,
            description: post.description || post.excerpt || '',
            image: normalizeImageUrl(rawImage) || undefined,
            category: post.categories?.[0]?.name || 'KIẾN THỨC THIẾT KẾ',
            createdAt: rawDate || undefined,
          }
        })
      }
      return fallbackArticles
    } catch (error) {
      console.error('[Service detail] Could not load latest articles.', error)
      return fallbackArticles
    }
  },
  { default: () => fallbackArticles },
)

const visiblePosts = computed(() => articleData.value?.length ? articleData.value : fallbackArticles)

function formatIndex(index: number): string {
  return String(index + 1).padStart(2, '0')
}

function formatPostDate(value?: string): string {
  if (!value) return 'WECONS'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return 'WECONS'
  return new Intl.DateTimeFormat('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(date)
}

function onImageError(event: Event): void {
  const image = event.target as HTMLImageElement
  if (image.dataset.fallbackApplied) return
  image.dataset.fallbackApplied = 'true'
  image.src = '/images/pg.webp'
}

const canonicalUrl = `${siteUrl.replace(/\/$/, '')}${props.parentTo}/${props.slug}`
const pageTitle = computed(() => `${currentService.value.title} | WECONS`)
const pageDescription = computed(() => currentService.value.description || t('services_page.meta_desc'))

useHead({
  title: pageTitle,
  meta: [
    { name: 'description', content: pageDescription },
    { property: 'og:title', content: pageTitle },
    { property: 'og:description', content: pageDescription },
    { property: 'og:image', content: heroImage },
    { property: 'og:type', content: 'article' },
  ],
  link: [{ rel: 'canonical', href: canonicalUrl }],
  script: [
    {
      type: 'application/ld+json',
      textContent: JSON.stringify(
        buildOrganizationJsonLd({
          name: footerCompanyName.value,
          url: canonicalUrl,
          logo: logo.value,
          hotline: hotline.value,
          address: address.value,
          taxId: footerTaxId.value,
        }),
      ),
    },
    {
      type: 'application/ld+json',
      textContent: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Service',
        name: currentService.value.title,
        description: currentService.value.description,
        provider: {
          '@type': 'Organization',
          name: footerCompanyName.value || 'WE Construction',
          url: siteUrl,
        },
        areaServed: 'VN',
      }),
    },
  ],
})

await useCmsPageMeta('serviceDetail', {
  title: pageTitle,
  description: pageDescription,
})
</script>

<style scoped>
.service-detail-page {
  --page-gutter: clamp(22px, 5.4vw, 78px);
  --home-gutter: var(--page-gutter);
  overflow: clip;
  background: var(--color-bg);
  color: var(--color-text);
}

.service-detail-page :deep(.completed-project-section) {
  padding: 38px var(--home-gutter) 34px;
}

.service-section {
  padding: clamp(58px, 7vw, 96px) 0;
}

.section-shell {
  width: min(1515px, calc(100% - var(--page-gutter) * 2));
  margin: 0 auto;
}

.section-kicker {
  margin: 0 0 14px;
  color: var(--color-gold);
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.service-section h2,
.estimator-section h2 {
  margin: 0;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: clamp(30px, 3.8vw, 48px);
  font-weight: 400;
  line-height: 1.18;
}

.section-lead {
  max-width: 650px;
  margin: 16px 0 0;
  color: var(--color-muted);
  font-size: 14px;
  line-height: 1.8;
}

.process-section {
  background: #111;
}

.process-layout {
  display: flex;
  align-items: flex-start;
  gap: clamp(44px, 8vw, 130px);
}

.section-copy {
  width: 34%;
  flex: 0 0 34%;
}

.process-layout :deep(.process-timeline) {
  min-width: 0;
  flex: 1;
  border-top: 0;
}

.process-layout :deep(.process-timeline li) {
  padding: 18px 0;
  border-bottom-color: rgba(245, 242, 235, .12);
}

.process-layout :deep(.process-timeline h3) {
  font-family: var(--font-serif);
  font-size: 19px;
  font-weight: 400;
}

.process-layout :deep(.process-timeline p) {
  max-width: 700px;
  font-size: 13px;
}

.gallery-section {
  background: #292929;
}

.section-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 30px;
  margin-bottom: 30px;
}

.section-heading .section-lead {
  max-width: 430px;
  margin: 0;
}

.featured-gallery {
  display: flex;
  gap: 8px;
  min-height: 400px;
}

.gallery-featured,
.gallery-tile {
  position: relative;
  display: block;
  min-width: 0;
  overflow: hidden;
  color: #fff;
  text-decoration: none;
}

.gallery-featured {
  flex: 1 1 50%;
}

.gallery-featured img,
.gallery-tile img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .5s ease;
}

.gallery-featured:hover img,
.gallery-tile:hover img {
  transform: scale(1.04);
}

.gallery-overlay {
  position: absolute;
  inset: auto 0 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 48px 24px 24px;
  background: linear-gradient(transparent, rgba(0, 0, 0, .8));
}

.gallery-label,
.player-caption > div > span {
  color: var(--color-gold);
  font-size: 10px;
  letter-spacing: 1px;
}

.gallery-overlay strong {
  font-family: var(--font-serif);
  font-size: 24px;
  font-weight: 400;
}

.gallery-small-grid {
  display: flex;
  flex: 1 1 50%;
  flex-wrap: wrap;
  gap: 8px;
}

.gallery-tile {
  flex: 1 1 calc(50% - 8px);
  height: calc(50% - 4px);
}

.gallery-tile > span {
  position: absolute;
  right: 12px;
  bottom: 12px;
  left: 12px;
  font-family: var(--font-serif);
  font-size: 16px;
  text-shadow: 0 1px 5px #000;
}

.reasons-section {
  background: #111;
}

.center-heading {
  margin: 0 auto 34px;
  text-align: center;
}

.center-heading .section-kicker {
  margin-bottom: 10px;
}

.reasons-list {
  display: flex;
  flex-wrap: wrap;
  border-top: 1px solid rgba(197, 160, 89, .32);
  border-left: 1px solid rgba(197, 160, 89, .32);
}

.reason-card {
  display: flex;
  min-height: 170px;
  flex: 1 1 33.333%;
  gap: 16px;
  padding: 24px;
  border-right: 1px solid rgba(197, 160, 89, .32);
  border-bottom: 1px solid rgba(197, 160, 89, .32);
  background: #151515;
}

.reason-icon {
  display: flex;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(197, 160, 89, .55);
  border-radius: 50%;
  color: var(--color-gold);
  font-size: 16px;
}

.reason-number {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 12px;
}

.reason-card h3 {
  margin: 7px 0;
  color: var(--color-text);
  font-size: 15px;
  font-weight: 500;
}

.reason-card p {
  margin: 0;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.7;
}

.knowledge-section {
  background: #111;
}

.articles-list {
  display: flex;
  gap: 16px;
}

.article-card {
  display: flex;
  min-width: 0;
  flex: 1 1 25%;
  flex-direction: column;
  color: inherit;
  text-decoration: none;
}

.article-image {
  position: relative;
  aspect-ratio: 1.38;
  overflow: hidden;
  background: #222;
}

.article-image img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .4s ease;
}

.article-card:hover .article-image img {
  transform: scale(1.04);
}

.article-date {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 6px 9px;
  background: rgba(12, 12, 12, .78);
  color: var(--color-gold);
  font-size: 10px;
}

.article-copy {
  display: flex;
  flex: 1;
  flex-direction: column;
  align-items: flex-start;
  padding: 16px 0;
}

.article-copy > span:first-child {
  color: var(--color-gold);
  font-size: 9px;
  letter-spacing: 1px;
}

.article-copy h3 {
  margin: 9px 0 18px;
  color: var(--color-text);
  font-family: var(--font-serif);
  font-size: 17px;
  font-weight: 400;
  line-height: 1.45;
}

.article-copy .article-more {
  display: inline-flex;
  gap: 8px;
  margin-top: auto;
  color: var(--color-muted);
  font-size: 11px;
}

.estimator-section {
  padding: 40px 0 80px;
  border-bottom: 1px solid rgba(197, 160, 89, .4);
  background: #292929;
}

.estimator-section :deep(.home-estimate-section) {
  width: 100%;
  padding: 0;
}

.estimator-section :deep(.home-estimate-section > .section-heading) {
  display: none;
}

.estimator-section :deep(.home-estimate-panel) {
  margin: 0;
}

@media (max-width: 900px) {
  .process-layout {
    flex-direction: column;
    gap: 30px;
  }

  .section-copy {
    width: auto;
    flex-basis: auto;
  }

  .featured-gallery {
    min-height: 340px;
  }

  .reason-card {
    flex-basis: 50%;
  }

  .articles-list {
    flex-wrap: wrap;
  }

  .article-card {
    flex-basis: calc(50% - 8px);
  }
}

@media (max-width: 600px) {
  .section-shell {
    width: calc(100% - 40px);
  }

  .service-section {
    padding: 50px 0;
  }

  .service-section h2,
  .estimator-section h2 {
    font-size: 32px;
  }

  .process-layout :deep(.process-timeline li) {
    grid-template-columns: 42px minmax(0, 1fr);
    gap: 12px;
  }

  .process-layout :deep(.process-timeline h3) {
    font-size: 17px;
  }

  .section-heading {
    align-items: flex-start;
    flex-direction: column;
    gap: 15px;
  }

  .section-heading .section-lead {
    font-size: 13px;
  }

  .featured-gallery {
    min-height: 0;
    flex-direction: column;
  }

  .gallery-featured {
    min-height: 260px;
  }

  .gallery-small-grid {
    min-height: 300px;
    flex-basis: auto;
  }

  .gallery-tile {
    height: calc(50% - 4px);
  }

  .gallery-overlay strong {
    font-size: 20px;
  }

  .center-heading {
    margin-bottom: 24px;
  }

  .reason-card {
    min-height: 155px;
    flex-basis: 100%;
    padding: 18px;
  }

  .articles-list {
    gap: 18px 12px;
  }

  .article-card {
    flex-basis: calc(50% - 6px);
  }

  .article-copy h3 {
    font-size: 15px;
  }

  .estimator-section {
    padding: 42px 0 58px;
  }

  .estimator-section :deep(.home-estimate-panel) {
    padding: 20px 14px;
  }

  .estimator-section :deep(.home-estimate-controls) {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .gallery-featured img,
  .gallery-tile img,
  .article-image img {
    transition: none;
  }
}
</style>
