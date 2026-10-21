export interface HomeImageItem {
  title: string
  category: string
  image: string
  alt: string
  detail: string
}

export const services: HomeImageItem[] = [
  {
    title: 'Thiết kế kiến trúc',
    category: '01 / Ý TƯỞNG & THIẾT KẾ',
    image: 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1100&q=82',
    alt: 'Không gian kiến trúc nhà ở hiện đại với ánh sáng tự nhiên',
    detail: 'Từ ý tưởng, mặt bằng công năng đến phối cảnh 3D — mỗi chi tiết được cân nhắc theo nhu cầu sống riêng.'
  },
  {
    title: 'Thi công phần thô',
    category: '02 / KẾT CẤU & GIÁM SÁT',
    image: 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=1100&q=82',
    alt: 'Công trình nhà ở đang trong giai đoạn thi công',
    detail: 'Tổ chức thi công và kiểm soát từng giai đoạn, tạo nền tảng vững chắc cho chất lượng công trình.'
  },
  {
    title: 'Xây nhà trọn gói',
    category: '03 / HOÀN THIỆN & BÀN GIAO',
    image: 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1100&q=82',
    alt: 'Ngôi nhà hiện đại hoàn thiện với không gian sống mở',
    detail: 'Đồng hành xuyên suốt từ hồ sơ thiết kế đến hoàn thiện, giúp gia chủ an tâm trong từng quyết định.'
  },
  {
    title: 'Quản lý dự án',
    category: '04 / QUẢN LÝ & GIÁM SÁT',
    image: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1100&q=82',
    alt: 'Không gian nội thất hiện đại với vật liệu tự nhiên',
    detail: 'Theo dõi tiến độ và phối hợp các hạng mục trong suốt quá trình thực hiện công trình.'
  }
]

export const projects: HomeImageItem[] = [
  {
    title: 'Biệt thự hiện đại',
    category: 'BIỆT THỰ · THIẾT KẾ & THI CÔNG',
    image: '/images/pg.webp',
    alt: 'Biệt thự hiện đại với mặt đứng kính và các khối kiến trúc tối màu',
    detail: 'Vị trí và diện tích: cập nhật theo hồ sơ dự án'
  },
  {
    title: 'Nhà phố đương đại',
    category: 'NHÀ PHỐ · KIẾN TRÚC ĐƯƠNG ĐẠI',
    image: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1100&q=82',
    alt: 'Mặt tiền nhà ở đương đại với cây xanh và vật liệu tự nhiên',
    detail: 'Vị trí và diện tích: cập nhật theo hồ sơ dự án'
  },
  {
    title: 'Biệt thự nghỉ dưỡng',
    category: 'BIỆT THỰ · KHÔNG GIAN NGHỈ DƯỠNG',
    image: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1100&q=82',
    alt: 'Kiến trúc biệt thự nghỉ dưỡng hòa cùng cảnh quan xanh',
    detail: 'Vị trí và diện tích: cập nhật theo hồ sơ dự án'
  },
  {
    title: 'Nhà ở tối giản',
    category: 'NHÀ Ở · NGÔN NGỮ TỐI GIẢN',
    image: 'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1200&q=82',
    alt: 'Không gian nhà ở tối giản với chất liệu gỗ và ánh sáng dịu',
    detail: 'Vị trí và diện tích: cập nhật theo hồ sơ dự án'
  }
]

export const benefits = [
  { title: 'Tiếp nhận & khảo sát', body: 'Lắng nghe nhu cầu, khảo sát hiện trạng và tư vấn phương án phù hợp ngân sách.' },
  { title: 'Thiết kế sơ bộ', body: 'Phát triển mặt bằng và phối cảnh để gia chủ cùng xem xét, điều chỉnh.' },
  { title: 'Báo giá & ký hợp đồng', body: 'Phạm vi, vật liệu, tiến độ và chi phí được trao đổi trước khi triển khai.' },
  { title: 'Thi công', body: 'Theo dõi các giai đoạn thi công và nghiệm thu theo hồ sơ đã thống nhất.' },
  { title: 'Bàn giao & nghiệm thu', body: 'Kiểm tra công trình, hoàn thiện hồ sơ và bàn giao cho gia chủ.' },
  { title: 'Bảo hành', body: 'Chính sách bảo hành được xác nhận cụ thể trong hồ sơ và hợp đồng.' }
]

