<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CalendarCheck, CalendarDays, Download, ExternalLink, Handshake, Mail, MapPin, MessageCircle, Pencil, Plus, QrCode, Save, ScanLine, Trash2, UsersRound, Wallet } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

import FormField from '@/components/admin/FormField.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import EmptyState from '@/components/shared/EmptyState.vue';
import TaskProgress from '@/components/shared/TaskProgress.vue';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useCan } from '@/composables/useCan';
import { confirmDelete } from '@/lib/confirm';
import { downloadCsv } from '@/lib/csv';
import { isoDate, money, shortDate } from '@/lib/format';
import admin from '@/routes/admin';

type Method = 'card' | 'transfer' | 'cash' | 'mercado_pago';
type Status = 'paid' | 'pending' | 'interested';
type TaskStatus = 'pending' | 'in_progress' | 'done';
type Task = { id: number; name: string; status: TaskStatus };
type Partner = { id: number; name: string; url: string | null; logo_url: string };
type Attendee = {
    id: number;
    folio: string | null;
    name: string;
    phone: string | null;
    email: string | null;
    profile: string | null;
    status: Status;
    amount: number;
    payment_method: Method | null;
    phase: string | null;
    emailed_at: string | null;
    checked_in_at: string | null;
    ticket_url: string | null;
    whatsapp_url: string | null;
    follow_up_on: string | null;
    notes: string | null;
};

const props = defineProps<{
    event: {
        id: number;
        name: string;
        description: string | null;
        location: string | null;
        price: number;
        current_price: number;
        ended: boolean;
        public_url: string | null;
        phases: { id: number; name: string; price: number; starts_at: string; ends_at: string | null; current: boolean }[];
        capacity: number | null;
        starts_at: string;
        ends_at: string | null;
        image_url: string | null;
        image_mobile_url: string | null;
    };
    tasks: Task[];
    partners: Partner[];
    attendees: Attendee[];
    taskStatuses: Record<TaskStatus, string>;
    statuses: Record<Status, string>;
    methods: Record<Method, string>;
    profiles: Record<string, string>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Eventos', href: admin.events.index() },
            { title: 'Detalle', href: '#' },
        ],
    },
});

const can = useCan();
const keep = { preserveScroll: true, preserveState: true };

const plural = (n: number, one: string, many: string) => `${n} ${n === 1 ? one : many}`;
const details = computed(() => [
    { label: 'Inicio', value: props.event.starts_at, icon: CalendarDays },
    ...(props.event.ends_at ? [{ label: 'Finalización', value: props.event.ends_at, icon: CalendarCheck }] : []),
    { label: 'Lugar', value: props.event.location || 'Por definir', icon: MapPin },
    { label: 'Precio por persona', value: props.event.current_price ? money(props.event.current_price) : 'Sin costo', icon: Wallet },
    { label: 'Capacidad', value: props.event.capacity ? plural(props.event.capacity, 'persona', 'personas') : 'Sin límite', icon: UsersRound },
]);

/* Checklist */
const taskForm = useForm({ name: '' });
const taskBadges: Record<TaskStatus, string> = { pending: 'badge-amber', in_progress: 'badge-blue', done: 'badge-green' };
const taskCount = (status: TaskStatus) => props.tasks.filter((t) => t.status === status).length;
const taskPercent = computed(() => (props.tasks.length ? Math.floor((taskCount('done') / props.tasks.length) * 100) : 0));
const addTask = () => taskForm.post(admin.events.tasks.store(props.event.id).url, { ...keep, onSuccess: () => taskForm.reset() });
const setTaskStatus = (t: Task, ev: Event) => {
    const select = ev.target as HTMLSelectElement;
    router.put(
        admin.events.tasks.update({ event: props.event.id, task: t.id }).url,
        { status: select.value },
        { ...keep, onFinish: () => (select.value = props.tasks.find((x) => x.id === t.id)?.status ?? t.status) },
    );
};
const removeTask = (t: Task) => confirmDelete(admin.events.tasks.destroy({ event: props.event.id, task: t.id }).url, `¿Quitar "${t.name}" del checklist?`);

