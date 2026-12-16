<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import { Bell, BellOff, BellRing, Send, ShieldCheck, Smartphone } from 'lucide-vue-next';
import {
  fetchPushConfig,
  getCurrentPushSubscription,
  isIosBrowserNotStandalone,
  isPushSupported,
  sendTestPushNotification,
  subscribeCurrentDevice,
  unsubscribeCurrentDevice,
} from '../services/push';
import { globalFeedbackKey } from '../symbols/inject';

const feedback = inject(globalFeedbackKey);

const isLoadingState = ref(true);
const isBusy = ref(false);
const isSendingTest = ref(false);

const serverEnabled = ref(false);
const isSubscribed = ref(false);
const subscribedDevices = ref(0);
const permissionState = ref(
  typeof window !== 'undefined' && 'Notification' in window ? Notification.permission : 'unsupported'
);

const supported = isPushSupported();
const iosNeedsInstall = isIosBrowserNotStandalone();

const isBlockedByBrowser = computed(() => permissionState.value === 'denied');

async function loadPushStatus() {
  isLoadingState.value = true;

  try {
    const [config, currentSub] = await Promise.all([
      fetchPushConfig(),
      supported ? getCurrentPushSubscription() : Promise.resolve(null),
    ]);

    serverEnabled.value = Boolean(config?.enabled);
    subscribedDevices.value = config?.subscribed_devices || 0;
    isSubscribed.value = Boolean(currentSub);
    permissionState.value = supported ? Notification.permission : 'unsupported';
  } catch {
    serverEnabled.value = false;
  } finally {
    isLoadingState.value = false;
  }
}

async function handleEnablePush() {
  if (isBusy.value) return;

  isBusy.value = true;
  feedback.clear();

  try {
    const result = await subscribeCurrentDevice();
    isSubscribed.value = true;
    subscribedDevices.value = result.subscribed_devices ?? Math.max(1, subscribedDevices.value);
    permissionState.value = Notification.permission;

    feedback.show({
      type: 'success',
      message: result.message || '¡Notificaciones activadas en este dispositivo!',
    });
  } catch (error) {
    permissionState.value = supported ? Notification.permission : 'unsupported';
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos activar las notificaciones en este dispositivo.',
    });
  } finally {
    isBusy.value = false;
  }
}

async function handleDisablePush() {
  if (isBusy.value) return;

  isBusy.value = true;
  feedback.clear();

  try {
    const result = await unsubscribeCurrentDevice();
    isSubscribed.value = false;
    subscribedDevices.value = result.subscribed_devices ?? 0;

    feedback.show({
      type: 'info',
      message: result.message || 'Notificaciones desactivadas en este dispositivo.',
    });
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos desactivar las notificaciones.',
    });
  } finally {
    isBusy.value = false;
  }
}

async function handleSendTest() {
  if (isSendingTest.value) return;

  isSendingTest.value = true;
  feedback.clear();

  try {
    const result = await sendTestPushNotification();
    feedback.show({
      type: 'success',
      message: result.message || 'Notificación de prueba enviada.',
    });
  } catch (error) {
    feedback.show({
      type: 'error',
      message: error.message || 'No pudimos enviar la notificación de prueba.',
    });
  } finally {
    isSendingTest.value = false;
  }
}

onMounted(() => {
  loadPushStatus();
});
</script>

<template>
  <section
    v-if="!isLoadingState && (serverEnabled || iosNeedsInstall)"
    aria-labelledby="push-notifications-heading"
    class="card-duo p-5 sm:p-6 space-y-3.5"
  >
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-start gap-3 min-w-0">
        <span
          class="w-10 h-10 rounded-xl inline-flex items-center justify-center shrink-0"
          :class="
            isSubscribed
              ? 'bg-game-success/15 text-game-success'
              : 'bg-brand-secondary/15 text-brand-primary'
          "
        >
          <BellRing v-if="isSubscribed" class="w-5 h-5" aria-hidden="true" />
          <Bell v-else class="w-5 h-5 text-brand-secondary" aria-hidden="true" />
        </span>

        <div class="space-y-0.5 min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h2 id="push-notifications-heading" class="text-base font-extrabold text-brand-primary">
              Avisos instantáneos en tu celular
            </h2>
            <span
              v-if="isSubscribed"
              class="px-2 py-0.5 rounded-full bg-game-success/15 text-game-success text-[11px] font-extrabold"
            >
              Activos
            </span>
          </div>

          <p class="text-xs text-brand-muted leading-relaxed">
            Recibí un aviso al instante cuando sumes puntos OTC, apliques un beneficio o un familiar use su llavero físico QR en mostrador.
          </p>
        </div>
      </div>

      <!-- Acciones según el estado del dispositivo -->
      <div class="flex flex-wrap items-center gap-2">
        <template v-if="supported && serverEnabled && !isBlockedByBrowser">
          <button
            v-if="!isSubscribed"
            type="button"
            :disabled="isBusy"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-brand-primary hover:opacity-95 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50"
            @click="handleEnablePush"
          >
            <Bell class="w-3.5 h-3.5" aria-hidden="true" />
            <span>{{ isBusy ? 'Activando...' : 'Activar avisos' }}</span>
          </button>

          <template v-else>
            <button
              type="button"
              :disabled="isSendingTest || isBusy"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border-2 border-brand-secondary/40 bg-brand-secondary/10 hover:border-brand-secondary text-xs font-bold text-brand-primary transition cursor-pointer disabled:opacity-50"
              @click="handleSendTest"
            >
              <Send class="w-3.5 h-3.5 text-brand-secondary" aria-hidden="true" />
              <span>{{ isSendingTest ? 'Enviando...' : 'Probar aviso' }}</span>
            </button>

            <button
              type="button"
              :disabled="isBusy"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border-2 border-gray-200 bg-white hover:border-game-error hover:text-game-error text-xs font-bold text-brand-muted transition cursor-pointer disabled:opacity-50"
              @click="handleDisablePush"
            >
              <BellOff class="w-3.5 h-3.5" aria-hidden="true" />
              <span>{{ isBusy ? 'Quitando...' : 'Desactivar' }}</span>
            </button>
          </template>
        </template>
      </div>
    </div>

    <!-- Aviso específico para iPhone / iPad fuera de la pantalla de inicio -->
    <p
      v-if="iosNeedsInstall"
      class="rounded-xl bg-brand-surface px-3.5 py-2.5 text-xs text-brand-primary flex items-start gap-2 leading-relaxed"
    >
      <Smartphone class="w-4 h-4 text-brand-secondary shrink-0 mt-0.5" aria-hidden="true" />
      <span>
        En iPhone/iPad, tocá <strong>Compartir → Agregar a inicio</strong> y abrí la app instalada para habilitar los avisos push.
      </span>
    </p>

    <!-- Aviso si el usuario bloqueó permisos en el navegador -->
    <p
      v-else-if="isBlockedByBrowser"
      class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-950 leading-relaxed"
    >
      Las notificaciones están bloqueadas en la configuración de tu navegador para este sitio. Habilitalas desde el ícono del candado en la barra de direcciones y tocá recargar.
    </p>

    <!-- Nota de privacidad Ley N.º 25.326 -->
    <p class="text-[11px] text-brand-muted flex items-start gap-1.5 leading-relaxed">
      <ShieldCheck class="w-3.5 h-3.5 text-brand-secondary shrink-0 mt-0.5" aria-hidden="true" />
      <span>
        Privacidad protegida (Ley N.º 25.326): nunca mostramos tu DNI ni datos sensibles en pantalla bloqueada y podés desactivar los avisos cuando quieras.
      </span>
    </p>
  </section>
</template>