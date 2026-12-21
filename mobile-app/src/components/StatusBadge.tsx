import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useLocale } from '../context/LocaleContext';
import { getPriorityStyle, getStatusStyle } from '../theme/colors';

export function StatusBadge({ status, label }: { status: string; label?: string }) {
  const { t } = useLocale();
  const s = getStatusStyle(status);
  const translated = t(`status_${status}`);
  const finalLabel = translated !== `status_${status}` ? translated : (label || status);
  return (
    <View style={[styles.badge, { backgroundColor: s.bg, borderColor: s.border }]}>
      <View style={[styles.dot, { backgroundColor: s.dot }]} />
      <Text style={[styles.text, { color: s.text }]}>{finalLabel}</Text>
    </View>
  );
}

export function PriorityBadge({ priority }: { priority?: string | null }) {
  const { t } = useLocale();
  if (!priority) return null;
  const p = getPriorityStyle(priority);
  const translated = t(`priority_${priority}`);
  const finalLabel = translated !== `priority_${priority}` ? translated : `${priority} Priority`;
  return (
    <View style={[styles.badge, { backgroundColor: p.bg, borderColor: p.border }]}>
      <Text style={[styles.text, { color: p.text }]}>{finalLabel}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    borderWidth: 1,
    alignSelf: 'flex-start',
  },
  dot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    marginRight: 6,
  },
  text: {
    fontSize: 11,
    fontWeight: '700',
  },
});