/* Partners */
const partnerOpen = ref(false);
const partnerEditing = ref<Partner | null>(null);
const partnerForm = useForm({ name: '', url: '', logo: null as File | null });
const logoPreview = ref<string | null>(null);
const setLogoPreview = (url: string | null) => {
    if (logoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(logoPreview.value);
    }

    logoPreview.value = url;
};
onBeforeUnmount(() => setLogoPreview(null));
const openPartner = (p?: Partner) => {
    partnerEditing.value = p ?? null;
    partnerForm.clearErrors();
    partnerForm.name = p?.name ?? '';
    partnerForm.url = p?.url ?? '';
    partnerForm.logo = null;
    setLogoPreview(p?.logo_url ?? null);
    partnerOpen.value = true;
};
const pickLogo = (ev: Event) => {
    const file = (ev.target as HTMLInputElement).files?.[0] ?? null;
    partnerForm.logo = file;
    setLogoPreview(file ? URL.createObjectURL(file) : (partnerEditing.value?.logo_url ?? null));
};
const savePartner = () => {
    const p = partnerEditing.value;
    const url = p ? admin.events.partners.update({ event: props.event.id, partner: p.id }).url : admin.events.partners.store(props.event.id).url;

    // PHP solo recibe archivos por POST: al editar se envía el método aparte.
    partnerForm.transform((data) => (p ? { ...data, _method: 'put' } : data)).post(url, { ...keep, forceFormData: true, onSuccess: () => (partnerOpen.value = false) });
};
const removePartner = (p: Partner) => confirmDelete(admin.events.partners.destroy({ event: props.event.id, partner: p.id }).url, `¿Quitar a ${p.name} de los partners?`);

/* Asistentes */
const badges: Record<Status, string> = { paid: 'badge-green', pending: 'badge-amber', interested: 'badge-blue' };
const today = isoDate();
const overdue = (a: Attendee) => a.status !== 'paid' && !!a.follow_up_on && a.follow_up_on <= today;
const by = (status: Status) => props.attendees.filter((a) => a.status === status);
const sum = (status: Status) => by(status).reduce((total, a) => total + a.amount, 0);
/* Pagados y pendientes apartan lugar; los interesados no. */
const occupied = computed(() => by('paid').length + by('pending').length);
const available = computed(() => (props.event.capacity ?? 0) - occupied.value);
const toContact = computed(() => props.attendees.filter(overdue).length);

/* Asistencia: pagar no es asistir. Solo cuenta para quien ya pagó. */
type Attendance = 'attended' | 'absent';
const attendance = (a: Attendee): Attendance | null => (a.status !== 'paid' ? null : a.checked_in_at ? 'attended' : 'absent');
const attendanceLabels = computed<Record<Attendance, string>>(() => ({ attended: 'Asistió', absent: props.event.ended ? 'No asistió' : 'Por llegar' }));
const attendanceBadges = computed<Record<Attendance, string>>(() => ({ attended: 'badge-green', absent: props.event.ended ? 'badge-red' : 'badge-amber' }));
const attended = computed(() => props.attendees.filter((a) => attendance(a) === 'attended').length);
const setAttendance = (a: Attendee, ev: Event) => {
    const select = ev.target as HTMLSelectElement;
    const url = { event: props.event.id, attendee: a.id };

    if (select.value === 'attended') {
        router.put(admin.events.checkin.update(url).url, {}, { ...keep, onFinish: () => (select.value = attendance(props.attendees.find((x) => x.id === a.id) ?? a) ?? '') });
    } else {
        // Se pregunta antes: se pierde la hora de entrada y su QR vuelve a servir.
        select.value = 'attended';
        void undoCheckIn(a);
    }
};

const filter = ref<'' | 'contact' | Status | Attendance>('');
const search = ref('');
const visible = computed(() => {
    const text = search.value.trim().toLowerCase();

    return props.attendees.filter(
        (a) =>
            (!filter.value || (filter.value === 'contact' ? overdue(a) : a.status === filter.value || attendance(a) === filter.value)) &&
            (!text || [a.folio, a.name, a.phone, a.email].some((v) => v?.toLowerCase().includes(text))),
    );
});

