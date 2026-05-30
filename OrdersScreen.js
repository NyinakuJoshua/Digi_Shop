// ─────────────────────────────────────────────
//  OrdersScreen
// ─────────────────────────────────────────────
import React, { useState, useEffect, useCallback } from 'react';
import { View, Text, FlatList, TouchableOpacity, StyleSheet, RefreshControl, ActivityIndicator, Modal } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { ordersAPI } from '../api/config';
import { useAuth } from '../context/AuthContext';
import { COLORS, SIZES, RADIUS, SHADOW } from '../theme';

const STATUS_CONFIG = {
  pending:    { color:'#92400E', bg:'#FEF3C7', icon:'time-outline' },
  processing: { color:'#1E40AF', bg:'#DBEAFE', icon:'settings-outline' },
  shipped:    { color:'#5B21B6', bg:'#EDE9FE', icon:'car-outline' },
  delivered:  { color:'#065F46', bg:'#D1FAE5', icon:'checkmark-circle' },
  cancelled:  { color:'#991B1B', bg:'#FEE2E2', icon:'close-circle' },
};

export default function OrdersScreen({ navigation }) {
  const { user } = useAuth();
  const [orders,     setOrders]     = useState([]);
  const [loading,    setLoading]    = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [selected,   setSelected]   = useState(null);

  const fetchOrders = useCallback(async () => {
    if (!user) { setLoading(false); return; }
    const { ok, data } = await ordersAPI.list();
    if (ok) setOrders(Array.isArray(data) ? data : (data.orders || []));
    setLoading(false); setRefreshing(false);
  }, [user]);

  useEffect(() => { fetchOrders(); }, [fetchOrders]);

  const STEPS = ['pending','processing','shipped','delivered'];

  if (!user) {
    return (
      <SafeAreaView style={os.safe} edges={['top']}>
        <View style={os.header}><Text style={os.headerTitle}>My Orders</Text></View>
        <View style={os.center}><Text style={{ fontSize:48 }}>📦</Text><Text style={os.bigText}>Sign in to view your orders</Text>
          <TouchableOpacity style={os.signinBtn} onPress={() => navigation.navigate('Login')}><Text style={os.signinText}>Sign In</Text></TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={os.safe} edges={['top']}>
      <View style={os.header}><Text style={os.headerTitle}>My Orders</Text></View>
      {loading
        ? <View style={os.center}><ActivityIndicator size="large" color={COLORS.accent} /></View>
        : <FlatList
            data={orders}
            keyExtractor={o => String(o.id)}
            contentContainerStyle={{ padding:16, paddingBottom:32 }}
            refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchOrders(); }} tintColor={COLORS.accent} />}
            renderItem={({ item }) => {
              const cfg   = STATUS_CONFIG[item.status] || STATUS_CONFIG.pending;
              const step  = STEPS.indexOf(item.status);
              const isCan = item.status === 'cancelled';
              return (
                <TouchableOpacity style={os.card} onPress={() => setSelected(item)} activeOpacity={0.9}>
                  <View style={os.cardTop}>
                    <Text style={os.ref}>DS-{String(item.id).padStart(5,'0')}</Text>
                    <View style={[os.badge, { backgroundColor: cfg.bg }]}>
                      <Ionicons name={cfg.icon} size={10} color={cfg.color} />
                      <Text style={[os.badgeText, { color: cfg.color }]}>{item.status}</Text>
                    </View>
                  </View>
                  <View style={{ flexDirection:'row', justifyContent:'space-between', marginBottom: isCan ? 0 : 14 }}>
                    <Text style={os.meta}>{item.item_count} item{item.item_count !== 1 ? 's' : ''}</Text>
                    <Text style={os.total}>GH₵{parseFloat(item.total).toFixed(2)}</Text>
                  </View>
                  {!isCan && (
                    <View style={os.track}>
                      <View style={[os.trackLine, { position:'absolute', top:7, left:7, right:7, height:2, backgroundColor:COLORS.border, zIndex:0 }]} />
                      <View style={[os.trackLine, { position:'absolute', top:7, left:7, height:2, backgroundColor:COLORS.accent, zIndex:1, width: step < 0 ? 0 : `${(step/3)*100}%` }]} />
                      {STEPS.map((s,i) => (
                        <View key={s} style={{ alignItems:'center', zIndex:2 }}>
                          <View style={[os.dot, i <= step && { backgroundColor: COLORS.accent, borderColor: COLORS.accent }]}>
                            {i < step && <Ionicons name="checkmark" size={8} color="#fff" />}
                            {i === step && <Ionicons name={STATUS_CONFIG[s].icon} size={8} color="#fff" />}
                          </View>
                          <Text style={[os.dotLabel, i <= step && { color: COLORS.text, fontWeight:'700' }]}>{s.charAt(0).toUpperCase()+s.slice(1)}</Text>
                        </View>
                      ))}
                    </View>
                  )}
                  <Text style={os.date}>{new Date(item.created_at).toLocaleDateString('en-GH', { day:'numeric', month:'short', year:'numeric' })}</Text>
                </TouchableOpacity>
              );
            }}
            ListEmptyComponent={
              <View style={os.center}><Text style={{ fontSize:48 }}>📭</Text><Text style={os.bigText}>No orders yet</Text><Text style={os.smallText}>Your orders will appear here after you shop</Text></View>
            }
          />
      }
      {/* Detail Modal */}
      <Modal visible={!!selected} transparent animationType="slide" onRequestClose={() => setSelected(null)}>
        <View style={{ flex:1, backgroundColor:'rgba(0,0,0,0.5)', justifyContent:'flex-end' }}>
          <View style={{ backgroundColor:'#fff', borderRadius:24, borderBottomLeftRadius:0, borderBottomRightRadius:0, padding:22, maxHeight:'80%' }}>
            <View style={{ flexDirection:'row', alignItems:'center', justifyContent:'space-between', marginBottom:16 }}>
              <Text style={{ fontSize:16, fontWeight:'900', color:COLORS.text }}>Order Details</Text>
              <TouchableOpacity onPress={() => setSelected(null)}><Ionicons name="close" size={22} color={COLORS.muted} /></TouchableOpacity>
            </View>
            {selected && (
              <>
                <View style={{ flexDirection:'row', gap:10, marginBottom:14 }}>
                  {[['Ref', `DS-${String(selected.id).padStart(5,'0')}`], ['Status', selected.status], ['Payment', selected.payment]].map(([l,v]) => (
                    <View key={l} style={{ flex:1, backgroundColor:COLORS.bg, borderRadius:10, padding:12, alignItems:'center' }}>
                      <Text style={{ fontSize:10, fontWeight:'800', color:COLORS.muted, textTransform:'uppercase', marginBottom:4 }}>{l}</Text>
                      <Text style={{ fontSize:12, fontWeight:'800', color:COLORS.text, textTransform:'capitalize' }}>{v}</Text>
                    </View>
                  ))}
                </View>
                <View style={{ backgroundColor:COLORS.bg, borderRadius:10, padding:14, marginBottom:14 }}>
                  <Text style={{ fontSize:10, fontWeight:'800', color:COLORS.muted, textTransform:'uppercase', marginBottom:6 }}>Delivery Address</Text>
                  <Text style={{ fontSize:13, color:COLORS.text, lineHeight:20 }}>{selected.address || '—'}</Text>
                </View>
                <View style={{ flexDirection:'row', justifyContent:'space-between' }}>
                  <Text style={{ fontSize:16, fontWeight:'900', color:COLORS.text }}>Total</Text>
                  <Text style={{ fontSize:16, fontWeight:'900', color:COLORS.text }}>GH₵{parseFloat(selected.total).toFixed(2)}</Text>
                </View>
              </>
            )}
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const os = StyleSheet.create({
  safe:      { flex:1, backgroundColor:COLORS.bg },
  header:    { paddingHorizontal:16, paddingVertical:14, backgroundColor:COLORS.primary },
  headerTitle:{ fontSize:18, fontWeight:'900', color:'#fff' },
  center:    { flex:1, alignItems:'center', justifyContent:'center', gap:10, padding:24 },
  bigText:   { fontSize:16, fontWeight:'700', color:COLORS.text },
  smallText: { fontSize:13, color:COLORS.muted, textAlign:'center' },
  signinBtn: { backgroundColor:COLORS.primary, borderRadius:12, paddingHorizontal:28, paddingVertical:11 },
  signinText:{ fontSize:14, fontWeight:'800', color:COLORS.accent },
  card:      { backgroundColor:'#fff', borderRadius:RADIUS.lg, padding:16, marginBottom:12, ...SHADOW.sm },
  cardTop:   { flexDirection:'row', justifyContent:'space-between', alignItems:'center', marginBottom:8 },
  ref:       { fontSize:13, fontWeight:'800', color:COLORS.text, fontFamily:'monospace' },
  badge:     { flexDirection:'row', alignItems:'center', gap:4, paddingHorizontal:10, paddingVertical:4, borderRadius:20 },
  badgeText: { fontSize:11, fontWeight:'800', textTransform:'capitalize' },
  meta:      { fontSize:13, color:COLORS.muted },
  total:     { fontSize:15, fontWeight:'900', color:COLORS.text },
  track:     { flexDirection:'row', justifyContent:'space-between', position:'relative', marginBottom:8 },
  trackLine: {},
  dot:       { width:16, height:16, borderRadius:8, backgroundColor:COLORS.border, borderWidth:2, borderColor:COLORS.border, alignItems:'center', justifyContent:'center', marginBottom:4 },
  dotLabel:  { fontSize:9, color:COLORS.muted, textTransform:'capitalize' },
  date:      { fontSize:11, color:COLORS.muted, marginTop:4 },
});
