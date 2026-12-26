import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { api } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function PropertiesScreen({ navigation }: any) {
  const { user } = useAuth();
  const canCreate = !!user?.permissions?.includes('*') || !!user?.permissions?.includes('properties.create');
  const [items, setItems] = useState<any[]>([]);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const { data } = await api.get('/admin/properties', { params: { status: 'PENDING_APPROVAL' } });
      setItems(data.data || []);
    } finally {
      setRefreshing(false);
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  return (
    <FlatList
      style={{ flex: 1, backgroundColor: '#f1f5f9', padding: 12 }}
      data={items}
      keyExtractor={(i) => String(i.id)}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={load} />}
      ListHeaderComponent={canCreate ? (
        <TouchableOpacity style={s.addBtn} onPress={() => navigation.navigate('AddProperty')}>
          <Text style={s.addText}>Add property</Text>
        </TouchableOpacity>
      ) : null}
      ListEmptyComponent={<Text style={{ textAlign: 'center', color: '#64748b', marginTop: 40 }}>No properties pending approval.</Text>}
      renderItem={({ item }) => (
        <TouchableOpacity style={s.card} onPress={() => navigation.navigate('PropertyDetail', { id: item.id })}>
          <Text style={s.code}>{item.property_code} · {item.listing_type}</Text>
          <Text style={s.title}>{item.title}</Text>
          <Text style={s.meta}>Seller: {item.seller?.name} ({item.seller?.mobile})</Text>
          <Text style={s.price}>₹{Number(item.expected_price || 0).toLocaleString('en-IN')}</Text>
        </TouchableOpacity>
      )}
    />
  );
}

const s = StyleSheet.create({
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 10, elevation: 1 },
  code: { fontSize: 12, color: '#0b1f3a', fontWeight: '600' },
  title: { fontSize: 16, fontWeight: '700', marginVertical: 4 },
  meta: { fontSize: 12, color: '#64748b' },
  price: { fontSize: 15, fontWeight: '700', color: '#16a34a', marginTop: 6 },
  addBtn: { backgroundColor: '#c89b3c', borderRadius: 10, padding: 14, alignItems: 'center', marginBottom: 12 },
  addText: { color: '#0b1f3a', fontWeight: '800', fontSize: 16 },
});
