import { Ionicons } from '@expo/vector-icons';
import React, { useMemo, useRef, useState } from 'react';
import { Image, PanResponder, StyleSheet, View, type GestureResponderEvent, type ViewStyle } from 'react-native';
import { COLORS } from '../theme/colors';
import {
  buildTileGrid,
  latLngToWorldPixel,
  TILE_SIZE,
  worldPixelToLatLng,
} from '../utils/johorGeo';

interface Props {
  latitude: number;
  longitude: number;
  zoom: number;
  minZoom?: number;
  maxZoom?: number;
  interactive?: boolean;
  showCenterPin?: boolean;
  hasInteractiveOverlays?: boolean;
  style?: ViewStyle;
  onViewportChange?: (size: { width: number; height: number }) => void;
  onChange?: (coords: { latitude: number; longitude: number }) => void;
  onChangeEnd?: (coords: { latitude: number; longitude: number }) => void;
  onZoomChange?: (nextZoom: number) => void;
  children?: React.ReactNode;
}

function getTouchDistance(evt: GestureResponderEvent): number | null {
  const touches = evt.nativeEvent.touches;
  if (!touches || touches.length < 2) return null;
  const dx = touches[0].pageX - touches[1].pageX;
  const dy = touches[0].pageY - touches[1].pageY;
  return Math.hypot(dx, dy);
}

function TileImage({
  url,
  fallbackUrl,
  left,
  top,
}: {
  url: string;
  fallbackUrl: string;
  left: number;
  top: number;
}) {
  const [useFallback, setUseFallback] = useState(false);
  return (
    <Image
      source={{
        uri: useFallback ? fallbackUrl : url,
      }}
      onError={() => {
        if (!useFallback) setUseFallback(true);
      }}
      style={{
        position: 'absolute',
        left,
        top,
        width: TILE_SIZE + 0.5,
        height: TILE_SIZE + 0.5,
      }}
      fadeDuration={90}
    />
  );
}

