import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Alert, FlatList, RefreshControl, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminOrdersAPI } from '../api/config';
import { COLORS, RADIUS, SHADOW } from '../theme';

const statuses = ['all', 'pending', 'processing', 'shipped', 'delivered', 'cancelled'];
const statusColors = {
  pending: '#92400E',
  processing: '#1E40AF',
  shipped: '#5B21B6',
  delivered: '#065F46',
  cancelled: '#991B1B',
};
const statusBg = {
  pending: '#FEF3C7',
  processing: '#DBEAFE',
  shipped: '#EDE9FE',
  delivered: '#D1FAE5',
  cancelled: '#FEE2E2',
};

function FilterChip({ active, label, onPress }) {
  return (
    <TouchableOpacity style={[styles.filterChip, active && styles.filterChipActive]} onPress={onPress}>
      <Text style={[styles.filterChipText, active && styles.filterChipTextActive]}>{label}</Text>
    </TouchableOpacity>
  );
}

export default function AdminOrdersScreen({ navigation }) {
  const [orders, setOrders] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [filterStatus, setFilterStatus] = useState('all');
  const [search, setSearch] = useState('');

  const fetchOrders = async () => {
    const params = {};
    if (filterStatus !== 'all') params.status = filterStatus;
    if (search.trim()) params.q = search.trim();
    const { ok, data } = await adminOrdersAPI.list(params);
    if (ok) {
      setOrders(data.orders || []);
    } else {
      Alert.alert('Orders', data.error || 'Could not load admin orders.');
    }
    setLoading(false);
    setRefreshing(false);
  };

  useEffect(() => {
    fetchOrders();
  }, [filterStatus]);

  const changeStatus = async (orderId, currentStatus) => {
    const next = currentStatus === 'pending' ? 'processing'
      : currentStatus === 'processing' ? 'shipped'
      : currentStatus === 'shipped' ? 'delivered'
      : currentStatus === 'delivered' ? 'cancelled'
      : 'pending';

    const { ok, data } = await adminOrdersAPI.updateStatus(orderId, next);
    if (!ok) {
      Alert.alert('Orders', data.error || 'Could not update order.');
      return;
    }
    fetchOrders();
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Admin Orders</Text>
        <View style={styles.headerGhost} />
      </View>

      <View style={styles.searchWrap}>
        <Ionicons name="search-outline" size={16} color={COLORS.muted} />
        <TextInput
          style={styles.searchInput}
          placeholder="Search customer or order ID"
          placeholderTextColor={COLORS.muted}
          value={search}
          onChangeText={setSearch}
          onSubmitEditing={fetchOrders}
        />
      </View>

      <FlatList
        horizontal
        data={statuses}
        keyExtractor={(item) => item}
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.filterRow}
        renderItem={({ item }) => (
          <FilterChip active={filterStatus === item} label={item === 'all' ? 'All' : item} onPress={() => setFilterStatus(item)} />
        )}
      />

      {loading ? (
        <View style={styles.center}><ActivityIndicator size="large" color={COLORS.accent} /></View>
      ) : (
        <FlatList
          data={orders}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.list}
          refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchOrders(); }} tintColor={COLORS.accent} />}
          renderItem={({ item }) => (
            <View style={styles.card}>
              <View style={styles.cardTop}>
                <Text style={styles.ref}>#{String(item.id).padStart(4, '0')}</Text>
                <View style={[styles.badge, { backgroundColor: statusBg[item.status] || statusBg.pending }]}>
                  <Text style={[styles.badgeText, { color: statusColors[item.status] || statusColors.pending }]}>{item.status}</Text>
                </View>
              </View>
              <Text style={styles.name}>{item.customer_name}</Text>
              <Text style={styles.sub}>{item.customer_email}</Text>
              <View style={styles.metaRow}>
                <Text style={styles.meta}>{item.item_count} items</Text>
                <Text style={styles.total}>GHs{parseFloat(item.total).toFixed(2)}</Text>
              </View>
              <View style={styles.metaRow}>
                <Text style={styles.sub}>{item.payment?.toUpperCase()}</Text>
                <Text style={styles.sub}>{item.created_at}</Text>
              </View>
              <TouchableOpacity style={styles.actionBtn} onPress={() => changeStatus(item.id, item.status)}>
                <Text style={styles.actionBtnText}>Advance Status</Text>
              </TouchableOpacity>
            </View>
          )}
          ListEmptyComponent={<View style={styles.center}><Text style={styles.empty}>No admin orders found.</Text></View>}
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
  cardTop: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 10 },
  ref: { fontSize: 13, fontWeight: '900', color: COLORS.text },
  badge: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  badgeText: { fontSize: 11, fontWeight: '800', textTransform: 'capitalize' },
  name: { fontSize: 15, fontWeight: '800', color: COLORS.text },
  sub: { fontSize: 12, color: COLORS.muted, marginTop: 4 },
  metaRow: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 10 },
  meta: { fontSize: 12, color: COLORS.text },
  total: { fontSize: 15, fontWeight: '900', color: COLORS.text },
  actionBtn: { marginTop: 14, backgroundColor: COLORS.primary, borderRadius: 12, alignItems: 'center', paddingVertical: 12 },
  actionBtnText: { color: COLORS.accent, fontSize: 13, fontWeight: '800' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  empty: { fontSize: 14, color: COLORS.muted },
});
