<template>
  <div class="architecture-design-sections">
    <section v-if="hasSection('knowledge')" class="architecture-section team-section" aria-labelledby="architecture-team-title">
      <div class="architecture-shell team-layout">
        <div class="team-copy">
          <p class="architecture-eyebrow">01 / ĐỘI NGŨ THIẾT KẾ</p>
          <h2 id="architecture-team-title">Kiến tạo phương án kiến trúc phù hợp</h2>
          <p>
            WECONS bắt đầu từ đặc điểm khu đất, nhu cầu sử dụng và mức đầu tư dự kiến
            để phát triển phương án kiến trúc có cơ sở và phù hợp với gia chủ.
          </p>
          <p>
            Công năng, hình khối, mặt đứng, ánh sáng và thông gió được xem xét đồng
            thời để tạo nên một tổng thể hài hòa, thuận tiện cho các bước triển khai.
          </p>
        </div>
        <div class="team-image">
          <AppImage src="/images/image-2.webp" alt="Đội ngũ kiến trúc sư trao đổi bản vẽ thiết kế" fit="frame" eager />
        </div>
      </div>
    </section>

    <section v-if="hasSection('design_samples_title_stkkt')" class="architecture-section design-section" aria-labelledby="architecture-samples-title">
      <div class="architecture-shell">
        <header class="architecture-heading">
          <p class="architecture-eyebrow">02 / CÔNG TRÌNH & PHONG CÁCH</p>
          <h2 id="architecture-samples-title">Tham khảo mẫu thiết kế kiến trúc</h2>
          <p>Lọc theo loại công trình và phong cách để khám phá các phương án tham khảo.</p>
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
          <div v-if="designStyles.length > 1" class="filter-row" role="group" aria-label="Chọn phong cách kiến trúc">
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
              <div class="design-card-caption">
                <span>{{ sample.categoryLabel }}</span>
                <h3>{{ sample.name }}</h3>
                <small v-if="sample.location">{{ sample.location }}</small>
              </div>
            </NuxtLink>
          </article>
        </div>
        <p v-else-if="!projectsPending" class="design-empty-state" role="status">Chưa có mẫu tham khảo phù hợp với bộ lọc này.</p>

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
        <p class="design-note">Hình ảnh mang tính tham khảo; phương án được phát triển theo hiện trạng và yêu cầu thực tế.</p>
      </div>
    </section>

    <section v-if="hasSection('architecture_dossier_title')" class="architecture-section dossier-section" aria-labelledby="architecture-dossier-title">
      <div class="architecture-shell dossier-layout">
        <header class="dossier-heading">
          <p class="architecture-eyebrow">03 / HỒ SƠ BÀN GIAO</p>
          <h2 id="architecture-dossier-title">Các nội dung trong hồ sơ kiến trúc</h2>
          <p>Sản phẩm và phạm vi bàn giao được thống nhất theo nhu cầu của từng công trình.</p>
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

    <div v-if="hasSection('architecture_design_benefits')" class="benefits-section">
      <HomeBenefitsPricingProcess
        class="architecture-benefits"
        section-id="architecture-design-benefits"
        title-id="architecture-design-benefits-title"
        :section="benefitsSection"
      />
    </div>

    <section v-if="hasSection('interior_process_title')" class="architecture-section process-section" aria-labelledby="architecture-process-title">
      <div class="architecture-shell">
        <header class="architecture-heading">
          <p class="architecture-eyebrow">05 / CÁC BƯỚC TRIỂN KHAI</p>
          <h2 id="architecture-process-title">Quy trình thiết kế kiến trúc</h2>
          <p>Thống nhất nhu cầu, phương án và phạm vi trước khi hoàn thiện hồ sơ.</p>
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
      v-if="hasSection('architecture_handbook_title') || hasSection('service_content_section_faq_section')"
      :handbook="architectureHandbook"
      :faq="architectureFaq"
      :show-handbook="hasSection('architecture_handbook_title')"
      :show-faq="hasSection('service_content_section_faq_section')"
    />

    <section v-if="hasSection('architecture_cta_title')" class="architecture-section consultation-cta" aria-labelledby="architecture-cta-title">
      <div class="architecture-shell cta-content">
        <div>
          <p class="architecture-eyebrow">08 / BẮT ĐẦU DỰ ÁN CỦA BẠN</p>
          <h2 id="architecture-cta-title">Cùng WECONS lên phương án cho ngôi nhà của bạn</h2>
          <p>Để lại thông tin để đội ngũ trao đổi về khu đất, nhu cầu và phạm vi thiết kế.</p>
        </div>
        <NuxtLink class="consultation-button" :to="contactUrl">
          Liên hệ tư vấn <span aria-hidden="true">↗</span>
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

