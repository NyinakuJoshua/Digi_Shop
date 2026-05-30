import React, { useEffect, useState } from 'react';
import { Alert, FlatList, RefreshControl, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminCategoriesAPI } from '../api/config';
import { COLORS, RADIUS, SHADOW } from '../theme';

export default function AdminCategoriesScreen({ navigation }) {
  const [categories, setCategories] = useState([]);
  const [name, setName] = useState('');
  const [slug, setSlug] = useState('');
  const [refreshing, setRefreshing] = useState(false);
  const [saving, setSaving] = useState(false);

  const fetchCategories = async () => {
    const { ok, data } = await adminCategoriesAPI.list();
    if (ok) setCategories(data.categories || []);
    setRefreshing(false);
  };

  useEffect(() => {
    fetchCategories();
  }, []);

  const addCategory = async () => {
    if (!name.trim()) {
      Alert.alert('Categories', 'Category name is required.');
      return;
    }
    setSaving(true);
    const { ok, data } = await adminCategoriesAPI.add(name.trim(), slug.trim());
    setSaving(false);
    if (!ok) {
      Alert.alert('Categories', data.error || 'Could not add category.');
      return;
    }
    setName('');
    setSlug('');
    fetchCategories();
  };

  const deleteCategory = (item) => {
    Alert.alert('Delete Category', `Delete "${item.name}"? Products in it will become uncategorized.`, [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Delete', style: 'destructive', onPress: async () => {
        const { ok, data } = await adminCategoriesAPI.remove(item.id);
        if (!ok) {
          Alert.alert('Categories', data.error || 'Could not delete category.');
          return;
        }
        fetchCategories();
      }},
    ]);
  };

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.headerBtn}>
          <Ionicons name="arrow-back" size={20} color="#fff" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Categories</Text>
        <View style={styles.headerGhost} />
      </View>

      <FlatList
        data={categories}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.content}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); fetchCategories(); }} tintColor={COLORS.accent} />}
        ListHeaderComponent={(
          <View style={styles.card}>
            <Text style={styles.cardTitle}>Add Category</Text>
            <Text style={styles.cardSub}>Create or remove categories and keep the storefront organized.</Text>
            <TextInput style={styles.input} placeholder="Category name" placeholderTextColor={COLORS.muted} value={name} onChangeText={setName} />
            <TextInput style={styles.input} placeholder="Slug (optional)" placeholderTextColor={COLORS.muted} value={slug} onChangeText={setSlug} />
            <TouchableOpacity style={styles.primaryBtn} onPress={addCategory} disabled={saving}>
              <Text style={styles.primaryBtnText}>{saving ? 'Adding...' : 'Add Category'}</Text>
            </TouchableOpacity>
          </View>
        )}
        renderItem={({ item }) => (
          <View style={styles.item}>
            <View>
              <Text style={styles.itemTitle}>{item.name}</Text>
              <Text style={styles.itemSub}>{item.slug} · {item.product_count} products</Text>
            </View>
            <TouchableOpacity style={styles.deleteBtn} onPress={() => deleteCategory(item)}>
              <Ionicons name="trash-outline" size={16} color="#991B1B" />
            </TouchableOpacity>
          </View>
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.bg },
  header: { backgroundColor: COLORS.primary, paddingHorizontal: 16, paddingVertical: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  headerBtn: { width: 36, height: 36, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.12)', alignItems: 'center', justifyContent: 'center' },
  headerGhost: { width: 36, height: 36 },
  headerTitle: { color: '#fff', fontSize: 18, fontWeight: '900' },
  content: { padding: 16, gap: 12 },
  card: { backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 16, ...SHADOW.sm, marginBottom: 12 },
  cardTitle: { fontSize: 16, fontWeight: '800', color: COLORS.text },
  cardSub: { fontSize: 12, color: COLORS.muted, marginTop: 4, marginBottom: 12 },
  input: { borderWidth: 1, borderColor: COLORS.border, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 12, fontSize: 14, color: COLORS.text, backgroundColor: '#fff', marginBottom: 10 },
  primaryBtn: { backgroundColor: COLORS.primary, borderRadius: 12, alignItems: 'center', paddingVertical: 13, marginTop: 4 },
  primaryBtnText: { color: COLORS.accent, fontSize: 14, fontWeight: '800' },
  item: { backgroundColor: '#fff', borderRadius: RADIUS.lg, padding: 16, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 10, ...SHADOW.sm },
  itemTitle: { fontSize: 15, fontWeight: '800', color: COLORS.text },
  itemSub: { fontSize: 12, color: COLORS.muted, marginTop: 4 },
  deleteBtn: { width: 38, height: 38, borderRadius: 10, alignItems: 'center', justifyContent: 'center', backgroundColor: '#FEE2E2' },
});
