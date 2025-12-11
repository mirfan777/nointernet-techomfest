<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import MapComponents from '@/components/MapComponents.vue';
import type { BreadcrumbItem } from '@/types';
import L from 'leaflet';
import { Icon } from 'leaflet';

// Fix Leaflet icon issue
delete (Icon.Default.prototype as any)._getIconUrl;
Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon-2x.png',
    iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon.png',
    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
});

interface Point {
    id: string;
    Title: string;
    Description: string;
    category?: string;
    longitude: number;
    latitude: number;
    image?: string;
    is_completed?: boolean;
    is_hidden?: boolean;
    hidden?: boolean;
    created_at: string;
    start_time?: string;
    end_time?: string;
    Condition?: number;
}

interface Props {
    donationPoints: Point[];
    eventPoints: Point[];
    swapPoints: Point[];
    userRole: 'user' | 'institution' | 'admin';
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Point Map', href: '/point-map' },
];

const map = ref<L.Map | null>(null);
const markers = ref<L.Marker[]>([]);
const selectedPoint = ref<Point | null>(null);
const selectedPointType = ref<'donation' | 'event' | 'swap'>('donation');
const donationPoints = ref<Point[]>(props.donationPoints ?? []);
const eventPoints = ref<Point[]>(props.eventPoints ?? []);
const swapPoints = ref<Point[]>(props.swapPoints ?? []);
const userLocation = ref<{ lat: number, lng: number } | null>(null);
const userMarker = ref<L.Marker | null>(null);
const isLoadingLocation = ref(false);
const showCreateModal = ref(false);

// Form data using Inertia form helper
const form = useForm({
    point_type: 'event' as 'donation' | 'event' | 'swap',
    title: '',
    description: '',
    longitude: 106.8456,
    latitude: -6.2088,
    category: '',
    start_time: '',
    end_time: '',
    condition: 1,
    image: null as File | null,
});
const imagePreview = ref<string | null>(null);

// Condition options
const conditionOptions = [
    { value: 1, label: 'Baru', color: 'text-green-600' },
    { value: 2, label: 'Bagus', color: 'text-blue-600' },
    { value: 3, label: 'Bekas', color: 'text-yellow-600' },
    { value: 4, label: 'Perlu Diperbaiki', color: 'text-orange-600' },
    { value: 5, label: 'Rusak', color: 'text-red-600' },
];

const getConditionLabel = (condition: number) => {
    return conditionOptions.find(opt => opt.value === condition)?.label || 'Unknown';
};

// Update currentPoints computed
const currentPoints = computed(() => {
    if (selectedPointType.value === 'donation') return donationPoints.value;
    if (selectedPointType.value === 'event') return eventPoints.value;
    return swapPoints.value;
});

const canCreateDonation = computed(() => props.userRole === 'institution');
const canViewDonation = computed(() => props.userRole === 'institution' || props.userRole === 'admin');

onMounted(() => {
    if (!canViewDonation.value && selectedPointType.value === 'donation') {
        selectedPointType.value = 'event';
    }
    // Initialize main map
    map.value = L.map('map').setView([-6.2088, 106.8456], 12);

    // Add tile layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map.value);

    // Add markers
    addMarkers();

    // Request user location
    requestUserLocation();
});

