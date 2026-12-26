import React, { useCallback, useEffect, useState } from 'react';
import { Alert, FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { api } from '../api/client';

const TABS = ['today', 'overdue', 'upcoming', 'completed'] as const;

export default function FollowupsScreen() {
  const [tab, setTab] = useState<(typeof TABS)[number]>('today');
  const [items, setItems] = useState<any[]>([]);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const { data } = await api.get('/admin/followups', { params: { tab } });
      setItems(data.data || []);
    } finally {
      setRefreshing(false);
    }
  }, [tab]);

  useEffect(() => { load(); }, [load]);

  const complete = async (id: number) => {
    await api.post(`/admin/followups/${id}/complete`, { completion_remarks: 'Completed via mobile app' });
    Alert.alert('Done', 'Follow-up marked completed.');
    load();
  };

  return (
    <View style={{ flex: 1, backgroundColor: '#f1f5f9' }}>
      <View style={s.tabs}>
        {TABS.map((t) => (
          <TouchableOpacity key={t} onPress={() => setTab(t)} style={[s.tab, tab === t && s.tabActive]}>
            <Text style={{ fontSize: 12, fontWeight: '600', color: tab === t ? '#fff' : '#334155', textTransform: 'capitalize' }}>{t}</Text>
          </TouchableOpacity>
        ))}
      </View>
      <FlatList
        style={{ padding: 12 }}
        data={items}
        keyExtractor={(i) => String(i.id)}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={load} />}
        ListEmptyComponent={<Text style={{ textAlign: 'center', color: '#64748b', marginTop: 40 }}>No follow-ups in this list.</Text>}
        renderItem={({ item }) => (
          <View style={s.card}>
            <Text style={s.code}>{item.enquiry?.enquiry_number} · {item.status}</Text>
            <Text style={s.title}>{item.enquiry?.buyer_name} ({item.enquiry?.buyer_mobile})</Text>
            <Text style={s.meta}>{item.description || 'Scheduled follow-up'}</Text>
            {item.status === 'PENDING' && (
              <TouchableOpacity style={s.btn} onPress={() => complete(item.id)}><Text style={{ color: '#fff', fontWeight: '600' }}>Mark Completed</Text></TouchableOpacity>
            )}
          </View>
        )}
      />
    </View>
  );
}

const s = StyleSheet.create({
  tabs: { flexDirection: 'row', padding: 10, gap: 6, backgroundColor: '#fff' },
  tab: { flex: 1, paddingVertical: 8, borderRadius: 8, backgroundColor: '#e2e8f0', alignItems: 'center' },
  tabActive: { backgroundColor: '#0b1f3a' },
  card: { backgroundColor: '#fff', borderRadius: 10, padding: 14, marginBottom: 10 },
  code: { fontSize: 12, color: '#0b1f3a', fontWeight: '700' },
  title: { fontSize: 15, fontWeight: '700', marginVertical: 4 },
  meta: { fontSize: 12, color: '#64748b' },
  btn: { backgroundColor: '#16a34a', padding: 9, borderRadius: 8, alignItems: 'center', marginTop: 10 },
});
