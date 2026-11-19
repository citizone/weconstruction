<template>
  <div class="construction-service-sections">
    <section class="construction-section scope-section" aria-labelledby="construction-scope-title">
      <div class="construction-shell">
        <header class="construction-section-heading">
          <p class="eyebrow">01 / PHẠM VI DỊCH VỤ</p>
          <h2 id="construction-scope-title">Phạm vi dịch vụ</h2>
          <p>Rõ đầu việc từ hồ sơ thiết kế đến khi công trình được nghiệm thu và bàn giao.</p>
        </header>

        <div class="scope-grid">
          <article v-for="scope in serviceScopes" :key="scope.title" class="scope-card">
            <h3>{{ scope.title }}</h3>
            <ol>
              <li v-for="item in scope.items" :key="item.title">
                <strong>{{ item.title }}</strong>
                <span>{{ item.description }}</span>
              </li>
            </ol>
          </article>
        </div>
      </div>
    </section>

    <section class="construction-section pricing-section" aria-labelledby="construction-pricing-title">
      <div class="construction-shell">
        <header class="construction-section-heading">
          <p class="eyebrow">02 / CHI PHÍ THAM KHẢO</p>
          <h2 id="construction-pricing-title">Danh mục &amp; giá</h2>
          <p>Đơn giá mẫu theo loại công trình; báo giá chính thức được lập sau khi khảo sát và chốt phạm vi.</p>
        </header>

        <div class="price-table-wrap">
          <table class="price-table">
            <thead>
              <tr>
                <th scope="col">Danh mục</th>
                <th scope="col">Giá tham khảo</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in constructionPrices" :key="item.category">
                <th scope="row">{{ item.category }}</th>
                <td>{{ item.price }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="mock-note">
          Giá trên là dữ liệu mock để thay thế, không phải báo giá chính thức. Chi phí thực tế phụ thuộc hồ sơ,
          quy mô, vật liệu và điều kiện thi công; các khoản thuế, phí sẽ được ghi rõ trong báo giá và hợp đồng.
        </p>
      </div>
    </section>

    <section class="construction-section standards-section" aria-labelledby="construction-standards-title">
      <div class="construction-shell standards-layout">
        <header>
          <p class="eyebrow">03 / CAM KẾT TRIỂN KHAI</p>
          <h2 id="construction-standards-title">Tiêu chuẩn dịch vụ</h2>
        </header>
        <div class="standards-copy">
          <p>
            WECONS triển khai công trình theo hồ sơ, khối lượng và vật liệu đã được hai bên thống nhất.
            Mỗi giai đoạn có đầu việc, mốc tiến độ và tiêu chí nghiệm thu rõ ràng để gia chủ dễ theo dõi.
          </p>
          <ul>
            <li v-for="standard in serviceStandards" :key="standard.title">
              <span aria-hidden="true">＋</span>
              <div>
                <h3>{{ standard.title }}</h3>
                <p>{{ standard.description }}</p>
              </div>
            </li>
          </ul>
          <p>
            Trước khi thi công, phạm vi công việc, chi phí và trách nhiệm của mỗi bên được ghi nhận trong hồ sơ
            thỏa thuận. Khi có thay đổi, WECONS trao đổi và xác nhận lại với gia chủ trước khi triển khai.
          </p>
        </div>
      </div>
    </section>

    <section class="construction-section capability-section" aria-labelledby="construction-capability-title">
      <div class="construction-shell">
        <header class="construction-section-heading">
          <p class="eyebrow">04 / NĂNG LỰC WECONS</p>
          <h2 id="construction-capability-title">Năng lực &amp; hồ sơ</h2>
          <p>Hồ sơ chứng chỉ sẽ được cập nhật từ API khi sẵn sàng; hiện tại các khung bên dưới chỉ là bản minh họa.</p>
        </header>

        <div class="certificate-grid">
          <article v-for="certificate in certificatePlaceholders" :key="certificate.title" class="certificate-card">
            <div class="certificate-placeholder" aria-hidden="true">
              <span>WECONS</span>
              <strong>{{ certificate.document }}</strong>
              <small>ẢNH MINH HỌA</small>
            </div>
            <div>
              <h3>{{ certificate.title }}</h3>
              <p>Ảnh tài liệu chính thức sẽ được thay thế khi kết nối API hồ sơ năng lực.</p>
            </div>
          </article>
        </div>

        <div class="capability-projects">
          <header class="construction-section-heading">
            <p class="eyebrow">04.1 / HÌNH ẢNH THAM KHẢO</p>
            <h2>Các công trình thực tế (I)</h2>
            <p>Hình ảnh minh họa cho cách WECONS tổ chức, kiểm soát và phối hợp triển khai công trình.</p>
          </header>
          <div class="capability-grid">
            <article v-for="project in capabilityProjects" :key="project.title" class="capability-card">
              <img :src="project.image" :alt="project.alt" loading="lazy" width="900" height="650">
              <div class="capability-card-copy">
                <span>{{ project.category }}</span>
                <h3>{{ project.title }}</h3>
                <p>{{ project.description }}</p>
              </div>
            </article>
          </div>
          <p class="mock-note">Ảnh công trình đang dùng dữ liệu mẫu và sẽ được thay bằng hồ sơ dự án đã xác nhận.</p>
        </div>
      </div>
    </section>

    <JournalSection
      heading-id="construction-projects-title"
      section-id="construction-projects-journal"
      section-class="construction-project-journal"
      content-class="construction-shell"
      eyebrow="04.2 / DỰ ÁN WECONS"
      title="Các công trình thực tế (II)"
      link-href="/du-an"
      link-text="Xem tất cả công trình"
      :articles="projectArticles"
      :show-category-navigation="false"
      article-link-base="/du-an"
      article-fallback-href="/du-an"
      article-link-label="Xem công trình"
    />

    <section class="construction-section handbook-section" aria-labelledby="construction-handbook-title">
      <div class="construction-shell handbook-layout">
        <div class="handbook-aside">
          <p class="eyebrow">06 / CẨM NANG XÂY DỰNG</p>
          <h2 id="construction-handbook-title">Cẩm nang thi công xây dựng</h2>
          <nav aria-label="Mục lục cẩm nang xây dựng">
            <ol>
              <li v-for="(guide, index) in guideSections" :key="guide.title">
                <a :href="`#construction-guide-${index + 1}`">{{ guide.title }}</a>
              </li>
            </ol>
          </nav>
        </div>
        <div class="handbook-list">
          <details
            v-for="(guide, index) in guideSections"
            :id="`construction-guide-${index + 1}`"
            :key="guide.title"
            class="accordion-item"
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

    <section class="construction-section faq-section" aria-labelledby="construction-faq-title">
      <div class="construction-shell faq-layout">
        <header class="faq-heading">
          <p class="eyebrow">07 / HỎI ĐÁP</p>
          <h2 id="construction-faq-title">Câu hỏi thường gặp</h2>
        </header>
        <div class="faq-list">
          <details v-for="item in faqItems" :key="item.question" class="accordion-item">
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
  </div>
</template>

<script setup lang="ts">
import JournalSection from '~/components/blog/JournalSection.vue'
import type { ArticleSummary } from '~/components/blog/BlogFeaturedCard.vue'

defineProps<{
  projectArticles: ArticleSummary[]
}>()

const serviceScopes = [
  {
    title: 'Phần thiết kế',
    items: [
      {
        title: 'Khảo sát hiện trạng',
        description: 'Đo đạc lô đất bằng máy laser, ghi nhận nhu cầu và ngân sách của gia đình.',
      },
      {
        title: 'Thiết kế kiến trúc',
        description: 'Phương án mặt bằng, phối cảnh 3D mặt tiền và bộ bản vẽ 2D theo phong cách đã thống nhất.',
      },
      {
        title: 'Thiết kế kết cấu và điện, nước',
        description: 'Bản vẽ kết cấu, điện và cấp thoát nước làm căn cứ để đội thi công triển khai đúng kỹ thuật.',
      },
      {
        title: 'Hồ sơ xin phép xây dựng',
        description: 'Cung cấp bản vẽ xin phép và hỗ trợ gia chủ chuẩn bị hồ sơ theo phạm vi hợp đồng.',
      },
      {
        title: 'Thiết kế nội thất',
        description: 'Phối cảnh 3D và bản vẽ 2D nội thất, đồng bộ với kiến trúc ngay từ đầu.',
      },
    ],
  },
  {
    title: 'Phần thi công',
    items: [
      {
        title: 'Dự toán chi tiết trước khi thi công',
        description: 'Bóc tách khối lượng theo hồ sơ thiết kế và vật liệu đã chọn.',
      },
      {
        title: 'Thi công phần thô',
        description: 'Móng, khung bê tông cốt thép, tường, mái và hệ thống điện nước đi âm.',
      },
      {
        title: 'Hoàn thiện kiến trúc',
        description: 'Chống thấm, ốp lát, sơn, lắp cửa và hoàn thiện mặt tiền.',
      },
      {
        title: 'Sản xuất và lắp đặt nội thất',
        description: 'Lắp đặt nội thất theo bản vẽ và vật liệu đã được gia chủ duyệt.',
      },
      {
        title: 'Bàn giao và hỗ trợ hoàn công',
        description: 'Nghiệm thu cùng gia chủ, bàn giao hồ sơ và tư vấn thủ tục hoàn công theo thỏa thuận.',
      },
    ],
  },
]

const constructionPrices = [
  { category: 'Nhà phố', price: 'Từ 5.800.000đ/m²' },
  { category: 'Biệt thự', price: 'Từ 6.800.000đ/m²' },
  { category: 'Tòa nhà', price: 'Từ 7.500.000đ/m²' },
  { category: 'Công trình khác', price: 'Báo giá theo hồ sơ' },
]

const serviceStandards = [
  {
    title: 'Dự toán và phạm vi rõ ràng',
    description: 'Thống nhất khối lượng, vật liệu, mốc thanh toán và các hạng mục không bao gồm trước khi khởi công.',
  },
  {
    title: 'Theo dõi tiến độ và chất lượng',
    description: 'Phối hợp kiểm tra các mốc quan trọng, ghi nhận nội dung cần xử lý và cập nhật cho gia chủ.',
  },
  {
    title: 'Nghiệm thu và bàn giao',
    description: 'Đối chiếu hạng mục với hồ sơ đã duyệt, tổng hợp hồ sơ bàn giao và hướng dẫn bảo hành theo hợp đồng.',
  },
]

const certificatePlaceholders = [
  { document: 'HỒ SƠ NĂNG LỰC', title: 'Hồ sơ năng lực doanh nghiệp' },
  { document: 'CHỨNG CHỈ HOẠT ĐỘNG', title: 'Chứng chỉ hoạt động xây dựng' },
]

const capabilityProjects = [
  {
    title: 'Tổ chức thi công đồng bộ',
    category: 'QUẢN LÝ HIỆN TRƯỜNG',
    image: '/images/image-1.webp',
    alt: 'Hình ảnh tham khảo công trình nhà ở đang triển khai',
    description: 'Phối hợp nhân sự và các hạng mục theo kế hoạch thi công đã thống nhất.',
  },
  {
    title: 'Kiểm soát chất lượng từng hạng mục',
    category: 'KỸ THUẬT & NGHIỆM THU',
    image: '/images/image-5.webp',
    alt: 'Hình ảnh tham khảo công trình kiến trúc nhà ở',
    description: 'Đối chiếu vật liệu và chi tiết thi công với hồ sơ, ghi nhận trước khi chuyển bước.',
  },
  {
    title: 'Theo dõi từ phần thô đến hoàn thiện',
    category: 'TIẾN ĐỘ & BÀN GIAO',
    image: '/images/image-6.webp',
    alt: 'Hình ảnh tham khảo công trình nhà ở trong giai đoạn thi công',
    description: 'Cập nhật tình trạng công việc và phối hợp xử lý các phát sinh trong phạm vi thỏa thuận.',
  },
]

const guideSections = [
  {
    title: 'Cần chuẩn bị gì trước khi xây nhà?',
    blocks: [
      {
        text: 'Gia chủ nên xác định nhu cầu sử dụng, số thành viên, quy mô dự kiến và ngân sách tổng thể trước khi bắt đầu. Những thông tin này giúp đội ngũ tư vấn đề xuất phạm vi thiết kế, thi công sát với thực tế.',
      },
      {
        heading: 'Kiểm tra thông tin khu đất',
        text: 'Chuẩn bị giấy tờ liên quan và khảo sát hiện trạng, lối tiếp cận, ranh đất cùng các điều kiện xung quanh để làm cơ sở cho bước thiết kế và dự toán.',
      },
    ],
  },
  {
    title: 'Dự toán xây dựng gồm những hạng mục nào?',
    blocks: [
      {
        heading: 'Phân tách theo công việc',
        text: 'Dự toán thường được chia theo phần thô, hoàn thiện, hệ thống kỹ thuật và các hạng mục bổ sung. Phạm vi cụ thể tùy hồ sơ thiết kế và thỏa thuận với nhà thầu.',
      },
      {
        heading: 'Đọc kỹ phần bao gồm và loại trừ',
        text: 'Gia chủ nên đối chiếu vật liệu, khối lượng, thiết bị, thuế phí và các công việc chưa bao gồm để chủ động dự trù chi phí.',
      },
    ],
  },
  {
    title: 'Làm sao theo dõi chất lượng và tiến độ?',
    blocks: [
      {
        text: 'Thống nhất lịch cập nhật, người phụ trách và các mốc nghiệm thu trước khi khởi công. Hồ sơ, biên bản, hình ảnh hiện trường và xác nhận thay đổi giúp các bên theo dõi cùng một thông tin.',
      },
    ],
  },
  {
    title: 'Vì sao cần nghiệm thu từng giai đoạn?',
    blocks: [
      {
        text: 'Một số hạng mục sẽ được che khuất khi công việc tiếp tục. Nghiệm thu theo mốc giúp kiểm tra phần việc đã hoàn thành và thống nhất các điểm cần xử lý trước khi chuyển sang bước tiếp theo.',
      },
    ],
  },
  {
    title: 'Cần làm rõ gì trong hợp đồng thi công?',
    blocks: [
      {
        text: 'Hợp đồng nên nêu rõ phạm vi, vật liệu, tiến độ, chi phí, phương thức xác nhận phát sinh, trách nhiệm của mỗi bên, quy trình nghiệm thu, bàn giao và điều kiện bảo hành.',
      },
    ],
  },
]

const faqItems = [
  {
    question: 'Giá thi công xây dựng được tính như thế nào?',
    answer: 'Chi phí phụ thuộc loại công trình, diện tích, hồ sơ thiết kế, vật liệu, điều kiện mặt bằng và phạm vi công việc. Bảng giá trên trang là dữ liệu mock; WECONS sẽ lập báo giá cụ thể sau khi tiếp nhận hồ sơ và khảo sát.',
  },
  {
    question: 'Có thể chỉ thuê thi công phần thô hoặc phần hoàn thiện không?',
    answer: 'Phạm vi có thể được trao đổi theo nhu cầu và tình trạng hồ sơ. Các hạng mục, ranh giới trách nhiệm, vật liệu và cách nghiệm thu cần được thống nhất rõ trong báo giá, hợp đồng.',
  },
  {
    question: 'Trong quá trình thi công, nếu muốn thay đổi thì sao?',
    answer: 'Gia chủ nên trao đổi với đầu mối phụ trách trước khi thay đổi. Hai bên cần xác nhận ảnh hưởng đến chi phí, tiến độ và hồ sơ bằng văn bản trước khi triển khai.',
  },
  {
    question: 'WECONS bàn giao những gì sau khi hoàn thành?',
    answer: 'Hạng mục bàn giao được xác định theo hợp đồng, thường gồm nghiệm thu công việc, hồ sơ liên quan và hướng dẫn bảo hành các hạng mục thuộc phạm vi thực hiện.',
  },
]

</script>

<style scoped>
.construction-service-sections {
  --construction-gutter: var(--service-content-gutter, clamp(20px, 5vw, 72px));
  color: var(--color-text);
  background: #111;
}

.construction-section {
  padding: clamp(58px, 7vw, 100px) 0;
}

.construction-shell {
  width: min(var(--service-content-max, 1440px), calc(100% - var(--construction-gutter) - var(--construction-gutter)));
  margin: 0 auto;
}

.construction-section-heading {
  max-width: 760px;
  margin: 0 auto 38px;
  text-align: center;
}

.construction-section-heading .eyebrow {
  justify-content: center;
  text-align: center;
}

.construction-section-heading h2,
.standards-layout h2,
.handbook-aside h2,
.faq-heading h2 {
  margin: 0;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 600;
  line-height: 1.18;
}

.construction-section-heading > p:last-child,
.standards-copy > p {
  color: var(--color-muted);
  font-size: var(--font-size-medium);
  line-height: 1.8;
}

.eyebrow {
  margin: 0 0 14px;
  color: var(--color-gold);
  font-size: var(--font-size-small);
  font-weight: 600;
  letter-spacing: 1.8px;
}

.scope-section,
.standards-section,
.capability-section {
  background: #181818;
}

.scope-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1px;
  border: 1px solid rgba(197, 160, 89, .14);
  background: rgba(197, 160, 89, .14);
}

