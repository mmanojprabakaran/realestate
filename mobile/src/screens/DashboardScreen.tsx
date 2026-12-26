import React, { useCallback, useEffect, useState } from 'react';
import { Image, RefreshControl, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { api } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function DashboardScreen({ navigation }: any) {
  const { user } = useAuth();
  const canCreate = !!user?.permissions?.includes('*') || !!user?.permissions?.includes('properties.create');
  const [stats, setStats] = useState<Record<string, number>>({});
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    try {
      const { data } = await api.get('/admin/dashboard');
      setStats(data.data || {});
    } finally {
      setRefreshing(false);
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  const cards = [
    ['New Enquiries', stats.new_enquiries, '#2563eb'],
    ['Pending Approvals', stats.pending_approvals, '#d97706'],
    ["Today's Follow-ups", stats.todays_followups, '#0b1f3a'],
    ['Overdue Follow-ups', stats.overdue_followups, '#dc2626'],
    ["Today's Site Visits", stats.todays_site_visits, '#0891b2'],
    ['Assigned Enquiries', stats.assigned_enquiries, '#4f46e5'],
    ['Won Enquiries', stats.won_enquiries, '#16a34a'],
    ['Lost Enquiries', stats.lost_enquiries, '#64748b'],
  ] as const;

  return (
    <ScrollView style={s.wrap} refreshControl={<RefreshControl refreshing={refreshing} onRefresh={load} />}>
      <View style={s.brandRow}>
        <Image source={require('../../assets/logo.jpg')} style={s.logo} resizeMode="contain" />
        <Image source={require('../../assets/founder.jpg')} style={s.founder} resizeMode="cover" />
      </View>
      {canCreate && (
        <TouchableOpacity style={s.addBtn} onPress={() => navigation.navigate('AddProperty')}>
          <Text style={s.addText}>Add property</Text>
        </TouchableOpacity>
      )}
      <View style={s.grid}>
        {cards.map(([label, value, color]) => (
          <View key={label} style={s.card}>
            <Text style={s.label}>{label}</Text>
            <Text style={[s.val, { color }]}>{value ?? 0}</Text>
          </View>
        ))}
      </View>
    </ScrollView>
  );
}

const s = StyleSheet.create({
  wrap: { flex: 1, backgroundColor: '#f1f5f9', padding: 12 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between' },
  card: { width: '48.5%', backgroundColor: '#fff', borderRadius: 10, padding: 16, marginBottom: 12, elevation: 1 },
  label: { fontSize: 12, color: '#64748b' },
  val: { fontSize: 28, fontWeight: '700', marginTop: 6 },
  brandRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', backgroundColor: '#fff', borderRadius: 12, padding: 10, marginBottom: 12 },
  logo: { width: 150, height: 84 },
  founder: { width: 68, height: 84, borderRadius: 12 },
  addBtn: { backgroundColor: '#c89b3c', borderRadius: 10, padding: 14, alignItems: 'center', marginBottom: 12 },
  addText: { color: '#0b1f3a', fontWeight: '800', fontSize: 16 },
});