const props = defineProps<{
  contactUrl: string
  sections: Array<{ key: string }>
  listingSettings?: {
    design_samples_per_page?: number
    design_samples_sort?: string
  }
}>()

function hasSection(key: string): boolean {
  return props.sections.some(section => section.key === key)
}

const { getDesignProjects, getDesignCategories, getStyles } = useRealEstate()

interface DesignCategory {
  id?: number | string
  name?: string
  slug?: string
  parent_id?: number | string
  order?: number | string
  slugable?: { key?: string }
}

interface DesignProject {
  id: number | string
  name: string
  image: string
  location: string
  categoryLabel: string
  detailUrl: string
}

// Same filter taxonomy as the interior-design page: two admin category
// groups in Interior Design > Categories — children of "cong-trinh"
// (building types) and "phong-cach" (styles) become the filter buttons.
const TYPE_GROUP_SLUG = 'cong-trinh'
const STYLE_GROUP_SLUG = 'phong-cach'

function categorySlug(category: DesignCategory): string {
  return String(category.slugable?.key || category.slug || '').toLowerCase()
}

const { data: adminCategories } = await useAsyncData<DesignCategory[]>(
  'architecture-design-categories',
  async () => {
    const response = await getDesignCategories()
    if (!response?.success || !Array.isArray(response.data)) return []
    return response.data as DesignCategory[]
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
  'architecture-design-styles',
  async () => {
    const response = await getStyles()
    if (!response?.success || !Array.isArray(response.data)) return []
    return response.data as ProjectStyleOption[]
  },
  { default: () => [] },
)

const stylesFromTable = computed(() => (adminStyles.value || []).filter(style => style.slug && style.name))

function groupChildren(groupSlug: string): DesignCategory[] | null {
  const group = adminCategories.value.find(category => categorySlug(category) === groupSlug)
  if (!group) return null
  return adminCategories.value
    .filter(category => Number(category.parent_id) === Number(group.id))
    .sort((a, b) => Number(a.order || 0) - Number(b.order || 0))
}

function toFilterOptions(categories: DesignCategory[]) {
  return categories
    .map(category => ({ value: categorySlug(category), label: String(category.name || '') }))
    .filter(option => option.value && option.label)
}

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

// Pagination size and sort order come from this page's listing settings in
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

function mapProject(item: Record<string, unknown>): DesignProject {
  const categories = (Array.isArray(item.categories) ? item.categories : []) as DesignCategory[]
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
    categoryLabel: [
      ...categories.map(category => category.name),
      ...((Array.isArray(item.styles) ? item.styles : []) as Array<{ name?: string }>).map(style => style.name),
    ].filter(Boolean).join(' · '),
  }
}

interface ProjectsPage {
  items: DesignProject[]
  total: number
  lastPage: number
}

const { data: projectsPage, refresh: refreshProjects, pending: projectsPending } = await useAsyncData<ProjectsPage>(
  'architecture-design-projects',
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
      total: Number(response.pagination?.total ?? items.length),
      lastPage: Math.max(1, Number(response.pagination?.last_page ?? 1)),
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
    title: 'Thông tin hiện trạng',
    description: 'Các số liệu và đặc điểm khu đất làm cơ sở phát triển phương án.',
  },
  {
    number: '02',
    title: 'Mặt bằng công năng',
    description: 'Bố trí không gian theo nhu cầu sử dụng và quy mô công trình.',
  },
  {
    number: '03',
    title: 'Mặt đứng và mặt cắt',
    description: 'Thể hiện hình khối, cao độ và các thông tin chính của công trình.',
  },
  {
    number: '04',
    title: 'Phối cảnh kiến trúc',
    description: 'Hình ảnh tham khảo hình khối, màu sắc và vật liệu ngoại thất.',
  },
  {
    number: '05',
    title: 'Chi tiết kiến trúc',
    description: 'Các chi tiết cần thiết theo phương án và phạm vi đã thống nhất.',
  },
  {
    number: '06',
    title: 'Phối hợp kỹ thuật',
    description: 'Thông tin phối hợp với các bộ môn liên quan theo phạm vi hợp đồng.',
  },
]

const benefitsSection = {
  eyebrow: '04 / GIÁ TRỊ THIẾT KẾ',
  title: 'Một phương án kiến trúc tốt bắt đầu từ nhu cầu thực',
  items: [
    {
      title: 'Công năng có cơ sở',
      description: 'Bố trí không gian dựa trên số lượng thành viên, thói quen sinh hoạt và quy mô khu đất.',
      image: '/images/image-4.webp',
      alt: 'Nhà phố với giải pháp mặt tiền đón sáng',
    },
    {
      title: 'Hình khối hài hòa',
      description: 'Cân nhắc tỷ lệ, mặt đứng và bối cảnh để tạo tổng thể phù hợp với công trình.',
      image: '/images/image-1.webp',
      alt: 'Phối cảnh biệt thự hiện đại',
    },
    {
      title: 'Giải pháp theo ngân sách',
      description: 'Trao đổi vật liệu và phạm vi thiết kế để chủ động cân đối mức đầu tư.',
      image: '/images/image-3.webp',
      alt: 'Nhà ở kết hợp không gian sân vườn',
    },
    {
      title: 'Hồ sơ rõ ràng',
      description: 'Thống nhất bản vẽ và thông tin bàn giao để hỗ trợ các bước triển khai tiếp theo.',
      image: '/images/image-5.webp',
      alt: 'Phương án kiến trúc nhà phố',
    },
  ],
}

