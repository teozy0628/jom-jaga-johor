import * as ImageManipulator from 'expo-image-manipulator';
import { Platform } from 'react-native';

export interface UploadableImage {
  uri: string;
  name: string;
  type: string;
}

function sanitizeUploadName(rawName: string | null | undefined, fallbackPrefix: string): string {
  const base = (rawName || `${fallbackPrefix}_${Date.now()}`)
    .replace(/\.[^.]+$/, '')
    .replace(/[^a-zA-Z0-9._-]+/g, '_')
    .replace(/^_+|_+$/g, '');

  const safeBase = base.length > 0 ? base.slice(0, 48) : `${fallbackPrefix}_${Date.now()}`;
  return `${safeBase}.jpg`;
}

/**
 * Resize long-edge photos to at most 1400px JPEG (quality 0.72) before upload
 * so slow mobile networks stay fast and safely under the 5MB server cap.
 */
export async function compressEvidenceImage(
  asset: { uri: string; fileName?: string | null; mimeType?: string | null; width?: number | null },
  fallbackPrefix = 'evidence'
): Promise<UploadableImage> {
  const safeName = sanitizeUploadName(asset.fileName, fallbackPrefix);

  if (Platform.OS === 'web') {
    return {
      uri: asset.uri,
      name: safeName,
      type: asset.mimeType || 'image/jpeg',
    };
  }

  try {
    const actions: ImageManipulator.Action[] =
      !asset.width || asset.width > 1400 ? [{ resize: { width: 1400 } }] : [];

    const manipulated = await ImageManipulator.manipulateAsync(asset.uri, actions, {
      compress: 0.72,
      format: ImageManipulator.SaveFormat.JPEG,
    });

    return {
      uri: manipulated.uri,
      name: safeName,
      type: 'image/jpeg',
    };
  } catch {
    return {
      uri: asset.uri,
      name: safeName,
      type: asset.mimeType || 'image/jpeg',
    };
  }
}
