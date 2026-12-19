<script setup>
import { computed } from 'vue'
import { useLocaleStore } from '@/stores/locale'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
})

const localeStore = useLocaleStore()

const meta = computed(() => {
  switch (props.status) {
    case 'pending_approval':
      return {
        label_en: 'Pending Approval',
        label_ar: 'بانتظار الاعتماد',
        classes: 'bg-amber-50 text-amber-800 ring-amber-200',
      }
    case 'approved':
      return {
        label_en: 'Approved (Awaiting GRN)',
        label_ar: 'معتمد (بانتظار الاستلام)',
        classes: 'bg-sky-50 text-sky-800 ring-sky-200',
      }
    case 'received':
      return {
        label_en: 'Received (GRN)',
        label_ar: 'تم الاستلام بالمخزون',
        classes: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
      }
    case 'cancelled':
      return {
        label_en: 'Cancelled',
        label_ar: 'ملغي / مرفوض',
        classes: 'bg-red-50 text-red-700 ring-red-200',
      }
    default:
      return {
        label_en: props.status,
        label_ar: props.status,
        classes: 'bg-slate-100 text-slate-700 ring-slate-200',
      }
  }
})
</script>

<template>
  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1" :class="meta.classes">
    {{ localeStore.pick(meta, 'label') }}
  </span>
</template>