export function JohorTileMapCanvas({
  latitude,
  longitude,
  zoom,
  minZoom = 8,
  maxZoom = 17,
  interactive = true,
  showCenterPin = true,
  hasInteractiveOverlays = false,
  style,
  onViewportChange,
  onChange,
  onChangeEnd,
  onZoomChange,
  children,
}: Props) {
  const [size, setSize] = useState({ width: 320, height: 260 });
  const [dragging, setDragging] = useState(false);
  const [pinchScale, setPinchScale] = useState(1);

  const latestRef = useRef({ latitude, longitude, zoom, minZoom, maxZoom, width: 320, height: size.height });
  latestRef.current = { latitude, longitude, zoom, minZoom, maxZoom, width: size.width, height: size.height };

  const dragStartRef = useRef<{ px: number; py: number } | null>(null);
  const tapStartRef = useRef<{ x: number; y: number } | null>(null);
  const pinchStartDistRef = useRef<number | null>(null);
  const pinchScaleRef = useRef<number>(1);
  const callbacksRef = useRef({ onChange, onChangeEnd, onZoomChange });
  callbacksRef.current = { onChange, onChangeEnd, onZoomChange };

  const finishPinch = () => {
    const scale = pinchScaleRef.current;
    pinchStartDistRef.current = null;
    pinchScaleRef.current = 1;
    setPinchScale(1);

    if (scale !== 1 && callbacksRef.current.onZoomChange) {
      const delta = Math.round(Math.log2(scale));
      if (delta !== 0) {
        const cur = latestRef.current;
        const clamped = Math.max(cur.minZoom, Math.min(cur.maxZoom, cur.zoom + delta));
        if (clamped !== cur.zoom) {
          callbacksRef.current.onZoomChange(clamped);
        }
      }
    }
  };

  const panResponder = useMemo(
    () =>
      PanResponder.create({
        onStartShouldSetPanResponder: () => interactive && !hasInteractiveOverlays,
        onMoveShouldSetPanResponder: (evt, gs) =>
          interactive &&
          ((evt.nativeEvent.touches && evt.nativeEvent.touches.length >= 2) ||
            Math.abs(gs.dx) > 4 ||
            Math.abs(gs.dy) > 4),
        onPanResponderGrant: (evt) => {
          const cur = latestRef.current;
          const dist = getTouchDistance(evt);
          if (dist !== null) {
            pinchStartDistRef.current = dist;
            pinchScaleRef.current = 1;
            dragStartRef.current = null;
            return;
          }
          tapStartRef.current = {
            x: evt.nativeEvent.locationX,
            y: evt.nativeEvent.locationY,
          };
          const startPixel = latLngToWorldPixel(cur.latitude, cur.longitude, cur.zoom);
          dragStartRef.current = { px: startPixel.x, py: startPixel.y };
        },
        onPanResponderMove: (evt, gestureState) => {
          const dist = getTouchDistance(evt);
          if (dist !== null) {
            if (!pinchStartDistRef.current) {
              pinchStartDistRef.current = dist;
            }
            const nextScale = Math.max(0.55, Math.min(2.2, dist / Math.max(10, pinchStartDistRef.current)));
            pinchScaleRef.current = nextScale;
            setPinchScale(nextScale);
            setDragging(false);
            return;
          }

          if (pinchStartDistRef.current !== null) {
            finishPinch();
            return;
          }

          if (!dragStartRef.current) {
            const cur = latestRef.current;
            const startPixel = latLngToWorldPixel(cur.latitude, cur.longitude, cur.zoom);
            dragStartRef.current = { px: startPixel.x, py: startPixel.y };
          }
          if (Math.abs(gestureState.dx) > 3 || Math.abs(gestureState.dy) > 3) {
            setDragging(true);
          }
          const next = worldPixelToLatLng(
            dragStartRef.current.px - gestureState.dx,
            dragStartRef.current.py - gestureState.dy,
            latestRef.current.zoom
          );
          callbacksRef.current.onChange?.(next);
        },
        onPanResponderRelease: (_, gestureState) => {
          if (pinchStartDistRef.current !== null) {
            finishPinch();
            return;
          }
          setDragging(false);
          const cur = latestRef.current;
          if (
            !hasInteractiveOverlays &&
            Math.abs(gestureState.dx) < 6 &&
            Math.abs(gestureState.dy) < 6 &&
            tapStartRef.current
          ) {
            const centerPx = latLngToWorldPixel(cur.latitude, cur.longitude, cur.zoom);
            const targetPx = centerPx.x + (tapStartRef.current.x - cur.width / 2);
            const targetPy = centerPx.y + (tapStartRef.current.y - cur.height / 2);
            const tapped = worldPixelToLatLng(targetPx, targetPy, cur.zoom);
            callbacksRef.current.onChange?.(tapped);
            callbacksRef.current.onChangeEnd?.(tapped);
            return;
          }

          if (dragStartRef.current) {
            const released = worldPixelToLatLng(
              dragStartRef.current.px - gestureState.dx,
              dragStartRef.current.py - gestureState.dy,
              cur.zoom
            );
            callbacksRef.current.onChange?.(released);
            callbacksRef.current.onChangeEnd?.(released);
          }
          dragStartRef.current = null;
        },
        onPanResponderTerminate: () => {
          finishPinch();
          setDragging(false);
          dragStartRef.current = null;
        },
      }),
    [interactive, hasInteractiveOverlays]
  );

  const tiles = useMemo(
    () => buildTileGrid(latitude, longitude, zoom, size.width, size.height),
    [latitude, longitude, zoom, size.width, size.height]
  );

  return (
    <View
      style={[styles.container, style]}
      onLayout={(e) => {
        const { width, height } = e.nativeEvent.layout;
        if (width > 0 && height > 0) {
          setSize({ width, height });
          onViewportChange?.({ width, height });
        }
      }}
      {...panResponder.panHandlers}
    >
      {/* Offline Backdrop Grid */}
      <View style={[styles.gridH, { top: '33%' }]} pointerEvents="none" />
      <View style={[styles.gridH, { top: '66%' }]} pointerEvents="none" />
      <View style={[styles.gridV, { left: '33%' }]} pointerEvents="none" />
      <View style={[styles.gridV, { left: '66%' }]} pointerEvents="none" />

      {/* Street Map Tiles (with live two-finger pinch scale preview) */}
      <View
        style={[
          StyleSheet.absoluteFill,
          pinchScale !== 1 ? { transform: [{ scale: pinchScale }] } : undefined,
        ]}
        pointerEvents="none"
      >
        {tiles.map((tile) => (
          <TileImage
            key={tile.key}
            url={tile.url}
            fallbackUrl={tile.fallbackUrl}
            left={tile.left}
            top={tile.top}
          />
        ))}
      </View>

      {/* Optional Marker / Cluster Overlay Children */}
      {children}

      {/* Center Crosshair Drop Pin */}
      {showCenterPin && (
        <View style={styles.centerPinWrap} pointerEvents="none">
          <View style={[styles.pinShadow, dragging && styles.pinShadowDragging]} />
          <View style={[styles.pinIconWrap, dragging && { transform: [{ translateY: -8 }, { scale: 1.08 }] }]}>
            <Ionicons name="location" size={38} color={COLORS.johorRed} />
          </View>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    backgroundColor: '#AAD3DF',
    overflow: 'hidden',
    position: 'relative',
  },
  gridH: { position: 'absolute', left: 0, right: 0, height: 1, backgroundColor: 'rgba(255,255,255,0.28)' },
  gridV: { position: 'absolute', top: 0, bottom: 0, width: 1, backgroundColor: 'rgba(255,255,255,0.28)' },
  centerPinWrap: {
    position: 'absolute',
    left: '50%',
    top: '50%',
    alignItems: 'center',
    justifyContent: 'center',
  },
  pinShadow: {
    position: 'absolute',
    width: 12,
    height: 5,
    borderRadius: 6,
    backgroundColor: 'rgba(15,23,42,0.35)',
    marginLeft: -6,
    marginTop: -2.5,
  },
  pinShadowDragging: {
    width: 8,
    height: 4,
    marginLeft: -4,
    opacity: 0.25,
  },
  pinIconWrap: {
    marginLeft: -19,
    marginTop: -36,
    shadowColor: '#000',
    shadowOpacity: 0.25,
    shadowRadius: 4,
    shadowOffset: { width: 0, height: 2 },
  },
});
