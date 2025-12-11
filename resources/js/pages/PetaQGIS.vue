<script setup lang="ts">
import { onMounted, ref, computed } from 'vue';
import L from 'leaflet';
import { Icon } from 'leaflet';
import axios from 'axios';

// Fix Leaflet icon issue
delete (Icon.Default.prototype as any)._getIconUrl;
Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon-2x.png',
    iconUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon.png',
    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
});

interface SwapItem {
    id: string;
    title: string;
    description: string;
    category: string;
    location: {
        lat: number;
        lng: number;
        address: string;
    };
    image?: string;
    user: {
        name: string;
        avatar?: string;
    };
    created_at: string;
    distance_km?: number;
}

// Props dari backend
const props = defineProps<{
    swapItems: SwapItem[]
}>();

const map = ref<L.Map | null>(null);
const markers = ref<L.Marker[]>([]);
const selectedItem = ref<SwapItem | null>(null);
const searchQuery = ref('');
const selectedCategory = ref('all');
const swapItems = ref<SwapItem[]>(props.swapItems);
const userLocation = ref<{lat: number, lng: number} | null>(null);
const userMarker = ref<L.Marker | null>(null);
const isLoadingLocation = ref(false);
const locationError = ref('');
const showNearbyOnly = ref(false);
const radiusKm = ref(10);

const categories = ['all', 'Olahraga', 'Edukasi', 'Furniture', 'Elektronik', 'Pakaian'];

const filteredItems = computed(() => {
    let items = swapItems.value;
    
    // Filter by search
    if (searchQuery.value) {
        items = items.filter(item => 
            item.title.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            item.description.toLowerCase().includes(searchQuery.value.toLowerCase())
        );
    }
    
    // Filter by category
    if (selectedCategory.value !== 'all') {
        items = items.filter(item => item.category === selectedCategory.value);
    }
    
    // Filter by nearby
    if (showNearbyOnly.value && userLocation.value) {
        items = items.filter(item => item.distance_km && item.distance_km <= radiusKm.value);
        items = items.sort((a, b) => (a.distance_km || 0) - (b.distance_km || 0));
    }
    
    return items;
});

onMounted(() => {
    // Initialize map
    map.value = L.map('map').setView([-6.2088, 106.8456], 12);

    // Add tile layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map.value);

    // Add markers
    addMarkers();
});

const addMarkers = () => {
    if (!map.value) return;

    // Clear existing markers (except user marker)
    markers.value.forEach(marker => marker.remove());
    markers.value = [];

    // Add new markers
    filteredItems.value.forEach(item => {
        const popupContent = `
            <div class="p-2">
                <h3 class="font-bold text-lg">${item.title}</h3>
                <p class="text-sm text-gray-600">${item.category}</p>
                <p class="text-xs text-gray-500 mt-1">${item.location.address}</p>
                ${item.distance_km ? `<p class="text-xs text-green-600 mt-1 font-semibold">📍 ${item.distance_km} km dari Anda</p>` : ''}
            </div>
        `;

        const marker = L.marker([item.location.lat, item.location.lng])
            .addTo(map.value!)
            .bindPopup(popupContent)
            .on('click', () => {
                selectedItem.value = item;
            });

        markers.value.push(marker);
    });
};

