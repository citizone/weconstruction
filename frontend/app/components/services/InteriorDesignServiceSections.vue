<template>
  <div class="interior-design-sections">
    <section v-if="hasSection('interior_design_sections')" class="interior-section team-section" aria-labelledby="design-team-title">
      <div class="interior-shell team-layout">
        <div class="team-copy">
          <p class="interior-eyebrow">01 / ĐỘI NGŨ THIẾT KẾ</p>
          <h2 id="design-team-title">Đội ngũ thiết kế</h2>
          <p>
            Đội ngũ thiết kế WECONS lắng nghe nhu cầu sống, phong cách và mức đầu tư
            của gia chủ để cùng phát triển phương án phù hợp cho từng không gian.
          </p>
          <p>
            Từ bố trí công năng đến ánh sáng, vật liệu và chi tiết hoàn thiện, mỗi
            lựa chọn đều được trao đổi rõ ràng trước khi đưa vào hồ sơ.
          </p>
        </div>
        <div class="team-image">
          <AppImage src="/images/image-2.webp" alt="Đội ngũ kiến trúc sư trao đổi bản vẽ tại văn phòng thiết kế" fit="frame" eager />
        </div>
      </div>
    </section>

    <section v-if="hasSection('design_samples_title')" class="interior-section design-section" aria-labelledby="design-samples-title">
      <div class="interior-shell">
        <header class="interior-heading">
          <p class="interior-eyebrow">02 / KHÔNG GIAN & PHONG CÁCH</p>
          <h2 id="design-samples-title">Các mẫu thiết kế</h2>
          <p>Chọn loại công trình và phong cách để xem các mẫu tham khảo.</p>
        </header>

        <div class="design-filter">
          <div class="filter-row" role="group" aria-label="Chọn loại công trình">
            <span class="filter-label">Công trình</span>
            <button
              v-for="type in propertyTypes"
              :key="type.value"
              type="button"
              class="filter-option"
              :class="{ 'is-active': selectedTypeSlug === type.value }"
              :aria-pressed="selectedTypeSlug === type.value"
              @click="selectedTypeSlug = type.value"
            >
              {{ type.label }}
            </button>
          </div>
          <div v-if="designStyles.length > 1" class="filter-row" role="group" aria-label="Chọn phong cách thiết kế">
            <span class="filter-label">Phong cách</span>
            <button
              v-for="style in designStyles"
              :key="style.value"
              type="button"
              class="filter-option"
              :class="{ 'is-active': selectedStyleSlug === style.value }"
              :aria-pressed="selectedStyleSlug === style.value"
              @click="selectedStyleSlug = style.value"
            >
              {{ style.label }}
            </button>
          </div>
        </div>

        <p v-if="projectsPending" class="design-loading" role="status">Đang tải dự án...</p>
        <div v-if="pageProjects.length" class="design-gallery" aria-live="polite">
          <article v-for="sample in pageProjects" :key="sample.id" class="design-card">
            <NuxtLink class="design-card-link" :to="sample.detailUrl" :aria-label="sample.name">
              <AppImage class="design-card-media" :src="sample.image" :alt="sample.name" fit="frame" />
              <div
                class="design-card-caption"
                :title="getProjectTooltip(sample)"
              >
                <span>{{ sample.categoryLabel }}</span>
                <h3>{{ sample.name }}</h3>
                <small v-if="sample.location">{{ sample.location }}</small>
              </div>
            </NuxtLink>
          </article>
        </div>
        <p v-else-if="!projectsPending" class="design-empty" role="status">
          Chưa có dự án nào thuộc danh mục đã chọn. Vui lòng chọn loại công trình hoặc phong cách khác.
        </p>

        <nav v-if="lastPage > 1" class="design-pagination" aria-label="Phân trang dự án">
          <button
            type="button"
            class="filter-option"
            :disabled="currentPage <= 1"
            @click="goToPage(currentPage - 1)"
          >
            ← Trước
          </button>
          <template v-for="item in pageItems" :key="item.key">
            <span v-if="item.ellipsis" class="design-pagination__ellipsis">…</span>
            <button
              v-else
              type="button"
              class="filter-option"
              :class="{ 'is-active': currentPage === item.page }"
              :aria-current="currentPage === item.page ? 'page' : undefined"
              @click="goToPage(item.page)"
            >
              {{ item.page }}
            </button>
          </template>
          <button
            type="button"
            class="filter-option"
            :disabled="currentPage >= lastPage"
            @click="goToPage(currentPage + 1)"
          >
            Sau →
          </button>
        </nav>
        <p class="design-note">Danh sách dự án thực tế từ mục Interior Design trong admin, được lọc theo đúng danh mục đã gắn cho từng dự án.</p>
      </div>
    </section>

    <section v-if="hasSection('dossier_title')" class="interior-section dossier-section" aria-labelledby="dossier-title">
      <div class="interior-shell dossier-layout">
        <header class="dossier-heading">
          <p class="interior-eyebrow">03 / SẢN PHẨM BÀN GIAO</p>
          <h2 id="dossier-title">Hồ sơ thiết kế</h2>
          <p>
            Hồ sơ thể hiện phương án đã thống nhất và các thông tin cần thiết để
            gia chủ, đội ngũ thi công cùng triển khai.
          </p>
        </header>
        <ol class="dossier-grid">
          <li v-for="item in dossierItems" :key="item.title">
            <span>{{ item.number }}</span>
            <h3>{{ item.title }}</h3>
            <p>{{ item.description }}</p>
          </li>
        </ol>
      </div>
    </section>

    <div v-if="hasSection('benefits_interior_design_pricing')" class="pricing-section">
      <HomeBenefitsPricingProcess
        class="interior-design-pricing"
        section-id="interior-design-pricing"
        title-id="interior-design-pricing-title"
        variant="pricing"
        hover-to-change-image
        :section="pricingSection"
      />
    </div>

    <section v-if="hasSection('interior_process_title')" class="interior-section process-section" aria-labelledby="interior-process-title">
      <div class="interior-shell">
        <header class="interior-heading">
          <p class="interior-eyebrow">05 / CÁC BƯỚC TRIỂN KHAI</p>
          <h2 id="interior-process-title">Quy trình thiết kế</h2>
          <p>Rõ từng giai đoạn từ buổi trao đổi đầu tiên đến khi bàn giao hồ sơ.</p>
        </header>
        <ol class="process-grid">
          <li v-for="step in processSteps" :key="step.number" class="process-card">
            <span class="process-step-number">{{ step.number }}</span>
            <h3>{{ step.title }}</h3>
            <p>{{ step.description }}</p>
          </li>
        </ol>
      </div>
    </section>

    <ServiceHandbookFaqSections
      v-if="hasSection('interior_handbook') || hasSection('interior_faq')"
      :handbook="interiorHandbook"
      :faq="interiorFaq"
      :show-handbook="hasSection('interior_handbook')"
      :show-faq="hasSection('interior_faq')"
    />

    <section
      v-if="hasSection('contact_cta')"
      class="interior-section consultation-cta"
      :aria-labelledby="contactTitle ? 'interior-contact-title' : undefined"
    >
      <div class="interior-shell cta-content">
        <div>
          <p v-if="contactLabel" class="interior-eyebrow">{{ contactLabel }}</p>
          <h2 v-if="contactTitle" id="interior-contact-title">{{ contactTitle }}</h2>
          <p v-if="contactDetail">{{ contactDetail }}</p>
        </div>
        <NuxtLink
          v-if="contactUrl && contactButtonLabel"
          class="consultation-button"
          :to="contactUrl"
        >
          {{ contactButtonLabel }} <span aria-hidden="true">↗</span>
        </NuxtLink>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import ServiceHandbookFaqSections from '~/components/services/ServiceHandbookFaqSections.vue'
