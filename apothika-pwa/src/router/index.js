import { createRouter, createWebHistory } from 'vue-router';
import { getLoggedUserSnapshot } from '../services/auth';
import { useTheme } from '../composables/useTheme';

import LoginView from '../views/auth/LoginView.vue';
import RegisterView from '../views/auth/RegisterView.vue';
import PatientHomeView from '../views/patient/PatientHomeView.vue';
import PatientTriviasView from '../views/patient/PatientTriviasView.vue';
import PatientRewardsView from '../views/patient/PatientRewardsView.vue';
import PatientCouponsView from '../views/patient/PatientCouponsView.vue';
import PatientProfileView from '../views/patient/PatientProfileView.vue';
import PharmacyDashboardView from '../views/pharmacy/PharmacyDashboardView.vue';
import PharmacyCounterView from '../views/pharmacy/PharmacyCounterView.vue';
import PharmacyRewardsView from '../views/pharmacy/PharmacyRewardsView.vue';
import PharmacyBrandingView from '../views/pharmacy/PharmacyBrandingView.vue';
import PrivacyPolicyView from '../views/legal/PrivacyPolicyView.vue';
import ContactView from '../views/legal/ContactView.vue';

const routes = [
  {
    path: '/',
    name: 'root',
    redirect: () => {
      const user = getLoggedUserSnapshot();
      if (!user.id) return { name: 'login' };
      return user.role === 'pharmacy'
        ? { name: 'pharmacy.dashboard' }
        : { name: 'patient.home' };
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: {
      guestOnly: true,
      theme: 'b2c',
      title: 'Iniciar sesión',
    },
  },
  {
    path: '/registro',
    name: 'register',
    component: RegisterView,
    meta: {
      guestOnly: true,
      theme: 'b2c',
      title: 'Crear cuenta',
    },
  },
  {
    path: '/cliente',
    alias: '/paciente',
    name: 'patient.home',
    component: PatientHomeView,
    meta: {
      requiresAuth: true,
      role: 'patient',
      theme: 'b2c',
      title: 'Mi club',
    },
  },
  {
    path: '/cliente/trivias',
    alias: '/paciente/trivias',
    name: 'patient.trivias',
    component: PatientTriviasView,
    meta: {
      requiresAuth: true,
      role: 'patient',
      theme: 'b2c',
      title: 'Trivias de bienestar',
    },
  },
  {
    path: '/cliente/beneficios',
    alias: '/paciente/beneficios',
    name: 'patient.rewards',
    component: PatientRewardsView,
    meta: {
      requiresAuth: true,
      role: 'patient',
      theme: 'b2c',
      title: 'Catálogo de beneficios',
    },
  },
  {
    path: '/cliente/cupones',
    alias: '/paciente/cupones',
    name: 'patient.coupons',
    component: PatientCouponsView,
    meta: {
      requiresAuth: true,
      role: 'patient',
      theme: 'b2c',
      title: 'Mis cupones',
    },
  },
  {
    path: '/cliente/perfil',
    alias: '/paciente/perfil',
    name: 'patient.profile',
    component: PatientProfileView,
    meta: {
      requiresAuth: true,
      role: 'patient',
      theme: 'b2c',
      title: 'Mi perfil',
    },
  },
  {
    path: '/farmacia',
    name: 'pharmacy.dashboard',
    component: PharmacyDashboardView,
    meta: {
      requiresAuth: true,
      role: 'pharmacy',
      theme: 'b2b',
      title: 'Panel de farmacia',
    },
  },
  {
    path: '/farmacia/mostrador',
    name: 'pharmacy.counter',
    component: PharmacyCounterView,
    meta: {
      requiresAuth: true,
      role: 'pharmacy',
      theme: 'b2b',
      title: 'Mostrador',
    },
  },
  {
    path: '/farmacia/beneficios',
    name: 'pharmacy.rewards',
    component: PharmacyRewardsView,
    meta: {
      requiresAuth: true,
      role: 'pharmacy',
      theme: 'b2b',
      title: 'Beneficios',
    },
  },
  {
    path: '/farmacia/marca',
    name: 'pharmacy.branding',
    component: PharmacyBrandingView,
    meta: {
      requiresAuth: true,
      role: 'pharmacy',
      theme: 'b2b',
      title: 'Marca blanca',
    },
  },
  {
    path: '/privacidad',
    name: 'privacy',
    component: PrivacyPolicyView,
    meta: {
      theme: 'auto',
      title: 'Política de privacidad',
    },
  },
  {
    path: '/contacto',
    name: 'contact',
    component: ContactView,
    meta: {
      theme: 'b2b',
      title: 'Contacto',
    },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 };
  },
});

