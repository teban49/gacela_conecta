const ALL_AREAS_ROLES = ['admin', 'gerencia', 'directivos'];

// Áreas de Calidad visibles por rol; "gestion-humana" la ven todos. Debe coincidir con RoleAccess.php.
const AREAS_BY_ROLE = {
  operaciones: ['mantenimiento', 'torre-control'],
  vinculaciones: ['vinculaciones'],
  juridica: [],
  tesoreria: ['compras-proveedores'],
  contabilidad: [],
  rrhh: ['calidad'],
  usuario: ['servicio-cliente'],
  usuario_pruebas: ['servicio-cliente'],
};

const QUALITY_AREA_ALIASES = {
  vinculaciones: ['vinculacion'],
  mantenimiento: [],
  'torre-control': ['torre control', 'torre de control'],
  calidad: [],
  tecnologia: ['sistemas', 'informatica'],
  gerencia: [],
  'servicio-cliente': ['servicio cliente', 'servicio al cliente', 'atencion al cliente'],
  'gestion-humana': ['gestion humana', 'recursos humanos', 'rrhh'],
  'compras-proveedores': ['compras', 'compras y proveedores', 'proveedores', 'tesoreria'],
};

const roleCodes = (user) => (Array.isArray(user?.roles) ? user.roles : [])
  .map((r) => (typeof r === 'object' ? r.Codigo : r));

const normalizeArea = (value) => String(value ?? '')
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '')
  .toLowerCase()
  .trim();

const qualityAreaIdsForValue = (value) => {
  const normalizedValue = normalizeArea(value);
  if (!normalizedValue) return [];

  const areas = Object.entries(QUALITY_AREA_ALIASES)
    .filter(([areaId, aliases]) => [areaId, ...aliases].some((alias) => normalizedValue.includes(normalizeArea(alias))))
    .map(([areaId]) => areaId);
  if (normalizedValue.includes('operaciones')) areas.push('mantenimiento', 'torre-control');
  if (normalizedValue.includes('rrhh') || normalizedValue.includes('recursos humanos')) areas.push('calidad');
  return [...new Set(areas)];
};

const managerQualityAreas = (user) => {
  const cargoName = user?.organization?.CargoNombre ?? user?.CargoNombre ?? '';
  if (!/jefe/i.test(cargoName)) return [];

  const profileArea = user?.Area ?? user?.organization?.Area;
  const areasFromProfile = qualityAreaIdsForValue(profileArea);
  if (areasFromProfile.length) return areasFromProfile;

  const areasFromTitle = qualityAreaIdsForValue(cargoName);
  if (areasFromTitle.length) return areasFromTitle;

  if (normalizeArea(profileArea)) return [];

  return [...new Set(roleCodes(user).flatMap((role) => AREAS_BY_ROLE[role] ?? []))];
};

export const canViewQualityArea = (user, areaId) => {
  const roles = roleCodes(user);
  if (roles.some((r) => ALL_AREAS_ROLES.includes(r))) return true;
  if (areaId === 'gestion-humana') return true;
  return roles.some((r) => (AREAS_BY_ROLE[r] ?? []).includes(areaId))
    || managerQualityAreas(user).includes(areaId);
};

export const canManageQualityArea = (user, areaId) => {
  const roles = roleCodes(user);
  if (roles.includes('admin')) return true;
  return managerQualityAreas(user).includes(areaId);
};

export const canViewHorario = (user) => {
  if (roleCodes(user).some((r) => ['admin', 'gerencia', 'directivos'].includes(r))) return true;
  return /jefe/i.test(user?.organization?.CargoNombre ?? user?.CargoNombre ?? '');
};
