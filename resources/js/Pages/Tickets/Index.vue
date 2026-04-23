<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    tickets: Object,
    filters: Object
});

const plate = ref(props.filters.plate || '');
const status = ref(props.filters.status || '');

const search = () => {
    router.get(route('tickets.history'), { plate: plate.value, status: status.value }, { 
        preserveState: true, 
        replace: true 
    });
};

watch([plate, status], () => {
    search();
});

const annulForm = useForm({});

const confirmAnnul = (ticket) => {
    if (confirm(`¿Estás seguro de que deseas ANULAR el ticket #${ticket.id} (${ticket.vehicle.plate})? Esta acción quedará registrada en la auditoría.`)) {
        annulForm.post(route('tickets.annul', { ticket: ticket.id }), {
            onSuccess: () => alert('Ticket anulado correctamente.'),
        });
    }
};

const getStatusBadge = (s) => {
    const styles = {
        'active': 'bg-emerald-50 text-emerald-700 border-emerald-100',
        'completed': 'bg-indigo-50 text-indigo-700 border-indigo-100',
        'cancelled': 'bg-rose-50 text-rose-700 border-rose-100',
    };
    return styles[s] || 'bg-slate-50 text-slate-700 border-slate-100';
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(val);
};

const formatDate = (date) => {
    return new Date(date).toLocaleString('es-CO', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <Head title="Historial de Tickets" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-black text-xl text-slate-800 leading-tight uppercase tracking-widest">
                Historial de Movimientos
            </h2>
        </template>

        <div class="max-w-7xl mx-auto py-6 space-y-6">
            <!-- Filtros -->
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 flex flex-wrap gap-8 items-end">
                <div class="space-y-2">
                    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-2">Buscar Placa</label>
                    <input v-model="plate" type="text" placeholder="ABC-123" 
                        class="w-48 bg-slate-50 border-none rounded-2xl p-3 text-xs font-black uppercase tracking-widest focus:ring-2 focus:ring-indigo-950 shadow-inner" />
                </div>
                <div class="space-y-2">
                    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-2">Estado</label>
                    <select v-model="status"
                        class="w-48 bg-slate-50 border-none rounded-2xl p-3 text-xs font-black uppercase tracking-widest focus:ring-2 focus:ring-indigo-950 shadow-inner">
                        <option value="">TODOS</option>
                        <option value="active">ACTIVOS</option>
                        <option value="completed">PAGADOS</option>
                        <option value="cancelled">ANULADOS</option>
                    </select>
                </div>
            </div>

            <!-- Tabla -->
            <div class="bg-white rounded-[2.5rem] shadow-xl border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50">
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Ticket #</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Vehículo</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Ingreso / Salida</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Estado</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Valor</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="ticket in tickets.data" :key="ticket.id" class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-5">
                                    <span class="text-xs font-black text-slate-400 tracking-tighter">#{{ ticket.id }}</span>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-black text-slate-900 tracking-widest uppercase">{{ ticket.vehicle.plate }}</span>
                                        <span class="text-[9px] font-bold text-slate-400 uppercase">{{ ticket.vehicle.type }}</span>
                                    </div>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="flex flex-col gap-1">
                                        <div class="flex items-center gap-2">
                                            <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full"></span>
                                            <span class="text-[10px] font-bold text-slate-600">{{ formatDate(ticket.entry_time) }}</span>
                                        </div>
                                        <div v-if="ticket.payment" class="flex items-center gap-2">
                                            <span class="w-1.5 h-1.5 bg-indigo-400 rounded-full"></span>
                                            <span class="text-[10px] font-bold text-slate-600">{{ formatDate(ticket.payment.created_at) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-5">
                                    <span :class="getStatusBadge(ticket.status)" class="px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-widest border">
                                        {{ ticket.status === 'active' ? 'En Patio' : (ticket.status === 'completed' ? 'Pagado' : (ticket.status === 'cancelled' ? 'Anulado' : 'Otro')) }}
                                    </span>
                                </td>
                                <td class="px-8 py-5">
                                    <span :class="ticket.status === 'cancelled' ? 'text-rose-600 font-black' : 'text-slate-900 font-black'" class="text-sm">
                                        {{ ticket.status === 'cancelled' ? '-' : '' }}{{ formatCurrency(ticket.payment?.amount || 0) }}
                                    </span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <button 
                                        v-if="$page.props.auth.user.role === 'admin' && ticket.status !== 'cancelled'"
                                        @click="confirmAnnul(ticket)"
                                        class="p-2 text-rose-600 hover:bg-rose-50 rounded-xl transition-all group relative"
                                        title="Anular Ticket"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        <span class="absolute right-0 -bottom-8 bg-rose-900 text-white text-[8px] font-black px-2 py-1 rounded opacity-0 group-hover:opacity-100 pointer-events-none uppercase tracking-widest whitespace-nowrap z-10 transition-opacity">Anular Recibo</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="p-8 bg-slate-50/50 border-t border-slate-100 flex justify-between items-center">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Tickets {{ tickets.from }} al {{ tickets.to }}</p>
                    <div class="flex gap-2">
                        <button v-for="link in tickets.links" :key="link.label"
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
