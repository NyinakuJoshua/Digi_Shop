import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, RefreshControl, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminUsersAPI } from '../api/config';
import { COLORS, RADIUS, SHADOW } from '../theme';

const roles = ['all', 'customer', 'vendor', 'admin'];

function RoleChip({ active, label, onPress }) {
  return (
    <TouchableOpacity style={[styles.filterChip, active && styles.filterChipActive]} onPress={onPress}>
      <Text style={[styles.filterChipText, active && styles.filterChipTextActive]}>{label}</Text>
    </TouchableOpacity>
  );
}

export default function AdminUsersScreen({ navigation }) {
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [role, setRole] = useState('all');
  const [search, setSearch] = useState('');

  const fetchUsers = async () => {
    const params = {};
    if (role !== 'all') params.role = role;
    if (search.trim()) params.q = search.trim();
    const { ok, data } = await adminUsersAPI.list(params);
    if (ok) {
      setUsers(data.users || []);
    } else {
      Alert.alert('Users', data.error || 'Could not load admin users.');
    }
    setLoading(false);
    setRefreshing(false);
  };

  useEffect(() => {
    fetchUsers();
  }, [role]);

  const updateUser = async (item) => {
    const action = item.status === 'active' ? 'ban' : 'activate';
    const apiCall = action === 'ban' ? adminUsersAPI.ban : adminUsersAPI.activate;
    const { ok, data } = await apiCall(item.id);
    if (!ok) {
      Alert.alert('Users', data.error || 'Could not update user.');
      return;
    }
    fetchUsers();
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Admin Users</Text>
        <View style={styles.headerGhost} />
      </View>

      <View style={styles.searchWrap}>
        <Ionicons name="search-outline" size={16} color={COLORS.muted} />
        <TextInput
          style={styles.searchInput}
          placeholder="Search name or email"
          placeholderTextColor={COLORS.muted}
          value={search}
          onChangeText={setSearch}
          onSubmitEditing={fetchUsers}
        />
      </View>

      <FlatList
        horizontal
        data={roles}
        keyExtractor={(item) => item}
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.filterRow}
        renderItem={({ item }) => (
          <RoleChip active={role === item} label={item === 'all' ? 'All' : item} onPress={() => setRole(item)} />
        )}
      />

      {loading ? (
        <View style={styles.center}><ActivityIndicator size="large" color={COLORS.accent} /></View>
      ) : (
        <FlatList
          data={users}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchUsers(); }} tintColor={COLORS.accent} />}
          renderItem={({ item }) => (
            <View style={styles.card}>
              <View style={styles.topRow}>
                <View style={styles.avatar}><Text style={styles.avatarText}>{(item.name || 'U').charAt(0).toUpperCase()}</Text></View>
                <View style={{ flex: 1 }}>
                  <Text style={styles.name}>{item.name}</Text>
                  <Text style={styles.sub}>{item.email}</Text>
                </View>
                <View style={[styles.statusBadge, { backgroundColor: item.status === 'active' ? '#D1FAE5' : '#FEE2E2' }]}>
                  <Text style={[styles.statusText, { color: item.status === 'active' ? '#065F46' : '#991B1B' }]}>{item.status}</Text>
                </View>
              </View>
              <View style={styles.metaRow}>
                <Text style={styles.role}>{item.role}</Text>
                <Text style={styles.sub}>{item.created_at}</Text>
              </View>
              {item.role !== 'admin' ? (
                <TouchableOpacity style={styles.actionBtn} onPress={() => updateUser(item)}>
                  <Text style={styles.actionBtnText}>{item.status === 'active' ? 'Ban User' : 'Activate User'}</Text>
                </TouchableOpacity>
              ) : (
                <Text style={styles.protected}>Protected admin account</Text>
              )}
            </View>
          )}
          ListEmptyComponent={<View style={styles.center}><Text style={styles.empty}>No admin users found.</Text></View>}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: { backgroundColor: COLORS.primary, paddingHorizontal: 16, paddingVertical: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  headerBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },
  headerGhost: { width: 36, height: 36 },
  headerTitle: { color: '#fff', fontSize: 18, fontWeight: '900' },
  searchWrap: { margin: 16, marginBottom: 8, flexDirection: 'row', alignItems: 'center', gap: 8, backgroundColor: '#fff', borderRadius: 12, paddingHorizontal: 14, paddingVertical: 10, ...SHADOW.sm },
  searchInput: { flex: 1, fontSize: 14, color: COLORS.text, padding: 0 },
  filterRow: { paddingHorizontal: 16, paddingBottom: 8, gap: 8 },
  filterChip: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 999, backgroundColor: '#fff', borderWidth: 1, borderColor: COLORS.border },
  filterChipActive: { backgroundColor: COLORS.primary, borderColor: COLORS.primary },
  filterChipText: { color: COLORS.text, fontSize: 12, fontWeight: '700', textTransform: 'capitalize' },
  filterChipTextActive: { color: COLORS.accent },
  list: { padding: 16, paddingTop: 8 },
  card: { backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 16, marginBottom: 12, ...SHADOW.sm },
  topRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  avatar: { width: 44, height: 44, borderRadius: 22, backgroundColor: COLORS.accent, alignItems: 'center', justifyContent: 'center' },
  avatarText: { color: '#000', fontSize: 16, fontWeight: '900' },
  name: { fontSize: 15, fontWeight: '800', color: COLORS.text },
  sub: { fontSize: 12, color: COLORS.muted, marginTop: 3 },
  statusBadge: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  statusText: { fontSize: 11, fontWeight: '800', textTransform: 'capitalize' },
  metaRow: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 12 },
  role: { fontSize: 11, fontWeight: '800', color: COLORS.accentDark, textTransform: 'uppercase' },
  actionBtn: { marginTop: 14, backgroundColor: COLORS.primary, borderRadius: 12, alignItems: 'center', paddingVertical: 12 },
  actionBtnText: { color: COLORS.accent, fontSize: 13, fontWeight: '800' },
  protected: { marginTop: 14, fontSize: 12, color: COLORS.muted, fontWeight: '700' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  empty: { fontSize: 14, color: COLORS.muted },
});