/* Descarga lo que se ve: con el filtro "Asistió" sale la lista para los diplomas. */
const download = () => {
    const label = filter.value === 'attended' || filter.value === 'absent' ? attendanceLabels.value[filter.value] : filter.value === 'contact' ? 'Por contactar' : filter.value ? props.statuses[filter.value] : 'Asistentes';

    downloadCsv(`${props.event.name} - ${label}`, [
        ['Folio', 'Nombre', 'Perfil', 'Correo', 'Teléfono', 'Pago', 'Asistencia', 'Hora de entrada'],
        ...visible.value.map((a) => {
            const state = attendance(a);

            return [a.folio, a.name, a.profile ? props.profiles[a.profile] : '', a.email, a.phone, props.statuses[a.status], state ? attendanceLabels.value[state] : '', a.checked_in_at];
        }),
    ]);
};

const open = ref(false);
const editing = ref<number | null>(null);
const form = useForm({ name: '', phone: '', email: '', profile: '', status: 'interested' as Status, amount: 0 as number | string, payment_method: '' as Method | '', follow_up_on: '', notes: '' });
/* Mercado Pago lo asigna el sistema: solo aparece en quien ya pagó en línea. */
const methodOptions = computed(() => {
    const online = props.attendees.find((a) => a.id === editing.value)?.payment_method === 'mercado_pago';

    return (Object.entries(props.methods) as [Method, string][]).filter(([key]) => key !== 'mercado_pago' || online);
});
const openForm = (a?: Attendee) => {
    editing.value = a?.id ?? null;
    form.clearErrors();
    form.name = a?.name ?? '';
    form.phone = a?.phone ?? '';
    form.email = a?.email ?? '';
    form.profile = a?.profile ?? '';
    form.status = a?.status ?? 'interested';
    form.amount = a?.amount ?? props.event.current_price;
    form.payment_method = a?.payment_method ?? '';
    form.follow_up_on = a?.follow_up_on ?? '';
    form.notes = a?.notes ?? '';
    open.value = true;
};
const save = () => {
    const options = { ...keep, onSuccess: () => (open.value = false) };

    if (editing.value) {
        form.put(admin.events.attendees.update({ event: props.event.id, attendee: editing.value }).url, options);
    } else {
        form.post(admin.events.attendees.store(props.event.id).url, options);
    }
};
const setStatus = (a: Attendee, ev: Event) => {
    const select = ev.target as HTMLSelectElement;

    // Para cobrar falta saber cómo pagó: se completa en el formulario.
    if (select.value === 'paid' && a.amount > 0 && !a.payment_method) {
        select.value = a.status;
        openForm({ ...a, status: 'paid' });

        return;
    }

    router.patch(
        admin.events.attendees.status({ event: props.event.id, attendee: a.id }).url,
        { status: select.value },
        { ...keep, onFinish: () => (select.value = props.attendees.find((x) => x.id === a.id)?.status ?? a.status) },
    );
};
const sendMail = (a: Attendee) => router.post(admin.events.attendees.confirm({ event: props.event.id, attendee: a.id }).url, {}, keep);
const undoCheckIn = (a: Attendee) => confirmDelete(admin.events.checkin.destroy({ event: props.event.id, attendee: a.id }).url, `¿Quitar la asistencia de ${a.name}?`, 'Su QR podrá usarse otra vez.');
const removeAttendee = (a: Attendee) => confirmDelete(admin.events.attendees.destroy({ event: props.event.id, attendee: a.id }).url, `¿Eliminar a ${a.name}?`);
</script>

