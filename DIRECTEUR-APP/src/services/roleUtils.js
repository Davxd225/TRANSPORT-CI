// ==========================================
// 🔐 Définition des rôles
// ==========================================

// Rôles autorisés pour l'application mobile client
export const MOBILE_CLIENT_ROLES = ['client'];

// Rôles autorisés pour l'application web admin
export const WEB_ADMIN_ROLES = ['admin', 'company', 'admin_ville', 'chef_gare', 'guichetier', 'agent', 'assistant'];

// ==========================================
// 🎯 Fonctions de vérification de rôle
// ==========================================

export function hasRole(user, role) {
  if (!user) return false;
  return user.role === role;
}

export function hasAnyRole(user, roles) {
  if (!user) return false;
  return roles.includes(user.role);
}

export function isMobileClient(user) {
  return hasAnyRole(user, MOBILE_CLIENT_ROLES);
}

export function isWebAdmin(user) {
  return hasAnyRole(user, WEB_ADMIN_ROLES);
}

export function isCompanyUser(user) {
  return hasRole(user, 'company');
}

export function isAdmin(user) {
  return hasRole(user, 'admin');
}

export function isStationAgent(user) {
  return hasAnyRole(user, ['guichetier', 'chef_gare']);
}

// ==========================================
// 🚨 Guards de protection de rôle
// ==========================================

export class RoleError extends Error {
  constructor(message) {
    super(message);
    this.name = 'RoleError';
  }
}

export function requireMobileClient(user) {
  if (!isMobileClient(user)) {
    throw new RoleError('Accès réservé aux clients passagers');
  }
}

export function requireWebAdmin(user) {
  if (!isWebAdmin(user)) {
    throw new RoleError('Accès réservé aux administrateurs et compagnies');
  }
}

export function requireCompanyUser(user) {
  if (!isCompanyUser(user)) {
    throw new RoleError('Accès réservé aux compagnies de transport');
  }
}

export function requireAdmin(user) {
  if (!isAdmin(user)) {
    throw new RoleError('Accès réservé aux administrateurs');
  }
}

export function requireStationAgent(user) {
  if (!isStationAgent(user)) {
    throw new RoleError('Accès réservé aux agents de gare');
  }
}

// ==========================================
// 📝 Labels lisibles pour les rôles
// ==========================================

export const ROLE_LABELS = {
  client: 'Client',
  agent: 'Agent',
  admin: 'Administrateur',
  guichetier: 'Guichetier',
  chef_gare: 'Chef de gare',
  admin_ville: 'Admin ville',
  assistant: 'Assistant',
  company: 'Compagnie',
};

export function getRoleLabel(role) {
  return ROLE_LABELS[role] || role;
}