const requestUserLocation = async () => {
    if (!navigator.geolocation) {
        locationError.value = 'Geolocation tidak didukung oleh browser Anda';
        return;
    }

    isLoadingLocation.value = true;
    locationError.value = '';

    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const { latitude, longitude } = position.coords;
            
            userLocation.value = {
                lat: latitude,
                lng: longitude
            };

            // Add user marker
            if (map.value) {
                if (userMarker.value) {
                    userMarker.value.remove();
                }

                const userIcon = L.icon({
                    iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIzMiIgaGVpZ2h0PSIzMiIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSIjMzB4OEZGIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSI4IiBmaWxsPSIjNDA5NkZGIi8+PGNpcmNsZSBjeD0iMTIiIGN5PSIxMiIgcj0iNCIgZmlsbD0id2hpdGUiLz48L3N2Zz4=',
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                });

                userMarker.value = L.marker([latitude, longitude], { icon: userIcon })
                    .addTo(map.value)
                    .bindPopup('<div class="p-2 font-semibold text-blue-600">📍 Lokasi Anda</div>');

                // Fly to user location
                map.value.flyTo([latitude, longitude], 14);
            }

            // Fetch nearby items
            try {
                const response = await axios.get(route('peta.api.swap-items.nearby'), {
                    params: {
                        lat: latitude,
                        lng: longitude,
                        radius: radiusKm.value
                    }
                });

                swapItems.value = response.data.items;
                showNearbyOnly.value = true;
                addMarkers();
            } catch (error) {
                console.error('Error fetching nearby items:', error);
            }

            isLoadingLocation.value = false;
        },
        (error) => {
            isLoadingLocation.value = false;
            
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    locationError.value = 'Anda menolak permintaan akses lokasi';
                    break;
                case error.POSITION_UNAVAILABLE:
                    locationError.value = 'Informasi lokasi tidak tersedia';
                    break;
                case error.TIMEOUT:
                    locationError.value = 'Waktu permintaan lokasi habis';
                    break;
                default:
                    locationError.value = 'Terjadi kesalahan saat mendapatkan lokasi';
            }
        }
    );
};

const resetLocationFilter = () => {
    showNearbyOnly.value = false;
    swapItems.value = props.swapItems;
    addMarkers();
    
    if (userMarker.value) {
        userMarker.value.remove();
        userMarker.value = null;
    }
    
    userLocation.value = null;
};

const flyToLocation = (item: SwapItem) => {
    if (map.value) {
        map.value.flyTo([item.location.lat, item.location.lng], 16);
        selectedItem.value = item;
        
        const marker = markers.value.find(m => {
            const latLng = m.getLatLng();
            return latLng.lat === item.location.lat && latLng.lng === item.location.lng;
        });
        marker?.openPopup();
    }
};

const getCategoryColor = (category: string) => {
    const colors: Record<string, string> = {
        'Olahraga': 'bg-blue-100 text-blue-800',
        'Edukasi': 'bg-green-100 text-green-800',
        'Furniture': 'bg-yellow-100 text-yellow-800',
        'Elektronik': 'bg-purple-100 text-purple-800',
        'Pakaian': 'bg-pink-100 text-pink-800'
    };
    return colors[category] || 'bg-gray-100 text-gray-800';
};
</script>

