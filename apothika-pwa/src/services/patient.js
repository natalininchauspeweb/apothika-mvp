import { apiRequest } from './api';

/**
 * Obtiene el saldo actual, código QR, tasa OTC y el historial paginado del cliente.
 */
export async function fetchPatientPoints({ type = '', page = 1 } = {}) {
  const params = new URLSearchParams();

  if (type) {
    params.set('type', type);
  }
  if (page > 1) {
    params.set('page', String(page));
  }

  const query = params.toString();
  return apiRequest(`/patient/points${query ? `?${query}` : ''}`);
}

/**
 * [B2C] Lista los familiares a cargo vinculados a la cuenta del cliente.
 */
export async function fetchFamilyMembers() {
  return apiRequest('/patient/family');
}

/**
 * [B2C] Vincula un familiar de la misma farmacia verificando DNI + código QR
 * y registrando la autorización del titular (Ley 25.326).
 */
export async function linkFamilyMember(payload) {
  return apiRequest('/patient/family', {
    method: 'POST',
    body: payload,
  });
}

/**
 * [B2C] Obtiene el saldo, nivel, código QR de respaldo e historial paginado
 * del familiar seleccionado.
 */
export async function fetchFamilyMemberPoints(linkId, { type = '', page = 1 } = {}) {
  const params = new URLSearchParams();

  if (type) {
    params.set('type', type);
  }
  if (page > 1) {
    params.set('page', String(page));
  }

  const query = params.toString();
  return apiRequest(`/patient/family/${linkId}/points${query ? `?${query}` : ''}`);
}

/**
 * [B2C] Desvincula un familiar del grupo sin alterar su cuenta ni sus puntos.
 */
export async function unlinkFamilyMember(linkId) {
  return apiRequest(`/patient/family/${linkId}`, {
    method: 'DELETE',
  });
}

/**
 * Lista las trivias activas indicando cuáles ya completó el cliente.
 */
export async function fetchPatientTrivias() {
  return apiRequest('/patient/trivias');
}

/**
 * Envía la opción elegida de una trivia para validación en el servidor.
 */
export async function answerPatientTrivia(triviaId, selectedOptionIndex) {
  return apiRequest(`/patient/trivias/${triviaId}/answer`, {
    method: 'POST',
    body: {
      selected_option_index: selectedOptionIndex,
    },
  });
}

/**
 * Lista los beneficios activos de la farmacia del cliente.
 */
export async function fetchPatientRewards() {
  return apiRequest('/patient/rewards');
}

/**
 * Canjea puntos del cliente por un cupón del catálogo.
 */
export async function redeemPatientReward(rewardId) {
  return apiRequest(`/patient/rewards/${rewardId}/redeem`, {
    method: 'POST',
  });
}

/**
 * Lista los cupones canjeados por el cliente (disponibles y usados).
 */
export async function fetchPatientCoupons() {
  return apiRequest('/patient/coupons');
}