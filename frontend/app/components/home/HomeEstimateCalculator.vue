<template>
  <section id="pricing" class="section home-estimate-section" aria-labelledby="home-estimate-title">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span></span> CÔNG CỤ THAM KHẢO</p>
        <h2 id="home-estimate-title">Dự toán xây nhà</h2>
      </div>
    </div>

    <div class="home-estimate-panel">
      <div class="home-estimate-controls">
        <div class="home-estimate-field">
          <label for="home-land-width">Chiều ngang đất (m)</label>
          <input id="home-land-width" v-model.number="landWidth" type="number" min="1" max="100" step="0.5" inputmode="decimal">
        </div>

        <div class="home-estimate-field">
          <label for="home-land-length">Chiều dài đất (m)</label>
          <input id="home-land-length" v-model.number="landLength" type="number" min="1" max="200" step="0.5" inputmode="decimal">
        </div>

        <div class="home-estimate-field">
          <label for="home-floor-count">Số tầng (không tính tum/mái)</label>
          <select id="home-floor-count" v-model.number="floorCount">
            <option v-for="floors in floorOptions" :key="floors" :value="floors">{{ floors }} tầng</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-foundation">Loại móng</label>
          <select id="home-foundation" v-model="foundation">
            <option v-for="option in foundationOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-roof">Loại mái</label>
          <select id="home-roof" v-model="roof">
            <option v-for="option in roofOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <div class="home-estimate-field">
          <label for="home-yard">Sân trước / sau</label>
          <select id="home-yard" v-model="yard">
            <option v-for="option in yardOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
          </select>
        </div>

        <fieldset class="calculator-fieldset">
          <legend>Gói vật tư</legend>
          <div class="home-package-options">
            <label v-for="option in packages" :key="option.value" class="home-package-option" :class="{ 'is-selected': packageType === option.value }">
              <input v-model="packageType" type="radio" name="homeConstructionPackage" :value="option.value">
              <span>{{ option.label }}</span>
            </label>
          </div>
        </fieldset>
      </div>

      <aside class="home-estimate-summary" aria-live="polite">
        <h3>Chi phí ước tính</h3>
        <p class="home-estimate-total"><strong>{{ formatNumber(mockEstimate) }}</strong><span>đồng</span></p>
        <dl>
          <div><dt>Diện tích đất</dt><dd>{{ formatArea(landArea) }}</dd></div>
          <div><dt>Diện tích sàn xây dựng</dt><dd>{{ formatArea(mockFloorArea) }} ({{ floorCount }} tầng)</dd></div>
          <div><dt>Tổng m² quy đổi</dt><dd>{{ formatArea(mockEquivalentArea) }}</dd></div>
          <div><dt>Đơn giá áp dụng</dt><dd>{{ formatNumber(selectedPackage.rate) }} đ/m²</dd></div>
        </dl>
        <p class="home-estimate-disclaimer">Kết quả mang tính tham khảo theo cách tính diện tích quy đổi phổ biến. Chi phí ép cọc (nếu có) tính riêng. Để nhận bảng dự toán chi tiết từng hạng mục, hãy gửi thông tin cho chúng tôi.</p>
        <a class="home-estimate-cta" href="/consultation#consultation-form">Nhận dự toán chi tiết miễn phí <span aria-hidden="true">→</span></a>
        <p class="home-estimate-mock-note">Dữ liệu và phép tính chỉ dùng minh họa giao diện, chưa phải báo giá chính thức.</p>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
const landWidth = ref(5)
const landLength = ref(20)
const floorCount = ref(3)
const foundation = ref('strip')
const roof = ref('concrete')
const yard = ref('included')
const floorOptions = [1, 2, 3, 4, 5]
const foundationOptions = [
  { value: 'strip', label: 'Móng băng (50%)' },
  { value: 'raft', label: 'Móng bè (70%)' },
  { value: 'pile', label: 'Móng cọc (30%)' },
]
const roofOptions = [
  { value: 'concrete', label: 'Mái BTCT (50%)' },
  { value: 'tile', label: 'Mái ngói (70%)' },
  { value: 'metal', label: 'Mái tôn (30%)' },
]
const yardOptions = [
  { value: 'included', label: 'Có (50% diện tích sân)' },
  { value: 'none', label: 'Không' },
]
const packages = [
  { value: 'standard', label: 'Tiêu chuẩn · 6tr', rate: 6_000_000 },
  { value: 'premium', label: 'Cao cấp · 7tr', rate: 7_000_000 },
  { value: 'luxury', label: 'Sang trọng · 8tr', rate: 8_000_000 },
] as const
const packageType = ref<(typeof packages)[number]['value']>('premium')
const selectedPackage = computed(() => packages.find(option => option.value === packageType.value) ?? packages[1])
const landArea = computed(() => {
  const area = landWidth.value * landLength.value
  return Number.isFinite(area) && area > 0 ? area : 0
})
const mockFloorArea = computed(() => Math.round(landArea.value * 0.8 * floorCount.value))
const mockEquivalentArea = computed(() => mockFloorArea.value + Math.round(landArea.value * 0.9))
const mockEstimate = computed(() => mockEquivalentArea.value * selectedPackage.value.rate)

function formatNumber(value: number): string {
  return new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(value)
}

function formatArea(area: number): string {
  return `${formatNumber(area)} m²`
}
</script>
