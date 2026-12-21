export interface GeoBounds {
  minLat: number;
  maxLat: number;
  minLng: number;
  maxLng: number;
}

export const JOHOR_STATE_BOUNDS: GeoBounds = {
  minLat: 1.22,
  maxLat: 2.68,
  minLng: 102.45,
  maxLng: 104.38,
};

export interface DistrictGeoPoint {
  name: string;
  lat: number;
  lng: number;
}

export interface LandmarkGeoPoint {
  id: string;
  name: string;
  district: string;
  lat: number;
  lng: number;
}

export const TILE_SIZE = 256;

export const JOHOR_DISTRICT_POINTS: DistrictGeoPoint[] = [
  { name: 'Johor Bahru', lat: 1.4655, lng: 103.7578 },
  { name: 'Batu Pahat', lat: 1.8548, lng: 102.9325 },
  { name: 'Kluang', lat: 2.0301, lng: 103.3185 },
  { name: 'Kota Tinggi', lat: 1.7381, lng: 103.8999 },
  { name: 'Kulai', lat: 1.6561, lng: 103.6032 },
  { name: 'Mersing', lat: 2.4312, lng: 103.8405 },
  { name: 'Muar', lat: 2.0442, lng: 102.5689 },
  { name: 'Pontian', lat: 1.4866, lng: 103.3896 },
  { name: 'Segamat', lat: 2.5148, lng: 102.8158 },
  { name: 'Tangkak', lat: 2.2673, lng: 102.5453 },
];

export const JOHOR_LANDMARK_PRESETS: LandmarkGeoPoint[] = [
  { id: 'thn', name: 'Jalan Tan Hiok Nee Heritage Street', district: 'Johor Bahru', lat: 1.4571, lng: 103.7634 },
  { id: 'sab', name: 'Sultan Abu Bakar State Mosque', district: 'Johor Bahru', lat: 1.4579, lng: 103.7511 },
  { id: 'lego', name: 'LEGOLAND Malaysia / Medini', district: 'Johor Bahru', lat: 1.4272, lng: 103.6301 },
  { id: 'ph', name: 'Puteri Harbour Waterfront', district: 'Johor Bahru', lat: 1.4148, lng: 103.6579 },
  { id: 'tp', name: 'Tanjung Piai National Park', district: 'Pontian', lat: 1.2683, lng: 103.5112 },
  { id: 'desaru', name: 'Desaru Coast Beachfront', district: 'Kota Tinggi', lat: 1.5469, lng: 104.2625 },
  { id: 'kluang', name: 'Kluang Heritage Street & Rail', district: 'Kluang', lat: 2.0338, lng: 103.3179 },
  { id: 'muar', name: 'Muar Bandar Maharani Riverfront', district: 'Muar', lat: 2.0468, lng: 102.5646 },
  { id: 'ledang', name: 'Gunung Ledang National Park', district: 'Tangkak', lat: 2.3694, lng: 102.6085 },
  { id: 'mersing', name: 'Mersing Jetty & Island Gateway', district: 'Mersing', lat: 2.4335, lng: 103.8415 },
];

const LANDMARK_KEYWORD_COORDS: Array<{ keywords: string[]; lat: number; lng: number }> = [
  { keywords: ['tan hiok nee', '陈旭年', 'sultan abu bakar', 'bazaar karat', 'arulmigu'], lat: 1.4571, lng: 103.7634 },
  { keywords: ['legoland', 'puteri harbour', 'iskandar puteri'], lat: 1.4272, lng: 103.6301 },
  { keywords: ['desaru', 'pengerang'], lat: 1.5469, lng: 104.2625 },
  { keywords: ['tanjung piai', 'kukop', 'kukup'], lat: 1.2683, lng: 103.5112 },
  { keywords: ['gunung ledang', 'tangkak'], lat: 2.3694, lng: 102.6085 },
  { keywords: ['endau', 'rompin', 'pulau rawa', 'mersing'], lat: 2.4335, lng: 103.8415 },
  { keywords: ['kluang', 'uk farm', 'gunung lambak'], lat: 2.0258, lng: 103.3328 },
  { keywords: ['pasir gudang', 'layang-layang'], lat: 1.4712, lng: 103.9022 },
];