<template>
    <Head :title="event.name" />

    <div class="admin-page">
        <PageHeader
            eyebrow="Eventos"
            :title="event.name"
            subtitle="Información, checklist y asistentes del evento."
            :actions="[
                { label: 'Eventos', href: admin.events.index().url, icon: ArrowLeft, variant: 'secondary' },
                ...(can('events.edit') ? [{ label: 'Escanear QR', href: admin.events.checkin.show(event.id).url, icon: ScanLine, variant: 'secondary' as const }, { label: 'Editar evento', href: admin.events.edit(event.id).url, icon: Pencil }] : []),
            ]"
        />

        <p v-if="event.public_url" class="public-link">
            <span class="badge badge-green">Publicado</span>
            <a :href="event.public_url" target="_blank" class="link">{{ event.public_url }} <ExternalLink :size="13" /></a>
        </p>

        <div class="kpi-grid">
            <div class="kpi accent-green">
                <div class="kpi-label">Pagados</div>
                <div class="kpi-value">{{ by('paid').length }}</div>
                <div class="kpi-sub">{{ money(sum('paid')) }} cobrados</div>
            </div>
            <div class="kpi accent-pink">
                <div class="kpi-label">Pendientes</div>
                <div class="kpi-value">{{ by('pending').length }}</div>
                <div class="kpi-sub">{{ money(sum('pending')) }} por cobrar</div>
            </div>
            <div class="kpi accent-blue">
                <div class="kpi-label">Interesados</div>
                <div class="kpi-value">{{ by('interested').length }}</div>
                <div class="kpi-sub">Por confirmar</div>
            </div>
            <div class="kpi accent-purple">
                <div class="kpi-label">Asistieron</div>
                <div class="kpi-value">{{ attended }}</div>
                <div class="kpi-sub">{{ plural(by('paid').length - attended, event.ended ? 'pagó y no asistió' : 'por llegar', event.ended ? 'pagaron y no asistieron' : 'por llegar') }}</div>
            </div>
            <div class="kpi accent-red">
                <div class="kpi-label">Por contactar</div>
                <div class="kpi-value">{{ toContact }}</div>
                <div class="kpi-sub">Para hoy o atrasados</div>
            </div>
        </div>

        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Información</h2></div>
            <div class="panel-body info">
                <a v-if="event.image_url" :href="event.image_url" target="_blank" class="poster" title="Ver cartel completo"><img :src="event.image_url" :alt="`Cartel de ${event.name}`" /></a>
                <a v-if="event.image_mobile_url" :href="event.image_mobile_url" target="_blank" class="poster poster-mobile" title="Ver cartel para celular"><img :src="event.image_mobile_url" :alt="`Cartel para celular de ${event.name}`" /></a>
                <div class="info-content">
                    <dl class="details">
                        <div v-for="d in details" :key="d.label" class="detail">
                            <span class="detail-icon"><component :is="d.icon" :size="18" /></span>
                            <div>
                                <dt>{{ d.label }}</dt>
                                <dd>{{ d.value }}</dd>
                            </div>
                        </div>
                    </dl>
                    <div v-if="event.phases.length">
                        <h3 class="description-title">Momentos de venta</h3>
                        <ul class="phases">
                            <li v-for="p in event.phases" :key="p.id">
                                <strong>{{ p.name }}</strong>
                                <span>{{ p.price ? money(p.price) : 'Sin costo' }}</span>
                                <span class="muted">{{ p.starts_at }} {{ p.ends_at ? `al ${p.ends_at}` : 'en adelante' }}</span>
                                <span v-if="p.current" class="badge badge-green">Vigente</span>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="description-title">Descripción</h3>
                        <p class="description">{{ event.description || 'Sin descripción.' }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Partners</h2>
                <button v-if="can('events.edit')" type="button" class="admin-btn admin-btn-primary btn-sm" @click="openPartner()"><Plus :size="14" /> Agregar partner</button>
            </div>
            <div class="panel-body">
                <ul v-if="partners.length" class="partners">
                    <li v-for="p in partners" :key="p.id">
                        <img :src="p.logo_url" :alt="`Logo de ${p.name}`" />
                        <strong>{{ p.name }}</strong>
                        <a v-if="p.url" :href="p.url" target="_blank" rel="noopener" class="link">{{ p.url }}</a>
                        <span v-else class="muted">Sin enlace</span>
                        <div v-if="can('events.edit')" class="row-actions">
                            <button type="button" class="action-btn action-btn-edit" :title="`Editar ${p.name}`" @click="openPartner(p)"><Pencil :size="14" /></button>
                            <button type="button" class="action-btn action-btn-delete" :title="`Quitar ${p.name}`" @click="removePartner(p)"><Trash2 :size="14" /></button>
                        </div>
                    </li>
                </ul>
                <EmptyState v-else :icon="Handshake" text="Aún no hay partners" />
            </div>
        </section>

        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Checklist</h2></div>
            <div class="panel-body">
                <div class="kpi-grid">
                    <div class="kpi"><div class="kpi-label">Total de tareas</div><div class="kpi-value">{{ tasks.length }}</div></div>
                    <div class="kpi accent-pink"><div class="kpi-label">Pendientes</div><div class="kpi-value">{{ taskCount('pending') }}</div></div>
                    <div class="kpi accent-blue"><div class="kpi-label">En proceso</div><div class="kpi-value">{{ taskCount('in_progress') }}</div></div>
                    <div class="kpi accent-green"><div class="kpi-label">Completadas</div><div class="kpi-value">{{ taskCount('done') }}</div></div>
                    <div class="kpi accent-purple"><div class="kpi-label">Avance</div><div class="kpi-value">{{ taskPercent }}%</div></div>
                </div>

                <div class="task-progress">
                    <strong>Progreso del checklist</strong>
                    <p class="muted">
                        {{ taskCount('done') }} de {{ plural(tasks.length, 'tarea completada', 'tareas completadas') }} · {{ plural(taskCount('pending'), 'pendiente', 'pendientes') }} · {{ taskCount('in_progress') }} en proceso
                    </p>
                    <TaskProgress :done="taskCount('done')" :total="tasks.length" />
                </div>

                <form v-if="can('events.edit')" class="task-form" @submit.prevent="addTask">
                    <input v-model="taskForm.name" type="text" maxlength="255" class="admin-form-input" placeholder="Ej. Confirmar el salón" aria-label="Nueva tarea" />
                    <button type="submit" class="admin-btn admin-btn-secondary" :disabled="taskForm.processing || !taskForm.name.trim()"><Plus :size="14" /> Agregar</button>
                </form>
                <p v-if="taskForm.errors.name" class="admin-form-error" role="alert">{{ taskForm.errors.name }}</p>

                <ul v-if="tasks.length" class="tasks">
                    <li v-for="t in tasks" :key="t.id">
                        <span class="task-name" :class="{ done: t.status === 'done' }">{{ t.name }}</span>
                        <select v-if="can('events.edit')" :value="t.status" class="badge status" :class="taskBadges[t.status]" :aria-label="`Estado de ${t.name}`" @change="setTaskStatus(t, $event)">
                            <option v-for="(label, key) in taskStatuses" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <span v-else class="badge" :class="taskBadges[t.status]">{{ taskStatuses[t.status] }}</span>
                        <button v-if="can('events.edit')" type="button" class="action-btn action-btn-delete" title="Quitar" @click="removeTask(t)"><Trash2 :size="14" /></button>
                    </li>
                </ul>
                <p v-else class="muted">Aún no hay tareas.</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Asistentes</h2>
                <button v-if="can('events.edit')" type="button" class="admin-btn admin-btn-primary btn-sm" @click="openForm()"><Plus :size="14" /> Agregar asistente</button>
            </div>
            <div v-if="event.capacity" class="capacity">
                <div class="capacity-text">
                    <strong>Lugares ocupados</strong>
                    <span class="badge" :class="available > 0 ? 'badge-green' : 'badge-red'">
                        {{ available > 0 ? plural(available, 'lugar disponible', 'lugares disponibles') : available === 0 ? 'Cupo lleno' : `Cupo excedido por ${-available}` }}
                    </span>
                </div>
                <TaskProgress :done="occupied" :total="event.capacity" label="Lugares ocupados" />
                <p class="muted">Cuentan los pagados y pendientes; los interesados no apartan lugar.</p>
            </div>
            <div class="list-filters">
                <input v-model="search" type="search" class="admin-form-input" placeholder="Buscar por folio, nombre, teléfono o correo" aria-label="Buscar asistente" />
                <select v-model="filter" class="admin-form-input" aria-label="Filtrar por estado">
                    <option value="">Todos ({{ attendees.length }})</option>
                    <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }} ({{ by(key).length }})</option>
                    <option value="contact">Por contactar ({{ toContact }})</option>
                    <optgroup label="Asistencia de quienes pagaron">
                        <option value="attended">{{ attendanceLabels.attended }} ({{ attended }})</option>
                        <option value="absent">{{ attendanceLabels.absent }} ({{ by('paid').length - attended }})</option>
                    </optgroup>
                </select>
                <button type="button" class="admin-btn admin-btn-secondary" :disabled="!visible.length" title="Descarga las personas que ves en la lista" @click="download"><Download :size="14" /> Descargar lista</button>
            </div>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Nombre</th>
                            <th>Contacto</th>
                            <th>Pago</th>
                            <th>Asistencia</th>
                            <th class="num">Monto</th>
                            <th>Forma de pago</th>
                            <th>Próximo contacto</th>
                            <th>Notas</th>
                            <th v-if="can('events.edit')" class="num">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in visible" :key="a.id">
                            <td class="folio">{{ a.folio || '—' }}</td>
                            <td><strong>{{ a.name }}</strong><small v-if="a.profile" class="muted contact">{{ profiles[a.profile] }}</small></td>
                            <td>
                                <a v-if="a.phone" :href="`tel:${a.phone}`" class="link contact">{{ a.phone }}</a>
                                <a v-if="a.email" :href="`mailto:${a.email}`" class="link contact">{{ a.email }}</a>
                                <small v-if="a.emailed_at" class="muted contact">Correo enviado {{ a.emailed_at }}</small>
                            </td>
                            <td>
                                <select v-if="can('events.edit')" :value="a.status" class="badge status" :class="badges[a.status]" :aria-label="`Estado de ${a.name}`" @change="setStatus(a, $event)">
                                    <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                                </select>
                                <span v-else class="badge" :class="badges[a.status]">{{ statuses[a.status] }}</span>
                            </td>
                            <td>
                                <template v-if="attendance(a)">
                                    <select v-if="can('events.edit')" :value="attendance(a)" class="badge status" :class="attendanceBadges[attendance(a)!]" :aria-label="`Asistencia de ${a.name}`" @change="setAttendance(a, $event)">
                                        <option v-for="(label, key) in attendanceLabels" :key="key" :value="key">{{ label }}</option>
                                    </select>
                                    <span v-else class="badge" :class="attendanceBadges[attendance(a)!]">{{ attendanceLabels[attendance(a)!] }}</span>
                                    <small v-if="a.checked_in_at" class="muted contact">{{ a.checked_in_at }}</small>
                                </template>
                                <template v-else>—</template>
                            </td>
                            <td class="num">{{ money(a.amount) }}<small v-if="a.phase" class="muted contact">{{ a.phase }}</small></td>
                            <td>{{ a.status === 'paid' && a.payment_method ? methods[a.payment_method] : '—' }}</td>
                            <td><span :class="{ 'badge badge-red': overdue(a) }">{{ shortDate(a.follow_up_on) }}</span></td>
                            <td class="notes">{{ a.notes || '—' }}</td>
                            <td v-if="can('events.edit')">
                                <div class="row-actions">
                                    <a v-if="a.ticket_url" :href="a.ticket_url" target="_blank" class="action-btn" title="Ver QR"><QrCode :size="14" /></a>
                                    <button v-if="a.status === 'paid' && a.email" type="button" class="action-btn" :title="a.emailed_at ? 'Reenviar confirmación por correo' : 'Enviar confirmación por correo'" @click="sendMail(a)"><Mail :size="14" /></button>
                                    <a v-if="a.whatsapp_url" :href="a.whatsapp_url" target="_blank" rel="noopener" class="action-btn" title="Enviar confirmación por WhatsApp"><MessageCircle :size="14" /></a>
                                    <button type="button" class="action-btn action-btn-edit" title="Editar" @click="openForm(a)"><Pencil :size="14" /></button>
                                    <button type="button" class="action-btn action-btn-delete" title="Eliminar" @click="removeAttendee(a)"><Trash2 :size="14" /></button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!visible.length">
                            <td colspan="10" class="tbl-empty-cell"><EmptyState :icon="UsersRound" :text="attendees.length ? 'Sin resultados' : 'Aún no hay asistentes'" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <Dialog v-model:open="partnerOpen">
            <DialogContent class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-lg" @interact-outside.prevent>
                <DialogHeader>
                    <DialogTitle>{{ partnerEditing ? 'Editar partner' : 'Agregar partner' }}</DialogTitle>
                    <DialogDescription>El logo se muestra en la página pública del evento.</DialogDescription>
                </DialogHeader>
                <form class="modal-form" novalidate @submit.prevent="savePartner">
                    <FormField label="Nombre" :error="partnerForm.errors.name"><input v-model="partnerForm.name" type="text" maxlength="255" class="admin-form-input" /></FormField>
                    <FormField label="Enlace" optional :error="partnerForm.errors.url" help="Se abre al hacer clic en el logo.">
                        <input v-model="partnerForm.url" type="url" maxlength="255" class="admin-form-input" placeholder="https://www.empresa.com" />
                    </FormField>
                    <FormField label="Logo" :error="partnerForm.errors.logo" :help="`JPG, PNG o WEBP de hasta 5 MB.${partnerEditing ? ' Si no eliges otro, se conserva el actual.' : ''}`">
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="admin-form-input" @change="pickLogo" />
                    </FormField>
                    <img v-if="logoPreview" :src="logoPreview" alt="Vista previa del logo" class="logo-preview" />
                    <div class="form-actions">
                        <button type="button" class="admin-btn admin-btn-secondary" @click="partnerOpen = false">Cancelar</button>
                        <button type="submit" class="admin-btn admin-btn-primary" :disabled="partnerForm.processing"><Save :size="14" /> {{ partnerForm.processing ? 'Guardando…' : 'Guardar' }}</button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Un clic fuera no lo cierra: se perdería lo capturado. -->
        <Dialog v-model:open="open">
            <DialogContent class="attendee-modal max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl" @interact-outside.prevent>
                <DialogHeader>
                    <DialogTitle>{{ editing ? 'Editar asistente' : 'Agregar asistente' }}</DialogTitle>
                    <DialogDescription>{{ event.name }}</DialogDescription>
                </DialogHeader>
                <form class="modal-form" novalidate @submit.prevent="save">
                    <div class="admin-form-grid">
                        <FormField label="Nombre" :error="form.errors.name"><input v-model="form.name" type="text" maxlength="255" class="admin-form-input" /></FormField>
                        <FormField label="Teléfono" :error="form.errors.phone"><input v-model="form.phone" type="tel" maxlength="20" class="admin-form-input" /></FormField>
                        <FormField label="Correo" :error="form.errors.email"><input v-model="form.email" type="email" maxlength="255" class="admin-form-input" /></FormField>
                        <FormField label="Perfil" optional :error="form.errors.profile">
                            <select v-model="form.profile" class="admin-form-input">
                                <option value="">Sin especificar</option>
                                <option v-for="(label, key) in profiles" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </FormField>
                        <FormField label="Estado" :error="form.errors.status">
                            <select v-model="form.status" class="admin-form-input">
                                <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </FormField>
                        <FormField label="Monto" optional :error="form.errors.amount"><input v-model="form.amount" type="number" min="0" step="0.01" class="admin-form-input" /></FormField>
                        <FormField v-if="form.status === 'paid'" label="Forma de pago" :optional="!Number(form.amount)" :error="form.errors.payment_method">
                            <select v-model="form.payment_method" class="admin-form-input">
                                <option value="">Selecciona</option>
                                <option v-for="[key, label] in methodOptions" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </FormField>
                        <FormField label="Próximo contacto" optional :error="form.errors.follow_up_on"><input v-model="form.follow_up_on" type="date" class="admin-form-input" /></FormField>
                    </div>
                    <FormField label="Notas de seguimiento" optional :error="form.errors.notes">
                        <textarea v-model="form.notes" rows="3" maxlength="5000" class="admin-form-input notes-input" placeholder="Ej. Pidió informes, llamar el viernes por la tarde" />
                    </FormField>
                    <div class="form-actions">
                        <button type="button" class="admin-btn admin-btn-secondary" @click="open = false">Cancelar</button>
                        <button type="submit" class="admin-btn admin-btn-primary" :disabled="form.processing"><Save :size="14" /> {{ form.processing ? 'Guardando…' : 'Guardar' }}</button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>