const addMarkers = () => {
    if (!map.value) return;

    // Clear existing markers
    markers.value.forEach(marker => marker.remove());
    markers.value = [];

    const points = currentPoints.value;

    // Create custom icons
    const donationIcon = L.icon({
        iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNSIgaGVpZ2h0PSI0MSIgdmlld0JveD0iMCAwIDI1IDQxIj48cGF0aCBmaWxsPSIjRkY2QjZCIiBkPSJNMTIuNSAwQzUuNiAwIDAgNS42IDAgMTIuNWMwIDkuNCAxMi41IDI4LjUgMTIuNSAyOC41UzI1IDIxLjkgMjUgMTIuNUMyNSA1LjYgMTkuNCAwIDEyLjUgMHptMCAxN2MtMi41IDAtNC41LTItNC41LTQuNXMyLTQuNSA0LjUtNC41IDQuNSAyIDQuNSA0LjUtMiA0LjUtNC41IDQuNXoiLz48L3N2Zz4=',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
    });

    const eventIcon = L.icon({
        iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNSIgaGVpZ2h0PSI0MSIgdmlld0JveD0iMCAwIDI1IDQxIj48cGF0aCBmaWxsPSIjNEFBRUZGIiBkPSJNMTIuNSAwQzUuNiAwIDAgNS42IDAgMTIuNWMwIDkuNCAxMi41IDI4LjUgMTIuNSAyOC41UzI1IDIxLjkgMjUgMTIuNUMyNSA1LjYgMTkuNCAwIDEyLjUgMHptMCAxN2MtMi41IDAtNC41LTItNC41LTQuNXMyLTQuNSA0LjUtNC41IDQuNSAyIDQuNSA0LjUtMiA0LjUtNC41IDQuNXoiLz48L3N2Zz4=',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
    });

    const swapIcon = L.icon({
        iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNSIgaGVpZ2h0PSI0MSIgdmlld0JveD0iMCAwIDI1IDQxIj48cGF0aCBmaWxsPSIjQTg1NUY3IiBkPSJNMTIuNSAwQzUuNiAwIDAgNS42IDAgMTIuNWMwIDkuNCAxMi41IDI4LjUgMTIuNSAyOC41UzI1IDIxLjkgMjUgMTIuNUMyNSA1LjYgMTkuNCAwIDEyLjUgMHptMCAxN2MtMi41IDAtNC41LTItNC41LTQuNXMyLTQuNSA0LjUtNC41IDQuNSAyIDQuNSA0LjUtMiA0LjUtNC41IDQuNXoiLz48L3N2Zz4=',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
    });

    points.forEach(point => {
        let icon = donationIcon;
        if (selectedPointType.value === 'event') icon = eventIcon;
        if (selectedPointType.value === 'swap') icon = swapIcon;

        const popupContent = `
            <div class="p-2">
                <h3 class="font-bold text-lg text-gray-900">${point.Title}</h3>
                <p class="text-sm text-gray-600 mt-1">${point.Description}</p>
                ${point.category ? `<p class="text-xs text-blue-600 mt-1">${point.category}</p>` : ''}
                ${point.Condition ? `<p class="text-xs text-purple-600 mt-1">${getConditionLabel(point.Condition)}</p>` : ''}
                ${point.start_time ? `<p class="text-xs text-gray-500 mt-1">🕐 ${new Date(point.start_time).toLocaleDateString()}</p>` : ''}
            </div>
        `;

        const marker = L.marker([point.latitude, point.longitude], { icon })
            .addTo(map.value!)
            .bindPopup(popupContent)
            .on('click', () => {
                selectedPoint.value = point;
            });

        markers.value.push(marker);
    });
};

const requestUserLocation = () => {
    if (!navigator.geolocation) return;

    isLoadingLocation.value = true;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const { latitude, longitude } = position.coords;

            userLocation.value = { lat: latitude, lng: longitude };

            if (map.value) {
                if (userMarker.value) {
                    userMarker.value.remove();
                }

                const userIcon = L.icon({
                    iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIzMiIgaGVpZ2h0PSIzMiIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSIjNDA5NkZGIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSI4IiBmaWxsPSIjNDA5NkZGIi8+PGNpcmNsZSBjeD0iMTIiIGN5PSIxMiIgcj0iNCIgZmlsbD0id2hpdGUiLz48L3N2Zz4=',
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                });

                userMarker.value = L.marker([latitude, longitude], { icon: userIcon })
                    .addTo(map.value)
                    .bindPopup('<div class="p-2 font-semibold text-blue-600">📍 Lokasi Anda</div>');

                map.value.flyTo([latitude, longitude], 14);
            }

            isLoadingLocation.value = false;
        },
        () => {
            isLoadingLocation.value = false;
        }
    );
};

const openCreateModal = () => {
    showCreateModal.value = true;
    form.reset();
    form.clearErrors();

    form.point_type = canCreateDonation.value ? 'donation' : 'event';
    form.longitude = userLocation.value?.lng || 106.8456;
    form.latitude = userLocation.value?.lat || -6.2088;
};