export function resolveBoundsForDistrict(focusedDistrict: string | null): GeoBounds {
  if (!focusedDistrict) return JOHOR_STATE_BOUNDS;
  const target = JOHOR_DISTRICT_POINTS.find((d) => d.name === focusedDistrict);
  if (!target) return JOHOR_STATE_BOUNDS;
  return {
    minLat: target.lat - 0.16,
    maxLat: target.lat + 0.16,
    minLng: target.lng - 0.18,
    maxLng: target.lng + 0.18,
  };
}

export function projectCoordToPercent(lat: number, lng: number, bounds: GeoBounds = JOHOR_STATE_BOUNDS) {
  const clampedLat = Math.max(bounds.minLat, Math.min(bounds.maxLat, lat));
  const clampedLng = Math.max(bounds.minLng, Math.min(bounds.maxLng, lng));

  const x = ((clampedLng - bounds.minLng) / (bounds.maxLng - bounds.minLng)) * 86 + 7;
  const y = (1 - (clampedLat - bounds.minLat) / (bounds.maxLat - bounds.minLat)) * 82 + 9;

  return { leftPct: x, topPct: y };
}

export function inverseProjectPointToCoord(
  tapX: number,
  tapY: number,
  width: number,
  height: number,
  bounds: GeoBounds = JOHOR_STATE_BOUNDS
) {
  const safeW = Math.max(1, width);
  const safeH = Math.max(1, height);
  const pctX = Math.max(7, Math.min(93, (tapX / safeW) * 100));
  const pctY = Math.max(9, Math.min(91, (tapY / safeH) * 100));

  const lng = bounds.minLng + ((pctX - 7) / 86) * (bounds.maxLng - bounds.minLng);
  const lat = bounds.minLat + (1 - (pctY - 9) / 82) * (bounds.maxLat - bounds.minLat);

  return {
    latitude: Number(lat.toFixed(6)),
    longitude: Number(lng.toFixed(6)),
  };
}

export function resolveAttractionCoords(name?: string, districtName?: string): { latitude: number; longitude: number } {
  const hay = (name || '').toLowerCase();
  for (const entry of LANDMARK_KEYWORD_COORDS) {
    if (entry.keywords.some((kw) => hay.includes(kw))) {
      return { latitude: entry.lat, longitude: entry.lng };
    }
  }
  const dist = JOHOR_DISTRICT_POINTS.find(
    (d) => d.name.toLowerCase() === (districtName || '').toLowerCase()
  );
  if (dist) {
    return { latitude: dist.lat, longitude: dist.lng };
  }
  return { latitude: 1.4927, longitude: 103.7414 };
}

export function latLngToWorldPixel(lat: number, lng: number, zoom: number) {
  const scale = TILE_SIZE * Math.pow(2, zoom);
  const clampedLat = Math.max(-85.0511, Math.min(85.0511, lat));
  const x = ((lng + 180) / 360) * scale;
  const sinLat = Math.sin((clampedLat * Math.PI) / 180);
  const y = (0.5 - Math.log((1 + sinLat) / (1 - sinLat)) / (4 * Math.PI)) * scale;
  return { x, y };
}

export function worldPixelToLatLng(px: number, py: number, zoom: number) {
  const scale = TILE_SIZE * Math.pow(2, zoom);
  const lng = (px / scale) * 360 - 180;
  const n = Math.PI - (2 * Math.PI * py) / scale;
  const lat = (180 / Math.PI) * Math.atan(0.5 * (Math.exp(n) - Math.exp(-n)));
  return {
    latitude: Number(Math.max(1.15, Math.min(2.75, lat)).toFixed(6)),
    longitude: Number(Math.max(102.35, Math.min(104.50, lng)).toFixed(6)),
  };
}