<style scoped>
.public-link {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    margin: 0;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.public-link a {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.phases li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px 12px;
    padding: 6px 0;
    font-size: 13px;
}

.task-progress {
    margin-bottom: 12px;
    font-size: 13px;
}

.task-progress .muted {
    margin: 2px 0 8px;
}

.info {
    display: flex;
    align-items: flex-start;
    gap: 22px;
}

.poster {
    flex: 0 0 220px;
}

.poster-mobile {
    flex-basis: 150px;
}

.poster img {
    display: block;
    width: 100%;
    max-height: 300px;
    border: 1px solid var(--sc-page-border);
    border-radius: 12px;
    background: #f8fafc;
    object-fit: contain;
}

.info-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 18px;
    min-width: 0;
}

.details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
    margin: 0;
}

.detail {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border: 1px solid var(--sc-page-border-soft);
    border-radius: 10px;
    background: #fbfcfd;
}

.detail > div {
    min-width: 0;
}

.detail-icon {
    display: grid;
    flex: none;
    width: 36px;
    height: 36px;
    border-radius: 9px;
    background: var(--sc-page-blue-light);
    color: var(--sc-page-blue-dark);
    place-items: center;
}

.detail dt {
    color: var(--sc-page-text-secondary);
    font-size: 11px;
    font-weight: 600;
}