<template>
    <div class="flex h-screen bg-gray-50">
        <!-- Sidebar -->
        <div class="w-96 bg-white shadow-lg overflow-hidden flex flex-col">
            <!-- Header -->
            <div class="p-4 border-b bg-gradient-to-r from-green-500 to-green-600">
                <h1 class="text-2xl font-bold text-white mb-2">Swap Items</h1>
                <p class="text-green-50 text-sm">Platform tukar barang berbasis lokasi</p>
            </div>

            <!-- Location Permission -->
            <div class="p-4 border-b bg-blue-50">
                <button
                    v-if="!userLocation"
                    @click="requestUserLocation"
                    :disabled="isLoadingLocation"
                    class="w-full bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg flex items-center justify-center space-x-2 transition-colors disabled:bg-blue-300"
                >
                    <svg v-if="!isLoadingLocation" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg v-else class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>{{ isLoadingLocation ? 'Mengakses Lokasi...' : 'Temukan Barang Terdekat' }}</span>
                </button>
                
                <div v-else class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-green-700 font-semibold flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            Lokasi Diaktifkan
                        </span>
                        <button
                            @click="resetLocationFilter"
                            class="text-red-600 hover:text-red-700 text-xs font-medium"
                        >
                            Reset
                        </button>
                    </div>
                    <div class="flex items-center space-x-2">
                        <label class="text-xs text-gray-600">Radius:</label>
                        <input
                            v-model.number="radiusKm"
                            type="range"
                            min="1"
                            max="50"
                            class="flex-1"
                        />
                        <span class="text-xs font-semibold text-gray-700">{{ radiusKm }} km</span>
                    </div>
                </div>

                <p v-if="locationError" class="text-red-600 text-xs mt-2">{{ locationError }}</p>
            </div>

            <!-- Search & Filter -->
            <div class="p-4 border-b space-y-3">
                <div class="relative">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari barang..."
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                    />
                    <svg class="absolute left-3 top-2.5 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                <select
                    v-model="selectedCategory"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                >
                    <option value="all">Semua Kategori</option>
                    <option v-for="cat in categories.filter(c => c !== 'all')" :key="cat" :value="cat">
                        {{ cat }}
                    </option>
                </select>
            </div>

            <!-- Items List -->
            <div class="flex-1 overflow-y-auto">
                <div class="p-4 space-y-3">
                    <div
                        v-for="item in filteredItems"
                        :key="item.id"
                        @click="flyToLocation(item)"
                        class="bg-white border border-gray-200 rounded-lg p-4 cursor-pointer hover:shadow-md transition-shadow duration-200"
                        :class="{ 'ring-2 ring-green-500': selectedItem?.id === item.id }"
                    >
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0">
                                <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                    <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-sm font-semibold text-gray-900 truncate">{{ item.title }}</h3>
                                <p class="text-xs text-gray-500 line-clamp-2 mt-1">{{ item.description }}</p>
                                <div class="flex items-center justify-between mt-2">
                                    <span :class="getCategoryColor(item.category)" class="text-xs px-2 py-1 rounded-full">
                                        {{ item.category }}
                                    </span>
                                    <span class="text-xs text-gray-400">{{ item.created_at }}</span>
                                </div>
                                <div class="flex items-center mt-2 text-xs text-gray-500">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    {{ item.location.address }}
                                </div>
                                <div v-if="item.distance_km" class="mt-1 text-xs font-semibold text-green-600">
                                    📍 {{ item.distance_km }} km dari Anda
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="filteredItems.length === 0" class="text-center py-8 text-gray-500">
                        <svg class="w-16 h-16 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <p>Tidak ada barang ditemukan</p>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="p-4 border-t bg-gray-50">
                <div class="grid grid-cols-2 gap-4 text-center">
                    <div>
                        <div class="text-2xl font-bold text-green-600">{{ filteredItems.length }}</div>
                        <div class="text-xs text-gray-500">{{ showNearbyOnly ? 'Terdekat' : 'Tersedia' }}</div>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-blue-600">{{ swapItems.length }}</div>
                        <div class="text-xs text-gray-500">Total Items</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Map -->
        <div class="flex-1 relative">
            <div id="map" class="w-full h-full"></div>
            
            <!-- Legend -->
            <div class="absolute bottom-4 left-4 bg-white rounded-lg shadow-lg p-4 z-[1000]">
                <h3 class="font-semibold text-sm mb-2">Legenda</h3>
                <div class="space-y-1 text-xs">
                    <div class="flex items-center">
                        <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                        <span>Lokasi Barang</span>
                    </div>
                    <div v-if="userLocation" class="flex items-center">
                        <div class="w-3 h-3 bg-blue-500 rounded-full mr-2"></div>
                        <span>Lokasi Anda</span>
                    </div>
                    <div class="text-gray-500 text-xs mt-2">
                        Klik marker untuk detail
                    </div>
                </div>
            </div>

            <!-- Current Location Button -->
            <button
                @click="requestUserLocation"
                :disabled="isLoadingLocation"
                class="absolute top-4 right-4 bg-white rounded-lg shadow-lg p-3 hover:bg-gray-50 z-[1000] disabled:opacity-50"
                title="Lokasi Saya"
            >
                <svg v-if="!isLoadingLocation" class="w-6 h-6 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg v-else class="animate-spin w-6 h-6 text-blue-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </button>
        </div>
    </div>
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