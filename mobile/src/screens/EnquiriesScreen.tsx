import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity } from 'react-native';
import { api } from '../api/client';

export default function EnquiriesScreen({ navigation }: any) {
  const [items, setItems] = useState<any[]>([]);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const { data } = await api.get('/admin/enquiries');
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
      ListEmptyComponent={<Text style={{ textAlign: 'center', color: '#64748b', marginTop: 40 }}>No enquiries yet.</Text>}
      renderItem={({ item }) => (
        <TouchableOpacity style={s.card} onPress={() => navigation.navigate('EnquiryDetail', { id: item.id })}>
          <Text style={s.code}>{item.enquiry_number} · {item.status}</Text>
          <Text style={s.title}>{item.buyer_name} ({item.buyer_mobile})</Text>
          <Text style={s.meta}>{item.property ? `${item.property.property_code} — ${item.property.title}` : 'General Enquiry'}</Text>
          <Text style={s.meta}>Assigned: {item.assignee?.name || 'Unassigned'}</Text>
        </TouchableOpacity>
      )}
    />
  );
}

const s = StyleSheet.create({
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 10, elevation: 1 },
  code: { fontSize: 12, color: '#0b1f3a', fontWeight: '700' },
  title: { fontSize: 15, fontWeight: '700', marginVertical: 4 },
  meta: { fontSize: 12, color: '#64748b' },
});