.scope-card {
  padding: clamp(24px, 4vw, 54px);
  background: #151515;
}

.scope-card h3 {
  margin: 0 0 28px;
  color: var(--color-champagne);
  font-family: var(--font-heading);
  font-size: var(--font-size-large);
  font-weight: 500;
}

.scope-card ol {
  display: grid;
  gap: 20px;
  margin: 0;
  padding: 0;
  list-style: none;
  counter-reset: scope-item;
}

.scope-card li {
  position: relative;
  display: grid;
  gap: 5px;
  padding-left: 42px;
  counter-increment: scope-item;
}

.scope-card li::before {
  position: absolute;
  top: 0;
  left: 0;
  color: var(--color-gold);
  content: counter(scope-item, decimal-leading-zero);
  font-family: var(--font-serif);
  font-size: var(--font-size-medium);
}

.scope-card li strong {
  color: var(--color-text);
  font-size: var(--font-size-small);
  font-weight: 600;
}

.scope-card li span {
  color: var(--color-muted);
  font-size: var(--font-size-small);
  line-height: 1.75;
}

.pricing-section {
  background: #111;
}

.price-table-wrap {
  max-width: 980px;
  margin: 0 auto;
  border-top: 1px solid rgba(245, 242, 235, .2);
}

.price-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.price-table th,
.price-table td {
  padding: 20px 24px;
  border-bottom: 1px solid rgba(245, 242, 235, .14);
}

