import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect, useState } from 'react';
import { ActivityIndicator, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from './src/context/AuthContext';
import { AttractionsScreen } from './src/screens/AttractionsScreen';
import { ComplaintDetailScreen } from './src/screens/ComplaintDetailScreen';
import { HomeScreen } from './src/screens/HomeScreen';
import { MyReportsScreen } from './src/screens/MyReportsScreen';
import { ProfileScreen } from './src/screens/ProfileScreen';
import { ReportScreen } from './src/screens/ReportScreen';
import { AdminComplaintDetailScreen } from './src/screens/admin/AdminComplaintDetailScreen';
import { AdminComplaintsScreen } from './src/screens/admin/AdminComplaintsScreen';
import { AdminDashboardScreen } from './src/screens/admin/AdminDashboardScreen';
import { AdminManageScreen } from './src/screens/admin/AdminManageScreen';
import { COLORS } from './src/theme/colors';
import type { Attraction, Complaint } from './src/types';

type PublicTab = 'home' | 'attractions' | 'report' | 'reports' | 'profile';
type AdminTab = 'admin_dashboard' | 'admin_complaints' | 'admin_manage' | 'attractions' | 'profile';

function MainApp() {
  const { user, loading, unreadNotifications } = useAuth();
  const [isAdminMode, setIsAdminMode] = useState(false);
  const [publicTab, setPublicTab] = useState<PublicTab>('home');
  const [adminTab, setAdminTab] = useState<AdminTab>('admin_dashboard');
  const [adminPriorityFilter, setAdminPriorityFilter] = useState<string | null>(null);

  const [selectedAttraction, setSelectedAttraction] = useState<Attraction | null>(null);
  const [detailState, setDetailState] = useState<{
    id: number;
    preloaded?: Complaint;
    isPublic?: boolean;
    asAdmin?: boolean;
  } | null>(null);

  useEffect(() => {
    if (user?.role === 'admin') {
      setIsAdminMode(true);
      setAdminTab('admin_dashboard');
    } else {
      setIsAdminMode(false);
    }
  }, [user?.id, user?.role]);

  if (loading) {
    return (
      <View style={styles.splash}>
        <ActivityIndicator size="large" color={COLORS.johorBlue} />
        <Text style={styles.splashText}>Loading Jom Jaga Johor...</Text>
      </View>
    );
  }

  if (detailState) {
    return (
      <SafeAreaView style={styles.safe} edges={['top', 'bottom']}>
        <StatusBar style="dark" />
        {detailState.asAdmin ? (
          <AdminComplaintDetailScreen
            complaintId={detailState.id}
            initialComplaint={detailState.preloaded}
            onBack={() => setDetailState(null)}
          />
        ) : (
          <ComplaintDetailScreen
            complaintId={detailState.id}
            initialComplaint={detailState.preloaded}
            isPublicTrack={detailState.isPublic}
            onBack={() => setDetailState(null)}
          />
        )}
      </SafeAreaView>
    );
  }

  const showOfficerUi = user?.role === 'admin' && isAdminMode;

  return (
    <SafeAreaView style={styles.safe} edges={['top', 'bottom']}>
      <StatusBar style="light" />

      {/* Top Ribbon: Matches Web layouts/app.blade.php */}
      <LinearGradient
        colors={['#002B7F', '#001A4E', '#DA291C']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 0 }}
        style={styles.topRibbon}
      >
        <Text style={styles.topRibbonText} numberOfLines={1}>
          ✨ Johor Tourism Year 2026 — Preserve Heritage Together!
        </Text>
      </LinearGradient>

      {/* Clean White Web-Matched Navbar */}
      <View style={styles.header}>
        <View style={styles.brandRow}>
          <LinearGradient
            colors={['#002B7F', '#DA291C']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.logoBadge}
          >
            <Ionicons
              name={showOfficerUi ? 'shield-half' : 'business'}
              size={18}
              color="#fff"
            />
          </LinearGradient>
          <View>
            <Text style={styles.brandTitle}>
              JOM JAGA <Text style={{ color: COLORS.johorRed }}>JOHOR</Text>
            </Text>
            <Text style={styles.brandSub}>
              {showOfficerUi ? 'OFFICER COMMAND • ADMIN PORTAL' : 'TOURISM COMPLAINT & HERITAGE SYSTEM'}
            </Text>
          </View>
        </View>

        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          {user?.role === 'admin' && (
            <TouchableOpacity
              style={styles.modeChip}
              onPress={() => setIsAdminMode((v) => !v)}
            >
              <Text style={styles.modeChipText}>
                {showOfficerUi ? 'Admin' : 'Public'}
              </Text>
            </TouchableOpacity>
          )}

          <TouchableOpacity
            style={styles.bellBtn}
            onPress={() => (showOfficerUi ? setAdminTab('profile') : setPublicTab('profile'))}
          >
            <Ionicons name="notifications-outline" size={22} color={COLORS.textSecondary} />
            {unreadNotifications > 0 && (
              <View style={styles.badgeDot}>
                <Text style={styles.badgeNum}>
                  {unreadNotifications > 9 ? '9+' : unreadNotifications}
                </Text>
              </View>
            )}
          </TouchableOpacity>
        </View>
      </View>

      {/* Active Screen */}
      <View style={styles.body}>
        {showOfficerUi ? (
          <>
            {adminTab === 'admin_dashboard' && (
              <AdminDashboardScreen
                onOpenComplaint={(c) =>
                  setDetailState({ id: c.id, preloaded: c, asAdmin: true })
                }
                onGoToQueue={(prio) => {
                  setAdminPriorityFilter(prio || null);
                  setAdminTab('admin_complaints');
                }}
                onGoToManage={() => setAdminTab('admin_manage')}
              />
            )}

            {adminTab === 'admin_complaints' && (
              <AdminComplaintsScreen
                initialPriorityFilter={adminPriorityFilter}
                onOpenComplaint={(c) =>
                  setDetailState({ id: c.id, preloaded: c, asAdmin: true })
                }
              />
            )}

            {adminTab === 'admin_manage' && <AdminManageScreen />}

            {adminTab === 'attractions' && (
              <AttractionsScreen
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setIsAdminMode(false);
                  setPublicTab('report');
                }}
              />
            )}

            {adminTab === 'profile' && (
              <ProfileScreen
                isAdminMode={isAdminMode}
                onToggleAdminMode={() => setIsAdminMode((v) => !v)}
                onOpenComplaintById={(id) =>
                  setDetailState({ id, asAdmin: true })
                }
              />
            )}
          </>
        ) : (
          <>
            {publicTab === 'home' && (
              <HomeScreen
                onNavigateTab={setPublicTab}
                onOpenComplaint={(id, preloaded) =>
                  setDetailState({ id, preloaded, isPublic: true })
                }
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setPublicTab('report');
                }}
              />
            )}

            {publicTab === 'attractions' && (
              <AttractionsScreen
                onReportAttraction={(attraction) => {
                  setSelectedAttraction(attraction);
                  setPublicTab('report');
                }}
              />
            )}

            {publicTab === 'report' && (
              <ReportScreen
                preselectedAttraction={selectedAttraction}
                onClearAttraction={() => setSelectedAttraction(null)}
                onGoToLogin={() => setPublicTab('profile')}
                onSubmitted={(complaint) => {
                  setDetailState({ id: complaint.id, preloaded: complaint, isPublic: false });
                  setPublicTab('reports');
                }}
              />
            )}

            {publicTab === 'reports' && (
              <MyReportsScreen
                onGoToLogin={() => setPublicTab('profile')}
                onGoToReport={() => setPublicTab('report')}
                onOpenComplaint={(complaint) =>
                  setDetailState({ id: complaint.id, preloaded: complaint, isPublic: false })
                }
              />
            )}

            {publicTab === 'profile' && (
              <ProfileScreen
                isAdminMode={isAdminMode}
                onToggleAdminMode={() => setIsAdminMode((v) => !v)}
                onOpenComplaintById={(id) => setDetailState({ id, isPublic: false })}
              />
            )}
          </>
        )}
      </View>

      {/* Bottom Tab Bar */}
      {showOfficerUi ? (
        <View style={styles.tabBar}>
          <TabButton
            icon="stats-chart"
            label="Dashboard"
            active={adminTab === 'admin_dashboard'}
            onPress={() => setAdminTab('admin_dashboard')}
          />
          <TabButton
            icon="file-tray-full"
            label="Triage"
            active={adminTab === 'admin_complaints'}
            onPress={() => {
              setAdminPriorityFilter(null);
              setAdminTab('admin_complaints');
            }}
          />
          <TabButton
            icon="construct"
            label="Manage"
            active={adminTab === 'admin_manage'}
            onPress={() => setAdminTab('admin_manage')}
          />
          <TabButton
            icon="map"
            label="Sites"
            active={adminTab === 'attractions'}
            onPress={() => setAdminTab('attractions')}
          />
          <TabButton
            icon="person"
            label="Account"
            active={adminTab === 'profile'}
            badge={unreadNotifications}
            onPress={() => setAdminTab('profile')}
          />
        </View>
      ) : (
        <View style={styles.tabBar}>
          <TabButton
            icon="home"
            label="Home"
            active={publicTab === 'home'}
            onPress={() => setPublicTab('home')}
          />
          <TabButton
            icon="map"
            label="Sites"
            active={publicTab === 'attractions'}
            onPress={() => setPublicTab('attractions')}
          />
          <TabButton
            icon="add-circle"
            label="Report"
            active={publicTab === 'report'}
            accent
            onPress={() => setPublicTab('report')}
          />
          <TabButton
            icon="list"
            label="Reports"
            active={publicTab === 'reports'}
            onPress={() => setPublicTab('reports')}
          />
          <TabButton
            icon="person"
            label="Account"
            active={publicTab === 'profile'}
            badge={unreadNotifications}
            onPress={() => setPublicTab('profile')}
          />
        </View>
      )}
    </SafeAreaView>
  );
}