.detail dd {
    margin: 2px 0 0;
    color: var(--sc-page-text);
    font-size: 13px;
    font-weight: 600;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.detail dd::first-letter {
    text-transform: uppercase;
}

.description-title {
    margin: 0 0 6px;
    color: var(--sc-page-text);
    font-size: 13px;
    font-weight: 700;
}

.description {
    margin: 0;
    color: var(--sc-page-text-secondary);
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-line;
    overflow-wrap: anywhere;
}

@media (max-width: 700px) {
    .info {
        flex-direction: column;
    }

    .poster {
        flex: none;
        width: 100%;
    }

    .info-content {
        width: 100%;
    }
}

.tasks li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 6px 0;
    border-bottom: 1px solid var(--sc-page-border-soft);
}

.task-name {
    flex: 1;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.tasks .done {
    color: var(--sc-page-muted);
    text-decoration: line-through;
}

.task-form {
    display: flex;
    gap: 8px;
    margin-bottom: 10px;
}

.partners {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 12px;
}

.partners li {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
    padding: 12px;
    border: 1px solid var(--sc-page-border-soft);
    border-radius: 10px;
    font-size: 13px;
    overflow-wrap: anywhere;
}

.partners img,
.logo-preview {
    width: 100%;
    height: 90px;
    object-fit: contain;
}

.partners .row-actions {
    margin-top: auto;
}

.modal-form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.notes-input {
    height: auto;
    min-height: 80px;
    padding-top: 10px;
    resize: vertical;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.capacity {
    padding: 14px 16px;
    border-bottom: 1px solid var(--sc-page-border-soft);
    font-size: 13px;
}

.capacity-text {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
}

.capacity .muted {
    margin: 6px 0 0;
}

.list-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 16px;
}

.list-filters .admin-form-input {
    flex: 1 1 200px;
    max-width: 340px;
    height: 36px;
}

.folio {
    font-weight: 700;
    white-space: nowrap;
}

.contact {
    display: block;
}

.status {
    border: 0;
    cursor: pointer;
}

.notes {
    min-width: 180px;
    max-width: 320px;
    white-space: pre-line;
    overflow-wrap: anywhere;
}
</style>
