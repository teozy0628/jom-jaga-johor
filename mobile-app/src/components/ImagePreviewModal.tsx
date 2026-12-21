import { Ionicons } from '@expo/vector-icons';
import React, { useEffect, useState } from 'react';
import {
  Dimensions,
  Image,
  Modal,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { useLocale } from '../context/LocaleContext';

export interface PreviewImageItem {
  url: string;
  caption?: string | null;
  badge?: string | null;
}

interface Props {
  visible: boolean;
  images: PreviewImageItem[];
  initialIndex?: number;
  onClose: () => void;
}

export function ImagePreviewModal({ visible, images, initialIndex = 0, onClose }: Props) {
  const { t } = useLocale();
  const [index, setIndex] = useState(initialIndex);

  useEffect(() => {
    if (visible) {
      setIndex(Math.max(0, Math.min(initialIndex, Math.max(0, images.length - 1))));
    }
  }, [visible, initialIndex, images.length]);

  if (!visible || images.length === 0) return null;

  const current = images[index] || images[0];
  const { width, height } = Dimensions.get('window');

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={styles.topBar}>
          <View style={styles.counterPill}>
            <Text style={styles.counterText}>
              {index + 1} / {images.length}
            </Text>
            {current.badge && <Text style={styles.badgeText}> • {current.badge}</Text>}
          </View>
          <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
            <Ionicons name="close" size={24} color="#fff" />
          </TouchableOpacity>
        </View>

        <View style={styles.imageStage}>
          <Image
            source={{ uri: current.url }}
            style={{ width: width - 20, height: height * 0.68 }}
            resizeMode="contain"
          />

          {images.length > 1 && (
            <View style={styles.navRow}>
              <TouchableOpacity
                style={[styles.navBtn, index === 0 && styles.navDisabled]}
                disabled={index === 0}
                onPress={() => setIndex((i) => Math.max(0, i - 1))}
              >
                <Ionicons name="chevron-back" size={22} color="#fff" />
              </TouchableOpacity>

              <TouchableOpacity
                style={[styles.navBtn, index >= images.length - 1 && styles.navDisabled]}
                disabled={index >= images.length - 1}
                onPress={() => setIndex((i) => Math.min(images.length - 1, i + 1))}
              >
                <Ionicons name="chevron-forward" size={22} color="#fff" />
              </TouchableOpacity>
            </View>
          )}
        </View>

        <View style={styles.footer}>
          {current.caption ? (
            <Text style={styles.caption}>{current.caption}</Text>
          ) : (
            <Text style={styles.hint}>{t('image_preview_hint')}</Text>
          )}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(2, 6, 23, 0.96)',
    justifyContent: 'space-between',
    paddingVertical: 42,
    paddingHorizontal: 10,
  },
  topBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 8,
  },
  counterPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255,255,255,0.14)',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
  },
  counterText: { color: '#fff', fontSize: 12, fontWeight: '800' },
  badgeText: { color: '#FDE68A', fontSize: 12, fontWeight: '800' },
  closeBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: 'rgba(255,255,255,0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  imageStage: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  navRow: {
    position: 'absolute',
    left: 6,
    right: 6,
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  navBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: 'rgba(15,23,42,0.72)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.25)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  navDisabled: { opacity: 0.25 },
  footer: { paddingHorizontal: 16, alignItems: 'center' },
  caption: { color: '#F8FAFC', fontSize: 13, fontWeight: '700', textAlign: 'center' },
  hint: { color: '#94A3B8', fontSize: 11.5, textAlign: 'center' },
});