function TabButton({
  icon,
  label,
  active,
  accent = false,
  badge = 0,
  onPress,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  label: string;
  active: boolean;
  accent?: boolean;
  badge?: number;
  onPress: () => void;
}) {
  const color = accent
    ? COLORS.johorRed
    : active
      ? COLORS.johorBlue
      : COLORS.textMuted;

  return (
    <TouchableOpacity style={styles.tabBtn} onPress={onPress}>
      <View>
        <Ionicons name={icon} size={accent ? 26 : 22} color={color} />
        {badge > 0 && <View style={styles.tabSmallDot} />}
      </View>
      <Text style={[styles.tabLabel, { color }, active && { fontWeight: '800' }]}>
        {label}
      </Text>
    </TouchableOpacity>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <MainApp />
      </AuthProvider>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.johorDark },
  splash: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: COLORS.bg, gap: 12 },
  splashText: { fontSize: 13, fontWeight: '700', color: COLORS.textSecondary },
  topRibbon: { paddingVertical: 5, paddingHorizontal: 12, alignItems: 'center' },
  topRibbonText: { color: '#fff', fontSize: 10.5, fontWeight: '700', letterSpacing: 0.3 },
  header: {
    backgroundColor: '#fff',
    paddingHorizontal: 16,
    paddingVertical: 11,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderBottomWidth: 1,
    borderColor: COLORS.border,
  },
  brandRow: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  logoBadge: {
    width: 38,
    height: 38,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  brandTitle: { color: COLORS.johorBlue, fontSize: 16, fontWeight: '900', letterSpacing: 0.4 },
  brandSub: { color: COLORS.textMuted, fontSize: 9, fontWeight: '700', letterSpacing: 0.4 },
  modeChip: {
    backgroundColor: '#EFF6FF',
    borderWidth: 1,
    borderColor: '#BFDBFE',
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
  },
  modeChipText: { color: COLORS.johorBlue, fontSize: 10, fontWeight: '800' },
  bellBtn: { padding: 6, position: 'relative' },
  badgeDot: {
    position: 'absolute',
    top: 2,
    right: 2,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: COLORS.johorRed,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badgeNum: { color: '#fff', fontSize: 9, fontWeight: '900' },
  body: { flex: 1, backgroundColor: COLORS.bg },
  tabBar: {
    flexDirection: 'row',
    backgroundColor: '#fff',
    borderTopWidth: 1,
    borderColor: COLORS.border,
    paddingTop: 6,
    paddingBottom: 6,
  },
  tabBtn: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 2 },
  tabLabel: { fontSize: 10, fontWeight: '600' },
  tabSmallDot: {
    position: 'absolute',
    top: -1,
    right: -3,
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: COLORS.johorRed,
  },
});