const closeModal = () => {
    showCreateModal.value = false;
    form.reset();
    form.clearErrors();
    imagePreview.value = null; // Clear preview
};

const handleImageUpload = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        form.image = target.files[0];

        // Create preview URL
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.value = e.target?.result as string;
        };
        reader.readAsDataURL(target.files[0]);
    }
};

const submitForm = () => {
    if (form.point_type === 'donation' && !canCreateDonation.value) {
        alert('Hanya institution yang dapat membuat donation point');
        return;
    }

    form.post('/point-map/create', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            closeModal();
            donationPoints.value = props.donationPoints;
            eventPoints.value = props.eventPoints;
            swapPoints.value = props.swapPoints;
            addMarkers();
        },
        onError: (errors) => {
            console.error('Validation errors:', errors);
        },
    });
};

const flyToPoint = (point: Point) => {
    if (map.value) {
        map.value.flyTo([point.latitude, point.longitude], 16);
        selectedPoint.value = point;

        const marker = markers.value.find(m => {
            const latLng = m.getLatLng();
            return latLng.lat === point.latitude && latLng.lng === point.longitude;
        });
        marker?.openPopup();
    }
};

const changePointType = (type: 'donation' | 'event' | 'swap') => {
    selectedPointType.value = type;
    addMarkers();
};
</script>