export const pricingTiers = [
  {
    name: 'Tiêu chuẩn',
    description: 'Giải pháp thiết thực, tập trung vào công năng và độ bền.',
    inclusions: ['Tư vấn phương án cơ bản', 'Vật liệu theo thỏa thuận', 'Quản lý hạng mục thi công'],
    finish: 'Mức hoàn thiện: cơ bản',
    featured: false
  },
  {
    name: 'Nâng cao',
    description: 'Cân bằng giữa thẩm mỹ, tiện nghi và lựa chọn vật liệu.',
    inclusions: ['Thiết kế kiến trúc đồng bộ', 'Tư vấn lựa chọn vật liệu', 'Theo dõi tiến độ & nghiệm thu'],
    finish: 'Mức hoàn thiện: nâng cao',
    featured: true
  },
  {
    name: 'Cao cấp',
    description: 'Phương án cá nhân hóa cho yêu cầu thiết kế chuyên biệt.',
    inclusions: ['Thiết kế theo yêu cầu riêng', 'Vật liệu hoàn thiện chọn lọc', 'Đồng hành xuyên suốt dự án'],
    finish: 'Mức hoàn thiện: theo dự án',
    featured: false
  }
]

export const processSteps = [
  'Tiếp nhận nhu cầu',
  'Khảo sát hiện trạng',
  'Tư vấn và lên phương án',
  'Thiết kế và dự toán',
  'Ký hợp đồng',
  'Thi công và giám sát',
  'Nghiệm thu, bàn giao',
  'Bảo hành và hậu mãi'
]

export const collections: HomeImageItem[] = [
  {
    title: 'Nhà phố',
    category: 'TỐI ƯU TRÊN TỪNG MÉT VUÔNG',
    image: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=82',
    alt: 'Nhà phố hiện đại với mặt tiền nhiều lớp',
    detail: 'Khám phá ý tưởng'
  },
  {
    title: 'Biệt thự hiện đại',
    category: 'ĐƯỜNG NÉT TINH GIẢN',
    image: '/images/pg.webp',
    alt: 'Biệt thự hiện đại với mái đua và mặt kính lớn',
    detail: 'Khám phá ý tưởng'
  },
  {
    title: 'Biệt thự tân cổ điển',
    category: 'NÉT THANH LỊCH VƯỢT THỜI GIAN',
    image: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=82',
    alt: 'Mặt đứng biệt thự sang trọng trong khung cảnh xanh',
    detail: 'Khám phá ý tưởng'
  },
  {
    title: 'Nhà vườn',
    category: 'SỐNG GẦN THIÊN NHIÊN',
    image: 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=900&q=82',
    alt: 'Ngôi nhà mở ra khu vườn xanh yên tĩnh',
    detail: 'Khám phá ý tưởng'
  }
]

export const articles: HomeImageItem[] = [
  {
    title: 'Kinh nghiệm chuẩn bị ngân sách xây nhà',
    category: 'LẬP KẾ HOẠCH',
    image: 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=900&q=82',
    alt: 'Bản vẽ kiến trúc và vật liệu trong quá trình chuẩn bị thiết kế',
    detail: 'Những khoản mục cần trao đổi sớm để dự trù ngân sách sát với nhu cầu.'
  },
  {
    title: 'Các yếu tố ảnh hưởng đến chi phí thi công',
    category: 'CHI PHÍ & VẬT LIỆU',
    image: 'https://images.unsplash.com/photo-1503387762-592deb58ef4e?auto=format&fit=crop&w=900&q=82',
    alt: 'Chi tiết công trình xây dựng trong quá trình thi công',
    detail: 'Quy mô, hiện trạng khu đất và lựa chọn hoàn thiện đều tác động đến dự toán.'
  },
  {
    title: 'Cách lựa chọn phong cách kiến trúc',
    category: 'CẢM HỨNG THIẾT KẾ',
    image: 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=900&q=82',
    alt: 'Nội thất nhà ở đương đại với tông màu tự nhiên',
    detail: 'Bắt đầu từ lối sống và nhu cầu sử dụng để tìm ngôn ngữ kiến trúc phù hợp.'
  },
  {
    title: 'Những lưu ý khi chọn vật liệu hoàn thiện',
    category: 'VẬT LIỆU & HOÀN THIỆN',
    image: 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=900&q=82',
    alt: 'Chi tiết hoàn thiện nội thất với vật liệu gỗ và ánh sáng tự nhiên',
    detail: 'Cân nhắc công năng, độ bền và ngân sách để lựa chọn vật liệu phù hợp cho ngôi nhà.'
  }
]