.price-table thead th {
  color: var(--color-muted);
  font-size: var(--font-size-small);
  font-weight: 600;
  letter-spacing: 1.5px;
  text-transform: uppercase;
}

.price-table tbody th {
  color: var(--color-text);
  font-size: var(--font-size-medium);
  font-weight: 500;
}

.price-table td {
  color: var(--color-champagne);
  font-family: var(--font-heading);
  font-size: var(--font-size-medium);
}

.mock-note {
  max-width: 980px;
  margin: 18px auto 0;
  color: var(--color-muted);
  font-size: var(--font-size-small);
  line-height: 1.7;
}

.standards-layout {
  display: grid;
  grid-template-columns: minmax(250px, .75fr) minmax(0, 1.25fr);
  gap: clamp(36px, 8vw, 120px);
  align-items: start;
}

.standards-layout header {
  position: sticky;
  top: 100px;
}

.standards-copy > p {
  margin: 0 0 24px;
}

.standards-copy ul {
  display: grid;
  gap: 22px;
  margin: 0 0 26px;
  padding: 0;
  list-style: none;
}

.standards-copy li {
  display: grid;
  grid-template-columns: 24px minmax(0, 1fr);
  gap: 14px;
}

.standards-copy li > span {
  color: var(--color-gold);
  font-size: var(--font-size-medium);
}

