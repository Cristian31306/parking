<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    logs: Object
});

const getActionColor = (action) => {
    const colors = {
        'created': 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'updated': 'bg-amber-50 text-amber-700 border-amber-100',
        'deleted': 'bg-rose-50 text-rose-700 border-rose-100',
        'annulled': 'bg-rose-100 text-rose-900 border-rose-200',
        'login': 'bg-indigo-50 text-indigo-700 border-indigo-100',
    };
    return colors[action] || 'bg-slate-50 text-slate-700 border-slate-100';
};

const formatDate = (date) => {
    return new Date(date).toLocaleString('es-CO', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
};
</script>

<template>
    <Head title="Auditoría de Movimientos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-black text-xl text-slate-800 leading-tight uppercase tracking-widest">
                Auditoría de Movimientos
            </h2>
        </template>

        <div class="max-w-7xl mx-auto py-6">
            <div class="bg-white rounded-[2.5rem] shadow-xl border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                    <div>
                        <h3 class="text-sm font-black text-slate-900 uppercase tracking-widest">Registro Maestro (Caja Negra)</h3>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1">Historial detallado de cada acción en el sistema</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Fecha y Hora</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Usuario</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Acción</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Descripción</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50 transition-colors">
                                <td class="px-8 py-5">
                                    <span class="text-xs font-bold text-slate-900">{{ formatDate(log.created_at) }}</span>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-indigo-50 text-indigo-700 rounded-lg flex items-center justify-center font-black text-[10px]">
                                            {{ log.user?.name?.substring(0,2).toUpperCase() || 'SYS' }}
                                        </div>
                                        <span class="text-xs font-black text-slate-700 uppercase tracking-tight">{{ log.user?.name || 'Sistema' }}</span>
                                    </div>
                                </td>
                                <td class="px-8 py-5">
                                    <span :class="getActionColor(log.action)" class="px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest border">
                                        {{ log.action }}
                                    </span>
                                </td>
                                <td class="px-8 py-5">
                                    <p class="text-xs font-bold text-slate-600 tracking-tight">{{ log.description }}</p>
                                    <div v-if="log.metadata" class="mt-2 p-3 bg-slate-900 text-slate-300 rounded-xl font-mono text-[9px] max-w-md overflow-hidden">
                                        <pre class="whitespace-pre-wrap">{{ JSON.stringify(log.metadata, null, 2) }}</pre>
                                    </div>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <span class="text-[9px] font-mono font-bold text-slate-400">{{ log.ip_address }}</span>
                                </td>
                            </tr>
                            <tr v-if="logs.data.length === 0">
                                <td colspan="5" class="px-8 py-20 text-center">
                                    <p class="text-xs font-black text-slate-300 uppercase tracking-[0.4em]">No hay registros de auditoría aún</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación Simple -->
                <div class="p-8 bg-slate-50/50 border-t border-slate-100 flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Mostrando registros del {{ logs.from }} al {{ logs.to }}</p>
                    <div class="flex gap-2">
                        <button 
                            v-for="link in logs.links" 
                            :key="link.label"
                            @click="$inertia.visit(link.url)"
                            :disabled="!link.url || link.active"
                            v-html="link.label"
                            :class="[
                                link.active ? 'bg-indigo-950 text-white' : 'bg-white text-slate-600 hover:bg-slate-100',
                                !link.url ? 'opacity-20 cursor-not-allowed' : 'cursor-pointer'
                            ]"
                            class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all"
                        ></button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
