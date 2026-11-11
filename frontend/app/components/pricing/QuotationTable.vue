<template>
  <section v-if="items.length > 0" class="quote-section" aria-labelledby="detail-items-title">
    <div class="section-title">
      <span class="section-number" aria-hidden="true">02</span>
      <h2 id="detail-items-title">Bảng báo giá chi tiết theo từng hạng mục</h2>
    </div>

    <div class="table-scroll" tabindex="0" aria-label="Bảng chi tiết hạng mục báo giá">
      <table class="estimate-table">
        <thead>
          <tr>
            <th scope="col" style="width: 45%;">Hạng mục & Nội dung</th>
            <th scope="col" style="width: 15%;">Nhóm</th>
            <th scope="col" style="width: 20%;">Đơn giá</th>
            <th scope="col" style="width: 20%;" class="text-end">Thành tiền tham khảo</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in items" :key="item.id || item.name">
            <td>
              <strong>{{ item.name }}</strong>
              <div v-if="item.description" class="item-description text-muted small mt-1">
                {{ item.description }}
              </div>
            </td>
            <td>
              <span class="badge" :class="item.group === 'design' ? 'badge-design' : 'badge-construction'">
                {{ item.group === 'design' ? 'Thiết kế' : 'Thi công' }}
              </span>
            </td>
            <td>
              {{ formatNumber(item.unit_price) }} đ/{{ item.unit || 'm²' }}
            </td>
            <td class="money-cell text-end">
              {{ formatNumber(item.unit_price * (item.group === 'design' ? landArea : buildingFloorArea)) }} đ
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<script setup lang="ts">
import { formatNumber } from '~/utils/formatters'

defineProps<{
  items: Array<{
    id?: string | number
    name: string
    description?: string
    group?: string
    unit_price: number
    unit?: string
  }>
  landArea: number
  buildingFloorArea: number
}>()
</script>

<style scoped>
.quote-section {
  margin-top: 36px;
  padding: clamp(28px, 4vw, 48px);
  border: 1px solid #2b2e35;
  background: #141518;
  border-radius: 8px;
}

.section-title {
  display: flex;
  align-items: baseline;
  gap: 16px;
  margin-bottom: 28px;
}

.section-number {
  flex: 0 0 auto;
  color: #d6b36a;
  font-family: var(--font-serif, serif);
  font-size: 26px;
  font-style: italic;
  font-weight: 700;
}

.section-title h2 {
  color: #ffffff;
  font-size: clamp(22px, 2.2vw, 28px);
  font-weight: 600;
  margin: 0;
}

.table-scroll {
  overflow-x: auto;
  border: 1px solid #262930;
  border-radius: 4px;
}

.estimate-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}

.estimate-table th,
.estimate-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #262930;
  text-align: left;
}

.estimate-table th {
  background: #101114;
  color: #cfd2d8;
  font-weight: 600;
}

.estimate-table td {
  background: #141518;
  color: #f5f2eb;
}

.money-cell {
  color: #d6b36a;
  font-weight: 600;
}

.text-end {
  text-align: right;
}

.badge {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
}

.badge-design {
  background: rgba(80, 140, 255, 0.15);
  color: #70a1ff;
  border: 1px solid rgba(80, 140, 255, 0.3);
}

.badge-construction {
  background: rgba(214, 179, 106, 0.15);
  color: #d6b36a;
  border: 1px solid rgba(214, 179, 106, 0.3);
}

.item-description {
  color: #8c909a;
  font-size: 12px;
  line-height: 1.4;
}
</style>