.standards-copy h3 {
  margin: 0 0 6px;
  color: var(--color-text);
  font-size: var(--font-size-medium);
  font-weight: 600;
}

.standards-copy li p {
  margin: 0;
  color: var(--color-muted);
  font-size: var(--font-size-small);
  line-height: 1.75;
}

.certificate-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.certificate-card {
  display: grid;
  grid-template-columns: minmax(150px, .9fr) minmax(0, 1.1fr);
  gap: 20px;
  align-items: center;
  padding: 20px;
  border: 1px solid rgba(245, 242, 235, .14);
  background: #141414;
}

.certificate-placeholder {
  display: flex;
  min-height: 220px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 14px;
  padding: 18px;
  border: 1px solid rgba(197, 160, 89, .5);
  outline: 1px solid rgba(197, 160, 89, .2);
  outline-offset: -7px;
  background: linear-gradient(145deg, #29251f, #171615 62%);
  text-align: center;
}

.certificate-placeholder span {
  color: var(--color-champagne);
  font-family: var(--font-serif);
  font-size: var(--font-size-medium);
  letter-spacing: 3px;
}

.certificate-placeholder strong {
  max-width: 210px;
  color: var(--color-text);
  font-size: var(--font-size-small);
  line-height: 1.6;
  letter-spacing: 1px;
}

.certificate-placeholder small {
  padding: 4px 8px;
  border: 1px solid rgba(197, 160, 89, .5);
  color: var(--color-gold);
  font-size: var(--font-size-small);
  letter-spacing: 1.2px;
}

.certificate-card h3,
.capability-card h3 {
  margin: 0 0 9px;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--font-size-medium);
  font-weight: 500;
  line-height: 1.4;
}