const processSteps = [
  {
    number: '01',
    title: 'Tiếp nhận nhu cầu',
    description: 'Trao đổi về khu đất, quy mô, mục đích sử dụng, phong cách và mức đầu tư dự kiến.',
  },
  {
    number: '02',
    title: 'Khảo sát và tư vấn',
    description: 'Ghi nhận hiện trạng cùng các yếu tố ảnh hưởng đến phương án thiết kế.',
  },
  {
    number: '03',
    title: 'Đề xuất mặt bằng',
    description: 'Phát triển phương án công năng để gia chủ xem xét và thống nhất.',
  },
  {
    number: '04',
    title: 'Phát triển kiến trúc',
    description: 'Hoàn thiện hình khối, mặt đứng và phối cảnh theo phương án đã duyệt.',
  },
  {
    number: '05',
    title: 'Triển khai hồ sơ',
    description: 'Chuẩn bị các bản vẽ và thông tin kỹ thuật theo phạm vi công việc.',
  },
  {
    number: '06',
    title: 'Bàn giao và phối hợp',
    description: 'Bàn giao hồ sơ, trao đổi các lưu ý triển khai và phạm vi hỗ trợ tiếp theo.',
  },
]

const handbookItems = [
  {
    title: 'Thiết kế kiến trúc gồm những gì?',
    blocks: [
      {
        text: 'Tùy quy mô và thỏa thuận, hồ sơ có thể bao gồm phương án mặt bằng, mặt đứng, mặt cắt, phối cảnh và các bản vẽ triển khai cần thiết.',
      },
      {
        heading: 'Phạm vi cần thống nhất',
        text: 'Gia chủ nên xác nhận sản phẩm bàn giao, số lần điều chỉnh, tiến độ và các hạng mục không nằm trong báo giá trước khi ký hợp đồng.',
      },
    ],
  },
  {
    title: 'Vì sao cần khảo sát khu đất?',
    blocks: [
      {
        text: 'Kích thước, hướng tiếp cận, cao độ và bối cảnh xung quanh có thể ảnh hưởng đến cách bố trí công năng và tổ chức hình khối.',
      },
    ],
  },
  {
    title: 'Khi nào nên bắt đầu thiết kế?',
    blocks: [
      {
        text: 'Nên trao đổi khi đã có thông tin cơ bản về khu đất, nhu cầu sử dụng và ngân sách dự kiến để phương án có định hướng rõ ràng.',
      },
    ],
  },
]

const faqItems = [
  {
    question: 'Thiết kế kiến trúc khác gì thiết kế nội thất?',
    answer: 'Thiết kế kiến trúc tập trung vào tổ chức không gian, công năng, hình khối và các yếu tố bên ngoài công trình; thiết kế nội thất đi sâu vào không gian sử dụng bên trong. Phạm vi cụ thể tùy theo hợp đồng.',
  },
  {
    question: 'Tôi cần chuẩn bị gì trước khi tư vấn?',
    answer: 'Anh chị có thể chuẩn bị thông tin khu đất, nhu cầu về số phòng và số tầng, hình ảnh tham khảo cùng mức đầu tư dự kiến. Các thông tin này giúp buổi trao đổi đi vào nhu cầu thực tế hơn.',
  },
  {
    question: 'Chi phí thiết kế được tính như thế nào?',
    answer: 'Chi phí phụ thuộc vào quy mô công trình, mức độ phức tạp và phạm vi hồ sơ bàn giao. WECONS sẽ trao đổi và báo giá theo thông tin cụ thể của dự án.',
  },
  {
    question: 'Có thể điều chỉnh phương án trong quá trình thiết kế không?',
    answer: 'Các mốc duyệt và phạm vi điều chỉnh được thống nhất trong hợp đồng. Việc trao đổi sớm ở giai đoạn mặt bằng giúp hạn chế thay đổi lớn khi hồ sơ đã triển khai sâu.',
  },
]

const architectureHandbook = {
  id: 'architecture-handbook',
  titleId: 'architecture-handbook-title',
  itemIdPrefix: 'architecture-guide',
  eyebrow: '06 / KIẾN THỨC KIẾN TRÚC',
  title: 'Cẩm nang thiết kế kiến trúc',
  items: handbookItems,
}

