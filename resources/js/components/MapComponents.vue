<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import L from 'leaflet';

interface Props {
    latitude: number;
    longitude: number;
    height?: string;
    draggable?: boolean;
    showSearch?: boolean;
}

interface Emits {
    (e: 'update:latitude', value: number): void;
    (e: 'update:longitude', value: number): void;
    (e: 'update:address', value: string): void;
}

const props = withDefaults(defineProps<Props>(), {
    height: '450px',
    draggable: false,
    showSearch: false,
});

const emit = defineEmits<Emits>();

const mapContainer = ref<HTMLDivElement | null>(null);
const map = ref<L.Map | null>(null);
const marker = ref<L.Marker | null>(null);
const searchAddress = ref('');
const isSearching = ref(false);
const searchResults = ref<any[]>([]);

// Watch for coordinate changes from parent
watch(() => [props.latitude, props.longitude], ([newLat, newLng]) => {
    if (marker.value && map.value) {
        marker.value.setLatLng([newLat, newLng]);
        map.value.flyTo([newLat, newLng], 15);
    }
});

onMounted(() => {
    initMap();
});

const initMap = () => {
    if (!mapContainer.value) return;

    // Generate unique ID for map container
    const mapId = `map-${Math.random().toString(36).substr(2, 9)}`;
    mapContainer.value.id = mapId;

    map.value = L.map(mapId).setView([props.latitude, props.longitude], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map.value);

    // Create marker icon
    const markerIcon = L.icon({
        iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNSIgaGVpZ2h0PSI0MSIgdmlld0JveD0iMCAwIDI1IDQxIj48cGF0aCBmaWxsPSIjMTBCOTgxIiBkPSJNMTIuNSAwQzUuNiAwIDAgNS42IDAgMTIuNWMwIDkuNCAxMi41IDI4LjUgMTIuNSAyOC41UzI1IDIxLjkgMjUgMTIuNUMyNSA1LjYgMTkuNCAwIDEyLjUgMHptMCAxN2MtMi41IDAtNC41LTItNC41LTQuNXMyLTQuNSA0LjUtNC41IDQuNSAyIDQuNSA0LjUtMiA0LjUtNC41IDQuNXoiLz48L3N2Zz4=',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
    });

    marker.value = L.marker([props.latitude, props.longitude], { 
        icon: markerIcon,
        draggable: props.draggable 
    }).addTo(map.value);

    if (props.draggable) {
        // Update coordinates when marker is dragged
        marker.value.on('dragend', (e) => {
            const latLng = e.target.getLatLng();
            emit('update:latitude', latLng.lat);
            emit('update:longitude', latLng.lng);
            reverseGeocode(latLng.lat, latLng.lng);
        });

        // Click on map to move marker
        map.value.on('click', (e: L.LeafletMouseEvent) => {
            emit('update:latitude', e.latlng.lat);
            emit('update:longitude', e.latlng.lng);
            
            if (marker.value) {
                marker.value.setLatLng(e.latlng);
            }
            
            reverseGeocode(e.latlng.lat, e.latlng.lng);
        });

        // Initial reverse geocode
        reverseGeocode(props.latitude, props.longitude);
    }
};

const searchAddressFunc = async () => {
    if (!searchAddress.value.trim()) return;

    isSearching.value = true;
    searchResults.value = [];

    try {
        const response = await fetch(
            `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchAddress.value)}&countrycodes=id&limit=5`,
            {
                headers: {
                    'Accept': 'application/json',
                }
            }
        );

        const data = await response.json();
        searchResults.value = data;

    } catch (error) {
        console.error('Geocoding error:', error);
    } finally {
        isSearching.value = false;
    }
};

const selectAddress = (result: any) => {
    const lat = parseFloat(result.lat);
    const lng = parseFloat(result.lon);

    emit('update:latitude', lat);
    emit('update:longitude', lng);
    emit('update:address', result.display_name);
    
    searchAddress.value = result.display_name;
    searchResults.value = [];

    if (map.value && marker.value) {
        map.value.flyTo([lat, lng], 16);
        marker.value.setLatLng([lat, lng]);
    }
};

const reverseGeocode = async (lat: number, lng: number) => {
    try {
        const response = await fetch(
            `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`,
            {
                headers: {
                    'Accept': 'application/json',
                }
            }
        );

        const data = await response.json();
        if (data.display_name) {
            searchAddress.value = data.display_name;
            emit('update:address', data.display_name);
        }

    } catch (error) {
        console.error('Reverse geocoding error:', error);
    }
};

defineExpose({
    map,
    marker,
});
</script>

<template>
    <div class="space-y-4">
        <!-- Address Search -->
        <div v-if="showSearch">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                📍 Cari Lokasi
            </label>
            <div class="relative">
                <div class="flex gap-2">
                    <input 
                        v-model="searchAddress"
                        @keyup.enter="searchAddressFunc"
                        type="text" 
                        placeholder="Cari alamat atau tempat..."
                        class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-gray-900 focus:border-green-500 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    />
                    <button
                        @click="searchAddressFunc"
                        :disabled="isSearching || !searchAddress.trim()"
                        type="button"
                        class="rounded-lg bg-blue-500 px-4 py-2 text-white hover:bg-blue-600 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg v-if="isSearching" class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>
                </div>

                <!-- Search Results Dropdown -->
                <div v-if="searchResults.length > 0" class="absolute z-10 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    <button
                        v-for="(result, index) in searchResults"
                        :key="index"
                        @click="selectAddress(result)"
                        type="button"
                        class="w-full text-left px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-200 dark:border-gray-700 last:border-b-0"
                    >
                        <div class="flex items-start gap-2">
                            <svg class="h-5 w-5 text-blue-500 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ result.display_name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ result.type }}</p>
                            </div>
                        </div>
                    </button>
                </div>
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                💡 {{ draggable ? 'Klik/drag marker hijau di peta untuk memilih lokasi' : 'Lihat lokasi di peta' }}
            </p>
        </div>

        <!-- Interactive Map -->
        <div 
            class="border-2 border-dashed rounded-lg overflow-hidden"
            :class="draggable ? 'border-green-300 dark:border-green-700' : 'border-gray-300 dark:border-gray-700'"
            :style="{ height }"
        >
            <div ref="mapContainer" class="h-full w-full"></div>
        </div>
    </div>
</template>

<style scoped>
/* Ensure Leaflet styles work properly */
:deep(.leaflet-container) {
    z-index: 0;
}
</style>