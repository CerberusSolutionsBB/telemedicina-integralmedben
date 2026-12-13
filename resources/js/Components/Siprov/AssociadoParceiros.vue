<script setup>
import { Building2, ExternalLink } from 'lucide-vue-next';
import { nomeParceiro } from '@/Composables/Siprov/formatos';

defineProps({
    tenants: { type: Array, default: () => [] },
});
</script>

<template>
    <ul v-if="tenants.length" class="flex flex-wrap gap-1.5">
        <li v-for="(tenant, i) in tenants" :key="tenant.id || i">
            <a v-if="tenant.url" :href="tenant.url" target="_blank" rel="noopener"
                :aria-label="`Abrir página do parceiro ${nomeParceiro(tenant)} em nova aba`"
                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-cyan-200 bg-cyan-50 px-2.5 text-xs font-medium text-cyan-800 hover:bg-cyan-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500">
                <Building2 class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[10rem] truncate">{{ nomeParceiro(tenant) }}</span>
                <ExternalLink class="h-3 w-3 shrink-0" aria-hidden="true" />
            </a>
            <span v-else
                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-cyan-200 bg-cyan-50 px-2.5 text-xs font-medium text-cyan-800">
                <Building2 class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[10rem] truncate">{{ nomeParceiro(tenant) }}</span>
            </span>
        </li>
    </ul>
    <span v-else class="text-sm text-gray-500">Sem vínculo</span>
</template>
