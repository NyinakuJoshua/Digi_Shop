import React, { useEffect, useState } from 'react';
import { ActivityIndicator, RefreshControl, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminAnalyticsAPI } from '../api/config';
import { COLORS, RADIUS, SHADOW } from '../theme';

function StatCard({ label, value }) {
  return (
    <View style={styles.statCard}>
      <Text style={styles.statLabel}>{label}</Text>
      <Text style={styles.statValue}>{value}</Text>
    </View>
  );
}

function ClusterChart({ title, subtitle, data, series }) {
  const maxValue = Math.max(1, ...data.flatMap((item) => series.map((s) => Number(item[s.key] || 0))));
  return (
    <View style={styles.card}>
      <Text style={styles.cardTitle}>{title}</Text>
      <Text style={styles.cardSub}>{subtitle}</Text>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chartWrap}>
        {data.map((item, index) => (
          <View key={`${title}-${index}`} style={styles.cluster}>
            <View style={styles.clusterBars}>
              {series.map((s) => {
                const value = Number(item[s.key] || 0);
                const height = Math.max(10, (value / maxValue) * 150);
                return (
                  <View key={s.key} style={[styles.bar, { height, backgroundColor: s.color }]}>
                    <Text style={styles.barValue}>{value}</Text>
                  </View>
                );
              })}
            </View>
            <Text style={styles.clusterLabel}>{item.label}</Text>
          </View>
        ))}
      </ScrollView>
      <View style={styles.legendRow}>
        {series.map((s) => (
          <View key={s.key} style={styles.legendItem}>
            <View style={[styles.legendSwatch, { backgroundColor: s.color }]} />
            <Text style={styles.legendText}>{s.label}</Text>
          </View>
        ))}
      </View>
    </View>
  );
}

export default function AdminAnalyticsScreen({ navigation }) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const fetchData = async () => {
    const { ok, data } = await adminAnalyticsAPI.get();
    if (ok) setData(data);
    setLoading(false);
    setRefreshing(false);
  };

  useEffect(() => {
    fetchData();
  }, []);

  if (loading) {
    return (
      <SafeAreaView style={styles.safe} edges={['top']}>
        <View style={styles.header}>
          <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
            <Ionicons name="arrow-back" size={20} color="#fff" />
          </TouchableOpacity>
          <Text style={styles.headerTitle}>Analytics</Text>
          <View style={styles.headerGhost} />
        </View>
        <View style={styles.center}><ActivityIndicator size="large" color={COLORS.accent} /></View>
      </SafeAreaView>
    );
  }

  const summary = data?.summary || {};
  const salesTrend = (data?.sales_trend || []).map((item) => ({
    label: item.day?.slice(5) || 'Day',
    revenue: Number(item.revenue || 0),
    orders: Number(item.order_count || 0),
  }));
  const statusBreakdown = (data?.status_breakdown || []).map((item) => ({
    label: item.status,
    total: Number(item.total || 0),
  }));
  const categoryPerformance = (data?.category_performance || []).map((item) => ({
    label: item.category_name,
    products: Number(item.product_count || 0),
    stock: Number(item.stock_total || 0),
  }));

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Analytics</Text>
        <View style={styles.headerGhost} />
      </View>

      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchData(); }} tintColor={COLORS.accent} />}
      >
        <View style={styles.statsGrid}>
          <StatCard label="Revenue" value={`GHs${Number(summary.revenue || 0).toFixed(2)}`} />
          <StatCard label="Orders" value={summary.orders || 0} />
          <StatCard label="Customers" value={summary.customers || 0} />
          <StatCard label="Products" value={summary.products || 0} />
        </View>

        <ClusterChart
          title="Revenue Trend"
          subtitle="Clustered columns for revenue and order count."
          data={salesTrend}
          series={[
            { key: 'revenue', label: 'Revenue', color: '#D97706' },
            { key: 'orders', label: 'Orders', color: '#3B82F6' },
          ]}
        />

        <ClusterChart
          title="Order Status Mix"
          subtitle="Vertical columns by order status."
          data={statusBreakdown}
          series={[{ key: 'total', label: 'Orders', color: '#10B981' }]}
        />

        <ClusterChart
          title="Category Performance"
          subtitle="Clustered columns for products and stock."
          data={categoryPerformance}
          series={[
            { key: 'products', label: 'Products', color: '#D97706' },
            { key: 'stock', label: 'Stock', color: '#10B981' },
          ]}
        />
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: { backgroundColor: COLORS.primary, paddingHorizontal: 16, paddingVertical: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  headerBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },
  headerGhost: { width: 36, height: 36 },
  headerTitle: { color: '#fff', fontSize: 18, fontWeight: '900' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  content: { padding: 16, gap: 14 },
  statsGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  statCard: { width: '47%', backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 16, ...SHADOW.sm },
  statLabel: { fontSize: 11, fontWeight: '800', textTransform: 'uppercase', color: COLORS.muted, marginBottom: 6 },
  statValue: { fontSize: 22, fontWeight: '900', color: COLORS.text },
  card: { backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 16, ...SHADOW.sm },
  cardTitle: { fontSize: 16, fontWeight: '800', color: COLORS.text },
  cardSub: { fontSize: 12, color: COLORS.muted, marginTop: 4, marginBottom: 12 },
  chartWrap: { paddingRight: 8, alignItems: 'flex-end', gap: 14 },
  cluster: { width: 74, alignItems: 'center' },
  clusterBars: { height: 180, width: '100%', flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'center', gap: 8 },
  bar: { width: 24, borderTopLeftRadius: 10, borderTopRightRadius: 10, minHeight: 10, justifyContent: 'flex-start' },
  barValue: { position: 'absolute', top: -18, left: -4, right: -4, textAlign: 'center', fontSize: 10, fontWeight: '700', color: COLORS.text },
  clusterLabel: { marginTop: 10, fontSize: 11, fontWeight: '700', color: COLORS.text, textAlign: 'center' },
  legendRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 14, marginTop: 14 },
  legendItem: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  legendSwatch: { width: 12, height: 12, borderRadius: 4 },
  legendText: { fontSize: 12, color: COLORS.muted, fontWeight: '600' },
});
