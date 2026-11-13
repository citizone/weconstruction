<template>
  <div class="interior-design-sections">
    <section class="interior-section team-section" aria-labelledby="design-team-title">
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
          <img
            src="/images/image-2.webp"
            alt="Đội ngũ kiến trúc sư trao đổi bản vẽ tại văn phòng thiết kế"
            width="1024"
            height="683"
            fetchpriority="high"
          >
        </div>
      </div>
    </section>

    <section class="interior-section design-section" aria-labelledby="design-samples-title">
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
              :class="{ 'is-active': selectedPropertyType === type.value }"
              :aria-pressed="selectedPropertyType === type.value"
              @click="selectedPropertyType = type.value"
            >
              {{ type.label }}
            </button>
          </div>
          <div class="filter-row" role="group" aria-label="Chọn phong cách thiết kế">
            <span class="filter-label">Phong cách</span>
            <button
              v-for="style in designStyles"
              :key="style.value"
              type="button"
              class="filter-option"
              :class="{ 'is-active': selectedStyle === style.value }"
              :aria-pressed="selectedStyle === style.value"
              @click="selectedStyle = style.value"
            >
              {{ style.label }}
            </button>
          </div>
        </div>

        <div class="design-gallery" aria-live="polite">
          <article v-for="(sample, index) in designSamples" :key="sample.slug" class="design-card">
            <img
              :src="sample.image"
              :alt="sample.alt || `${selectedPropertyTypeLabel} phong cách ${selectedStyleLabel}`"
              loading="lazy"
              width="900"
              height="640"
            >
            <div class="design-card-caption">
              <span>{{ selectedPropertyTypeLabel }} / {{ selectedStyleLabel }}</span>
              <h3>Phương án tham khảo</h3>
              <small>Mẫu tham khảo {{ String(index + 1).padStart(2, '0') }}</small>
            </div>
          </article>
        </div>
        <p class="design-note">Hình ảnh mang tính tham khảo cho loại công trình và phong cách đã chọn.</p>
      </div>
    </section>

    <section class="interior-section dossier-section" aria-labelledby="dossier-title">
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

    <div class="pricing-section">
      <HomeBenefitsPricingProcess
        class="interior-design-pricing"
        section-id="interior-design-pricing"
        title-id="interior-design-pricing-title"
        variant="pricing"
        hover-to-change-image
        :section="pricingSection"
      />
    </div>

    <section class="interior-section process-section" aria-labelledby="interior-process-title">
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

    <section class="interior-section handbook-section" aria-labelledby="handbook-title">
      <div class="interior-shell handbook-layout">
        <div class="handbook-aside">
          <p class="interior-eyebrow">06 / KIẾN THỨC NỘI THẤT</p>
          <h2 id="handbook-title">Cẩm nang thiết kế nội thất</h2>
          <nav aria-label="Mục lục cẩm nang">
            <ol>
              <li v-for="(guide, index) in guideSections" :key="guide.title">
                <a :href="`#interior-guide-${index + 1}`">{{ guide.title }}</a>
              </li>
            </ol>
          </nav>
        </div>
        <div class="handbook-list">
          <details
            v-for="(guide, index) in guideSections"
            :id="`interior-guide-${index + 1}`"
            :key="guide.title"
            class="guide-item"
            :open="index === 0"
          >
            <summary>
              <span>{{ guide.title }}</span>
              <span class="accordion-icon" aria-hidden="true"></span>
            </summary>
            <div class="guide-content">
              <div v-for="block in guide.blocks" :key="block.text">
                <h3 v-if="block.heading">{{ block.heading }}</h3>
                <p>{{ block.text }}</p>
              </div>
            </div>
          </details>
        </div>
      </div>
    </section>

    <section class="interior-section faq-section" aria-labelledby="interior-faq-title">
      <div class="interior-shell faq-layout">
        <header class="faq-heading">
          <p class="interior-eyebrow">07 / HỎI ĐÁP</p>
          <h2 id="interior-faq-title">Câu hỏi thường gặp</h2>
        </header>
        <div class="faq-list">
          <details v-for="item in faqItems" :key="item.question" class="faq-item">
            <summary>
              <span>{{ item.question }}</span>
              <span class="accordion-icon" aria-hidden="true"></span>
            </summary>
            <div class="faq-answer">
              <p>{{ item.answer }}</p>
            </div>
          </details>
        </div>
      </div>
    </section>

    <section class="interior-section consultation-cta" aria-labelledby="interior-cta-title">
      <div class="interior-shell cta-content">
        <div>
          <p class="interior-eyebrow">08 / BẮT ĐẦU DỰ ÁN CỦA BẠN</p>
          <h2 id="interior-cta-title">Cùng WECONS tạo nên không gian phù hợp với bạn</h2>
          <p>Để lại thông tin, đội ngũ WECONS sẽ liên hệ trao đổi về nhu cầu thiết kế.</p>
        </div>
        <NuxtLink class="consultation-button" :to="contactUrl">
          Đăng ký tư vấn <span aria-hidden="true">↗</span>
        </NuxtLink>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import HomeBenefitsPricingProcess from '~/components/home/HomeBenefitsPricingProcess.vue'