router.beforeEach((to) => {
  const user = getLoggedUserSnapshot();
  const isAuthenticated = Boolean(user.id);

  if (to.meta.requiresAuth && !isAuthenticated) {
    return { name: 'login' };
  }

  if (to.meta.guestOnly && isAuthenticated) {
    return user.role === 'pharmacy'
      ? { name: 'pharmacy.dashboard' }
      : { name: 'patient.home' };
  }

  if (to.meta.role && user.role !== to.meta.role) {
    return user.role === 'pharmacy'
      ? { name: 'pharmacy.dashboard' }
      : { name: 'patient.home' };
  }

  return true;
});

function syncPwaIdentity({ isB2B, themeColor }) {
  const targetManifest = isB2B
    ? '/manifest-farmacia.webmanifest'
    : '/manifest.webmanifest';

  const currentManifest = document.querySelector('link[rel="manifest"]');
  if (currentManifest && currentManifest.getAttribute('href') !== targetManifest) {
    // Reemplazar el nodo fuerza a Chrome a recargar el manifiesto activo al instante
    const nextManifest = document.createElement('link');
    nextManifest.rel = 'manifest';
    nextManifest.href = targetManifest;
    currentManifest.replaceWith(nextManifest);
  }

  const targetIcon = isB2B ? '/icons/icon-192-verde.png' : '/pwa-icon/192';

  const appleIcon = document.querySelector('link[rel="apple-touch-icon"]');
  if (appleIcon && appleIcon.getAttribute('href') !== targetIcon) {
    appleIcon.setAttribute('href', targetIcon);
  }

  const favicon = document.querySelector('link[rel="icon"]');
  if (favicon && favicon.getAttribute('href') !== targetIcon) {
    favicon.setAttribute('href', targetIcon);
  }

  const metaTheme = document.querySelector('meta[name="theme-color"]');
  if (metaTheme && themeColor) {
    metaTheme.setAttribute('content', themeColor);
  }
}

router.afterEach((to) => {
  const user = getLoggedUserSnapshot();
  const { applyPatientTheme, applyPharmacyB2BTheme, pharmacyBranding } = useTheme();
  const isB2B =
    to.meta.theme === 'b2b' ||
    (to.meta.theme === 'auto' && user.role === 'pharmacy');

  if (isB2B) {
    applyPharmacyB2BTheme(user.pharmacy || null);
    document.title = to.meta.title ? `${to.meta.title} — APOTHIKA` : 'APOTHIKA';
    syncPwaIdentity({ isB2B: true, themeColor: '#165A4B' });
  } else {
    applyPatientTheme(user.pharmacy || null);
    const brandName = user.pharmacy?.name || pharmacyBranding.value.name || 'APOTHIKA';
    const b2cColor =
      user.pharmacy?.primary_color ||
      pharmacyBranding.value?.primary_color ||
      pharmacyBranding.value?.primaryColor ||
      null;

    document.title = to.meta.title ? `${to.meta.title} — ${brandName}` : brandName;
    syncPwaIdentity({ isB2B: false, themeColor: b2cColor });
  }
});

export default router;