export function buildTileGrid(
  centerLat: number,
  centerLng: number,
  zoom: number,
  width: number,
  height: number
) {
  const centerPx = latLngToWorldPixel(centerLat, centerLng, zoom);
  const topLeftX = centerPx.x - width / 2;
  const topLeftY = centerPx.y - height / 2;

  const minTileX = Math.floor(topLeftX / TILE_SIZE);
  const maxTileX = Math.floor((topLeftX + width) / TILE_SIZE);
  const minTileY = Math.floor(topLeftY / TILE_SIZE);
  const maxTileY = Math.floor((topLeftY + height) / TILE_SIZE);
  const maxIndex = Math.pow(2, zoom);

  const tiles: Array<{ key: string; left: number; top: number; url: string; fallbackUrl: string }> = [];
  for (let tx = minTileX; tx <= maxTileX; tx++) {
    for (let ty = minTileY; ty <= maxTileY; ty++) {
      if (ty < 0 || ty >= maxIndex) continue;
      const wrappedX = ((tx % maxIndex) + maxIndex) % maxIndex;
      tiles.push({
        key: `${zoom}-${tx}-${ty}`,
        left: tx * TILE_SIZE - topLeftX,
        top: ty * TILE_SIZE - topLeftY,
        url: `https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/${zoom}/${ty}/${wrappedX}`,
        fallbackUrl: `https://services.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/${zoom}/${ty}/${wrappedX}`,
      });
    }
  }
  return tiles;
}

export interface GeoCluster<T> {
  id: string;
  lat: number;
  lng: number;
  screenX: number;
  screenY: number;
  items: T[];
}

export function clusterGeoPoints<T extends { id: number; latitude: number; longitude: number }>(
  points: T[],
  centerLat: number,
  centerLng: number,
  zoom: number,
  width: number,
  height: number,
  radiusPx = 42
): GeoCluster<T>[] {
  const centerPx = latLngToWorldPixel(centerLat, centerLng, zoom);
  const clusters: Array<GeoCluster<T> & { sumLat: number; sumLng: number }> = [];

  for (const pt of points) {
    const px = latLngToWorldPixel(pt.latitude, pt.longitude, zoom);
    const sx = width / 2 + (px.x - centerPx.x);
    const sy = height / 2 + (px.y - centerPx.y);

    // Skip far off-screen points
    if (sx < -60 || sx > width + 60 || sy < -60 || sy > height + 60) {
      continue;
    }

    if (zoom < 16) {
      let matched: (GeoCluster<T> & { sumLat: number; sumLng: number }) | null = null;
      for (const c of clusters) {
        const dx = c.screenX - sx;
        const dy = c.screenY - sy;
        if (dx * dx + dy * dy <= radiusPx * radiusPx) {
          matched = c;
          break;
        }
      }

      if (matched) {
        matched.items.push(pt);
        matched.sumLat += pt.latitude;
        matched.sumLng += pt.longitude;
        const count = matched.items.length;
        matched.lat = matched.sumLat / count;
        matched.lng = matched.sumLng / count;
        const avgPx = latLngToWorldPixel(matched.lat, matched.lng, zoom);
        matched.screenX = width / 2 + (avgPx.x - centerPx.x);
        matched.screenY = height / 2 + (avgPx.y - centerPx.y);
        continue;
      }
    }

    clusters.push({
      id: `c-${pt.id}`,
      lat: pt.latitude,
      lng: pt.longitude,
      sumLat: pt.latitude,
      sumLng: pt.longitude,
      screenX: sx,
      screenY: sy,
      items: [pt],
    });
  }

  return clusters;
}

export function findNearestDistrict(lat: number, lng: number): { name: string; distanceKm: number } {
  const toRad = (deg: number) => (deg * Math.PI) / 180;
  let best = { name: 'Johor Bahru', distanceKm: 999 };
  for (const d of JOHOR_DISTRICT_POINTS) {
    const dLat = toRad(d.lat - lat);
    const dLng = toRad(d.lng - lng);
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(toRad(lat)) * Math.cos(toRad(d.lat)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    const km = 6371 * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    if (km < best.distanceKm) {
      best = { name: d.name, distanceKm: Number(km.toFixed(1)) };
    }
  }
  return best;
}