<template>

    <Head title="Point Map" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <!-- Flash Messages -->
            <div v-if="$page.props.flash?.success"
                class="rounded-lg bg-green-50 p-4 text-green-800 dark:bg-green-900 dark:text-green-200">
                {{ $page.props.flash.success }}
            </div>
            <div v-if="$page.props.flash?.error"
                class="rounded-lg bg-red-50 p-4 text-red-800 dark:bg-red-900 dark:text-red-200">
                {{ $page.props.flash.error }}
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4" :class="canViewDonation ? 'grid-cols-2 lg:grid-cols-4' : 'grid-cols-2 lg:grid-cols-3'">
                <!-- Donation Card - Only for institution/admin -->
                <div v-if="canViewDonation" class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Donation</p>
                            <p class="text-3xl font-bold text-red-600">{{ donationPoints.length }}</p>
                        </div>
                        <div class="rounded-full bg-red-100 p-3 dark:bg-red-900">
                            <svg class="h-8 w-8 text-red-600 dark:text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                        </div>
                    </div>
                </div>
                
                <!-- Event Card -->
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Event</p>
                            <p class="text-3xl font-bold text-blue-600">{{ eventPoints.length }}</p>
                        </div>
                        <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900">
                            <svg class="h-8 w-8 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Swap Card -->
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Swap</p>
                            <p class="text-3xl font-bold text-purple-600">{{ swapPoints.length }}</p>
                        </div>
                        <div class="rounded-full bg-purple-100 p-3 dark:bg-purple-900">
                            <svg class="h-8 w-8 text-purple-600 dark:text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                        </div>
                    </div>
                </div>
                
                <!-- Add Point Button -->
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800">
                    <button
                        @click="openCreateModal"
                        class="flex h-full w-full items-center justify-center gap-2 rounded-lg bg-green-500 p-4 text-white transition-all hover:bg-green-600 hover:shadow-md"
                    >
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span class="font-semibold">Tambah Point</span>
                    </button>
                </div>
            </div>

            <!-- Main Content -->
            <div class="flex flex-col lg:flex-row gap-4 flex-1">
                <!-- Sidebar -->
                <div class="w-full lg:w-80 xl:w-96 rounded-xl border border-sidebar-border/70 bg-white shadow-sm dark:border-sidebar-border dark:bg-gray-800 flex flex-col">
                    <div class="flex border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 rounded-t-xl">
                        <!-- Donation Tab - Only for institution/admin -->
                        <button
                            v-if="canViewDonation"
                            @click="changePointType('donation')"
                            :class="[
                                'flex-1 px-4 py-3 text-sm font-semibold transition-all',
                                selectedPointType === 'donation' 
                                    ? 'bg-white dark:bg-gray-800 text-red-600 border-b-2 border-red-500' 
                                    : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800'
                            ]"
                        >
                            Donasi
                        </button>
                        <!-- Event Tab -->
                        <button
                            @click="changePointType('event')"
                            :class="[
                                'flex-1 px-4 py-3 text-sm font-semibold transition-all',
                                selectedPointType === 'event' 
                                    ? 'bg-white dark:bg-gray-800 text-blue-600 border-b-2 border-blue-500' 
                                    : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800'
                            ]"
                        >
                            Event
                        </button>
                        <!-- Swap Tab -->
                        <button
                            @click="changePointType('swap')"
                            :class="[
                                'flex-1 px-4 py-3 text-sm font-semibold transition-all',
                                selectedPointType === 'swap' 
                                    ? 'bg-white dark:bg-gray-800 text-purple-600 border-b-2 border-purple-500' 
                                    : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800'
                            ]"
                        >
                            Tukar
                        </button>
                    </div>

                    <!-- ...existing points list code... -->
                    <div class="flex-1 overflow-y-auto p-4">
                        <div v-if="currentPoints.length === 0" class="flex flex-col items-center justify-center h-full text-center py-12">
                            <svg class="h-16 w-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="text-gray-500 dark:text-gray-400">Belum ada point</p>
                            <p class="text-sm text-gray-400 mt-2">Klik tombol "Tambah Point" untuk membuat point baru</p>
                        </div>
                        <div v-else class="space-y-3">
                            <div
                                v-for="point in currentPoints"
                                :key="point.id"
                                @click="flyToPoint(point)"
                                class="group cursor-pointer rounded-lg border border-gray-200 p-4 transition-all hover:shadow-md hover:border-green-300 dark:border-gray-700 dark:hover:border-green-600"
                                :class="{ 'ring-2 ring-green-500 shadow-md': selectedPoint?.id === point.id }"
                            >
                                <div class="flex items-start justify-between">
                                    <h3 class="font-semibold text-gray-900 dark:text-white group-hover:text-green-600">{{ point.Title }}</h3>
                                    <svg class="h-5 w-5 text-gray-400 group-hover:text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </div>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400 line-clamp-2">{{ point.Description }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span v-if="point.category" class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        {{ point.category }}
                                    </span>
                                    <span v-if="point.Condition" class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                        {{ getConditionLabel(point.Condition) }}
                                    </span>
                                </div>
                                <div v-if="point.start_time" class="mt-2 flex items-center text-xs text-gray-500 dark:text-gray-400">
                                    <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ new Date(point.start_time).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Map -->
                 <div class="relative flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 shadow-sm" style="min-height: 500px;">
                    <div id="map" class="h-full w-full"></div>
                    <button
                        @click="requestUserLocation"
                        :disabled="isLoadingLocation"
                        class="absolute right-4 top-4 z-[1000] rounded-lg bg-white p-3 shadow-lg transition-all hover:bg-gray-50 hover:shadow-xl disabled:opacity-50 dark:bg-gray-800"
                        title="Lokasi Saya"
                    >
                        <svg v-if="!isLoadingLocation" class="h-6 w-6 text-gray-700 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg v-else class="h-6 w-6 text-gray-700 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <Transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0"
            enter-to-class="opacity-100" leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showCreateModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overflow-y-auto"
                @click.self="closeModal">
                <div class="w-full max-w-6xl my-8 rounded-xl bg-white shadow-2xl dark:bg-gray-800">
                    <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Tambah Point Baru</h2>
                        <button @click="closeModal" type="button"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-6">
                        <!-- Form Column -->
                        <div class="space-y-4 max-h-[70vh] overflow-y-auto pr-4">
                            <form @submit.prevent="submitForm" class="space-y-4">
                                <!-- Point Type -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tipe
                                        Point</label>
                                    <select v-model="form.point_type"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option v-if="canCreateDonation" value="donation">Donasi</option>
                                        <option value="event">Event</option>
                                        <option value="swap">Tukar Barang</option>
                                    </select>
                                </div>

                                <!-- Title -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Judul <span class="text-red-500">*</span>
                                    </label>
                                    <input v-model="form.title" type="text" required
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                        :placeholder="form.point_type === 'swap' ? 'Contoh: Laptop Asus ROG' : 'Masukkan judul'" />
                                    <div v-if="form.errors.title" class="mt-1 text-sm text-red-600">{{ form.errors.title
                                        }}</div>
                                </div>

                                <!-- Description -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Deskripsi <span class="text-red-500">*</span>
                                    </label>
                                    <textarea v-model="form.description" required rows="3"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                        :placeholder="form.point_type === 'swap' ? 'Jelaskan detail barang...' : 'Deskripsikan point'"></textarea>
                                    <div v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{
                                        form.errors.description }}</div>
                                </div>

                                <!-- Condition (swap only) -->
                                <div v-if="form.point_type === 'swap'">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Kondisi Barang <span class="text-red-500">*</span>
                                    </label>
                                    <select v-model.number="form.condition" required
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option v-for="opt in conditionOptions" :key="opt.value" :value="opt.value">{{
                                            opt.label }}</option>
                                    </select>
                                </div>

                                <!-- Category -->
                                <div v-if="form.point_type === 'event' || form.point_type === 'swap'">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Kategori <span class="text-red-500">*</span>
                                    </label>
                                    <select v-model="form.category"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="" disabled>Pilih kategori</option>
                                        <template v-if="form.point_type === 'event'">
                                            <option value="charity">Charity</option>
                                            <option value="workshop">Workshop</option>
                                            <option value="seminar">Seminar</option>
                                        </template>
                                        <template v-else>
                                            <option value="elektronik">Elektronik</option>
                                            <option value="furniture">Furniture</option>
                                            <option value="pakaian">Pakaian</option>
                                            <option value="buku">Buku</option>
                                        </template>
                                        <option value="other">Lainnya</option>
                                    </select>
                                    <input v-if="form.category === 'other'" v-model="form.category" type="text" required
                                        placeholder="Kategori lainnya"
                                        class="mt-2 w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>

                                <!-- Date Range (event only) -->
                                <div v-if="form.point_type === 'event'" class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mulai
                                            <span class="text-red-500">*</span></label>
                                        <input v-model="form.start_time" type="datetime-local" required
                                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                    </div>
                                    <div>
                                        <label
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Selesai
                                            <span class="text-red-500">*</span></label>
                                        <input v-model="form.end_time" type="datetime-local" required
                                            class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                    </div>
                                </div>

                                <!-- Image -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                        Gambar {{ form.point_type === 'swap' ? '(wajib)' : '(opsional)' }}
                                        <span v-if="form.point_type === 'swap'" class="text-red-500">*</span>
                                    </label>
                                    <input @change="handleImageUpload" type="file" accept="image/*"
                                        :required="form.point_type === 'swap'"
                                        class="w-full rounded-lg border border-gray-300 px-4 py-2 file:mr-4 file:rounded-md file:border-0 file:bg-green-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-green-700 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />

                                    <!-- Image Preview -->
                                    <div v-if="imagePreview" class="mt-3 relative">
                                        <img :src="imagePreview" alt="Preview"
                                            class="w-full h-48 object-cover rounded-lg border border-gray-300 dark:border-gray-600" />
                                        <button @click="imagePreview = null; form.image = null" type="button"
                                            class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-1.5 hover:bg-red-600 transition-colors shadow-lg"
                                            title="Hapus gambar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Buttons -->
                                <div
                                    class="flex justify-end gap-2 pt-4 border-t sticky bottom-0 bg-white dark:bg-gray-800 mt-1-4">
                                    <button @click="closeModal" type="button"
                                        class="rounded-lg border border-gray-300 px-6 py-2 font-medium"
                                        :disabled="form.processing">Batal</button>
                                    <button type="submit"
                                        class="rounded-lg bg-green-500 px-6 py-2 font-medium text-white hover:bg-green-600 disabled:opacity-50"
                                        :disabled="form.processing">
                                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Map Component Column -->
                        <MapComponents v-model:latitude="form.latitude" v-model:longitude="form.longitude"
                            :draggable="true" :show-search="true" height="600px" />
                    </div>
                </div>
            </div>
        </Transition>
    </AppLayout>
</template>

<style scoped>
#map {
    z-index: 0;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>