.certificate-card p,
.capability-card p {
  margin: 0;
  color: var(--color-muted);
  font-size: var(--font-size-small);
  line-height: 1.75;
}

.capability-projects {
  margin-top: clamp(68px, 9vw, 120px);
}

.capability-projects .construction-section-heading {
  margin-bottom: 30px;
}

.capability-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.capability-card {
  overflow: hidden;
  border: 1px solid rgba(245, 242, 235, .12);
  background: #111;
}

.capability-card img {
  display: block;
  width: 100%;
  aspect-ratio: 1.45;
  object-fit: cover;
}

.capability-card-copy {
  padding: 20px;
}

.capability-card-copy > span {
  display: block;
  margin-bottom: 10px;
  color: var(--color-gold);
  font-size: var(--font-size-small);
  font-weight: 600;
  letter-spacing: 1.3px;
}

.construction-service-sections :deep(.construction-project-journal) {
  padding: clamp(58px, 7vw, 100px) 0;
  background: #111;
}

.construction-service-sections :deep(.construction-project-journal .section-heading) {
  display: flex;
  max-width: 760px;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 18px;
  margin: 0 auto clamp(36px, 5vw, 64px);
  text-align: center;
}

.construction-service-sections :deep(.construction-project-journal .section-heading h2) {
  text-align: center;
}