import { useRealEstate } from '~/composables/useRealEstate'
import { normalizeImageUrl } from '~/utils/imageHelper'
import { toSafeText } from '~/utils/formatters'

interface InteriorCmsSection {
  key: string
  content?: Record<string, unknown>
}

const props = defineProps<{
  sections: InteriorCmsSection[]
  listingSettings?: {
    design_samples_per_page?: number
    design_samples_sort?: string
  }
}>()

function hasSection(key: string): boolean {
  return props.sections.some(section => section.key === key)
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

const contactSection = computed(() => {
  const section = props.sections.find(item => item.key === 'contact_cta')?.content?.section
  return isRecord(section) ? section : {}
})
const contactCta = computed(() => isRecord(contactSection.value.cta) ? contactSection.value.cta : {})
const contactLabel = computed(() => toSafeText(contactSection.value.label))
const contactTitle = computed(() => toSafeText(contactSection.value.header ?? contactSection.value.title))
const contactDetail = computed(() => toSafeText(contactSection.value.detail))
const contactButtonLabel = computed(() => toSafeText(contactCta.value.label))
const contactUrl = computed(() => toSafeText(contactCta.value.url))

const { getDesignProjects, getDesignCategories, getStyles } = useRealEstate()

interface InteriorProjectCategory {
  id?: number | string
  name?: string
  slug?: string
  parent_id?: number | string
  order?: number | string
  slugable?: { key?: string }
}

interface InteriorProject {
  id: number | string
  name: string
  image: string
  location: string
  categoryLabel: string
  detailUrl: string
}

// Filter taxonomy is managed in Admin > Interior Design > Categories as two
// parent groups: "cong-trinh" (building types) and "phong-cach" (design
// styles). Every child category of a group becomes a filter button, so admins
// can add/edit/remove filter values without touching code. Each project is
// expected to carry one child category from each group.
const TYPE_GROUP_SLUG = 'cong-trinh'
const STYLE_GROUP_SLUG = 'phong-cach'
// Pagination size and sort order come from the page's listing settings in
// admin (Frontend Pages > edit page > Cấu hình danh sách); 8 / newest are the
// fallbacks until an admin changes them.
const projectsPerPage = computed(() => {
  const value = Number(props.listingSettings?.design_samples_per_page)
  return Number.isFinite(value) && value >= 1 ? Math.min(50, Math.floor(value)) : 8
})
const projectsSort = computed(() => {
  const value = String(props.listingSettings?.design_samples_sort || 'newest')
  return ['newest', 'oldest', 'name_asc', 'name_desc', 'featured'].includes(value) ? value : 'newest'
})

function categorySlug(category: InteriorProjectCategory): string {
  return String(category.slugable?.key || category.slug || '').toLowerCase()
}

const { data: adminCategories } = await useAsyncData<InteriorProjectCategory[]>(
  'interior-design-categories',
  async () => {
    const response = await getDesignCategories()
    if (!response?.success || !Array.isArray(response.data)) return []
    return response.data as InteriorProjectCategory[]
  },
  { default: () => [] },
)

interface ProjectStyleOption {
  id: number
  name: string
  slug: string
}

// Design styles (Phong cách) live in their own admin table (Interior Design >
// Design Styles) and are exposed by the /styles API endpoint.
const { data: adminStyles } = await useAsyncData<ProjectStyleOption[]>(
  'interior-design-styles',
  async () => {
    const response = await getStyles()
    if (!response?.success || !Array.isArray(response.data)) return []
    return response.data as ProjectStyleOption[]
  },
  { default: () => [] },
)

const stylesFromTable = computed(() => (adminStyles.value || []).filter(style => style.slug && style.name))

function groupChildren(groupSlug: string): InteriorProjectCategory[] | null {
  const group = adminCategories.value.find(category => categorySlug(category) === groupSlug)
  if (!group) return null
  return adminCategories.value
    .filter(category => Number(category.parent_id) === Number(group.id))
    .sort((a, b) => Number(a.order || 0) - Number(b.order || 0))
}

function toFilterOptions(categories: InteriorProjectCategory[]) {
  return categories
    .map(category => ({ value: categorySlug(category), label: String(category.name || '') }))
    .filter(option => option.value && option.label)
}

// Before the two groups are created in admin, fall back to the top-level
// categories so the filter row never breaks.
const propertyTypes = computed(() => {
  const children = groupChildren(TYPE_GROUP_SLUG)
  const options = children
    ? toFilterOptions(children)
    : toFilterOptions(adminCategories.value.filter(category =>
        Number(category.parent_id || 0) === 0
        && categorySlug(category) !== TYPE_GROUP_SLUG
        && categorySlug(category) !== STYLE_GROUP_SLUG))
  return [{ value: 'all', label: 'Tất cả' }, ...options]
})

const designStyles = computed(() => {
  if (stylesFromTable.value.length) {
    return [
      { value: 'all', label: 'Tất cả phong cách' },
      ...stylesFromTable.value.map(style => ({ value: style.slug, label: style.name })),
    ]
  }
  // Transition fallback: the old "phong-cach" category group, until styles
  // are created in the Design Styles admin table.
  const children = groupChildren(STYLE_GROUP_SLUG)
  return [{ value: 'all', label: 'Tất cả phong cách' }, ...(children ? toFilterOptions(children) : [])]
})

const selectedTypeSlug = ref<string>('all')
const selectedStyleSlug = ref<string>('all')
const currentPage = ref(1)

function mapProject(item: Record<string, unknown>): InteriorProject {
  const categories = (Array.isArray(item.categories) ? item.categories : []) as InteriorProjectCategory[]
  // Representative image: the FIRST image of the project's gallery
  // (admin Images field) so every project card looks distinct; the single
  // Image field is only a fallback.
  // The API can return the gallery as a 1-based object ({"1": path, ...},
  // Botble/PHP serialization) instead of an array - normalize both shapes.
  const gallery = Array.isArray(item.images)
    ? item.images
    : (item.images && typeof item.images === 'object' ? Object.values(item.images) : [])
  const firstGalleryImage = gallery
    .map(entry => (typeof entry === 'string'
      ? entry
      : ((entry as { url?: string; thumb?: string } | undefined)?.url
        || (entry as { url?: string; thumb?: string } | undefined)?.thumb
        || '')))
    .find(entry => entry.trim()) || ''
  const rawImage = (firstGalleryImage || (typeof item.image === 'string'
    ? item.image
    : ((item.image as { url?: string; thumb?: string } | undefined)?.url
      || (item.image as { url?: string; thumb?: string } | undefined)?.thumb
      || ''))).trim()
  const city = item.city as { name?: string } | undefined
  // Detail page lives at /du-an/<slug> (same slug formula as du-an/index.vue:
  // the /frontend/projects payload carries the slug in slugable.key).
  const slugable = item.slugable as { key?: string } | undefined
  const projectSlug = String(item.slug || slugable?.key || item.id || '')

  return {
    id: item.id as number | string,
    name: String(item.name || item.title || ''),
    detailUrl: `/du-an/${projectSlug}`,
    image: normalizeImageUrl(rawImage) || '/images/pg.webp',
    location: String(item.location || city?.name || ''),
    // Show the project's own categories (building type) + design styles.
    categoryLabel: [
      ...categories.map(category => category.name),
      ...((Array.isArray(item.styles) ? item.styles : []) as Array<{ name?: string }>).map(style => style.name),
    ].filter(Boolean).join(' · '),
  }
}

function getProjectTooltip(project: InteriorProject): string {
  return [project.categoryLabel, project.name, project.location].filter(Boolean).join(' · ')
}

interface ProjectsPage {
  items: InteriorProject[]
  total: number
  lastPage: number
}

// Projects are filtered and paginated by the API: category_slugs applies an
// intersection, so a project must belong to BOTH the selected building type
// and the selected style.
const { data: projectsPage, refresh: refreshProjects, pending: projectsPending } = await useAsyncData<ProjectsPage>(
  'interior-design-projects',
  async () => {
    const typeSlugs = [selectedTypeSlug.value].filter(slug => slug !== 'all')
    const styleFromTable = stylesFromTable.value.length > 0 && selectedStyleSlug.value !== 'all'
    if (!styleFromTable && selectedStyleSlug.value !== 'all') typeSlugs.push(selectedStyleSlug.value)
    const response = await getDesignProjects({
      per_page: projectsPerPage.value,
      page: currentPage.value,
      sort: projectsSort.value,
      ...(typeSlugs.length ? { category_slugs: typeSlugs.join(',') } : {}),
      ...(styleFromTable ? { style_slug: selectedStyleSlug.value } : {}),
    })
    if (!response?.success || !Array.isArray(response.data)) {
      return { items: [], total: 0, lastPage: 1 }
    }
    const items = response.data
      .filter((item: Record<string, unknown>) => item?.id !== undefined && Boolean(item.name || item.title))
      .map((item: Record<string, unknown>) => mapProject(item))
    return {
      items,
      total: Number(response.meta?.total ?? items.length),
      lastPage: Math.max(1, Number(response.meta?.last_page ?? 1)),
    }
  },
  { default: () => ({ items: [], total: 0, lastPage: 1 }) },
)

const pageProjects = computed(() => projectsPage.value.items)
const lastPage = computed(() => projectsPage.value.lastPage)

watch([selectedTypeSlug, selectedStyleSlug], () => {
  currentPage.value = 1
  refreshProjects()
})

watch(currentPage, () => {
  refreshProjects()
})

function goToPage(page: number) {
  currentPage.value = Math.min(Math.max(1, page), lastPage.value)
}

const pageItems = computed(() => {
  const total = lastPage.value
  const current = currentPage.value
  const pages = total <= 7
    ? Array.from({ length: total }, (_, index) => index + 1)
    : [...new Set([1, 2, current - 1, current, current + 1, total - 1, total])]
        .filter(page => page >= 1 && page <= total)
        .sort((a, b) => a - b)
  const items: Array<{ key: string; page: number; ellipsis: boolean }> = []
  let previous = 0
  for (const page of pages) {
    if (previous && page - previous > 1) {
      items.push({ key: `ellipsis-${previous}`, page: previous, ellipsis: true })
    }
    items.push({ key: `page-${page}`, page, ellipsis: false })
    previous = page
  }
  return items
})

const dossierItems = [
  {
    number: '01',
    title: 'Mặt bằng hiện trạng',
    description: 'Ghi nhận kích thước và các thông tin chính của không gian trước khi thiết kế.',
  },
  {
    number: '02',
    title: 'Bố trí công năng',
    description: 'Thể hiện cách sắp xếp các khu vực và đồ nội thất theo phương án đã duyệt.',
  },
  {
    number: '03',
    title: 'Phối cảnh 3D',
    description: 'Hình ảnh mô phỏng màu sắc, vật liệu và không khí của không gian sau hoàn thiện.',
  },
  {
    number: '04',
    title: 'Chi tiết trần, tường, sàn',
    description: 'Các bản vẽ định vị và triển khai những hạng mục hoàn thiện chính.',
  },
  {
    number: '05',
    title: 'Bản vẽ đồ nội thất',
    description: 'Kích thước và cấu tạo cơ bản của các món đồ thiết kế theo không gian.',
  },
  {
    number: '06',
    title: 'Điện và chiếu sáng',
    description: 'Vị trí ổ cắm, công tắc và đèn theo phương án bố trí đã thống nhất.',
  },
  {
    number: '07',
    title: 'Vật liệu hoàn thiện',
    description: 'Thông tin vật liệu tham khảo để gia chủ và đội thi công đối chiếu.',
  },
]

const pricingSection = {
  eyebrow: '04 / CHI PHÍ THIẾT KẾ',
  title: 'Giá thiết kế nội thất',
  note: 'Đơn giá đã bao gồm VAT; chưa gồm phí tư vấn, đo đạc, khảo sát (nếu có).',
  items: [
    {
      title: 'Gói Cơ bản',
      price: '300.000đ/m²',
      description: 'Phương án thiết kế tập trung vào công năng và nhu cầu sử dụng.',
      image: '/images/image-3.webp',
      gallery: ['/images/image-7.webp', '/images/image-4.webp'],
      alt: 'Không gian phòng khách hiện đại',
    },
    {
      title: 'Gói Luxury',
      price: '400.000đ/m²',
      description: 'Phát triển không gian với lựa chọn vật liệu và chi tiết hoàn thiện đa dạng.',
      image: '/images/image-7.webp',
      gallery: ['/images/image-3.webp', '/images/image-4.webp'],
      alt: 'Không gian nội thất văn phòng hiện đại',
    },
    {
      title: 'Gói Signature',
      price: '550.000đ/m²',
      description: 'Phương án thiết kế được phát triển theo yêu cầu và dấu ấn riêng của gia chủ.',
      image: '/images/image-4.webp',
      gallery: ['/images/image-3.webp', '/images/image-7.webp'],
      alt: 'Không gian nội thất trong giai đoạn hoàn thiện',
    },
  ],
}

const processSteps = [
  {
    number: '01',
    title: 'Tiếp nhận nhu cầu và tư vấn',
    description: 'Anh chị kể cho WECONS về lô đất, số tầng muốn xây, số thành viên trong gia đình và ngân sách dự kiến. Kiến trúc sư hẹn anh chị một buổi gặp tại văn phòng, hoặc trao đổi trực tuyến nếu anh chị bận hay ở tỉnh khác, để giải thích cách WECONS làm việc và cho xem một bộ hồ sơ thiết kế nhà mẫu.',
  },
  {
    number: '02',
    title: 'Báo giá và ký hợp đồng thiết kế',
    description: 'Khi đã hiểu gia đình cần gì, WECONS gửi báo giá thiết kế trọn bộ kiến trúc, kết cấu, M&E, kèm các phần chọn thêm nếu anh chị cần. Hợp đồng ghi rõ chi phí, tiến độ từng giai đoạn, quyền và trách nhiệm của hai bên, để anh chị biết mình trả tiền cho những gì trước khi ký.',
  },
  {
    number: '03',
    title: 'Khảo sát lô đất',
    description: 'Đội kỹ thuật của WECONS đến tận nơi, đo lô đất bằng máy laser, ghi nhận hướng nhà, lối vào, công trình lân cận và các yêu cầu đặc biệt của gia đình. Mọi bản vẽ về sau đều dựa trên số liệu khảo sát này.',
  },
  {
    number: '04',
    title: 'Ý tưởng và mặt bằng công năng',
    description: 'Kiến trúc sư trình bày ý tưởng thiết kế và mặt bằng bố trí từng tầng. Hai bên cùng chỉnh cho tới khi gia đình ưng ý rồi mới dựng 3D, vì đổi hướng lúc còn là ý tưởng dễ hơn nhiều so với khi đã vẽ chi tiết.',
  },
  {
    number: '05',
    title: 'Phối cảnh 3D và điều chỉnh',
    description: 'Khi mặt bằng đã được duyệt, WECONS dựng phối cảnh 3D mặt tiền và hình khối ngôi nhà. Anh chị góp ý, kiến trúc sư điều chỉnh phối cảnh và mặt bằng cho tới khi gia đình xác nhận phương án.',
  },
  {
    number: '06',
    title: 'Hoàn thiện hồ sơ và bàn giao',
    description: 'Phương án chốt xong, WECONS triển khai hồ sơ 2D kiến trúc, kết cấu và M&E, bàn giao trọn bộ cho anh chị và thanh lý hợp đồng thiết kế. Nếu gia đình muốn làm tiếp phần thi công, WECONS lập dự toán dựa trên chính bộ hồ sơ đó, nên từng hạng mục đều đối chiếu được với bản vẽ.',
  },
]

const guideSections = [
  {
    title: 'Thiết kế nội thất là gì?',
    blocks: [
      {
        text: 'Nội thất là phần bên trong ngôi nhà mà gia đình sử dụng mỗi ngày: đồ đạc, tường, trần, sàn, thiết bị, phụ kiện và các hệ thống kỹ thuật. Thiết kế nội thất sắp xếp những yếu tố đó dựa trên công năng, màu sắc, ánh sáng, hình khối và hiện trạng thực tế; trang trí chỉ là một phần nhỏ của công việc.',
      },
      {
        heading: 'Dịch vụ thiết kế nội thất làm gì?',
        text: 'Đơn vị thiết kế tìm hiểu nếp sống và đặc điểm công trình, sau đó phát triển phương án, phối cảnh và hồ sơ kỹ thuật để gia chủ cùng đội thi công có cơ sở triển khai thống nhất.',
      },
    ],
  },
  {
    title: 'Yếu tố quan trọng trong thiết kế nội thất',
    blocks: [
      {
        heading: 'Công năng và ánh sáng',
        text: 'Bố trí lối đi và kích thước đồ dùng theo nhu cầu thực tế giúp không gian thuận tiện. Ánh sáng tự nhiên và các lớp chiếu sáng chức năng cần được tính cùng vị trí sử dụng.',
      },
      {
        heading: 'Màu sắc, vật liệu và tỷ lệ',
        text: 'Màu sắc, bề mặt vật liệu và tỷ lệ đồ nội thất cần được phối hợp để tạo tổng thể hài hòa, đồng thời phù hợp với ngân sách và điều kiện sử dụng của gia đình.',
      },
      {
        heading: 'An toàn và thói quen sinh hoạt',
        text: 'Vị trí thiết bị, ổ cắm, lối di chuyển và cách sử dụng không gian cần được xem xét theo thói quen của các thành viên để căn nhà tiện nghi và dễ bảo trì.',
      },
    ],
  },
  {
    title: 'Các phong cách thiết kế nội thất thường gặp',
    blocks: [
      {
        heading: 'Hiện đại',
        text: 'Đường nét gọn gàng, công năng rõ ràng và vật liệu đa dạng giúp phong cách hiện đại dễ điều chỉnh theo nhiều diện tích và mức đầu tư.',
      },
      {
        heading: 'Tân cổ điển và cổ điển',
        text: 'Tân cổ điển sử dụng tính đối xứng và chi tiết phào chỉ có tiết chế; phong cách cổ điển thường có nhiều chi tiết trang trí và yêu cầu cao về tỷ lệ, vật liệu.',
      },
      {
        heading: 'Chọn phong cách phù hợp',
        text: 'Gia chủ có thể tham khảo thêm các phong cách như Indochine, Wabi Sabi hay Scandinavian, rồi cân nhắc mức độ phù hợp với công trình, nhu cầu và ngân sách.',
      },
    ],
  },
  {
    title: 'Phân khúc trong dịch vụ thiết kế nội thất',
    blocks: [
      {
        heading: 'Tiêu chuẩn',
        text: 'Tập trung vào công năng và vật liệu phổ biến, phù hợp với nhu cầu thực tế và mức đầu tư được xác định từ đầu.',
      },
      {
        heading: 'Cao cấp',
        text: 'Chú trọng lựa chọn vật liệu, chất lượng chi tiết và mức độ hoàn thiện, thường cần nhiều thời gian phối hợp phương án hơn.',
      },
      {
        heading: 'Thiết kế theo yêu cầu riêng',
        text: 'Phương án được phát triển theo thói quen sử dụng và gu thẩm mỹ cụ thể của gia chủ; phạm vi và chi phí cần được thống nhất rõ trong hợp đồng.',
      },
    ],
  },
  {
    title: 'Lưu ý khi chọn đơn vị thiết kế nội thất',
    blocks: [
      {
        heading: 'Xem công trình và hồ sơ đã thực hiện',
        text: 'Tham khảo công trình thực tế và cách hồ sơ thể hiện vật liệu, kích thước, chi tiết kỹ thuật trước khi đánh giá một phương án.',
      },
      {
        heading: 'Làm rõ phạm vi và chi phí',
        text: 'Hỏi rõ sản phẩm bàn giao, số lần điều chỉnh, tiến độ từng giai đoạn và các khoản chưa bao gồm trong báo giá.',
      },
      {
        heading: 'Thống nhất cách phối hợp',
        text: 'Hợp đồng cần nêu rõ trách nhiệm của các bên, cách xác nhận thay đổi và đầu mối hỗ trợ trong quá trình thiết kế, thi công.',
      },
    ],
  },
]

const faqItems = [
  {
    question: 'Nên tự thiết kế hay sử dụng dịch vụ thiết kế nội thất?',
    answer: 'Nếu chỉ mua đồ rời về bày thì anh chị hoàn toàn có thể tự làm. Khi nhà có đồ gỗ đóng riêng, chi tiết phức tạp hoặc quy mô lớn thì nên thuê thiết kế. Thiếu bản vẽ và tính toán công năng, đội thợ khó thi công đúng ý và căn nhà dễ sai lệch về màu sắc, hình dáng so với điều gia đình hình dung.',
  },
  {
    question: 'Có nên thiết kế thi công nội thất trọn gói?',
    answer: 'Có, nhất là khi anh chị không có nhiều thời gian theo sát công trình. Khi thiết kế và thi công do cùng một đơn vị đảm nhận, việc phối hợp và xử lý vấn đề có đầu mối rõ ràng hơn. Gia đình cũng có cơ sở dự trù chi phí và tiến độ theo phạm vi đã thống nhất.',
  },
  {
    question: 'Thiết kế nội thất thường mất bao nhiêu thời gian?',
    answer: 'Thời gian phụ thuộc vào diện tích, phong cách và tiến độ duyệt phương án. Căn hộ 1 đến 3 phòng ngủ thường cần khoảng 15 đến 25 ngày làm việc cho hồ sơ thiết kế; nhà phố khoảng 1,5 đến 2 tháng; biệt thự thường cần 30 đến 60 ngày làm việc và có thể lâu hơn với phương án nhiều chi tiết.',
  },
  {
    question: 'Hồ sơ thiết kế có quan trọng không?',
    answer: 'Hồ sơ giúp đội thi công hiểu phương án, kích thước và chi tiết cần thực hiện, đồng thời giúp gia chủ có cơ sở đối chiếu khi triển khai. Với một số công trình, hồ sơ kỹ thuật còn cần thiết khi đăng ký thi công với ban quản lý.',
  },
  {
    question: 'Thiết kế nội thất bao nhiêu tiền?',
    answer: 'Phí thiết kế tham khảo tại WECONS từ 300.000 đến 550.000đ/m²: gói Cơ bản 300.000đ/m², Luxury 400.000đ/m² và Signature 550.000đ/m². Đơn giá đã gồm VAT, chưa gồm phí tư vấn, đo đạc, khảo sát (nếu có). Chi phí thi công được xác định theo khối lượng và hạng mục cụ thể.',
  },
  {
    question: 'Có nên chọn đơn vị thiết kế nội thất có xưởng?',
    answer: 'Đơn vị có xưởng có thể chủ động hơn trong việc tư vấn khả năng sản xuất, vật liệu và tiến độ. Dù lựa chọn đơn vị nào, gia chủ nên làm rõ năng lực thực hiện, phạm vi bảo hành và cách nghiệm thu trong hợp đồng.',
  },
]

const interiorHandbook = {
  id: 'interior-handbook',
  titleId: 'handbook-title',
  itemIdPrefix: 'interior-guide',
  eyebrow: '06 / KIẾN THỨC NỘI THẤT',
  title: 'Cẩm nang thiết kế nội thất',
  items: guideSections.map(guide => ({
    title: guide.title,
    blocks: guide.blocks,
  })),
}

const interiorFaq = {
  id: 'interior-faq',
  titleId: 'interior-faq-title',
  itemIdPrefix: 'interior-faq-item',
  eyebrow: '07 / HỎI ĐÁP',
  title: 'Câu hỏi thường gặp',
  headingPosition: 'left' as const,
  items: faqItems,
}
</script>

<style scoped>
.interior-design-sections {
  --interior-gutter: clamp(20px, 5.4vw, 78px);
  color: var(--color-text);
  background: #111;
}

.interior-section {
  padding: clamp(58px, 7vw, 100px) 0;
}

.interior-shell {
  width: min(1515px, calc(100% - var(--interior-gutter) * 2));
  margin: 0 auto;
}

.interior-eyebrow {
  margin: 0 0 14px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.interior-heading {
  max-width: 760px;
  margin: 0 auto 34px;
  text-align: center;
}

.interior-heading h2,
.team-copy h2,
.dossier-heading h2,
.handbook-aside h2,
.faq-heading h2,
.cta-content h2 {
  margin: 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--type-h2);
  font-weight: 600;
  line-height: 1.18;
}

.interior-heading > p:last-child,
.team-copy > p:not(.interior-eyebrow),
.dossier-heading > p:last-child,
.cta-content > div > p:last-child {
  color: var(--color-muted);
  font-size: var(--type-service-body);
  font-weight: 400;
  line-height: 1.8;
}

.team-section {
  background: #181818;
}

.team-layout {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  align-items: center;
  gap: clamp(34px, 7vw, 110px);
}

.team-copy > p:not(.interior-eyebrow) {
  margin: 18px 0 0;
}

.team-image {
  overflow: hidden;
  aspect-ratio: 1.5;
  background: #252525;
}

.design-card img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.design-card .app-image {
  position: absolute;
  inset: 0;
}

.design-section {
  background: #222;
}

.design-filter {
  margin-bottom: 30px;
  border-top: 1px solid rgba(245, 242, 235, .15);
}

.filter-row {
  display: flex;
  min-height: 64px;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  border-bottom: 1px solid rgba(245, 242, 235, .15);
}

.filter-label {
  min-width: 110px;
  color: rgba(245, 242, 235, .55);
  font-size: 12px;
  font-weight: 600;
}

.filter-option {
  min-height: 38px;
  padding: 0 17px;
  border: 1px solid transparent;
  background: transparent;
  color: rgba(245, 242, 235, .76);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
  transition: color .2s ease, border-color .2s ease, background-color .2s ease;
}

.filter-option:hover,
.filter-option.is-active {
  border-color: var(--color-gold);
  color: var(--color-champagne);
}

.filter-option.is-active {
  background: rgba(197, 160, 89, .1);
}

.filter-option:focus-visible,
.handbook-list summary:focus-visible,
.faq-list summary:focus-visible,
.consultation-button:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

@media (min-width: 541px) {
  .design-filter .filter-option {
    box-sizing: border-box;
    max-width: 160px;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.design-gallery {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.design-card {
  position: relative;
  overflow: hidden;
  min-width: 0;
  aspect-ratio: 4 / 5;
  background: #171717;
}

.design-card::after {
  position: absolute;
  inset: 30% 0 0;
  background: linear-gradient(transparent, rgba(0, 0, 0, .82));
  content: "";
  pointer-events: none;
}

.design-card-link {
  position: absolute;
  inset: 0;
  display: block;
  color: inherit;
  text-decoration: none;
}

.design-card-link:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: -2px;
}

.design-card img {
  transition: transform .45s ease;
}

.design-card:hover img {
  transform: scale(1.04);
}

.design-card-caption {
  position: absolute;
  z-index: 1;
  right: 18px;
  bottom: 17px;
  left: 18px;
  min-width: 0;
}

.design-card-caption:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
}

.design-card-caption > span,
.design-card-caption small {
  display: block;
  overflow: hidden;
  color: rgba(245, 242, 235, .72);
  font-size: 12px;
  letter-spacing: .8px;
  text-overflow: ellipsis;
  text-transform: uppercase;
  white-space: nowrap;
}

.design-card-caption h3 {
  display: -webkit-box;
  overflow: hidden;
  margin: 7px 0;
  color: #fff;
  font-family: var(--font-heading);
  font-size: 17px;
  font-weight: 500;
  line-height: 1.35;
  overflow-wrap: anywhere;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.design-note {
  margin: 14px 0 0;
  color: rgba(245, 242, 235, .55);
  font-size: 12px;
}

.design-empty {
  margin: 0;
  padding: 34px 20px;
  border: 1px dashed rgba(245, 242, 235, .25);
  color: rgba(245, 242, 235, .72);
  font-size: 13px;
  line-height: 1.7;
  text-align: center;
}

.design-loading {
  margin: 0;
  padding: 32px 0;
  text-align: center;
  color: #b9b3a8;
}

.design-pagination {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 28px;
}

.design-pagination .filter-option:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.design-pagination__ellipsis {
  color: #b9b3a8;
  padding: 0 2px;
}

.dossier-section {
  background: #111;
}

.dossier-layout {
  display: grid;
  grid-template-columns: minmax(210px, .75fr) minmax(0, 3fr);
  gap: clamp(32px, 6vw, 86px);
}

.dossier-heading {
  align-self: start;
}

.dossier-heading > p:last-child {
  margin-top: 16px;
}

.dossier-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0 22px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.dossier-grid li {
  min-height: 174px;
  padding: 0 0 20px;
  border-top: 1px solid rgba(245, 242, 235, .18);
}

.dossier-grid li > span {
  display: inline-block;
  margin-top: 14px;
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 24px;
}

.dossier-grid h3 {
  margin: 8px 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: 15px;
  font-weight: 500;
  line-height: 1.4;
}

.dossier-grid p {
  margin: 0;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.65;
}

.pricing-section {
  background: #222;
}

.pricing-section :deep(.interior-design-pricing) {
  max-width: 1515px;
  margin: 0 auto;
  background: transparent;
  padding: clamp(58px, 7vw, 100px) 0;
}

.process-section {
  background: #181818;
}

.process-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 24px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.process-card {
  position: relative;
  min-height: 270px;
  padding: 26px 26px 28px;
  border: 1px solid rgba(245, 242, 235, .14);
  background: rgba(255, 255, 255, .018);
}

.process-card:not(:nth-child(3n))::after {
  position: absolute;
  top: 39px;
  right: -25px;
  width: 25px;
  border-top: 1px solid rgba(197, 160, 89, .65);
  content: "";
}

.process-card:nth-child(3)::after {
  top: auto;
  right: auto;
  bottom: -25px;
  left: 39px;
  width: 0;
  height: 25px;
  border-top: 0;
  border-left: 1px solid rgba(197, 160, 89, .65);
}

.process-step-number {
  display: inline-grid;
  width: 28px;
  height: 28px;
  place-items: center;
  border: 1px solid var(--color-gold);
  border-radius: 50%;
  color: var(--color-champagne);
  font-size: 12px;
  font-weight: 600;
}

.process-card h3 {
  margin: 22px 0 12px;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: 18px;
  font-weight: 500;
  line-height: 1.4;
}

.process-card p {
  margin: 0;
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.8;
}

.consultation-cta {
  background: #181818;
}

.cta-content {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 34px;
}

.cta-content h2 {
  max-width: 750px;
}

.cta-content > div > p:last-child {
  margin: 14px 0 0;
}

.consultation-button {
  display: inline-flex;
  min-height: 52px;
  flex: 0 0 auto;
  align-items: center;
  gap: 14px;
  padding: 0 25px;
  background: var(--color-gold);
  color: #111;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 1px;
  text-decoration: none;
  transition: transform .2s ease, background-color .2s ease;
}

.consultation-button:hover {
  transform: translateY(-2px);
  background: var(--color-champagne);
}

@media (max-width: 1050px) {
  .design-gallery {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dossier-layout {
    grid-template-columns: 1fr;
  }

  .dossier-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .process-grid {
    gap: 16px;
  }

  .process-card:not(:nth-child(3n))::after {
    display: none;
  }

  .process-card:nth-child(3)::after {
    display: none;
  }
}

@media (max-width: 760px) {
  .team-layout {
    grid-template-columns: 1fr;
  }

  .team-image {
    grid-row: 1;
  }

  .process-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .process-card {
    min-height: 0;
  }

  .dossier-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .cta-content {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 540px) {
  .interior-design-sections {
    --interior-gutter: 16px;
  }

  .interior-section {
    padding: 48px 0;
  }

  .filter-row {
    align-items: flex-start;
    padding: 12px 0;
  }

  .filter-label {
    width: 100%;
  }

  .filter-option {
    min-height: 34px;
    padding: 0 11px;
    font-size: 12px;
  }

  .design-gallery {
    gap: 8px;
  }

  .design-card-caption {
    right: 10px;
    bottom: 10px;
    left: 10px;
  }

  .design-card-caption h3 {
    font-size: 13px;
  }

  .design-card-caption > span,
  .design-card-caption small {
    font-size: 12px;
  }

  .dossier-grid {
    grid-template-columns: 1fr;
  }

  .dossier-grid li {
    min-height: 0;
    padding-bottom: 18px;
  }

  .process-grid {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .process-card {
    padding: 22px;
  }

  .process-card:not(:last-child)::after {
    position: absolute;
    top: auto;
    right: auto;
    bottom: -19px;
    left: 35px;
    display: block;
    width: 0;
    height: 18px;
    border-top: 0;
    border-left: 1px solid rgba(197, 160, 89, .65);
    content: "";
  }

}

@media (prefers-reduced-motion: reduce) {
  .filter-option,
  .design-card img,
  .consultation-button {
    transition-duration: .01ms;
  }
}
</style>
