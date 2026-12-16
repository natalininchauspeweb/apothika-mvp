import { apiRequest } from './api';

/**
 * Verifica si el navegador actual soporta Service Worker + PushManager + Notification API.
 */
export function isPushSupported() {
  return (
    typeof window !== 'undefined' &&
    'serviceWorker' in navigator &&
    'PushManager' in window &&
    'Notification' in window
  );
}

/**
 * Detecta iPhone/iPad abierto desde el navegador (en iOS, Web Push requiere
 * haber instalado la PWA con "Agregar a pantalla de inicio").
 */
export function isIosBrowserNotStandalone() {
  if (typeof window === 'undefined' || typeof navigator === 'undefined') {
    return false;
  }

  const ua = navigator.userAgent || '';
  const isIos = /iPad|iPhone|iPod/.test(ua);
  const isStandalone =
    window.matchMedia?.('(display-mode: standalone)')?.matches ||
    window.navigator.standalone === true;

  return isIos && !isStandalone;
}

/**
 * Convierte la clave pública VAPID (Base64 URL-safe) al formato Uint8Array exigido por PushManager.
 */
function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);

  for (let i = 0; i < rawData.length; i += 1) {
    outputArray[i] = rawData.charCodeAt(i);
  }

  return outputArray;
}

/**
 * Asegura que el Service Worker esté registrado y listo antes de usar PushManager.
 */
async function getReadyRegistration() {
  if (!('serviceWorker' in navigator)) {
    throw new Error('Tu navegador no soporta Service Workers.');
  }

  const existing = await navigator.serviceWorker.getRegistration('/sw.js');
  if (!existing) {
    await navigator.serviceWorker.register('/sw.js');
  }

  return navigator.serviceWorker.ready;
}

/**
 * Consulta si el backend tiene VAPID configurado y obtiene la clave pública.
 */
export async function fetchPushConfig() {
  return apiRequest('/patient/push/config');
}

/**
 * Devuelve la suscripción Push activa del dispositivo actual (o null si no existe).
 */
export async function getCurrentPushSubscription() {
  if (!isPushSupported()) return null;

  try {
    const registration = await getReadyRegistration();
    return await registration.pushManager.getSubscription();
  } catch {
    return null;
  }
}

/**
 * Solicita permiso explícito al usuario, suscribe este dispositivo con la clave VAPID
 * del servidor y guarda la suscripción en Laravel.
 */
export async function subscribeCurrentDevice() {
  if (!isPushSupported()) {
    throw new Error('Este navegador no soporta notificaciones push.');
  }

  const config = await fetchPushConfig();
  if (!config?.enabled || !config?.public_key) {
    throw new Error('Las notificaciones push todavía no están habilitadas en el servidor.');
  }

  let permission = Notification.permission;
  if (permission === 'default') {
    permission = await Notification.requestPermission();
  }

  if (permission !== 'granted') {
    throw new Error(
      'No se otorgó permiso para mostrar avisos. Podés habilitarlo desde la configuración del navegador.'
    );
  }

  const registration = await getReadyRegistration();
  let subscription = await registration.pushManager.getSubscription();

  if (!subscription) {
    subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(config.public_key),
    });
  }

  const json = subscription.toJSON();
  if (!json?.endpoint || !json?.keys?.p256dh || !json?.keys?.auth) {
    throw new Error('No pudimos leer las claves de suscripción del navegador.');
  }

  const supportedEncodings = window.PushManager?.supportedContentEncodings || ['aes128gcm'];
  const contentEncoding = supportedEncodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm';

  const result = await apiRequest('/patient/push/subscribe', {
    method: 'POST',
    body: {
      endpoint: json.endpoint,
      keys: {
        p256dh: json.keys.p256dh,
        auth: json.keys.auth,
      },
      content_encoding: contentEncoding,
    },
  });

  return {
    subscription,
    ...result,
  };
}

/**
 * Da de baja la suscripción de este dispositivo en el navegador y en Laravel (Ley N.º 25.326).
 */
export async function unsubscribeCurrentDevice() {
  const subscription = await getCurrentPushSubscription();
  const endpoint = subscription?.endpoint || '';

  if (subscription) {
    await subscription.unsubscribe().catch(() => {});
  }

  return apiRequest('/patient/push/subscribe', {
    method: 'DELETE',
    body: endpoint ? { endpoint } : {},
  });
}

/**
 * Envía una notificación push de prueba al instante a los dispositivos suscriptos.
 */
export async function sendTestPushNotification() {
  return apiRequest('/patient/push/test', {
    method: 'POST',
  });
}