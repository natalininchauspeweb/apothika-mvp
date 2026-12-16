import { apiRequest } from './api';

/**
 * Obtiene métricas ejecutivas, rankings comerciales y últimas 10 transacciones de la farmacia.
 * @param {'all' | '30d' | '7d'} period
 */
export async function fetchPharmacyDashboard(period = 'all') {
  const params = new URLSearchParams();
  if (period && period !== 'all') {
    params.set('period', period);
  }
  const query = params.toString();
  return apiRequest(`/pharmacy/dashboard${query ? `?${query}` : ''}`);
}

/**
 * Busca un cliente de la farmacia por código QR, DNI o correo electrónico.
 */
export async function lookupPharmacyPatient(query) {
  const params = new URLSearchParams({ q: query.trim() });
  return apiRequest(`/pharmacy/patients/lookup?${params.toString()}`);
}

/**
 * [B2B] Alta rápida presencial de un cliente sin celular (llavero físico con QR).
 * No requiere correo ni contraseña y registra conformidad presencial (Ley 25.326).
 */
export async function registerOfflinePharmacyClient(payload) {
  return apiRequest('/pharmacy/patients/offline', {
    method: 'POST',
    body: payload,
  });
}

/**
 * [B2B] Rectifica los datos de un cliente de la farmacia con constancia de
 * conformidad presencial del titular (Ley 25.326).
 */
export async function updatePharmacyClientProfile(patientId, payload) {
  return apiRequest(`/pharmacy/patients/${patientId}`, {
    method: 'PATCH',
    body: payload,
  });
}

/**
 * Acredita puntos a un cliente por compra de venta libre (OTC) en mostrador.
 */
export async function awardOtcPurchasePoints(payload) {
  return apiRequest('/pharmacy/points/award', {
    method: 'POST',
    body: payload,
  });
}

/**
 * [B2B] Canjea y aplica un beneficio directamente en caja para un cliente identificado
 * (ideal para clientes con llavero físico QR sin celular).
 */
export async function redeemRewardInCounter(patientId, payload) {
  return apiRequest(`/pharmacy/patients/${patientId}/redeem`, {
    method: 'POST',
    body: payload,
  });
}

/**
 * Valida y marca como utilizado un cupón presentado en caja.
 */
export async function validatePharmacyCoupon(redeemCode) {
  return apiRequest('/pharmacy/coupons/validate', {
    method: 'POST',
    body: {
      redeem_code: redeemCode.trim().toUpperCase(),
    },
  });
}

/**
 * Lista todos los beneficios de la farmacia (activos y pausados) para administración.
 */
export async function fetchPharmacyRewards() {
  return apiRequest('/pharmacy/rewards');
}

/**
 * Crea un nuevo beneficio (soporta subida de imagen vía FormData).
 */
export async function createPharmacyReward(formData) {
  return apiRequest('/pharmacy/rewards', {
    method: 'POST',
    body: formData,
  });
}

/**
 * Actualiza un beneficio existente (usa POST para compatibilidad con multipart/form-data en PHP).
 */
export async function updatePharmacyReward(rewardId, formData) {
  return apiRequest(`/pharmacy/rewards/${rewardId}`, {
    method: 'POST',
    body: formData,
  });
}

/**
 * Alterna rápidamente el estado activo/pausado de un beneficio.
 */
export async function togglePharmacyReward(rewardId) {
  return apiRequest(`/pharmacy/rewards/${rewardId}/toggle`, {
    method: 'PATCH',
  });
}

/**
 * Elimina un beneficio y su imagen asociada en File Storage.
 */
export async function deletePharmacyReward(rewardId) {
  return apiRequest(`/pharmacy/rewards/${rewardId}`, {
    method: 'DELETE',
  });
}

/**
 * Actualiza la identidad visual White-Label y la tasa de puntos de la farmacia.
 */
export async function updatePharmacyBranding(formData) {
  return apiRequest('/pharmacy/branding', {
    method: 'POST',
    body: formData,
  });
}