import homeData from '~/data/homeContent.json'

defineProps<{ contactUrl: string }>()

const propertyTypes = [
  { value: 'townhouse', label: 'Nhà phố', category: 'nha-pho' },
  { value: 'villa', label: 'Biệt thự', category: 'biet-thu' },
  { value: 'building', label: 'Tòa nhà', category: 'van-phong' },
  { value: 'resort', label: 'Resort', category: 'hotel-resort' },
] as const
const designStyles = [
  { value: 'modern', label: 'Hiện đại', keyword: 'hien-dai' },
  { value: 'neoclassical', label: 'Tân cổ điển', keyword: 'tan-co-dien' },
  { value: 'classical', label: 'Cổ điển', keyword: 'co-dien' },
] as const
const selectedPropertyType = ref<(typeof propertyTypes)[number]['value']>('townhouse')
const selectedStyle = ref<(typeof designStyles)[number]['value']>('modern')
const selectedPropertyTypeLabel = computed(() =>
  propertyTypes.find(type => type.value === selectedPropertyType.value)?.label || 'Nhà phố',
)
const selectedStyleLabel = computed(() =>
  designStyles.find(style => style.value === selectedStyle.value)?.label || 'Hiện đại',
)

const designSamples = computed(() => {
  const typeIndex = propertyTypes.findIndex(type => type.value === selectedPropertyType.value)
  const styleIndex = designStyles.findIndex(style => style.value === selectedStyle.value)
  const category = propertyTypes[typeIndex]?.category
  const styleKeyword = designStyles[styleIndex]?.keyword
  const typeMatches = homeData.designs.filter(sample =>
    sample.categorySlug === category || sample.categorySlug.startsWith(`${category}-`),
  )
  const styleMatches = typeMatches.filter(sample =>
    `${sample.title} ${sample.categorySlug}`.toLowerCase().includes(styleKeyword || ''),
  )
  const preferred = styleMatches.length ? styleMatches : typeMatches
  const otherSamples = homeData.designs.filter(sample => !preferred.includes(sample))
  const offset = (typeIndex * designStyles.length + styleIndex) % otherSamples.length
  const rotatedFallback = [...otherSamples.slice(offset), ...otherSamples.slice(0, offset)]

  return [...preferred, ...rotatedFallback].slice(0, 4)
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
      alt: 'Không gian phòng khách hiện đại',
    },
    {
      title: 'Gói Luxury',
      price: '400.000đ/m²',
      description: 'Phát triển không gian với lựa chọn vật liệu và chi tiết hoàn thiện đa dạng.',
      image: '/images/image-7.webp',
      alt: 'Không gian nội thất văn phòng hiện đại',
    },
    {
      title: 'Gói Signature',
      price: '550.000đ/m²',
      description: 'Phương án thiết kế được phát triển theo yêu cầu và dấu ấn riêng của gia chủ.',
      image: '/images/image-4.webp',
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
  font-size: 10px;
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

.team-image img,
.design-card img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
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
  color: rgba(245, 242, 235, .72);
  font-size: 9px;
  letter-spacing: .8px;
  text-transform: uppercase;
}

.design-card-caption h3 {
  margin: 7px 0;
  color: #fff;
  font-family: var(--font-heading);
  font-size: 17px;
  font-weight: 500;
  line-height: 1.35;
}

.design-note {
  margin: 14px 0 0;
  color: rgba(245, 242, 235, .55);
  font-size: 11px;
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
  font-size: 11px;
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
  font-size: 10px;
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

.handbook-section {
  background: #111;
}

.handbook-layout,
.faq-layout {
  display: grid;
  grid-template-columns: minmax(220px, .8fr) minmax(0, 1.2fr);
  gap: clamp(34px, 7vw, 108px);
  align-items: start;
}

.handbook-aside {
  position: sticky;
  top: 100px;
}

.handbook-aside nav {
  margin-top: 24px;
}

.handbook-aside ol {
  margin: 0;
  padding-left: 18px;
  color: var(--color-gold);
}

.handbook-aside li {
  padding: 7px 0;
}

.handbook-aside a {
  color: var(--color-muted);
  font-size: 12px;
  line-height: 1.5;
  text-decoration: none;
}

.handbook-aside a:hover {
  color: var(--color-champagne);
}

.guide-item,
.faq-item {
  border-top: 1px solid rgba(245, 242, 235, .18);
}

.guide-item:last-child,
.faq-item:last-child {
  border-bottom: 1px solid rgba(245, 242, 235, .18);
}

.guide-item summary,
.faq-item summary {
  display: flex;
  min-height: 72px;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: 16px;
  font-weight: 500;
  line-height: 1.45;
  list-style: none;
  cursor: pointer;
}

.guide-item summary::-webkit-details-marker,
.faq-item summary::-webkit-details-marker {
  display: none;
}

.accordion-icon {
  position: relative;
  width: 18px;
  height: 18px;
  flex: 0 0 18px;
  color: var(--color-gold);
}

.accordion-icon::before,
.accordion-icon::after {
  position: absolute;
  top: 8px;
  left: 3px;
  width: 12px;
  height: 1px;
  background: currentColor;
  content: "";
}

.accordion-icon::after {
  transform: rotate(90deg);
  transition: transform .2s ease;
}

details[open] > summary .accordion-icon::after {
  transform: rotate(0);
}

.guide-content,
.faq-answer {
  padding: 0 34px 22px 0;
  color: var(--color-muted);
  font-size: 13px;
  line-height: 1.8;
}

.guide-content > div + div {
  margin-top: 17px;
}

.guide-content h3 {
  margin: 0 0 5px;
  color: var(--color-text);
  font-size: 13px;
  font-weight: 600;
}

.guide-content p,
.faq-answer p {
  margin: 0;
}

.faq-section {
  background: #222;
}

.faq-heading {
  position: sticky;
  top: 100px;
}

.faq-item summary {
  font-size: 15px;
}

.faq-answer {
  padding-top: 0;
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
  font-size: 11px;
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
  .team-layout,
  .handbook-layout,
  .faq-layout {
    grid-template-columns: 1fr;
  }

  .team-image {
    grid-row: 1;
  }

  .handbook-aside,
  .faq-heading {
    position: static;
  }

  .handbook-aside nav {
    display: none;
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
    font-size: 11px;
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
    font-size: 8px;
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

  .guide-item summary,
  .faq-item summary {
    min-height: 66px;
    font-size: 14px;
  }

  .guide-content,
  .faq-answer {
    padding-right: 0;
    font-size: 12px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .filter-option,
  .design-card img,
  .accordion-icon::after,
  .consultation-button {
    transition-duration: .01ms;
  }
}
</style>