const architectureFaq = {
  id: 'architecture-faq',
  titleId: 'architecture-faq-title',
  itemIdPrefix: 'architecture-faq-item',
  eyebrow: '07 / HỎI ĐÁP',
  title: 'Câu hỏi thường gặp',
  headingPosition: 'left' as const,
  items: faqItems,
}
</script>

<style scoped>
.architecture-design-sections {
  --architecture-gutter: clamp(20px, 5.4vw, 78px);
  color: var(--color-text);
  background: #111;
}

.architecture-section {
  padding: clamp(58px, 7vw, 100px) 0;
}

.architecture-shell {
  width: min(1515px, calc(100% - var(--architecture-gutter) * 2));
  margin: 0 auto;
}

.architecture-eyebrow {
  margin: 0 0 14px;
  color: var(--color-gold);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1.8px;
}

.team-section,
.process-section {
  background: #181818;
}

.team-layout {
  display: grid;
  grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
  align-items: center;
  gap: clamp(34px, 7vw, 110px);
}

.team-copy h2,
.architecture-heading h2,
.dossier-heading h2,
.cta-content h2 {
  margin: 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--type-h2);
  font-weight: 600;
  line-height: 1.18;
}

.team-copy > p:not(.architecture-eyebrow),
.architecture-heading > p:last-child,
.dossier-heading > p:last-child,
.process-card p,
.cta-content > div > p:last-child {
  color: var(--color-muted);
  font-size: var(--type-service-body);
  line-height: 1.8;
}

.team-copy > p:not(.architecture-eyebrow) {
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

.design-section,
.benefits-section {
  background: #222;
}

.architecture-heading {
  max-width: 760px;
  margin: 0 auto 34px;
  text-align: center;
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
.consultation-button:focus-visible {
  outline: 2px solid var(--color-champagne);
  outline-offset: 3px;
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
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.design-note {
  margin: 14px 0 0;
  color: rgba(245, 242, 235, .55);
  font-size: 12px;
}

.design-empty-state {
  padding: 28px 0;
  color: var(--color-muted);
  text-align: center;
}

.dossier-section,
.consultation-cta {
  background: #111;
}

.dossier-layout {
  display: grid;
  grid-template-columns: minmax(210px, .75fr) minmax(0, 3fr);
  gap: clamp(32px, 6vw, 86px);
}

.dossier-heading > p:last-child {
  margin-top: 16px;
}

.dossier-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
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

.dossier-grid h3,
.process-card h3 {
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

.benefits-section :deep(.benefits-section) {
  max-width: 1515px;
  margin: 0 auto;
  padding: clamp(58px, 7vw, 100px) 0;
  background: transparent;
}

.process-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0 24px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.process-card {
  min-height: 190px;
  padding: 18px 0;
  border-top: 1px solid rgba(245, 242, 235, .18);
}

.process-step-number {
  color: var(--color-gold);
  font-family: var(--font-serif);
  font-size: 24px;
}

.process-card p {
  margin: 0;
  font-size: 13px;
}

.cta-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 34px;
}

.cta-content > div {
  max-width: 760px;
}

.cta-content > div > p:last-child {
  margin-bottom: 0;
}

.consultation-button {
  display: inline-flex;
  min-height: 48px;
  flex: 0 0 auto;
  align-items: center;
  gap: 12px;
  padding: 0 22px;
  border: 1px solid var(--color-gold);
  color: var(--color-champagne);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .08em;
  text-decoration: none;
  text-transform: uppercase;
  transition: background-color .2s ease, color .2s ease;
}

.consultation-button:hover {
  background: var(--color-gold);
  color: #111;
}

@media (max-width: 900px) {
  .design-gallery {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dossier-layout {
    grid-template-columns: 1fr;
  }

  .dossier-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .architecture-shell {
    width: calc(100% - 40px);
  }

  .architecture-section {
    padding: 50px 0;
  }

  .team-layout {
    grid-template-columns: 1fr;
    gap: 28px;
  }

  .filter-label {
    width: 100%;
    padding-top: 12px;
  }

  .filter-row {
    padding-bottom: 12px;
  }

  .filter-option {
    min-height: 36px;
    padding: 0 12px;
  }

  .design-gallery {
    grid-template-columns: minmax(0, 1fr);
    gap: 10px;
  }

  .design-card-caption {
    right: 10px;
    bottom: 10px;
    left: 10px;
  }

  .design-card-caption h3 {
    font-size: 14px;
  }

  .dossier-grid,
  .process-grid {
    grid-template-columns: 1fr;
  }

  .dossier-grid li,
  .process-card {
    min-height: 0;
    padding-bottom: 22px;
  }

  .cta-content {
    align-items: flex-start;
    flex-direction: column;
  }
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

</style>
