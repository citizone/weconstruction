import type { HomeImageItem } from '~/types/content'

export interface ConstructionStep {
  title: string
  description: string
}

export interface ConstructionProject extends HomeImageItem {
  slug: string
  kind: 'HOUSE' | 'LAND'
  address: string
}

export const constructionServiceContent = {
  title: 'Thi Công Xây Dựng Trọn Gói',
  scope: {
    eyebrow: '01 / PHẠM VI DỊCH VỤ',
    title: 'Phạm vi dịch vụ',
    description: 'Rõ đầu việc từ hồ sơ thiết kế đến khi công trình được nghiệm thu và bàn giao.',
    designTitle: 'Phần thiết kế',
    constructionTitle: 'Phần thi công',
    design: [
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
    ] satisfies ConstructionStep[],
    construction: [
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
    ] satisfies ConstructionStep[],
  },
  pricing: {
    eyebrow: '02 / CHI PHÍ THAM KHẢO',
    title: 'Danh mục & giá',
    description: 'Đơn giá mẫu theo loại công trình; báo giá chính thức được lập sau khi khảo sát và chốt phạm vi.',
    items: [
      { title: 'Nhà phố', price: 'Từ 5.800.000đ/m²', icon: 'townhouse' },
      { title: 'Biệt thự', price: 'Từ 6.800.000đ/m²', icon: 'villa' },
      { title: 'Tòa nhà', price: 'Từ 7.500.000đ/m²', icon: 'building' },
      { title: 'Công trình khác', price: 'Báo giá theo hồ sơ', icon: 'plan' },
    ],
    note: 'Giá trên là dữ liệu mock để thay thế, không phải báo giá chính thức. Chi phí thực tế phụ thuộc hồ sơ, quy mô, vật liệu và điều kiện thi công; các khoản thuế, phí sẽ được ghi rõ trong báo giá và hợp đồng.',
  },
  standards: {
    eyebrow: '03 / CAM KẾT TRIỂN KHAI',
    title: 'Tiêu chuẩn dịch vụ',
    description: 'WECONS triển khai công trình theo hồ sơ, khối lượng và vật liệu đã được hai bên thống nhất. Mỗi giai đoạn có đầu việc, mốc tiến độ và tiêu chí nghiệm thu rõ ràng để gia chủ dễ theo dõi.',
    items: [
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
    ],
    closing: 'Trước khi thi công, phạm vi công việc, chi phí và trách nhiệm của mỗi bên được ghi nhận trong hồ sơ thỏa thuận. Khi có thay đổi, WECONS trao đổi và xác nhận lại với gia chủ trước khi triển khai.',
  },
  credentials: {
    eyebrow: '04 / NĂNG LỰC WECONS',
    title: 'Năng lực & hồ sơ',
    description: 'Hồ sơ chứng chỉ sẽ được cập nhật từ API khi sẵn sàng; hiện tại các khung bên dưới chỉ là bản minh họa.',
    items: [
      {
        kicker: 'HỒ SƠ NĂNG LỰC',
        imageLabel: 'ẢNH MINH HỌA',
        title: 'Hồ sơ năng lực doanh nghiệp',
        description: 'Ảnh tài liệu chính thức sẽ được thay thế khi kết nối API hồ sơ năng lực.',
      },
      {
        kicker: 'CHỨNG CHỈ HOẠT ĐỘNG',
        imageLabel: 'ẢNH MINH HỌA',
        title: 'Chứng chỉ hoạt động xây dựng',
        description: 'Ảnh tài liệu chính thức sẽ được thay thế khi kết nối API hồ sơ năng lực.',
      },
    ],
  },
  editorialProjects: {
    eyebrow: '04.1 / HÌNH ẢNH THAM KHẢO',
    title: 'Các công trình thực tế (I)',
    description: 'Hình ảnh minh họa cho cách WECONS tổ chức, kiểm soát và phối hợp triển khai công trình.',
    items: [
      {
        image: '/images/image-1.webp',
        alt: 'Hình ảnh tham khảo công trình nhà ở đang triển khai',
        kicker: 'QUẢN LÝ HIỆN TRƯỜNG',
        title: 'Tổ chức thi công đồng bộ',
        description: 'Phối hợp nhân sự và các hạng mục theo kế hoạch thi công đã thống nhất.',
      },
      {
        image: '/images/image-5.webp',
        alt: 'Hình ảnh tham khảo công trình kiến trúc nhà ở',
        kicker: 'KỸ THUẬT & NGHIỆM THU',
        title: 'Kiểm soát chất lượng từng hạng mục',
        description: 'Đối chiếu vật liệu và chi tiết thi công với hồ sơ, ghi nhận trước khi chuyển bước.',
      },
      {
        image: '/images/image-6.webp',
        alt: 'Hình ảnh tham khảo công trình nhà ở trong giai đoạn thi công',
        kicker: 'TIẾN ĐỘ & BÀN GIAO',
        title: 'Theo dõi từ phần thô đến hoàn thiện',
        description: 'Cập nhật tình trạng công việc và phối hợp xử lý các phát sinh trong phạm vi thỏa thuận.',
      },
    ]
  },
  projects: {
    eyebrow: '04.2 / DỰ ÁN WECONS',
    title: 'Các công trình thực tế (II)',
    items: [
      {
        idProject: 'villa-alaya',
        slug: 'villa-alaya',
        title: 'Villa Alaya',
        kind: 'HOUSE',
        category: 'HOUSE',
        address: '11434 Daniela Dale New Lourdes, DE 40352',
        image: 'https://admin.wecons.vn/storage/projects/12-640xauto.webp',
        alt: 'Villa Alaya',
        detail: '',
      },
      {
        idProject: 'ani-private-resorts',
        slug: 'ani-private-resorts',
        title: 'Ani Private Resorts',
        kind: 'LAND',
        category: 'LAND',
        address: '35783 Emelia Cove Apt. 565 Fisherville, MA 56309',
        image: 'https://admin.wecons.vn/storage/projects/11-640xauto.webp',
        alt: 'Ani Private Resorts',
        detail: '',
      },
      {
        idProject: 'casa-tres-soles',
        slug: 'casa-tres-soles',
        title: 'Casa Tres Soles',
        kind: 'LAND',
        category: 'LAND',
        address: '12941 Daniella Tunnel North Harmonychester, NC 12360',
        image: 'https://admin.wecons.vn/storage/projects/4-640xauto.webp',
        alt: 'Casa Tres Soles',
        detail: '',
      },
      {
        idProject: 'la-bergerie',
        slug: 'la-bergerie',
        title: 'La Bergerie',
        kind: 'HOUSE',
        category: 'HOUSE',
        address: '996 Lynch Isle Apt. 953 Brekkebury, LA 37764',
        image: 'https://admin.wecons.vn/storage/projects/13-640xauto.webp',
        alt: 'La Bergerie',
        detail: '',
      },
    ] satisfies ConstructionProject[],
    viewAll: 'Xem tất cả công trình',
    viewProject: 'Xem công trình',
  },
  guide: {
    eyebrow: '06 / CẨM NANG XÂY DỰNG',
    title: 'Cẩm nang thi công xây dựng',
    items: [
      {
        question: 'Cần chuẩn bị gì trước khi xây nhà?',
        answer: 'Gia chủ nên xác định nhu cầu sử dụng, số thành viên, quy mô dự kiến và ngân sách tổng thể trước khi bắt đầu. Những thông tin này giúp đội ngũ tư vấn đề xuất phạm vi thiết kế, thi công sát với thực tế.',
        details: [
          {
            title: 'Kiểm tra thông tin khu đất',
            description: 'Chuẩn bị giấy tờ liên quan và khảo sát hiện trạng, lối tiếp cận, ranh đất cùng các điều kiện xung quanh để làm cơ sở cho bước thiết kế và dự toán.',
          },
        ],
      },
      {
        question: 'Dự toán xây dựng gồm những hạng mục nào?',
        answer: '',
        details: [
          {
            title: 'Phân tách theo công việc',
            description: 'Dự toán thường được chia theo phần thô, hoàn thiện, hệ thống kỹ thuật và các hạng mục bổ sung. Phạm vi cụ thể tùy hồ sơ thiết kế và thỏa thuận với nhà thầu.',
          },
          {
            title: 'Đọc kỹ phần bao gồm và loại trừ',
            description: 'Gia chủ nên đối chiếu vật liệu, khối lượng, thiết bị, thuế phí và các công việc chưa bao gồm để chủ động dự trù chi phí.',
          },
        ],
      },
      {
        question: 'Làm sao theo dõi chất lượng và tiến độ?',
        answer: 'Thống nhất lịch cập nhật, người phụ trách và các mốc nghiệm thu trước khi khởi công. Hồ sơ, biên bản, hình ảnh hiện trường và xác nhận thay đổi giúp các bên theo dõi cùng một thông tin.',
        details: [],
      },
      {
        question: 'Vì sao cần nghiệm thu từng giai đoạn?',
        answer: 'Một số hạng mục sẽ được che khuất khi công việc tiếp tục. Nghiệm thu theo mốc giúp kiểm tra phần việc đã hoàn thành và thống nhất các điểm cần xử lý trước khi chuyển sang bước tiếp theo.',
        details: [],
      },
      {
        question: 'Cần làm rõ gì trong hợp đồng thi công?',
        answer: 'Hợp đồng nên nêu rõ phạm vi, vật liệu, tiến độ, chi phí, phương thức xác nhận phát sinh, trách nhiệm của mỗi bên, quy trình nghiệm thu, bàn giao và điều kiện bảo hành.',
        details: [],
      },
    ],
  },
  faq: {
    eyebrow: '07 / HỎI ĐÁP',
    title: 'Câu hỏi thường gặp',
    items: [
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
    ],
  },
  knowledge: {
    eyebrow: 'GÓC CHIA SẺ WECONS',
    title: 'Kiến thức & Kinh nghiệm',
    articles: [
      {
        id: 'construction-office',
        slug: 'thi-cong-toa-nha-van-phong-5-20-tang-tong-thau-boq',
        title: 'Thi công tòa nhà văn phòng 5–20 tầng TPHCM',
        excerpt: 'Tìm hiểu dịch vụ thi công tòa nhà văn phòng 5–20 tầng tại TPHCM: phạm vi tổng thầu, chi phí BOQ, kết cấu, MEP, PCCC, tiến độ và nghiệm thu.',
        image: 'https://admin.wecons.vn/storage/news/img-6528-640xauto.webp',
        category: 'XÂY NHÀ TRỌN GÓI',
        date: '2026-10-21',
      },
      {
        id: 'construction-clinic',
        slug: 'cai-tao-tham-my-vien-nhieu-tang-tphcm-khao-sat-thi-cong',
        title: 'Cải tạo thẩm mỹ viện nhiều tầng TPHCM',
        excerpt: 'Hướng dẫn cải tạo thẩm mỹ viện nhiều tầng tại TPHCM: khảo sát kết cấu, thiết kế MEP, dự toán BOQ, quy trình thi công phân kỳ và nghiệm thu.',
        image: 'https://admin.wecons.vn/storage/news/16-640xauto.webp',
        category: 'XÂY NHÀ TRỌN GÓI',
        date: '2026-10-21',
      },
      {
        id: 'construction-schedule',
        slug: 'quan-ly-tien-do-gantt-toa-nha-10-tang-wbs',
        title: 'Quản trị tiến độ tòa nhà 10 tầng: WBS, CPM và kiểm soát rủi ro',
        excerpt: 'Hướng dẫn lập và kiểm soát tiến độ thi công tòa nhà 10 tầng: cấu trúc WBS, đường găng CPM, biểu đồ Gantt, báo cáo tuần và xử lý rủi ro.',
        image: 'https://admin.wecons.vn/storage/news/17-640xauto.webp',
        category: 'XÂY NHÀ TRỌN GÓI',
        date: '2026-10-21',
      },
      {
        id: 'construction-villa',
        slug: 'xay-biet-thu-tron-goi-tphcm-thiet-ke-vat-tu-ngan-sach',
        title: 'Xây Biệt Thự Trọn Gói TPHCM 2026: Chi Phí & Quy Trình',
        excerpt: 'Tìm hiểu dịch vụ xây biệt thự trọn gói tại TPHCM: thiết kế, dự toán BOQ, lựa chọn vật tư, quy trình thi công, nghiệm thu và kiểm soát phát sinh.',
        image: 'https://admin.wecons.vn/storage/news/18-640xauto.webp',
        category: 'HOÀN THIỆN NHÀ THÔ & NHÀ LIỀN KỀ',
        date: '2026-10-21',
      },
    ],
  },
} as const
