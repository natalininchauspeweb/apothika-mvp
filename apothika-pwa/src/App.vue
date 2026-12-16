<script setup>
import { computed, onMounted, provide, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  Gift,
  Home,
  LayoutDashboard,
  LogOut,
  Palette,
  QrCode,
  Sparkles,
  Ticket,
  User,
} from 'lucide-vue-next';
import { logout, syncAuthSession } from './services/auth';
import { useAuth } from './composables/useAuth';
import { useTheme } from './composables/useTheme';
import { globalFeedbackKey } from './symbols/inject';
import NotificationBox from './components/NotificationBox.vue';

const router = useRouter();
const route = useRoute();
const { loggedUser } = useAuth();
const { pharmacyBranding, loadPublicBranding, applyPatientTheme, applyPharmacyB2BTheme } = useTheme();

const PATIENT_NAV_ITEMS = [
  { name: 'patient.home', label: 'Inicio', icon: Home },
  { name: 'patient.trivias', label: 'Trivias', icon: Sparkles },
  { name: 'patient.rewards', label: 'Beneficios', icon: Gift },
  { name: 'patient.coupons', label: 'Cupones', icon: Ticket },
];

const PHARMACY_NAV_ITEMS = [
  { name: 'pharmacy.dashboard', label: 'Resumen', icon: LayoutDashboard },
  { name: 'pharmacy.counter', label: 'Mostrador', icon: QrCode },
  { name: 'pharmacy.rewards', label: 'Beneficios', icon: Gift },
  { name: 'pharmacy.branding', label: 'Marca', icon: Palette },
];

const activeNavItems = computed(() =>
  loggedUser.value.role === 'pharmacy' ? PHARMACY_NAV_ITEMS : PATIENT_NAV_ITEMS
);

const feedback = ref({
  message: null,
  type: 'info',
  closable: true,
});

let feedbackTimer = null;

function clearFeedback() {
  if (feedbackTimer) {
    clearTimeout(feedbackTimer);
    feedbackTimer = null;
  }
  feedback.value.message = null;
}

function showFeedback({ message, type = 'info', closable = true, duration = 5000 }) {
  clearFeedback();
  feedback.value = { message, type, closable };

  if (duration > 0) {
    feedbackTimer = setTimeout(() => {
      feedback.value.message = null;
    }, duration);
  }
}

provide(globalFeedbackKey, {
  show: showFeedback,
  clear: clearFeedback,
});

async function handleLogout() {
  await logout();
  showFeedback({
    type: 'info',
    message: 'Cerraste sesión correctamente.',
  });
  await router.push({ name: 'login' });
}

onMounted(async () => {
  await loadPublicBranding();

  const freshUser = await syncAuthSession();

  if (!freshUser && route.meta.requiresAuth) {
    await router.push({ name: 'login' });
    return;
  }

  const isB2B =
    route.meta.theme === 'b2b' ||
    (route.meta.theme === 'auto' && freshUser?.role === 'pharmacy');

  const metaTheme = document.querySelector('meta[name="theme-color"]');

  if (isB2B) {
    applyPharmacyB2BTheme(freshUser?.pharmacy || null);
    document.title = route.meta.title ? `${route.meta.title} — APOTHIKA` : 'APOTHIKA';
    if (metaTheme) {
      metaTheme.setAttribute('content', '#165A4B');
    }
  } else {
    applyPatientTheme(freshUser?.pharmacy || null);
    const brandName = freshUser?.pharmacy?.name || pharmacyBranding.value.name || 'APOTHIKA';
    document.title = route.meta.title ? `${route.meta.title} — ${brandName}` : brandName;

    const b2cColor =
      freshUser?.pharmacy?.primary_color ||
      pharmacyBranding.value?.primary_color ||
      pharmacyBranding.value?.primaryColor;

    if (metaTheme && b2cColor) {
      metaTheme.setAttribute('content', b2cColor);
    }
  }
});
</script>