.construction-service-sections :deep(.construction-project-journal .section-heading-side) {
  max-width: none;
  align-items: center;
  text-align: center;
}

.construction-service-sections :deep(.construction-project-journal .journal-grid) {
  max-width: 1515px;
  margin: 0 auto;
}

.handbook-section {
  background: #181818;
}

.handbook-layout,
.faq-layout {
  display: grid;
  grid-template-columns: minmax(220px, .8fr) minmax(0, 1.2fr);
  gap: clamp(34px, 7vw, 108px);
  align-items: start;
}

.handbook-aside,
.faq-heading {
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
  font-size: var(--font-size-small);
  line-height: 1.5;
  text-decoration: none;
}

.handbook-aside a:hover {
  color: var(--color-champagne);
}

.accordion-item {
  border-top: 1px solid rgba(245, 242, 235, .18);
}

.accordion-item:last-child {
  border-bottom: 1px solid rgba(245, 242, 235, .18);
}

.accordion-item summary {
  display: flex;
  min-height: 72px;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  color: var(--color-text);
  font-family: var(--font-heading);
  font-size: var(--font-size-medium);
  font-weight: 500;
  line-height: 1.45;
  list-style: none;
  cursor: pointer;
}

.accordion-item summary::-webkit-details-marker {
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
  font-size: var(--font-size-small);
  line-height: 1.8;
}

.guide-content > div + div {
  margin-top: 17px;
}

.guide-content h3 {
  margin: 0 0 5px;
  color: var(--color-text);
  font-size: var(--font-size-small);
  font-weight: 600;
}

.guide-content p,
.faq-answer p {
  margin: 0;
}

.faq-section {
  background: #222;
}

.faq-item summary {
  font-size: var(--font-size-medium);
}

.faq-answer {
  padding-top: 0;
}

@media (max-width: 1050px) {
  .certificate-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 760px) {
  .scope-grid,
  .standards-layout,
  .handbook-layout,
  .faq-layout {
    grid-template-columns: 1fr;
  }

  .standards-layout header,
  .handbook-aside,
  .faq-heading {
    position: static;
  }

  .handbook-aside nav {
    display: none;
  }

  .capability-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 540px) {
  .construction-service-sections {
    --construction-gutter: 16px;
  }

  .construction-section {
    padding: 48px 0;
  }

  .scope-card {
    padding: 24px 18px;
  }

  .price-table th,
  .price-table td {
    padding: 16px 10px;
  }

  .price-table tbody th {
    font-size: var(--font-size-small);
  }

  .price-table td {
    font-size: var(--font-size-medium);
  }

  .certificate-card {
    grid-template-columns: 1fr;
  }

  .certificate-placeholder {
    min-height: 180px;
  }

  .capability-grid {
    grid-template-columns: 1fr;
  }

  .accordion-item summary {
    min-height: 64px;
    font-size: var(--font-size-medium);
  }
}
</style>
