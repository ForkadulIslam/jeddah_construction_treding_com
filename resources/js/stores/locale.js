import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'

const companyCfg = window.__COMPANY_CONFIG__ || {}
const shortEn = companyCfg.short_en || 'DEMO'
const shortAr = companyCfg.short_ar || 'DEMO'
const fullEn = companyCfg.name_en || `${shortEn} Construction & Trading Co.`
const fullAr = companyCfg.name_ar || `شركة ${shortAr} للمقاولات والتجارة`

const messages = {
  en: {
    brand: shortEn,
    brandFull: fullEn,
    brandSub: 'Construction & Trading • Jeddah',
    nav: {
      home: 'Home',
      services: 'Services',
      projects: 'Projects',
      catalog: 'Catalog',
      contact: 'Contact',
      portal: 'ERP Portal',
      requestQuote: 'Request Quote',
    },
    hero: {
      eyebrow: 'Jeddah Turnkey Contracting • In-House Workshop • Building Materials',
      titleStart: 'Precision Built From',
      titleHighlight: 'Foundation to Finish',
      subtitle:
        'A unified Jeddah construction, custom steel & aluminum fabrication workshop, and building-materials trading partner — engineered for residential villas, commercial plazas, and industrial facilities.',
      ctaPrimary: 'Explore Material Catalog',
      ctaSecondary: 'View Jeddah Projects',
      badgeOne: '15% VAT & ZATCA Ready',
      badgeTwo: 'In-House 3,500 m² Workshop',
    },
    stats: {
      experience: 'Years in Jeddah',
      completed: 'Delivered Projects',
      activeSites: 'Active Sites',
      catalogItems: 'Ready-Stock SKUs',
    },
    pillars: {
      eyebrow: 'Four Integrated Operations',
      title: 'One Connected Company Ecosystem',
      subtitle: `Unlike fragmented contractors, ${shortEn} unites site engineering, custom fabrication, retail material trading, and central procurement under one roof.`,
    },
    servicesPage: {
      eyebrow: 'Our Capabilities',
      title: 'Complete Building & Fabrication Services',
      subtitle:
        'End-to-end civil execution, structural engineering, architectural renovation, and custom steel/aluminum manufacturing in Jeddah.',
    },
    projectsPage: {
      eyebrow: 'Portfolio • Jeddah & Western Region',
      title: 'Engineered Across Jeddah',
      subtitle:
        'Explore our completed and active residential, commercial, industrial, and architectural fit-out projects.',
      all: 'All Projects',
      completed: 'Completed',
      ongoing: 'Ongoing',
      residential: 'Residential',
      commercial: 'Commercial',
      industrial: 'Industrial',
      renovation: 'Renovation',
    },
    catalogPage: {
      eyebrow: 'Sales Counter & Showroom',
      title: 'Building Materials & Workshop Goods',
      subtitle:
        'Browse sellable inventory stocked at our Jeddah sales counter and custom finished items from our fabrication workshop. All prices shown in SAR (15% VAT transparent).',
      searchPlaceholder: 'Search by product name, SKU, or brand...',
      allCategories: 'All Categories',
      requestQuote: 'Request Quote',
      inStock: 'In Stock',
      lowStock: 'Limited Stock',
      exclVat: 'Excl. 15% VAT',
      inclVat: 'Incl. VAT',
    },
    contactPage: {
      eyebrow: 'Jeddah Headquarters & Showroom',
      title: 'Start Your Project or Material Order',
      subtitle:
        'Connect directly with our civil engineering desk, workshop estimators, or B2B/retail sales counter in Jeddah.',
      whatsappCta: 'Chat on WhatsApp',
      submitBtn: 'Submit Inquiry',
      sending: 'Sending...',
    },
    footer: {
      tagline:
        'Integrated turnkey building construction, custom steel & aluminum workshop fabrication, and building-materials trading in Jeddah, Saudi Arabia.',
      quickLinks: 'Navigation',
      divisions: 'Operational Divisions',
      headquarters: 'Jeddah Headquarters',
      rights: `${fullEn} All rights reserved.`,
    },
  },
  ar: {
    brand: shortAr,
    brandFull: fullAr,
    brandSub: 'للمقاولات والتجارة • جدة',
    nav: {
      home: 'الرئيسية',
      services: 'الخدمات',
      projects: 'المشاريع',
      catalog: 'المنتجات',
      contact: 'تواصل معنا',
      portal: 'بوابة النظام',
      requestQuote: 'اطلب عرض سعر',
    },
    hero: {
      eyebrow: 'مقاولات متكاملة في جدة • ورشة تصنيع خاصة • تجارة مواد البناء',
      titleStart: 'دقة التنفيذ من',
      titleHighlight: 'الأساس حتى التسليم',
      subtitle:
        'شريككم الموثوق في جدة للمقاولات الإنشائية المتكاملة، وتصنيع الحديد والألمنيوم المخصص، وتوريد مواد البناء للفلل السكنية والمشاريع التجارية والمنشآت الصناعية.',
      ctaPrimary: 'تصفح كتالوج المواد',
      ctaSecondary: 'استعرض مشاريع جدة',
      badgeOne: 'جاهز لضريبة 15% والفاتورة الإلكترونية',
      badgeTwo: 'ورشة تصنيع بمساحة 3,500 م²',
    },
    stats: {
      experience: 'عاماً من الخبرة في جدة',
      completed: 'مشروعاً منجزاً',
      activeSites: 'مواقع قيد التنفيذ',
      catalogItems: 'أصناف متوفرة للبيع',
    },
    pillars: {
      eyebrow: 'أربعة أقسام مترابطة',
      title: 'منظومة تشغيلية موحدة',
      subtitle: `على عكس المقاولين التقليديين، تجمع ${shortAr} بين هندسة المواقع، وورشة التصنيع، ومعرض مواد البناء، والإدارة المركزية للمشتريات.`,
    },
    servicesPage: {
      eyebrow: 'قدراتنا التنفيذية',
      title: 'خدمات البناء والتصنيع المتكاملة',
      subtitle:
        'تنفيذ مشاريع تسليم مفتاح، ترميم وتجهيز داخلي، وتصنيع البوابات والهياكل الحديدية وقطاعات الألمنيوم في جدة.',
    },
    projectsPage: {
      eyebrow: 'معرض الأعمال • جدة والمنطقة الغربية',
      title: 'مشاريعنا في أرجاء جدة',
      subtitle:
        'اطلع على مشاريعنا السكنية والتجارية والصناعية المنجزة والتي لا تزال قيد التنفيذ.',
      all: 'جميع المشاريع',
      completed: 'منجز',
      ongoing: 'قيد التنفيذ',
      residential: 'سكني',
      commercial: 'تجاري',
      industrial: 'صناعي',
      renovation: 'ترميم وتجهيز',
    },
    catalogPage: {
      eyebrow: 'معرض المبيعات والتوريد',
      title: 'مواد البناء والمنتجات المصنعة',
      subtitle:
        'تصفح الأصناف المتوفرة للبيع في فرع المبيعات والمنتجات الجاهزة من ورشة التصنيع بالريال السعودي مع توضيح ضريبة القيمة المضافة 15%.',
      searchPlaceholder: 'ابحث باسم المنتج أو الرمز أو العلامة التجارية...',
      allCategories: 'جميع الفئات',
      requestQuote: 'طلب تسعيرة',
      inStock: 'متوفر بالمخزون',
      lowStock: 'كمية محدودة',
      exclVat: 'غير شامل الضريبة 15%',
      inclVat: 'شامل الضريبة',
    },
    contactPage: {
      eyebrow: 'المقر الرئيسي والمعرض • جدة',
      title: 'ابدأ مشروعك أو اطلب توريد المواد',
      subtitle:
        'تواصل مباشرة مع القسم الهندسي أو مسؤولي الورشة أو فريق مبيعات التجزئة والشركات في جدة.',
      whatsappCta: 'تواصل عبر واتساب',
      submitBtn: 'إرسال الطلب',
      sending: 'جاري الإرسال...',
    },
    footer: {
      tagline:
        'مقاولات بناء متكاملة، ورشة تصنيع حديد وألمنيوم، ومعرض لمواد البناء في جدة، المملكة العربية السعودية.',
      quickLinks: 'روابط سريعة',
      divisions: 'الأقسام التشغيلية',
      headquarters: 'المقر الرئيسي بجدة',
      rights: `${fullAr}. جميع الحقوق محفوظة.`,
    },
  },
}

export const useLocaleStore = defineStore('locale', () => {
  const locale = ref(localStorage.getItem('demo_erp_locale') || 'en')

  const isRtl = computed(() => locale.value === 'ar')
  const t = computed(() => messages[locale.value] || messages.en)

  function applyDirection(lang) {
    document.documentElement.lang = lang
    document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr'
  }

  applyDirection(locale.value)

  watch(locale, (next) => {
    localStorage.setItem('demo_erp_locale', next)
    applyDirection(next)
  })

  function toggleLocale() {
    locale.value = locale.value === 'en' ? 'ar' : 'en'
  }

  function pick(item, fieldBase) {
    if (!item) return ''
    const primary = item[`${fieldBase}_${locale.value}`]
    return primary || item[`${fieldBase}_en`] || ''
  }

  function formatSar(value) {
    const num = Number(value || 0)
    return new Intl.NumberFormat(locale.value === 'ar' ? 'ar-SA' : 'en-SA', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(num)
  }

  return {
    locale,
    isRtl,
    t,
    toggleLocale,
    pick,
    formatSar,
  }
})