<template>
  <div
    class="min-h-dvh flex flex-col bg-brand-surface text-brand-text transition-colors duration-200"
    :class="loggedUser.id ? 'pb-20 md:pb-8' : 'pb-8'"
  >
    <!-- Encabezado superior -->
    <header
      v-if="loggedUser.id"
      class="sticky top-0 z-30 border-b-2 border-black/10"
      :class="loggedUser.role === 'pharmacy' ? 'bg-apothika-emerald text-white' : 'bg-brand-primary text-white'"
    >
      <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
        <RouterLink
          :to="loggedUser.role === 'pharmacy' ? { name: 'pharmacy.dashboard' } : { name: 'patient.home' }"
          class="inline-flex items-center gap-2.5 font-heading font-extrabold text-lg tracking-tight shrink-0"
        >
          <!-- Isotipo oficial de APOTHIKA en panel B2B -->
          <img
            v-if="loggedUser.role === 'pharmacy'"
            src="/icons/icon-192.png"
            alt="Isotipo de APOTHIKA"
            width="32"
            height="32"
            class="w-8 h-8 object-contain shrink-0"
          />

          <!-- Logo dinámico White-Label en vista Cliente (B2C) -->
          <span
            v-else-if="pharmacyBranding.logo_url"
            class="h-9 px-1.5 py-1 rounded-xl bg-white inline-flex items-center justify-center shrink-0 shadow-xs"
          >
            <img
              :src="pharmacyBranding.logo_url"
              :alt="`Logo de ${pharmacyBranding.name}`"
              class="h-full w-auto max-w-24 object-contain"
            />
          </span>

          <!-- Respaldo accesible si la farmacia aún no cargó logo -->
          <span
            v-else
            class="w-8 h-8 rounded-xl bg-brand-secondary text-white inline-flex items-center justify-center shrink-0"
          >
            <User class="w-4 h-4" aria-hidden="true" />
          </span>

          <span>
            {{ loggedUser.role === 'pharmacy' ? 'APOTHIKA' : pharmacyBranding.name }}
          </span>
        </RouterLink>

        <!-- Navegación de escritorio (B2C y B2B) -->
        <nav
          aria-label="Navegación principal"
          class="hidden md:block"
        >
          <ul class="flex items-center gap-1">
            <li v-for="item in activeNavItems" :key="item.name">
              <RouterLink
                :to="{ name: item.name }"
                :aria-current="route.name === item.name ? 'page' : undefined"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition"
                :class="
                  route.name === item.name
                    ? loggedUser.role === 'pharmacy'
                      ? 'bg-apothika-mint text-apothika-emerald'
                      : 'bg-brand-secondary text-white'
                    : 'text-white/80 hover:bg-white/10 hover:text-white'
                "
              >
                <component :is="item.icon" class="w-4 h-4" aria-hidden="true" />
                <span>{{ item.label }}</span>
              </RouterLink>
            </li>
          </ul>
        </nav>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
          <!-- Acceso a Mi Perfil para Clientes (B2C) -->
          <RouterLink
            v-if="loggedUser.role === 'patient'"
            :to="{ name: 'patient.profile' }"
            :aria-current="route.name === 'patient.profile' ? 'page' : undefined"
            aria-label="Mi perfil"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-bold transition"
            :class="
              route.name === 'patient.profile'
                ? 'bg-brand-secondary text-white'
                : 'bg-white/10 hover:bg-white/20 text-white/90'
            "
          >
            <User class="w-4 h-4 shrink-0" aria-hidden="true" />
            <span class="hidden sm:inline max-w-28 truncate">{{ loggedUser.name }}</span>
          </RouterLink>

          <span v-else class="hidden sm:inline text-xs font-medium text-white/85">
            {{ loggedUser.name }}
          </span>

          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition cursor-pointer"
            @click="handleLogout"
          >
            <LogOut class="w-4 h-4" aria-hidden="true" />
            <span>Salir</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Notificación global flotante (siempre visible sin importar el scroll) -->
    <div
      v-if="feedback.message"
      class="fixed inset-x-0 z-40 px-4 pointer-events-none"
      :class="loggedUser.id ? 'top-20' : 'top-4'"
    >
      <div class="max-w-3xl mx-auto pointer-events-auto shadow-lg rounded-2xl bg-white">
        <NotificationBox :content="feedback" @close="clearFeedback" />
      </div>
    </div>

    <!-- Vista activa -->
    <RouterView />

    <!-- Barra de navegación inferior móvil (B2C y B2B) -->
    <nav
      v-if="loggedUser.id"
      aria-label="Navegación móvil"
      class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t-2 border-gray-200 px-2 py-1.5"
    >
      <ul class="grid grid-cols-4 gap-1 max-w-md mx-auto">
        <li v-for="item in activeNavItems" :key="item.name">
          <RouterLink
            :to="{ name: item.name }"
            :aria-current="route.name === item.name ? 'page' : undefined"
            class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-xl text-[11px] font-bold transition"
            :class="
              route.name === item.name
                ? loggedUser.role === 'pharmacy'
                  ? 'text-apothika-emerald bg-apothika-mint/20'
                  : 'text-brand-secondary bg-brand-secondary/10'
                : 'text-brand-muted hover:text-brand-primary'
            "
          >
            <component :is="item.icon" class="w-5 h-5" aria-hidden="true" />
            <span>{{ item.label }}</span>
          </RouterLink>
        </li>
      </ul>
    </nav>
  </div>
</template>